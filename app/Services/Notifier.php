<?php

namespace App\Services;

use App\Models\Notification;

/**
 * Notifier service: wraps Notification model static methods for sending notifications
 * to users, roles, or all active users.
 */
class Notifier
{
    /**
     * Notify a specific user about an administrative request decision.
     *
     * @param  int    $userId  Target user ID
     * @param  string $type    Type of request (e.g. 'attestation', 'releve')
     * @param  string $statut  Decision status ('traitée' | 'refusée')
     * @return int             Number of notifications created (always 1)
     */
    public static function demande(int $userId, string $type, string $statut): int
    {
        $message = match ($statut) {
            'traitée' => "Votre demande de {$type} a été traitée.",
            'refusée' => "Votre demande de {$type} a été refusée.",
            default   => "Votre demande de {$type} a été mise à jour : {$statut}.",
        };

        return Notification::sendToUser($userId, $message);
    }

    /**
     * Notify a student about a grade claim decision.
     *
     * @param  int    $userId   Target user ID (student)
     * @param  string $module   Module name
     * @param  string $type     Evaluation type (e.g. 'Examen final', 'Contrôle continu')
     * @param  string $statut   Decision status ('acceptée' | 'rejetée')
     * @return int              Number of notifications created (always 1)
     */
    public static function reclamation(int $userId, string $module, string $type, string $statut): int
    {
        $message = match ($statut) {
            'acceptée' => "Votre réclamation pour l'examen « {$type} » ({$module}) a été acceptée.",
            'rejetée'  => "Votre réclamation pour l'examen « {$type} » ({$module}) a été rejetée.",
            default    => "Votre réclamation pour l'examen « {$type} » ({$module}) a été mise à jour : {$statut}.",
        };

        return Notification::sendToUser($userId, $message);
    }
}