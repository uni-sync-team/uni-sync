<?php

namespace App\Http\Controllers\Enseignant;

use App\Http\Controllers\Controller;
use App\Models\Enseignant;
use App\Models\Evaluation;
use App\Models\Module;
use App\Models\Note;
use App\Models\Notification;
use App\Models\Publication;
use App\Models\ReclamationNote;
use App\Models\Seance;
use App\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Teacher space. A teacher "owns" the modules in which he has at least one séance
 * (there is no other teacher <-> module link in the schema).
 */
class EnseignantController extends Controller
{
    private const SESSIONS = ['NORMALE', 'RATTRAPAGE'];

    /** Sidebar sections: [key, label, route name]. */
    private const SECTIONS = [
        ['dashboard',     'Tableau de bord',  'enseignant.dashboard'],
        ['modules',       'Mes modules',      'enseignant.modules'],
        ['seances',       'Emploi du temps',  'enseignant.seances'],
        ['notes',         'Saisie des notes', 'enseignant.notes'],
        ['reclamations',  'Réclamations',     'enseignant.reclamations'],
        ['annonces',      'Annonces',         'enseignant.annonces'],
        ['notifications', 'Notifications',    'enseignant.notifications'],
    ];

    private ?Enseignant $enseignant = null;

    /* ------------------------------------------------------------------
     | Helpers
     * ------------------------------------------------------------------ */

    private function currentEnseignant(): Enseignant
    {
        return $this->enseignant ??= Auth::user()?->enseignant
            ?? abort(403, 'Accès réservé aux enseignants.');
    }

