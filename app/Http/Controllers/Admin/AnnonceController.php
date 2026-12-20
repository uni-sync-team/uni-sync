<?php

namespace App\Http\Controllers\Admin;

use App\Models\Publication;
use App\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** "Annonces" = the Publication model. */
class AnnonceController extends BaseAdminController
{
    private const MAX_CONTENT = 5000;

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        return $this->render('annonces.index', [
            'active'    => 'annonces',
            'pageTitle' => 'Annonces',
            'rows'      => Publication::search($q)->with('administrateur')
                ->orderByDesc('date_publication')->orderByDesc('id')->paginate(15)->withQueryString(),
            'q'         => $q,
        ]);
    }

    public function create(): View
    {
        return $this->form(null);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $this->validated($request);

        // publications.administrateur_id is required: the account must have an administrateur profile
        $admin = Auth::user()->administrateur;
        if ($admin === null) {
            return $this->failed('Ce compte n’a pas de profil administrateur : impossible de publier une annonce.');
        }

        $admin->publications()->create($d);
        Audit::log("Création de l'annonce « {$d['titre']} »");

        return redirect()->route('admin.annonces.index')->with('success', "Annonce « {$d['titre']} » enregistrée.");
    }

    public function edit(Publication $annonce): View
    {
        return $this->form($annonce);
    }

    public function update(Request $request, Publication $annonce): RedirectResponse
    {
        $d = $this->validated($request);

        $annonce->update($d);
        Audit::log("Modification de l'annonce « {$d['titre']} »");

        return redirect()->route('admin.annonces.index')->with('success', "Annonce « {$d['titre']} » mise à jour.");
    }

    public function destroy(Publication $annonce): RedirectResponse
    {
        $annonce->delete();
        Audit::log("Suppression de l'annonce « {$annonce->titre} »");

        return redirect()->route('admin.annonces.index')->with('success', 'Annonce supprimée.');
    }

    private function validated(Request $request): array
    {
        $d = $request->validate([
            'titre'            => ['required', 'string', 'max:150'],
            'contenu'          => ['required', 'string', 'max:' . self::MAX_CONTENT],
            'date_publication' => ['required', 'date_format:Y-m-d'],
            'date_expiration'  => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_publication'],
        ], $this->messages([
            'titre.required'                  => 'Titre requis (150 caractères maximum).',
            'contenu.required'                => 'Contenu requis (' . self::MAX_CONTENT . ' caractères maximum).',
            'date_publication.required'       => 'Date de publication invalide.',
            'date_publication.date_format'    => 'Date de publication invalide.',
            'date_expiration.date_format'     => 'Date d’expiration invalide.',
            'date_expiration.after_or_equal'  => 'L’expiration doit être le jour de la publication ou après.',
        ]));

        $d['actif'] = $request->boolean('actif');

        return $d;
    }

    private function form(?Publication $annonce): View
    {
        return $this->render('annonces.form', [
            'active'     => 'annonces',
            'pageTitle'  => $annonce === null ? 'Nouvelle annonce' : 'Modifier l’annonce',
            'annonce'    => $annonce,
            'maxContent' => self::MAX_CONTENT,
        ]);
    }
}
