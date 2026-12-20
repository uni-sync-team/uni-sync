<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Shared by every admin screen: the sidebar and the page shell.
 */
abstract class BaseAdminController extends Controller
{
    /** First/last names: letters, spaces, hyphen, apostrophe. */
    protected const NAME_REGEX = "/^\p{L}[\p{L} '\-]*$/u";

    /** Sidebar sections: [key, label, route name]. */
    protected const SECTIONS = [
        ['dashboard',     'Tableau de bord',          'admin.dashboard'],
        ['utilisateurs',  'Utilisateurs',             'admin.utilisateurs.index'],
        ['etudiants',     'Étudiants',                'admin.etudiants.index'],
        ['enseignants',   'Enseignants',              'admin.enseignants.index'],
        ['departements',  'Départements',             'admin.departements.index'],
        ['formations',    'Formations et filières',   'admin.formations.index'],
        ['salles',        'Salles',                   'admin.salles.index'],
        ['annee',         'Année universitaire',      'admin.annees.index'],
        ['seances',       'Séances',                  'admin.seances.index'],
        ['examens',       'Examens',                  'admin.examens.index'],
        ['resultats',     'Résultats',                'admin.resultats.index'],
        ['demandes',      'Demandes administratives', 'admin.demandes.index'],
        ['reclamations',  'Réclamations',             'admin.reclamations.index'],
        ['annonces',      'Annonces',                 'admin.annonces.index'],
        ['notifications', 'Notifications',            'admin.notifications.index'],
        ['historique',    'Historique des actions',   'admin.historique.index'],
    ];

    /**
     * Render a page inside the admin layout (sidebar + flash messages).
     * $content is a view under resources/views/admin, e.g. 'etudiants.index'.
     */
    protected function render(string $content, array $data = []): View
    {
        return view('admin.layout', array_merge($data, [
            'content'  => $content,
            'sections' => self::SECTIONS,
        ]));
    }

    /** Back to the form with the typed values and one general error message. */
    protected function failed(string $message)
    {
        return back()->withInput()->withErrors(['general' => $message]);
    }

    /** French validation messages; $extra holds the field-specific ones ('login.regex' => ...). */
    protected function messages(array $extra = []): array
    {
        return $extra + [
            'required'        => 'Ce champ est obligatoire.',
            'required_if'     => 'Ce champ est obligatoire.',
            'email'           => 'Adresse email invalide.',
            'unique'          => 'Cette valeur est déjà utilisée.',
            'exists'          => 'Valeur invalide.',
            'in'              => 'Valeur invalide.',
            'integer'         => 'Nombre entier invalide.',
            'numeric'         => 'Nombre invalide.',
            'date'            => 'Date invalide.',
            'date_format'     => 'Date invalide.',
            'regex'           => 'Format invalide.',
            'max.string'      => ':max caractères maximum.',
            'min.string'      => ':min caractères minimum.',
            'max.numeric'     => 'Valeur maximale : :max.',
            'min.numeric'     => 'Valeur minimale : :min.',
            'gt.numeric'      => 'Doit être supérieur à :value.',
            'after'           => 'La date doit être postérieure.',
            'after_or_equal'  => 'La date doit être identique ou postérieure.',
            'before_or_equal' => 'Date non plausible.',
        ];
    }
}
