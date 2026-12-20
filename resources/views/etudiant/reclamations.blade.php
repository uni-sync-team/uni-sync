<h1>{{ $pageTitle }}</h1>

<div class="bar">
    <div></div>
    <a class="btn" href="{{ route('etudiant.reclamations.create') }}">Nouvelle réclamation</a>
</div>

@if (empty($reclamations))
    <p class="muted">Aucune réclamation pour le moment.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead>
            <tr>
                <th>Date</th>
                <th>Module</th>
                <th>Évaluation</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($reclamations as $r)
                <tr>
                    <td>{{ $r->created_at?->format('Y-m-d') ?? '—' }}</td>
                    <td>{{ $r->evaluation?->module?->intitule ?? '—' }}</td>
                    <td>{{ $r->evaluation?->type ?? '—' }}</td>
                    <td>
                        @php
                            $badgeClass = match($r->statut) {
                                'EN_ATTENTE' => 'warn',
                                'ACCEPTEE' => 'ok',
                                'REJETEE' => 'off',
                                default => ''
                            };
                        @endphp
                        <span class="badge {{ $badgeClass }}">{{ $r->statut }}</span>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif