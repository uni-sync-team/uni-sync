<?php

namespace App\Http\Controllers\Admin;

use App\Models\Administrateur;
use App\Models\AnneeUniversitaire;
use App\Models\DemandeAdministrative;
use App\Models\Enseignant;
use App\Models\Etudiant;
use App\Models\HistoriqueAction;
use App\Models\Publication;
use App\Models\ReclamationNote;
use App\Models\User;
use Illuminate\View\View;

class AdminController extends BaseAdminController
{
    public function dashboard(): View
    {
        $counters = [
            'utilisateurs'  => User::count(),
            'etudiants'     => Etudiant::count(),
            'enseignants'   => Enseignant::count(),
            'demandes'      => DemandeAdministrative::where('statut', DemandeAdministrative::STATUT_EN_ATTENTE)->count(),
            'reclamations'  => ReclamationNote::where('statut', ReclamationNote::STATUT_EN_ATTENTE)->count(),
            'annonces'      => Publication::active()->count(),
        ];

        // Get recent actions (last 10)
        $actions = HistoriqueAction::with('user')
            ->orderByDesc('date_action')
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->map(function ($a) {
                return [
                    'dateAction' => $a->date_action->format('Y-m-d H:i'),
                    'login'      => $a->user->login ?? '—',
                    'action'     => $a->action,
                ];
            })->toArray();

        return $this->render('dashboard', [
            'active'    => 'dashboard',
            'pageTitle' => 'Tableau de bord',
            'counters'  => $counters,
            'actions'   => $actions,
        ]);
    }
}
