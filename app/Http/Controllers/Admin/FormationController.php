<?php

namespace App\Http\Controllers\Admin;

use App\Models\Filiere;
use App\Models\Formation;
use App\Models\Semestre;
use App\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FormationController extends BaseAdminController
{
    /** Allowed levels (VARCHAR(50)). Adjust to your faculty. */
    public const NIVEAUX = ['Licence', 'Master', 'Doctorat', 'Cycle ingénieur'];

    public function index(Request $request): View
    {
        $filiereId = (int) $request->query('filiere', 0);

        return $this->render('formations.index', [
            'active'     => 'formations',
            'pageTitle'  => 'Formations',
            // each row has ->filiere as a plain string (name of the filière)
            'formations' => Formation::withFiliereNom()
                ->when($filiereId > 0, fn ($q) => $q->where('formations.filiere_id', $filiereId))
                ->get(),
            'filieres'   => Filiere::orderBy('nom')->get(),
            'filiereId'  => $filiereId,
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form(null);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $this->validated($request);

        Formation::create($d);
        Audit::log("Création de la formation {$d['intitule']}");

        return redirect()->route('admin.formations.index')->with('success', "Formation « {$d['intitule']} » ajoutée.");
    }

    public function edit(Formation $formation): View
    {
        return $this->form($formation);
    }

    public function update(Request $request, Formation $formation): RedirectResponse
    {
        $d = $this->validated($request);

        $ancienIntitule = $formation->intitule;
        $formation->update($d);
        Audit::log("Modification de la formation {$ancienIntitule}");

        return redirect()->route('admin.formations.index')->with('success', "Formation « {$d['intitule']} » mise à jour.");
    }

    /** Adds a semester to a formation (from the edit page). */
    public function storeSemestre(Request $request, Formation $formation): RedirectResponse
    {
        $d = $request->validate([
            'numero'  => ['required', 'integer', 'min:1', 'max:20',
                Rule::unique('semestres', 'numero')->where('formation_id', $formation->id)],
            'libelle' => ['nullable', 'string', 'max:50'],
        ], $this->messages([
            'numero.required' => 'Numéro de semestre invalide (entier entre 1 et 20).',
            'numero.integer'  => 'Numéro de semestre invalide (entier entre 1 et 20).',
            'numero.min'      => 'Numéro de semestre invalide (entier entre 1 et 20).',
            'numero.max'      => 'Numéro de semestre invalide (entier entre 1 et 20).',
            'numero.unique'   => 'Ce numéro de semestre existe déjà pour cette formation.',
            'libelle.max'     => 'Libellé trop long (50 caractères maximum).',
        ]));

        $libelle = $d['libelle'] ?? 'Semestre ' . $d['numero'];

        $formation->semestres()->create(['numero' => $d['numero'], 'libelle' => $libelle]);
        Audit::log("Ajout du semestre {$d['numero']} à la formation {$formation->intitule}");

        return redirect()->route('admin.formations.edit', $formation)->with('success', "Semestre « $libelle » ajouté.");
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'filiere_id' => ['required', 'integer', Rule::exists('filieres', 'id')],
            'intitule'   => ['required', 'string', 'max:150'],
            'niveau'     => ['nullable', Rule::in(self::NIVEAUX)],
            'duree'      => ['nullable', 'integer', 'min:1', 'max:10'],
        ], $this->messages([
            'filiere_id.required' => 'Choisissez une filière valide.',
            'filiere_id.exists'   => 'Choisissez une filière valide.',
            'intitule.required'   => 'Intitulé requis (150 caractères maximum).',
            'niveau.in'           => 'Choisissez un niveau valide.',
            'duree.integer'       => 'Durée invalide (entier entre 1 et 10 ans).',
            'duree.min'           => 'Durée invalide (entier entre 1 et 10 ans).',
            'duree.max'           => 'Durée invalide (entier entre 1 et 10 ans).',
        ]));
    }

    private function form(?Formation $formation): View
    {
        return $this->render('formations.form', [
            'active'    => 'formations',
            'pageTitle' => $formation === null ? 'Nouvelle formation' : 'Modifier ' . $formation->intitule,
            'formation' => $formation,
            'filieres'  => Filiere::orderBy('nom')->get(),
            'niveaux'   => self::NIVEAUX,
            'semestres' => $formation?->semestres ?? collect(),
        ]);
    }
}
