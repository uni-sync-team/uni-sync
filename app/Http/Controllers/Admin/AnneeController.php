<?php

namespace App\Http\Controllers\Admin;

use App\Models\AnneeUniversitaire;
use App\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnneeController extends BaseAdminController
{
    public function index(): View
    {
        return $this->render('annees.index', [
            'active'    => 'annee',
            'pageTitle' => 'Années universitaires',
            'annees'    => AnneeUniversitaire::recentFirst()->get(),
        ]);
    }

    public function create(): View
    {
        return $this->form(null);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $this->validated($request);

        AnneeUniversitaire::create($d);
        Audit::log("Création de l'année universitaire {$d['libelle']}");

        return redirect()->route('admin.annees.index')->with('success', "Année « {$d['libelle']} » ajoutée.");
    }

    public function edit(AnneeUniversitaire $annee): View
    {
        return $this->form($annee);
    }

    public function update(Request $request, AnneeUniversitaire $annee): RedirectResponse
    {
        $d = $this->validated($request);

        $ancienLibelle = $annee->libelle;
        $annee->update($d);
        Audit::log("Modification de l'année universitaire {$ancienLibelle}");

        return redirect()->route('admin.annees.index')->with('success', "Année « {$d['libelle']} » mise à jour.");
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'libelle'    => ['required', 'string', 'max:50'],
            'date_debut' => ['required', 'date_format:Y-m-d'],
            'date_fin'   => ['required', 'date_format:Y-m-d', 'after:date_debut'],
        ], $this->messages([
            'libelle.required'   => 'Libellé requis (50 caractères maximum), par exemple 2025-2026.',
            'date_debut.required' => 'Date de début invalide.',
            'date_debut.date_format' => 'Date de début invalide.',
            'date_fin.required'   => 'Date de fin invalide.',
            'date_fin.date_format' => 'Date de fin invalide.',
            'date_fin.after'      => 'La date de fin doit être après la date de début.',
        ]));
    }

    private function form(?AnneeUniversitaire $annee): View
    {
        return $this->render('annees.form', [
            'active'    => 'annee',
            'pageTitle' => $annee === null ? 'Nouvelle année universitaire' : 'Modifier ' . $annee->libelle,
            'annee'     => $annee,
        ]);
    }
}
