<?php

namespace App\Http\Controllers\Admin;

use App\Models\Role;
use App\Models\User;
use App\Services\Audit;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends BaseAdminController
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        return $this->render('utilisateurs.index', [
            'active'    => 'utilisateurs',
            'pageTitle' => 'Utilisateurs',
            'users'     => User::search($q)->with('roles')->orderBy('login')->paginate(20)->withQueryString(),
            'q'         => $q,
        ]);
    }

    public function create(): View
    {
        return $this->form(null);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'login'    => ['required', 'regex:/^[A-Za-z0-9._-]{3,50}$/', 'unique:users,login'],
            'email'    => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role'     => ['required', Rule::exists('roles', 'nom')],
        ], $this->messages([
            'login.regex'  => '3 à 50 caractères : lettres, chiffres, point, tiret, underscore.',
            'login.unique' => 'Ce login est déjà utilisé.',
            'email.unique' => 'Cet email est déjà utilisé.',
            'password.min' => 'Mot de passe requis (8 caractères minimum).',
            'role.required' => 'Choisissez un rôle.',
            'role.exists'   => 'Choisissez un rôle.',
        ]));

        try {
            User::createWithRole($d['login'], $d['email'], $d['password'], $d['role']);
        } catch (QueryException) {
            return $this->failed('Impossible de créer le compte (login ou email déjà utilisé ?).');
        }

        Audit::log("Création de l'utilisateur {$d['login']} (rôle {$d['role']})");

        return redirect()->route('admin.utilisateurs.index')->with('success', "Compte « {$d['login']} » créé.");
    }

    public function edit(User $utilisateur): View
    {
        return $this->form($utilisateur);
    }

    public function update(Request $request, User $utilisateur): RedirectResponse
    {
        // An admin can't lock themselves out: role and active flag stay as they are.
        $isSelf = $utilisateur->is(Auth::user());

        $d = $request->validate([
            'email'    => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($utilisateur->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'role'     => [$isSelf ? 'nullable' : 'required', Rule::exists('roles', 'nom')],
        ], $this->messages([
            'email.unique'  => 'Cet email est déjà utilisé.',
            'password.min'  => '8 caractères minimum (ou laissez vide).',
            'role.required' => 'Choisissez un rôle.',
            'role.exists'   => 'Choisissez un rôle.',
        ]));

        $role  = $isSelf ? $utilisateur->primaryRole() : $d['role'];
        $actif = $isSelf ? true : $request->boolean('actif');

        try {
            $utilisateur->updateWithRole($d['email'], $actif, $role, $d['password'] ?? null);
        } catch (QueryException) {
            return $this->failed('Impossible de modifier le compte (email déjà utilisé ?).');
        }

        Audit::log("Modification de l'utilisateur {$utilisateur->login} (rôle {$role}, " . ($actif ? 'actif' : 'désactivé') . ')');

        return redirect()->route('admin.utilisateurs.index')->with('success', "Compte « {$utilisateur->login} » mis à jour.");
    }

    private function form(?User $user): View
    {
        return $this->render('utilisateurs.form', [
            'active'    => 'utilisateurs',
            'pageTitle' => $user === null ? 'Nouvel utilisateur' : 'Modifier ' . $user->login,
            'user'      => $user,
            'roles'     => Role::orderBy('id')->get(),
            'isSelf'    => $user !== null && $user->is(Auth::user()),
        ]);
    }
}
