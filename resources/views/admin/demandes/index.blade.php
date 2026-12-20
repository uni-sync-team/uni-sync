@php($labels = [
    \App\Models\DemandeAdministrative::STATUT_EN_ATTENTE => ['En attente', 'warn'],
    \App\Models\DemandeAdministrative::STATUT_TRAITEE    => ['Traitée', 'ok'],
    \App\Models\DemandeAdministrative::STATUT_REFUSEE    => ['Refusée', 'off'],
])
<h1>Demandes administratives</h1>

<form class="filters" action="{{ route('admin.demandes.index') }}" method="get" role="search">
    <div><label for="q">Rechercher</label><input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Étudiant, CNE ou type"></div>
    <div><label for="statut">Statut</label>
        <select id="statut" name="statut">
            <option value="">Tous</option>
            @foreach ($labels as $value => [$text])
                <option value="{{ $value }}" @selected($filters['statut'] === $value)>{{ $text }}</option>
            @endforeach
        </select></div>
    <button class="btn light" type="submit">Filtrer</button>
    <a class="btn light" href="{{ route('admin.demandes.index') }}">Réinitialiser</a>
</form>

<p class="hint">{{ $rows->total() }} demande(s). Le traitement notifie automatiquement l’étudiant.</p>

@if ($rows->isEmpty())
    <p>Aucune demande trouvée.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>Date</th><th>Étudiant</th><th>Demande</th><th>Statut</th><th>Traitée par</th><th></th></tr></thead>
        <tbody>
            @foreach ($rows as $d)
                @php([$text, $cls] = $labels[$d->statut] ?? [$d->statut, ''])
                <tr>
                    <td>{{ $d->date_demande->format('d/m/Y H:i') }}</td>
                    <td>{{ $d->etudiant->prenom }} {{ $d->etudiant->nom }}<br><small class="muted">{{ $d->etudiant->cne }}</small></td>
                    <td>{{ $d->type_demande }}</td>
                    <td><span class="badge {{ $cls }}">{{ $text }}</span></td>
                    <td>{{ $d->administrateur ? $d->administrateur->prenom . ' ' . $d->administrateur->nom : '—' }}</td>
                    <td>
                        @if ($d->statut === \App\Models\DemandeAdministrative::STATUT_EN_ATTENTE)
                            <div class="row-actions">
                                <form class="inline" action="{{ route('admin.demandes.traiter', $d) }}" method="post">
                                    @csrf
                                    <button class="btn" type="submit">Traiter</button>
                                </form>
                                <form class="inline" action="{{ route('admin.demandes.refuser', $d) }}" method="post" onsubmit="return confirm('Refuser cette demande ?')">
                                    @csrf
                                    <button class="btn light" type="submit">Refuser</button>
                                </form>
                            </div>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif

{{ $rows->links() }}