    /** IDs of the modules this teacher teaches (derived from his séances). */
    private function moduleIds(): array
    {
        return Seance::where('enseignant_id', $this->currentEnseignant()->id)
            ->distinct()
            ->pluck('module_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /** 403 unless the evaluation belongs to one of the teacher's modules. */
    private function ownedEvaluation(Evaluation $examen): Evaluation
    {
        abort_unless(in_array((int) $examen->module_id, $this->moduleIds(), true), 403, 'Ce module ne fait pas partie de vos enseignements.');

        return $examen->loadMissing('module.semestre.formation');
    }

    private function session(mixed $v): string
    {
        return is_string($v) && in_array($v, self::SESSIONS, true) ? $v : 'NORMALE';
    }

    private function fmt(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, ',', ''), '0'), ',');
    }

    protected function render(string $content, array $data = []): View
    {
        return view('enseignant.layout', array_merge($data, [
            'content'    => $content,
            'sections'   => self::SECTIONS,
            'enseignant' => $this->currentEnseignant(),
        ]));
    }

    /* ------------------------------------------------------------------
     | Pages
     * ------------------------------------------------------------------ */

    public function dashboard(): View
    {
        $ens       = $this->currentEnseignant();
        $moduleIds = $this->moduleIds();

        $evaluations = Evaluation::detailed()->whereIn('module_id', $moduleIds)->get();

        $counters = [
            'modules'       => count($moduleIds),
            'semaine'       => $ens->seances()
                                ->whereBetween('date_debut', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            'a_noter'       => $evaluations->filter(fn ($e) => $e->date_evaluation !== null
                                && $e->date_evaluation->lte(today()) && (int) $e->notes_count === 0)->count(),
            'reclamations'  => ReclamationNote::where('statut', ReclamationNote::STATUT_EN_ATTENTE)
                                ->whereHas('evaluation', fn ($q) => $q->whereIn('module_id', $moduleIds))->count(),
            'annonces'      => Publication::active()->count(),
            'notifications' => Auth::user()->unreadNotificationsCount(),
        ];

        $seances = $ens->seances()
            ->with(['module', 'salle'])
            ->where('date_debut', '>=', now())
            ->orderBy('date_debut')
            ->limit(5)
            ->get();

        // past evaluations of my modules that still have no grade at all
        $aNoter = $evaluations
            ->filter(fn ($e) => $e->date_evaluation !== null && $e->date_evaluation->lte(today()) && (int) $e->notes_count === 0)
            ->take(5);

        return $this->render('dashboard', [
            'active'    => 'dashboard',
            'pageTitle' => 'Tableau de bord',
            'counters'  => $counters,
            'seances'   => $seances,
            'aNoter'    => $aNoter,
        ]);
    }

    /** Modules taught, with formation, semester and number of enrolled students. */
    public function modules(): View
    {
        $modules = Module::with('semestre.formation')
            ->withCount('inscriptions')
            ->whereIn('id', $this->moduleIds())
            ->orderBy('code')
            ->get();

        return $this->render('modules', [
            'active'    => 'modules',
            'pageTitle' => 'Mes modules',
            'modules'   => $modules,
        ]);
    }

    /** Timetable grouped by week. */
    public function seances(): View
    {
        $seances = $this->currentEnseignant()->seances()
            ->with(['module', 'salle'])
            ->orderBy('date_debut')
            ->get();

        $byWeek = $seances->groupBy(fn (Seance $s) => $s->date_debut->copy()->startOfWeek()->format('Y-m-d'));

        return $this->render('seances', [
            'active'    => 'seances',
            'pageTitle' => 'Emploi du temps',
            'byWeek'    => $byWeek,
        ]);
    }

    /** Evaluations of my modules (entry point of the grade sheets). */
    public function notes(Request $request): View
    {
        $moduleIds = $this->moduleIds();
        $moduleId  = (int) $request->query('module_id', 0);

        $evaluations = Evaluation::detailed($moduleId, '')
            ->whereIn('module_id', $moduleIds)
            ->get();

        return $this->render('notes', [
            'active'      => 'notes',
            'pageTitle'   => 'Saisie des notes',
            'evaluations' => $evaluations,
            'modules'     => Module::whereIn('id', $moduleIds)->orderBy('code')->get(),
            'moduleId'    => $moduleId,
        ]);
    }

    /** Grade sheet of one evaluation. */
    public function feuille(Request $request, Evaluation $examen): View
    {
        return $this->sheet($this->ownedEvaluation($examen), $this->session($request->query('session')), null, []);
    }

    public function saveFeuille(Request $request, Evaluation $examen): Response|RedirectResponse
    {
        $examen  = $this->ownedEvaluation($examen);
        $session = $this->session($request->input('session'));
        $bareme  = (float) $examen->bareme;
        $sheet   = $examen->feuilleNotes($session);
        $posted  = is_array($request->input('notes')) ? $request->input('notes') : [];

        $rowErrors = [];
        $values    = [];   // etudiant id => float|string|null (null = nothing typed)
        foreach ($sheet as $row) {
            $raw = $posted[$row->id] ?? '';
            $raw = is_string($raw) ? str_replace(',', '.', trim($raw)) : '';

            if ($raw === '') {
                $values[$row->id] = null;
                continue;
            }
            if (! is_numeric($raw) || (float) $raw < 0 || (float) $raw > $bareme) {
                $rowErrors[$row->id] = 'Note entre 0 et ' . $this->fmt($bareme) . '.';
                $values[$row->id]    = $raw;
                continue;
            }
            $values[$row->id] = round((float) $raw, 2);
        }

        if ($rowErrors) {
            return response($this->sheet($examen, $session, $values, $rowErrors)->render(), 422);
        }

        // an empty field never erases an existing grade
        $saved = DB::transaction(function () use ($values, $examen, $session) {
            $n = 0;
            foreach ($values as $etudiantId => $valeur) {
                if ($valeur !== null) {
                    Note::saveNote($etudiantId, $examen->id, $valeur, $session);
                    $n++;
                }
            }
            return $n;
        });

        Audit::log("Saisie des notes de l'examen #{$examen->id} ({$examen->module->code}, $session) par l'enseignant : $saved note(s)");

        return redirect()->route('enseignant.notes.feuille', ['examen' => $examen, 'session' => $session])
            ->with('success', "$saved note(s) enregistrée(s).");
    }

    private function sheet(Evaluation $examen, string $session, ?array $override, array $rowErrors): View
    {
        return $this->render('feuille', [
            'active'    => 'notes',
            'pageTitle' => 'Notes – ' . $examen->module->code . ' (' . $examen->type . ')',
            'examen'    => $examen,
            'rows'      => $examen->feuilleNotes($session),
            'override'  => $override,
            'rowErrors' => $rowErrors,
            'session'   => $session,
            'sessions'  => self::SESSIONS,
            'stats'     => $examen->stats(),
        ]);
    }

    /** Grade claims on my modules (read-only: the decision belongs to the administration). */
    public function reclamations(Request $request): View
    {
        $statut = (string) $request->query('statut', '');

        $reclamations = ReclamationNote::admin()
            ->whereHas('evaluation', fn ($q) => $q->whereIn('module_id', $this->moduleIds()))
            ->when(in_array($statut, ReclamationNote::STATUTS, true), fn ($q) => $q->where('statut', $statut))
            ->paginate(15)
            ->withQueryString();

        return $this->render('reclamations', [
            'active'       => 'reclamations',
            'pageTitle'    => 'Réclamations sur mes modules',
            'reclamations' => $reclamations,
            'statut'       => $statut,
            'statuts'      => ReclamationNote::STATUTS,
        ]);
    }

    public function annonces(): View
    {
        $this->currentEnseignant();

        return $this->render('annonces', [
            'active'    => 'annonces',
            'pageTitle' => 'Annonces',
            'annonces'  => Publication::active()->with('administrateur')->get(),
        ]);
    }

    public function notifications(): View
    {
        $this->currentEnseignant();

        return $this->render('notifications', [
            'active'        => 'notifications',
            'pageTitle'     => 'Notifications',
            'notifications' => Auth::user()->notifications()->paginate(15),
        ]);
    }

    public function markNotificationRead(int $id): RedirectResponse
    {
        Notification::markRead($id, Auth::id());

        return back()->with('success', 'Notification marquée comme lue.');
    }

    public function markAllNotificationsRead(): RedirectResponse
    {
        $count = Notification::markAllRead(Auth::id());

        return back()->with('success', "$count notification(s) marquée(s) comme lue(s).");
    }
}
