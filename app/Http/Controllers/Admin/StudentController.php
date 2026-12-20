<?php

namespace App\Http\Controllers\Admin;

use App\Models\Etudiant;
use App\Services\Audit;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Admin screen for student accounts + profiles (the student's own space is Etudiant\EtudiantController). */
class StudentController extends BaseAdminController
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        return $this->render('etudiants.index', [
            'active'    => 'etudiants',
            'pageTitle' => 'Étudiants',
            'etudiants' => Etudiant::search($q)->with('user')->orderBy('cne')->paginate(20)->withQueryString(),
            'q'         => $q,
        ]);
    }

    public function create(): View
    {
        return $this->form(null);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalize($request);

        $d = $request->validate(
            $this->rules(null) + [
                'login'    => ['required', 'regex:/^[A-Za-z0-9._-]{3,50}$/', 'unique:users,login'],
                'email'    => ['required', 'email', 'max:150', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8'],
            ],
            $this->errorMessages()
        );

        try {
            Etudiant::createWithUser($d);
        } catch (QueryException) {
            return $this->failed("Impossible d'ajouter l'étudiant (CNE ou compte déjà utilisé ?).");
        } catch (\Throwable $e) {
            report($e);
            return $this->failed("Impossible d'ajouter l'étudiant : rôle « etudiant » introuvable.");
        }

        Audit::log("Création de l'étudiant {$d['nom']} {$d['prenom']}");

        return redirect()->route('admin.etudiants.index')->with('success', "Étudiant « {$d['nom']} {$d['prenom']} » ajouté.");
    }

    public function edit(Etudiant $etudiant): View
    {
        return $this->form($etudiant);
    }

    public function update(Request $request, Etudiant $etudiant): RedirectResponse
    {
        $this->normalize($request);

        $d = $request->validate($this->rules($etudiant), $this->errorMessages());

        if (! $etudiant->updateWithActif($d, $request->boolean('actif'))) {
            return $this->failed("Impossible de modifier l'étudiant (CNE déjà utilisé ?).");
        }

        Audit::log("Modification de l'étudiant {$etudiant->nom} {$etudiant->prenom}");

        return redirect()->route('admin.etudiants.index')->with('success', "Étudiant « {$etudiant->nom} {$etudiant->prenom} » mis à jour.");
    }

    /** CNE in capitals; phone without spaces, dots or dashes. */
    private function normalize(Request $request): void
    {
        $request->merge([
            'cne'       => strtoupper(trim((string) $request->input('cne'))),
            'telephone' => preg_replace('/[\s.\-]/', '', (string) $request->input('telephone')) ?: null,
        ]);
    }

    private function rules(?Etudiant $etudiant): array
    {
        return [
            'prenom'         => ['required', 'string', 'max:100', 'regex:' . self::NAME_REGEX],
            'nom'            => ['required', 'string', 'max:100', 'regex:' . self::NAME_REGEX],
            'cne'            => ['required', 'regex:/^[A-Z0-9]{5,20}$/', Rule::unique('etudiants', 'cne')->ignore($etudiant?->id)],
            'date_naissance' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today', 'after:-100 years'],
            'telephone'      => ['nullable', 'regex:/^(?:\+212|0)[5-7]\d{8}$/'],
        ];
    }

    private function errorMessages(): array
    {
        return $this->messages([
            'login.regex'                => '3 à 50 caractères : lettres, chiffres, point, tiret, underscore.',
            'login.unique'               => 'Ce login est déjà utilisé.',
            'email.unique'               => 'Cet email est déjà utilisé.',
            'password.min'               => 'Mot de passe requis (8 caractères minimum).',
            'prenom.regex'               => 'Prénom requis (lettres, espaces, tiret, apostrophe ; 100 max).',
            'prenom.required'            => 'Prénom requis (lettres, espaces, tiret, apostrophe ; 100 max).',
            'nom.regex'                  => 'Nom requis (lettres, espaces, tiret, apostrophe ; 100 max).',
            'nom.required'               => 'Nom requis (lettres, espaces, tiret, apostrophe ; 100 max).',
            'cne.regex'                  => 'CNE invalide (5 à 20 lettres ou chiffres).',
            'cne.unique'                 => 'Ce CNE est déjà utilisé.',
            'date_naissance.before_or_equal' => 'Date de naissance non plausible.',
            'date_naissance.after'       => 'Date de naissance non plausible.',
            'telephone.regex'            => 'Numéro invalide (ex : 0612345678 ou +212612345678).',
        ]);
    }

    private function form(?Etudiant $etudiant): View
    {
        return $this->render('etudiants.form', [
            'active'    => 'etudiants',
            'pageTitle' => $etudiant === null ? 'Nouvel étudiant' : 'Modifier ' . $etudiant->nom . ' ' . $etudiant->prenom,
            'etudiant'  => $etudiant,
        ]);
    }
}
