<?php

namespace App\Http\Controllers\Admin;

use App\Models\HistoriqueAction;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Read-only audit trail: the log is never edited or deleted from the interface. */
class HistoriqueController extends BaseAdminController
{
    public function index(Request $request): View
    {
        $filters = [
            'login' => trim((string) $request->query('login', '')),
            'q'     => trim((string) $request->query('q', '')),
            'du'    => $this->date($request->query('du')),
            'au'    => $this->date($request->query('au')),
        ];

        // the model scope filters on "q" (action text or login); login / dates are added here
        $rows = HistoriqueAction::filtered(['q' => $filters['q']])
            ->when($filters['login'] !== '', fn (Builder $q) => $q->whereHas('user', fn (Builder $u) => $u
                ->where('login', 'like', '%' . addcslashes($filters['login'], '%_\\') . '%')))
            ->when($filters['du'] !== '', fn (Builder $q) => $q->where('date_action', '>=', $filters['du'] . ' 00:00:00'))
            ->when($filters['au'] !== '', fn (Builder $q) => $q->where('date_action', '<', Carbon::parse($filters['au'])->addDay()->toDateString()))
            ->paginate(25)
            ->withQueryString();

        return $this->render('historique.index', [
            'active'    => 'historique',
            'pageTitle' => 'Historique des actions',
            'rows'      => $rows,
            'filters'   => $filters,
        ]);
    }

    /** Keeps a Y-m-d date, drops anything else. */
    private function date(mixed $v): string
    {
        if (! is_string($v)) {
            return '';
        }
        $d = \DateTime::createFromFormat('!Y-m-d', $v);   // false (not an exception) on bad input

        return ($d && $d->format('Y-m-d') === $v) ? $v : '';
    }
}
