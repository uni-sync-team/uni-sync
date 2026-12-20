<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoriqueAction extends Model
{
    protected $table = 'historique_actions';

    protected $fillable = ['user_id', 'action'];

    protected $casts = [
        'date_action' => 'datetime',
    ];

    /** $historique->user->login */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Admin list: newest first, with user. Filters: q (login or action).
     *   HistoriqueAction::filtered($request->only(['q']))->paginate(15)
     */
    public function scopeFiltered(Builder $query, array $f): Builder
    {
        return $query
            ->with('user')
            ->when(($f['q'] ?? '') !== '', function (Builder $qb) use ($f) {
                $like = '%' . addcslashes($f['q'], '%_\\') . '%';
                $qb->where(fn (Builder $w) => $w
                    ->where('action', 'like', $like)
                    ->orWhereHas('user', fn (Builder $u) => $u->where('login', 'like', $like)));
            })
            ->orderByDesc('date_action')
            ->orderByDesc('id');
    }

    /**
     * Log an action for the given user.
     *   HistoriqueAction::log($userId, 'A modifié la note de l\'étudiant CNE12345');
     */
    public static function log(int $userId, string $action): self
    {
        return self::create([
            'user_id'   => $userId,
            'action'    => $action,
        ]);
    }
}