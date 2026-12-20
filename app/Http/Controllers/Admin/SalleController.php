<?php

namespace App\Http\Controllers\Admin;

use App\Models\Salle;
use App\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SalleController extends BaseAdminController
{
    public function index(): View
    {
        return $this->render('salles.index', [
            'active'    => 'salles',
            'pageTitle' => 'Salles',
            'salles'    => Salle::orderBy('nom')->get(),
        ]);
    }

    public function create(): View
    {
        return $this->form(null);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $this->validated($request);

        Salle::create($d);
        Audit::log("Création de la salle {$d['nom']}");

        return redirect()->route('admin.salles.index')->with('success', "Salle « {$d['nom']} » ajoutée.");
    }

    public function edit(Salle $salle): View
    {
        return $this->form($salle);
    }

    public function update(Request $request, Salle $salle): RedirectResponse
    {
        $d = $this->validated($request);

        $ancienNom = $salle->nom;
        $salle->update($d);
        Audit::log("Modification de la salle {$ancienNom}");

        return redirect()->route('admin.salles.index')->with('success', "Salle « {$d['nom']} » mise à jour.");
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'nom'        => ['required', 'string', 'max:50'],
            'capacite'   => ['required', 'integer', 'min:1', 'max:2000'],
            'type_salle' => ['nullable', Rule::in(Salle::TYPES)],
        ], $this->messages([
            'nom.required'      => 'Nom requis (50 caractères maximum).',
            'capacite.required' => 'Capacité invalide (nombre entier entre 1 et 2000).',
            'capacite.integer'  => 'Capacité invalide (nombre entier entre 1 et 2000).',
            'capacite.min'      => 'Capacité invalide (nombre entier entre 1 et 2000).',
            'capacite.max'      => 'Capacité invalide (nombre entier entre 1 et 2000).',
            'type_salle.in'     => 'Choisissez un type valide.',
        ]));
    }

    private function form(?Salle $salle): View
    {
        return $this->render('salles.form', [
            'active'    => 'salles',
            'pageTitle' => $salle === null ? 'Nouvelle salle' : 'Modifier ' . $salle->nom,
            'salle'     => $salle,
        ]);
    }
}
