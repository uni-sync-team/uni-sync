<h1>Historique des actions</h1>

<form class="filters" action="{{ route('admin.historique.index') }}" method="get">
    <div><label for="login">Utilisateur</label><input id="login" name="login" type="search" value="{{ $filters['login'] }}" placeholder="Login"></div>
    <div><label for="q">Action</label><input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Texte de l’action"></div>
    <div><label for="du">Du</label><input id="du" name="du" type="date" value="{{ $filters['du'] }}"></div>
    <div><label for="au">Au</label><input id="au" name="au" type="date" value="{{ $filters['au'] }}"></div>
    <button class="btn" type="submit">Filtrer</button>
    <a class="btn light" href="{{ route('admin.historique.index') }}">Réinitialiser</a>
</form>

<p class="hint">{{ $rows->total() }} action(s) enregistrée(s). Le journal est en lecture seule.</p>

@if ($rows->isEmpty())
    <p>Aucune action ne correspond à ces critères.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th></tr></thead>
        <tbody>
            @foreach ($rows as $r)
                <tr>
                    <td>{{ $r->date_action?->format('d/m/Y H:i') }}</td>
                    <td>{{ $r->user?->login ?? '—' }}</td>
                    <td>{{ $r->action }}</td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif

{{ $rows->links() }}
