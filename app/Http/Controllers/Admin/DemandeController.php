<?php

namespace App\Http\Controllers\Admin;

use App\Models\DemandeAdministrative as Demande;
use App\Services\Audit;
use App\Services\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DemandeController extends BaseAdminController
{
    private const STATUTS = [Demande::STATUT_EN_ATTENTE, Demande::STATUT_TRAITEE, Demande::STATUT_REFUSEE];

    public function index(Request $request): View
    {
        $filters = [
            'q'      => trim((string) $request->query('q', '')),
            'statut' => (string) $request->query('statut', ''),
        ];
        if (! in_array($filters['statut'], self::STATUTS, true)) {
            $filters['statut'] = '';
        }

        return $this->render('demandes.index', [
            'active'    => 'demandes',
            'pageTitle' => 'Demandes administratives',
            'rows'      => Demande::search($filters)->paginate(15)->withQueryString(),
            'filters'   => $filters,
        ]);
    }

    public function traiter(Demande $demande): RedirectResponse
    {
        return $this->decide($demande, Demande::STATUT_TRAITEE, 'traitée');
    }

    public function refuser(Demande $demande): RedirectResponse
    {
        return $this->decide($demande, Demande::STATUT_REFUSEE, 'refusée');
    }

    private function decide(Demande $demande, string $statut, string $label): RedirectResponse
    {
        $demande->load('etudiant');

        // The handling admin is recorded; an account without an administrateur profile still works (stays empty).
        $adminId = Auth::user()->administrateur?->id;

        if (! Demande::decide($demande->id, $adminId, $statut)) {
            return redirect()->route('admin.demandes.index')->with('error', 'Cette demande a déjà été traitée.');
        }

        $e = $demande->etudiant;
        Audit::log("Demande n°{$demande->id} ({$demande->type_demande}) de {$e->nom} {$e->prenom} : $label");
        Notifier::demande($e->user_id, $demande->type_demande, $statut);

        return redirect()->route('admin.demandes.index')->with('success', "Demande $label. L’étudiant a été notifié.");
    }
}
