<?php

namespace App\Http\Controllers\Admin;

use App\Models\ReclamationNote;
use App\Services\Audit;
use App\Services\Notifier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReclamationController extends BaseAdminController
{
    public function index(Request $request): View
    {
        $filters = [
            'q'      => trim((string) $request->query('q', '')),
            'statut' => (string) $request->query('statut', ''),
        ];
        if (! in_array($filters['statut'], ReclamationNote::STATUTS, true)) {
            $filters['statut'] = '';
        }

        $rows = ReclamationNote::admin()
            ->when($filters['statut'] !== '', fn (Builder $q) => $q->where('statut', $filters['statut']))
            ->when($filters['q'] !== '', function (Builder $q) use ($filters) {
                $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
                $q->where(fn (Builder $w) => $w
                    ->whereHas('etudiant', fn (Builder $e) => $e
                        ->where('nom', 'like', $like)
                        ->orWhere('prenom', 'like', $like)
                        ->orWhere('cne', 'like', $like))
                    ->orWhereHas('evaluation.module', fn (Builder $m) => $m
                        ->where('code', 'like', $like)
                        ->orWhere('intitule', 'like', $like)));
            })
            ->paginate(15)
            ->withQueryString();

        return $this->render('reclamations.index', [
            'active'    => 'reclamations',
            'pageTitle' => 'Réclamations',
            'rows'      => $rows,
            'filters'   => $filters,
        ]);
    }

    public function accepter(ReclamationNote $reclamation): RedirectResponse
    {
        return $this->decide($reclamation, ReclamationNote::STATUT_ACCEPTEE, 'acceptée');
    }

    public function rejeter(ReclamationNote $reclamation): RedirectResponse
    {
        return $this->decide($reclamation, ReclamationNote::STATUT_REJETEE, 'rejetée');
    }

    private function decide(ReclamationNote $reclamation, string $statut, string $label): RedirectResponse
    {
        $reclamation->load(['etudiant', 'evaluation.module']);

        if (! ReclamationNote::decide($reclamation->id, $statut)) {
            return redirect()->route('admin.reclamations.index')->with('error', 'Cette réclamation a déjà été traitée.');
        }

        $e = $reclamation->etudiant;
        $module = $reclamation->evaluation->module->intitule;
        Audit::log("Réclamation n°{$reclamation->id} ({$module}, {$e->nom} {$e->prenom}) : $label");
        Notifier::reclamation($e->user_id, $module, $reclamation->evaluation->type, $statut);

        return redirect()->route('admin.reclamations.index')->with('success', "Réclamation $label. L’étudiant a été notifié.");
    }
}
