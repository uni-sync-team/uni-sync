<?php

namespace App\Http\Controllers\Etudiant;

use App\Http\Controllers\Controller;
use App\Models\DemandeAdministrative;
use App\Models\Etudiant;
use App\Models\Evaluation;
use App\Models\HistoriqueAction;
use App\Models\Note;
use App\Models\Notification;
use App\Models\Publication;
use App\Models\ReclamationNote;
use App\Models\ResultatSemestre;
use App\Models\Seance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class EtudiantController extends Controller
{
    public const MOTIF_MIN = 10;
    public const MOTIF_MAX = 1000;

    /**
     * Sidebar sections: [key, label, url].
     */
    private const SECTIONS = [
        ['dashboard',     'Tableau de bord',          'etudiant.dashboard'],
        ['notes',         'Mes notes',                'etudiant.notes'],
        ['resultats',     'Mes résultats',            'etudiant.resultats'],
        ['reclamations',  'Mes réclamations',         'etudiant.reclamations'],
        ['seances',       'Emploi du temps',          'etudiant.seances'],
        ['demandes',      'Demandes administratives', 'etudiant.demandes'],
        ['annonces',      'Annonces',                 'etudiant.annonces'],
        ['notifications', 'Notifications',            'etudiant.notifications'],
    ];

    /** Get the current student (scoped to logged-in user). */
    private function currentEtudiant(): ?Etudiant
    {
        $user = Auth::user();
        if (!$user) {
            return null;
        }
        return $user->etudiant;
    }

    public function dashboard(): View
    {
        $etudiant = $this->currentEtudiant();

        if (!$etudiant) {
            abort(403, 'Accès réservé aux étudiants.');
        }

        $idEtudiant = $etudiant->id;
        $idUser = Auth::id();

        $counters = [
            'inscriptions'   => $etudiant->inscriptions()->count(),
            'notes'          => $etudiant->notes()->whereNotNull('valeur')->count(),
            'demandes'       => DemandeAdministrative::where('etudiant_id', $idEtudiant)
                                ->where('statut', DemandeAdministrative::STATUT_EN_ATTENTE)->count(),
            'reclamations'   => ReclamationNote::where('etudiant_id', $idEtudiant)
                                ->where('statut', ReclamationNote::STATUT_EN_ATTENTE)->count(),
            'annonces'       => Publication::active()->count(),
            'notifications'  => Auth::user()->unreadNotificationsCount(),
        ];

        // Upcoming sessions (next 5)
        $seances = Seance::whereHas('module.inscriptions', function ($query) use ($idEtudiant) {
            $query->where('etudiant_id', $idEtudiant);
        })
        ->where('date_debut', '>=', now())
        ->with(['module', 'enseignant', 'salle'])
        ->orderBy('date_debut')
        ->limit(5)
        ->get()
        ->map(function ($s) {
            return [
                'dateDebut'        => $s->date_debut->format('Y-m-d H:i'),
                'module'           => $s->module->intitule,
                'salle'            => $s->salle->nom,
                'enseignantPrenom' => $s->enseignant->prenom,
                'enseignantNom'    => $s->enseignant->nom,
            ];
        })->toArray();

        // Latest 5 grades
        $notes = $etudiant->notes()
            ->with(['evaluation.module', 'evaluation'])
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(function ($n) {
                return [
                    'dateEvaluation' => $n->evaluation?->date_evaluation?->format('Y-m-d') ?? '—',
                    'module'         => $n->evaluation?->module?->intitule ?? '—',
                    'type'           => $n->evaluation?->type ?? '—',
                    'valeur'         => $n->valeur,
                    'bareme'         => $n->evaluation?->bareme ?? 20,
                ];
            })->toArray();

        return $this->render('dashboard', [
            'active'    => 'dashboard',
            'pageTitle' => 'Tableau de bord',
            'etudiant'  => $etudiant,
            'counters'  => $counters,
            'seances'   => $seances,
            'notes'     => $notes,
        ]);
    }

    /** Consult my grades. */
    public function notes(): View
    {
        $etudiant = $this->currentEtudiant();

        if (!$etudiant) {
            abort(403, 'Accès réservé aux étudiants.');
        }

        $notes = $etudiant->notes()
            ->with(['evaluation.module', 'evaluation'])
            ->orderByDesc('id')
            ->get();

        $reclamables = $this->reclamables($etudiant->id, $notes);

        return $this->render('notes', [
            'active'      => 'notes',
            'pageTitle'   => 'Mes notes',
            'notes'       => $notes,
            'reclamables' => $reclamables,
        ]);
    }

    /** Consult my semester results. */
    public function resultats(): View
    {
        $etudiant = $this->currentEtudiant();

        if (!$etudiant) {
            abort(403, 'Accès réservé aux étudiants.');
        }

        $resultats = $etudiant->resultats()
            ->with('semestre')
            ->orderBy('id')
            ->get();

        return $this->render('resultats', [
            'active'    => 'resultats',
            'pageTitle' => 'Mes résultats',
            'resultats' => $resultats,
        ]);
    }

    /** Follow my claims. */
    public function reclamations(): View
    {
        $etudiant = $this->currentEtudiant();

        if (!$etudiant) {
            abort(403, 'Accès réservé aux étudiants.');
        }

        $reclamations = ReclamationNote::with(['evaluation.module', 'etudiant'])
            ->where('etudiant_id', $etudiant->id)
            ->orderByDesc('id')
            ->get();

        return $this->render('reclamations', [
            'active'       => 'reclamations',
            'pageTitle'    => 'Mes réclamations',
            'reclamations' => $reclamations,
        ]);
    }

    /** The claim form, optionally pre-filled with ?evaluation=ID. */
    public function nouvelleReclamation(Request $request): View
    {
        $etudiant = $this->currentEtudiant();

        if (!$etudiant) {
            abort(403, 'Accès réservé aux étudiants.');
        }

        $data = [
            'idEvaluation' => $request->query('evaluation', ''),
            'motif'        => '',
        ];

        $options = $this->reclamables($etudiant->id, $etudiant->notes()->get());

        return $this->render('reclamation_form', [
            'active'    => 'reclamations',
            'pageTitle' => 'Nouvelle réclamation',
            'data'      => $data,
            'options'   => $options,
        ]);
    }

    /** File a claim (POST). */
    public function deposerReclamation(Request $request): RedirectResponse
    {
        $etudiant = $this->currentEtudiant();

        if (!$etudiant) {
            abort(403, 'Accès réservé aux étudiants.');
        }

        $idEtudiant = $etudiant->id;

        $options = $this->reclamables($idEtudiant, $etudiant->notes);
        $validIds = array_keys($options);

        $validator = Validator::make($request->all(), [
            'idEvaluation' => ['required', 'integer', 'in:' . implode(',', $validIds)],
            'motif'        => ['required', 'string', 'min:' . self::MOTIF_MIN, 'max:' . self::MOTIF_MAX],
        ], [
            'idEvaluation.required' => 'Choisissez une évaluation notée, sans réclamation déjà en cours.',
            'idEvaluation.in'       => 'Choisissez une évaluation notée, sans réclamation déjà en cours.',
            'motif.required'        => 'Expliquez votre réclamation (' . self::MOTIF_MIN . ' caractères minimum).',
            'motif.min'             => 'Expliquez votre réclamation (' . self::MOTIF_MIN . ' caractères minimum).',
            'motif.max'             => 'Motif trop long (' . self::MOTIF_MAX . ' caractères maximum).',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            ReclamationNote::create([
                'etudiant_id'   => $idEtudiant,
                'evaluation_id' => (int) $request->input('idEvaluation'),
                'motif'         => trim((string) $request->input('motif')),
                'statut'        => ReclamationNote::STATUT_EN_ATTENTE,
            ]);
            // Log the action in the audit trail
            HistoriqueAction::log(Auth::id(), "Dépôt d'une réclamation");
        } catch (\Throwable $e) {
            Log::error($e->getMessage());
            return back()->withErrors(['general' => 'Impossible d\'enregistrer la réclamation. Réessayez plus tard.'])->withInput();
        }

        return redirect()->route('etudiant.reclamations')
            ->with('success', 'Votre réclamation a été déposée.');
    }

    /**
     * Evaluations the student may contest: graded, and no claim pending.
     * One entry per evaluation, keyed by idEvaluation.
     */
    private function reclamables(int $idEtudiant, $notes): array
    {
        $pending = ReclamationNote::where('etudiant_id', $idEtudiant)
            ->where('statut', ReclamationNote::STATUT_EN_ATTENTE)
            ->pluck('evaluation_id')
            ->flip(); // [idEvaluation => true] for O(1) lookup

        $out = [];
        foreach ($notes as $n) {
            $e = (int) $n->evaluation_id;
            if ($n->valeur !== null && !isset($pending[$e])) {
                $out[$e] ??= $n;
            }
        }
        return $out;
    }

    /** Consult my timetable (emploi du temps). */
    public function seances(): View
    {
        $etudiant = $this->currentEtudiant();

        if (!$etudiant) {
            abort(403, 'Accès réservé aux étudiants.');
        }

        $seances = Seance::whereHas('module.inscriptions', function ($query) use ($etudiant) {
            $query->where('etudiant_id', $etudiant->id);
        })
        ->with(['module', 'enseignant', 'salle'])
        ->orderBy('date_debut')
        ->get();

        // Group by week for better display
        $seancesByWeek = [];
        foreach ($seances as $s) {
            $weekStart = $s->date_debut->startOfWeek()->format('Y-m-d');
            $seancesByWeek[$weekStart][] = [
                'dateDebut'        => $s->date_debut->format('Y-m-d H:i'),
                'dateFin'          => $s->date_fin->format('H:i'),
                'dateJour'         => $s->date_debut->format('d/m/Y'),
                'jour'             => $s->date_debut->locale('fr_FR')->isoFormat('dddd'),
                'module'           => $s->module->intitule,
                'moduleCode'       => $s->module->code,
                'type'             => $s->type_seance ?? '—',
                'salle'            => $s->salle->nom,
                'enseignantPrenom' => $s->enseignant->prenom,
                'enseignantNom'    => $s->enseignant->nom,
            ];
        }

        return $this->render('seances', [
            'active'       => 'seances',
            'pageTitle'    => 'Emploi du temps',
            'seancesByWeek' => $seancesByWeek,
        ]);
    }

    /** Consult my administrative requests. */
    public function demandes(): View
    {
        $etudiant = $this->currentEtudiant();

        if (!$etudiant) {
            abort(403, 'Accès réservé aux étudiants.');
        }

        $demandes = $etudiant->demandes()->get();

        return $this->render('demandes', [
            'active'   => 'demandes',
            'pageTitle' => 'Mes demandes administratives',
            'demandes' => $demandes,
        ]);
    }

    /** Consult announcements. */
    public function annonces(): View
    {
        $etudiant = $this->currentEtudiant();

        if (!$etudiant) {
            abort(403, 'Accès réservé aux étudiants.');
        }

        $annonces = Publication::active()->get();

        return $this->render('annonces', [
            'active'   => 'annonces',
            'pageTitle' => 'Annonces',
            'annonces' => $annonces,
        ]);
    }

    /** Consult notifications. */
    public function notifications(): View
    {
        $etudiant = $this->currentEtudiant();

        if (!$etudiant) {
            abort(403, 'Accès réservé aux étudiants.');
        }

        $user = Auth::user();
        $notifications = $user->notifications()->paginate(15);

        return $this->render('notifications', [
            'active'       => 'notifications',
            'pageTitle'    => 'Notifications',
            'notifications' => $notifications,
        ]);
    }

    /** Mark notification as read. */
    public function markNotificationRead(int $id): RedirectResponse
    {
        $user = Auth::user();
        Notification::markRead($id, $user->id);

        return back()->with('success', 'Notification marquée comme lue.');
    }

    /** Mark all notifications as read. */
    public function markAllNotificationsRead(): RedirectResponse
    {
        $user = Auth::user();
        $count = Notification::markAllRead($user->id);

        return back()->with('success', "$count notification(s) marquée(s) comme lue(s).");
    }

    /**
     * Render a page inside the student layout (sidebar + flash message).
     */
    protected function render(string $content, array $data = []): View
    {
        $etudiant = $this->currentEtudiant();

        return view('etudiant.layout', array_merge($data, [
            'content'  => $content,
            'sections' => self::SECTIONS,
            'etudiant' => $etudiant,
        ]));
    }
}