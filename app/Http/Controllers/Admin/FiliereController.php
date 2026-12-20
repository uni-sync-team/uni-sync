<?php

namespace App\Http\Controllers\Admin;

use App\Models\Departement;
use App\Models\Filiere;
use App\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FiliereController extends BaseAdminController
{
    public function index(): View
    {
        return $this->render('filieres.index', [
            'active'    => 'formations',
            'pageTitle' => 'Filières',
            // each row has ->departement as a plain string (name of the department)
            'filieres'  => Filiere::withDepartementNom()->get(),
        ]);
    }

    public function create(): View
    {
        return $this->form(null);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $this->validated($request);

        Filiere::create($d);
        Audit::log("Création de la filière {$d['nom']}");

        return redirect()->route('admin.filieres.index')->with('success', "Filière « {$d['nom']} » ajoutée.");
    }

    public function edit(Filiere $filiere): View
    {
        return $this->form($filiere);
    }

    public function update(Request $request, Filiere $filiere): RedirectResponse
    {
        $d = $this->validated($request);

        $ancienNom = $filiere->nom;
        $filiere->update($d);
        Audit::log("Modification de la filière {$ancienNom}");

        return redirect()->route('admin.filieres.index')->with('success', "Filière « {$d['nom']} » mise à jour.");
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'departement_id' => ['required', 'integer', Rule::exists('departements', 'id')],
            'nom'            => ['required', 'string', 'max:100'],
            'description'    => ['nullable', 'string', 'max:255'],
        ], $this->messages([
            'departement_id.required' => 'Choisissez un département valide.',
            'departement_id.exists'   => 'Choisissez un département valide.',
            'nom.required'            => 'Nom requis (100 caractères maximum).',
            'description.max'         => 'Description trop longue (255 caractères maximum).',
        ]));
    }

    private function form(?Filiere $filiere): View
    {
        return $this->render('filieres.form', [
            'active'       => 'formations',
            'pageTitle'    => $filiere === null ? 'Nouvelle filière' : 'Modifier ' . $filiere->nom,
            'filiere'      => $filiere,
            'departements' => Departement::ordered()->get(),
        ]);
    }
}
