<?php

namespace App\Http\Controllers\Admin;

use App\Models\Evaluation;
use App\Models\Note;
use App\Models\ResultatSemestre;
use App\Models\Semestre;
use App\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** "Résultats": grade entry per examen + semester results (averages and decisions). */
class ResultatController extends BaseAdminController
{
    private const SESSIONS = ['NORMALE', 'RATTRAPAGE'];

    /** Semester results; the semester is picked with ?semestre=ID. */
    public function index(Request $request): View
    {
        $semestre = Semestre::find((int) $request->query('semestre', 0));

        return $this->render('resultats.index', [
            'active'     => 'resultats',
            'pageTitle'  => 'Résultats',
            'semestres'  => Semestre::withFormation()->get(),
            'semestreId' => $semestre?->id ?? 0,
            'resultats'  => $semestre ? ResultatSemestre::forSemestre($semestre->id) : collect(),
            'seuil'      => ResultatSemestre::SEUIL,
        ]);
    }

    /** Recomputes the results of one semester from the grades. */
    public function calculer(Request $request): RedirectResponse
    {
        $semestre = Semestre::find((int) $request->input('semestre_id', 0));

        if ($semestre === null) {
            return redirect()->route('admin.resultats.index')->with('error', 'Choisissez un semestre valide.');
        }

        try {
            $n = ResultatSemestre::calculer($semestre->id);
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('admin.resultats.index', ['semestre' => $semestre->id])
                ->with('error', 'Impossible de calculer les résultats.');
        }

        Audit::log("Calcul des résultats du semestre #{$semestre->id} ($n étudiant(s))");

        return redirect()->route('admin.resultats.index', ['semestre' => $semestre->id])->with(
            'success',
            $n > 0 ? "Résultats calculés pour $n étudiant(s)." : 'Aucune note saisie pour ce semestre : rien à calculer.'
        );
    }

    /** Grading sheet of one examen. */
    public function notes(Request $request, Evaluation $examen): View
    {
        return $this->sheet($examen, $this->session($request->query('session')), null, []);
    }

    public function saveNotes(Request $request, Evaluation $examen): Response|RedirectResponse
    {
        $examen->load('module.semestre.formation');

        $session = $this->session($request->input('session'));
        $bareme  = (float) $examen->bareme;
        $sheet   = $examen->feuilleNotes($session);
        $posted  = is_array($request->input('notes')) ? $request->input('notes') : [];

        $rowErrors = [];
        $values    = [];   // etudiant id => float|string|null  (null = no grade typed)
        foreach ($sheet as $row) {
            $raw = $posted[$row->id] ?? '';
            $raw = is_string($raw) ? str_replace(',', '.', trim($raw)) : '';

            if ($raw === '') {
                $values[$row->id] = null;
                continue;
            }
            if (! is_numeric($raw) || (float) $raw < 0 || (float) $raw > $bareme) {
                $rowErrors[$row->id] = 'Note entre 0 et ' . $this->fmt($bareme) . '.';
                $values[$row->id]    = $raw;   // keep what was typed
                continue;
            }
            $values[$row->id] = round((float) $raw, 2);
        }

        if ($rowErrors) {
            return response($this->sheet($examen, $session, $values, $rowErrors)->render(), 422);
        }

        // an empty field never erases an existing grade: only the grades that were typed are saved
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

        Audit::log("Saisie des notes de l'examen #{$examen->id} ({$examen->module->code}, $session) : $saved note(s)");

        return redirect()->route('admin.resultats.notes', ['examen' => $examen, 'session' => $session])
            ->with('success', "$saved note(s) enregistrée(s).");
    }

    private function session(mixed $v): string
    {
        return is_string($v) && in_array($v, self::SESSIONS, true) ? $v : 'NORMALE';
    }

    private function sheet(Evaluation $examen, string $session, ?array $override, array $rowErrors): View
    {
        $examen->loadMissing('module.semestre.formation');

        return $this->render('resultats.notes', [
            'active'    => 'resultats',
            'pageTitle' => 'Notes – ' . $examen->module->code . ' (' . $examen->type . ')',
            'examen'    => $examen,
            'rows'      => $examen->feuilleNotes($session),
            'override'  => $override,    // values re-displayed after a validation error
            'rowErrors' => $rowErrors,
            'session'   => $session,
            'sessions'  => self::SESSIONS,
            'stats'     => $examen->stats(),
        ]);
    }

    private function fmt(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, ',', ''), '0'), ',');
    }
}
