<?php

namespace App\Http\Controllers\Admin;

use App\Models\Evaluation;
use App\Models\Module;
use App\Services\Audit;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** "Examens" = the Evaluation model (contrôle continu, TP, examen final, rattrapage). */
class ExamenController extends BaseAdminController
{
    public function index(Request $request): View
    {
        $moduleId = (int) $request->query('module', 0);
        $type     = (string) $request->query('type', '');
        if (! in_array($type, Evaluation::TYPES, true)) {
            $type = '';
        }

        return $this->render('examens.index', [
            'active'    => 'examens',
            'pageTitle' => 'Examens',
            'examens'   => Evaluation::detailed($moduleId, $type)->get(),
            'modules'   => Module::withContext()->get(),
            'types'     => Evaluation::TYPES,
            'moduleId'  => $moduleId,
            'type'      => $type,
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form(null, (int) $request->query('module', 0));
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $this->validated($request);

        Evaluation::create($d);
        Audit::log("Création d'un examen « {$d['type']} » (module #{$d['module_id']})");

        return redirect()->route('admin.examens.index')->with('success', "Examen « {$d['type']} » ajouté.");
    }

    public function edit(Evaluation $examen): View
    {
        return $this->form($examen);
    }

    public function update(Request $request, Evaluation $examen): RedirectResponse
    {
        $d = $this->validated($request);

        // changing the scale once grades exist would silently change their meaning
        if ($examen->notes()->exists() && (float) $d['bareme'] !== (float) $examen->bareme) {
            throw ValidationException::withMessages(['bareme' => 'Le barème ne peut plus changer : des notes sont déjà saisies.']);
        }

        $examen->update($d);
        $examen->load('module');
        Audit::log("Modification de l'examen #{$examen->id} ({$examen->module->code})");

        return redirect()->route('admin.examens.index')->with('success', 'Examen mis à jour.');
    }

    public function destroy(Evaluation $examen): RedirectResponse
    {
        if ($examen->notes()->exists()) {
            return redirect()->route('admin.examens.index')
                ->with('error', 'Impossible de supprimer : des notes sont déjà saisies pour cet examen.');
        }

        $examen->load('module');

        try {
            $examen->delete();
        } catch (QueryException) {
            return redirect()->route('admin.examens.index')
                ->with('error', "Impossible de supprimer l'examen (il est référencé ailleurs, ex. réclamations).");
        }

        Audit::log("Suppression de l'examen #{$examen->id} ({$examen->module->code})");

        return redirect()->route('admin.examens.index')->with('success', 'Examen supprimé.');
    }

    private function validated(Request $request): array
    {
        // accept "12,5" as well as "12.5"
        foreach (['bareme', 'coefficient'] as $field) {
            if (is_string($request->input($field))) {
                $request->merge([$field => str_replace(',', '.', $request->input($field))]);
            }
        }

        return $request->validate([
            'module_id'       => ['required', 'integer', Rule::exists('modules', 'id')],
            'type'            => ['required', Rule::in(Evaluation::TYPES)],
            'date_evaluation' => ['nullable', 'date_format:Y-m-d'],
            'bareme'          => ['required', 'numeric', 'gt:0', 'max:999.99'],
            'coefficient'     => ['required', 'numeric', 'gt:0', 'max:99.99'],
        ], $this->messages([
            'module_id.required'       => 'Choisissez un module valide.',
            'module_id.exists'         => 'Choisissez un module valide.',
            'type.required'            => "Choisissez un type d'examen valide.",
            'type.in'                  => "Choisissez un type d'examen valide.",
            'bareme.required'          => 'Barème invalide (nombre positif, 999,99 maximum).',
            'bareme.numeric'           => 'Barème invalide (nombre positif, 999,99 maximum).',
            'bareme.gt'                => 'Barème invalide (nombre positif, 999,99 maximum).',
            'bareme.max'               => 'Barème invalide (nombre positif, 999,99 maximum).',
            'coefficient.required'     => 'Coefficient invalide (nombre positif, 99,99 maximum).',
            'coefficient.numeric'      => 'Coefficient invalide (nombre positif, 99,99 maximum).',
            'coefficient.gt'           => 'Coefficient invalide (nombre positif, 99,99 maximum).',
            'coefficient.max'          => 'Coefficient invalide (nombre positif, 99,99 maximum).',
        ]));
    }

    private function form(?Evaluation $examen, int $moduleId = 0): View
    {
        return $this->render('examens.form', [
            'active'    => 'examens',
            'pageTitle' => $examen === null ? 'Nouvel examen' : "Modifier l'examen",
            'examen'    => $examen,
            'moduleId'  => $moduleId,
            'modules'   => Module::withContext()->get(),
            'types'     => Evaluation::TYPES,
        ]);
    }
}
