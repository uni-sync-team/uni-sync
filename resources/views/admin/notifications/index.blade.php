<h1>Notifications</h1>

<div class="bar">
    <form class="filters" action="{{ route('admin.notifications.index') }}" method="get" role="search">
        <div><label for="q">Rechercher</label><input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Login ou message"></div>
        <div><label for="statut">Statut</label>
            <select id="statut" name="statut">
                <option value="">Tous</option>
                <option value="non_lu" @selected($filters['statut'] === 'non_lu')>Non lues</option>
                <option value="lu" @selected($filters['statut'] === 'lu')>Lues</option>
            </select></div>
        <button class="btn light" type="submit">Filtrer</button>
    </form>
    <a class="btn" href="{{ route('admin.notifications.create') }}">Nouvelle notification</a>
</div>

<p class="hint">{{ $rows->total() }} notification(s).</p>

@if ($rows->isEmpty())
    <p>Aucune notification trouvée.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>Date</th><th>Destinataire</th><th>Message</th><th>Statut</th><th></th></tr></thead>
        <tbody>
            @foreach ($rows as $n)
                <tr>
                    <td>{{ $n->date_creation?->format('d/m/Y H:i') }}</td>
                    <td>{{ $n->user?->login }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($n->message, 120) }}</td>
                    <td><span class="badge{{ $n->lu ? '' : ' warn' }}">{{ $n->lu ? 'Lue' : 'Non lue' }}</span></td>
                    <td>
                        <form class="inline" action="{{ route('admin.notifications.destroy', $n) }}" method="post" onsubmit="return confirm('Supprimer cette notification ?')">
                            @csrf @method('DELETE')
                            <button class="btn light" type="submit">Supprimer</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif

{{ $rows->links() }}
