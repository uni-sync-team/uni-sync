<?php

namespace App\Services;

use App\Models\HistoriqueAction;
use Illuminate\Support\Facades\Auth;

/**
 * Audit service: records admin actions in the read-only audit log (HistoriqueAction).
 * Each call stores the current authenticated user's ID and a free-text action description.
 */
class Audit
{
    /**
     * Log an action for the currently authenticated user.
     *
     * @param  string  $action  Human-readable description of the action
     * @return \App\Models\HistoriqueAction|null  The created log entry, or null if no user is authenticated
     */
    public static function log(string $action): ?HistoriqueAction
    {
        $user = Auth::user();
        if ($user === null) {
            return null;
        }

        return HistoriqueAction::log($user->id, $action);
    }
}