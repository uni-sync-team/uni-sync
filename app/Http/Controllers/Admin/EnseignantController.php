<?php

namespace App\Http\Controllers\Admin;

use App\Models\Departement;
use App\Models\Enseignant;
use App\Services\Audit;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EnseignantController extends BaseAdminController
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        return $this->render('enseignants.index', [
            'active'      => 'enseignants',
            'pageTitle'   => 'Enseignants',
            'enseignants' => Enseignant::search($q)->with(['departement', 'user'])
                ->orderBy('nom')->orderBy('prenom')->paginate(20)->withQueryString(),
            'q'           => $q,
        ]);
    }

    public function create(): View
    {
        return $this->form(null);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $request->validate(
            $this->rules() + [
                'login'    => ['required', 'regex:/^[A-Za-z0-9._-]{3,50}$/', 'unique:users,login'],
                'email'    => ['required', 'email', 'max:150', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8'],
            ],
            $this->errorMessages()
        );

        try {
            Enseignant::createWithUser($d);
        } catch (QueryException) {
            return $this->failed("Impossible d'ajouter l'enseignant (login ou email déjà utilisé ?).");
        } catch (\Throwable $e) {
            report($e);
            return $this->failed("Impossible d'ajouter l'enseignant : rôle « prof » introuvable.");
        }

        Audit::log("Création de l'enseignant {$d['nom']} {$d['prenom']}");

        return redirect()->route('admin.enseignants.index')->with('success', "Enseignant « {$d['nom']} {$d['prenom']} » ajouté.");
    }

    public function edit(Enseignant $enseignant): View
    {
        return $this->form($enseignant);
    }

    public function update(Request $request, Enseignant $enseignant): RedirectResponse
    {
        $d = $request->validate($this->rules(), $this->errorMessages());

        if (! $enseignant->updateWithActif($d, $request->boolean('actif'))) {
            return $this->failed("Impossible de modifier l'enseignant.");
        }

        Audit::log("Modification de l'enseignant {$enseignant->nom} {$enseignant->prenom}");

        return redirect()->route('admin.enseignants.index')->with('success', "Enseignant « {$enseignant->nom} {$enseignant->prenom} » mis à jour.");
    }

    private function rules(): array
    {
        return [
            'prenom'         => ['required', 'string', 'max:100', 'regex:' . self::NAME_REGEX],
            'nom'            => ['required', 'string', 'max:100', 'regex:' . self::NAME_REGEX],
            'departement_id' => ['required', 'integer', Rule::exists('departements', 'id')],
            'grade'          => ['nullable', Rule::in(Enseignant::GRADES)],
        ];
    }

    private function errorMessages(): array
    {
        return $this->messages([
            'login.regex'              => '3 à 50 caractères : lettres, chiffres, point, tiret, underscore.',
            'login.unique'             => 'Ce login est déjà utilisé.',
            'email.unique'             => 'Cet email est déjà utilisé.',
            'password.min'             => 'Mot de passe requis (8 caractères minimum).',
            'prenom.regex'             => 'Prénom requis (lettres, espaces, tiret, apostrophe ; 100 max).',
            'prenom.required'          => 'Prénom requis (lettres, espaces, tiret, apostrophe ; 100 max).',
            'nom.regex'                => 'Nom requis (lettres, espaces, tiret, apostrophe ; 100 max).',
            'nom.required'             => 'Nom requis (lettres, espaces, tiret, apostrophe ; 100 max).',
            'departement_id.required'  => 'Choisissez un département valide.',
            'departement_id.exists'    => 'Choisissez un département valide.',
            'grade.in'                 => 'Choisissez un grade valide.',
        ]);
    }

    private function form(?Enseignant $enseignant): View
    {
        return $this->render('enseignants.form', [
            'active'       => 'enseignants',
            'pageTitle'    => $enseignant === null ? 'Nouvel enseignant' : 'Modifier ' . $enseignant->nom . ' ' . $enseignant->prenom,
            'enseignant'   => $enseignant,
            'departements' => Departement::ordered()->get(),
        ]);
    }
}
