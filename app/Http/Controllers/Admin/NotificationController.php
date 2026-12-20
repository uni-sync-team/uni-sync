<?php

namespace App\Http\Controllers\Admin;

use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NotificationController extends BaseAdminController
{
    private const MAX_LENGTH = 1000;

    public function index(Request $request): View
    {
        $filters = [
            'q'      => trim((string) $request->query('q', '')),
            'statut' => (string) $request->query('statut', ''),
        ];
        if (! in_array($filters['statut'], ['lu', 'non_lu'], true)) {
            $filters['statut'] = '';
        }

        return $this->render('notifications.index', [
            'active'    => 'notifications',
            'pageTitle' => 'Notifications',
            'rows'      => Notification::filtered($filters)->paginate(25)->withQueryString(),
            'filters'   => $filters,
        ]);
    }

    public function create(): View
    {
        return $this->render('notifications.form', [
            'active'    => 'notifications',
            'pageTitle' => 'Nouvelle notification',
            'roles'     => Role::orderBy('id')->get(),
            'maxLength' => self::MAX_LENGTH,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'cible'   => ['required', Rule::in(['utilisateur', 'role', 'tous'])],
            'login'   => ['nullable', 'string'],
            'role'    => ['nullable', Rule::exists('roles', 'nom')],
            'message' => ['required', 'string', 'max:' . self::MAX_LENGTH],
        ], $this->messages([
            'cible.required'   => 'Choisissez un destinataire.',
            'cible.in'         => 'Choisissez un destinataire.',
            'role.exists'      => 'Choisissez un rôle.',
            'message.required' => 'Le message est obligatoire.',
            'message.max'      => 'Le message ne doit pas dépasser ' . self::MAX_LENGTH . ' caractères.',
        ]));

        $user = null;
        if ($d['cible'] === 'utilisateur') {
            $user = ($d['login'] ?? '') !== '' ? User::where('login', $d['login'])->first() : null;
            if ($user === null || ! $user->actif) {
                throw ValidationException::withMessages(['login' => 'Aucun compte actif avec ce login.']);
            }
        } elseif ($d['cible'] === 'role' && ($d['role'] ?? '') === '') {
            throw ValidationException::withMessages(['role' => 'Choisissez un rôle.']);
        }

        [$count, $target] = match ($d['cible']) {
            'utilisateur' => [Notification::sendToUser($user->id, $d['message']), "à l'utilisateur {$user->login}"],
            'role'        => [Notification::sendToRole($d['role'], $d['message']), "aux comptes actifs « {$d['role']} »"],
            'tous'        => [Notification::sendToAll($d['message']), 'à tous les comptes actifs'],
        };

        Audit::log("Envoi d'une notification $target ($count destinataire(s))");

        return redirect()->route('admin.notifications.index')->with(
            'success',
            $count > 0 ? "Notification envoyée ($count destinataire(s))." : 'Aucun destinataire actif : rien n’a été envoyé.'
        );
    }

    public function destroy(Notification $notification): RedirectResponse
    {
        $notification->load('user');
        $notification->delete();
        Audit::log("Suppression de la notification n°{$notification->id} (destinataire {$notification->user?->login})");

        return redirect()->route('admin.notifications.index')->with('success', 'Notification supprimée.');
    }
}
