<?php

namespace App\Http\Controllers\Admin;

use App\Models\Enseignant;
use App\Models\Module;
use App\Models\Salle;
use App\Models\Seance;
use App\Services\Audit;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SeanceController extends BaseAdminController
{
    /** Format of <input type="datetime-local">. */
    public const INPUT_FMT = 'Y-m-d\TH:i';

    public function index(Request $request): View
    {
        $filters = [
            'module_id'     => (int) $request->query('module_id'),
            'enseignant_id' => (int) $request->query('enseignant_id'),
            'salle_id'      => (int) $request->query('salle_id'),
            'du'            => $this->date($request->query('du')),
            'au'            => $this->date($request->query('au')),
        ];

        $seances = Seance::filtered($filters)->paginate(20)->withQueryString();

        return $this->render('seances.index', [
            'active'      => 'seances',
            'pageTitle'   => 'Séances',
            'seances'     => $seances,
            'filters'     => $filters,
            'modules'     => Module::withContext()->get(),
            'enseignants' => Enseignant::orderBy('nom')->orderBy('prenom')->get(),
            'salles'      => Salle::orderBy('nom')->get(),
        ]);
    }

    public function create(): View
    {
        return $this->form(null);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $this->validated($request, null);

        $seance = Seance::create($d);
        Audit::log("Création d'une séance (module #{$seance->module_id}, " . $seance->date_debut->format('Y-m-d H:i') . ')');

        return redirect()->route('admin.seances.index')->with('success', 'Séance ajoutée.');
    }

    public function edit(Seance $seance): View
    {
        return $this->form($seance);
    }

    public function update(Request $request, Seance $seance): RedirectResponse
    {
        $seance->update($this->validated($request, $seance->id));
        Audit::log("Modification de la séance #{$seance->id}");

        return redirect()->route('admin.seances.index')->with('success', 'Séance mise à jour.');
    }

    public function destroy(Seance $seance): RedirectResponse
    {
        $seance->load('module');
        $seance->delete();
        Audit::log("Suppression de la séance #{$seance->id} ({$seance->module->code})");

        return redirect()->route('admin.seances.index')->with('success', 'Séance supprimée.');
    }

    /** Validates the form, checks room/teacher availability, returns attributes ready for the model. */
    private function validated(Request $request, ?int $excludeId): array
    {
        $d = $request->validate([
            'module_id'     => ['required', 'integer', Rule::exists('modules', 'id')],
            'enseignant_id' => ['required', 'integer', Rule::exists('enseignants', 'id')],
            'salle_id'      => ['required', 'integer', Rule::exists('salles', 'id')],
            'date_debut'    => ['required', 'date_format:' . self::INPUT_FMT],
            'date_fin'      => ['required', 'date_format:' . self::INPUT_FMT, 'after:date_debut',
                function ($attribute, $value, $fail) use ($request) {
                    if (substr((string) $value, 0, 10) !== substr((string) $request->input('date_debut'), 0, 10)) {
                        $fail('Une séance doit commencer et finir le même jour.');
                    }
                }],
            'type_seance'   => ['nullable', Rule::in(Seance::TYPES)],
        ], $this->messages([
            'module_id.required'     => 'Choisissez un module valide.',
            'module_id.exists'       => 'Choisissez un module valide.',
            'enseignant_id.required' => 'Choisissez un enseignant valide.',
            'enseignant_id.exists'   => 'Choisissez un enseignant valide.',
            'salle_id.required'      => 'Choisissez une salle valide.',
            'salle_id.exists'        => 'Choisissez une salle valide.',
            'date_debut.required'    => 'Date et heure de début invalides.',
            'date_debut.date_format' => 'Date et heure de début invalides.',
            'date_fin.required'      => 'Date et heure de fin invalides.',
            'date_fin.date_format'   => 'Date et heure de fin invalides.',
            'date_fin.after'         => 'La fin doit être postérieure au début.',
            'type_seance.in'         => 'Choisissez un type valide.',
        ]));

        $debut = Carbon::createFromFormat(self::INPUT_FMT, $d['date_debut']);
        $fin   = Carbon::createFromFormat(self::INPUT_FMT, $d['date_fin']);

        $conflict = Seance::conflict(
            (int) $d['salle_id'], (int) $d['enseignant_id'],
            $debut->format('Y-m-d H:i:s'), $fin->format('Y-m-d H:i:s'),
            $excludeId
        );
        if ($conflict === 'salle') {
            throw ValidationException::withMessages(['salle_id' => 'Cette salle est déjà occupée sur ce créneau.']);
        }
        if ($conflict === 'enseignant') {
            throw ValidationException::withMessages(['enseignant_id' => 'Cet enseignant a déjà une séance sur ce créneau.']);
        }

        return array_merge($d, ['date_debut' => $debut, 'date_fin' => $fin]);
    }

    private function form(?Seance $seance): View
    {
        return $this->render('seances.form', [
            'active'      => 'seances',
            'pageTitle'   => $seance === null ? 'Nouvelle séance' : 'Modifier la séance',
            'seance'      => $seance,
            'modules'     => Module::withContext()->get(),
            'enseignants' => Enseignant::orderBy('nom')->orderBy('prenom')->get(),
            'salles'      => Salle::orderBy('nom')->get(),
            'types'       => Seance::TYPES,
        ]);
    }

    /** Keeps a Y-m-d date, drops anything else. */
    private function date(mixed $v): string
    {
        if (! is_string($v)) {
            return '';
        }
        $d = \DateTime::createFromFormat('!Y-m-d', $v);   // false (not an exception) on bad input

        return ($d && $d->format('Y-m-d') === $v) ? $v : '';
    }
}
