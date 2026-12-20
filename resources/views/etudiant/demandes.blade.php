<h1>{{ $pageTitle }}</h1>

@if (empty($demandes))
    <p class="muted">Aucune demande administrative pour le moment.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead>
            <tr>
                <th>Date</th>
                <th>Type de demande</th>
                <th>Statut</th>
                <th>Traitée par</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($demandes as $d)
                @php
                    $badgeClass = match($d->statut) {
                        \App\Models\DemandeAdministrative::STATUT_EN_ATTENTE => 'warn',
                        \App\Models\DemandeAdministrative::STATUT_TRAITEE    => 'ok',
                        \App\Models\DemandeAdministrative::STATUT_REFUSEE    => 'off',
                        default => ''
                    };
                    $statutText = match($d->statut) {
                        \App\Models\DemandeAdministrative::STATUT_EN_ATTENTE => 'En attente',
                        \App\Models\DemandeAdministrative::STATUT_TRAITEE    => 'Traitée',
                        \App\Models\DemandeAdministrative::STATUT_REFUSEE    => 'Refusée',
                        default => $d->statut
                    };
                @endphp
                <tr>
                    <td>{{ $d->date_demande->format('d/m/Y H:i') }}</td>
                    <td>{{ $d->type_demande }}</td>
                    <td><span class="badge {{ $badgeClass }}">{{ $statutText }}</span></td>
                    <td>{{ $d->administrateur ? $d->administrateur->prenom . ' ' . $d->administrateur->nom : '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif