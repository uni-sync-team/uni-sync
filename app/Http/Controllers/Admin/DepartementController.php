<?php

namespace App\Http\Controllers\Admin;

use App\Models\Departement;
use App\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepartementController extends BaseAdminController
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        return $this->render('departements.index', [
            'active'       => 'departements',
            'pageTitle'    => 'Départements',
            'departements' => Departement::search($q)->ordered()->get(),
            'q'            => $q,
        ]);
    }

    public function create(): View
    {
        return $this->form(null);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $this->validated($request);

        Departement::create($d);
        Audit::log("Création du département {$d['nom']}");

        return redirect()->route('admin.departements.index')->with('success', "Département « {$d['nom']} » ajouté.");
    }

    public function edit(Departement $departement): View
    {
        return $this->form($departement);
    }

    public function update(Request $request, Departement $departement): RedirectResponse
    {
        $d = $this->validated($request);

        $ancienNom = $departement->nom;
        $departement->update($d);
        Audit::log("Modification du département {$ancienNom}");

        return redirect()->route('admin.departements.index')->with('success', "Département « {$d['nom']} » mis à jour.");
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'nom'         => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
        ], $this->messages(['nom.required' => 'Nom requis (100 caractères maximum).']));
    }

    private function form(?Departement $departement): View
    {
        return $this->render('departements.form', [
            'active'      => 'departements',
            'pageTitle'   => $departement === null ? 'Nouveau département' : 'Modifier ' . $departement->nom,
            'departement' => $departement,
        ]);
    }
}
