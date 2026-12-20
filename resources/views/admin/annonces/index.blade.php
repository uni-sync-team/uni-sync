@php($classes = ['Active' => 'ok', 'Programmée' => 'warn', 'Expirée' => 'off', 'Désactivée' => 'off'])
<h1>Annonces</h1>

<div class="bar">
    <form class="filters" action="{{ route('admin.annonces.index') }}" method="get" role="search">
        <div><label for="q">Rechercher</label><input id="q" name="q" type="search" value="{{ $q }}" placeholder="Titre"></div>
        <button class="btn light" type="submit">Rechercher</button>
    </form>
    <a class="btn" href="{{ route('admin.annonces.create') }}">Nouvelle annonce</a>
</div>

<p class="hint">{{ $rows->total() }} annonce(s). Seules les annonces actives sont visibles sur la page d’accueil.</p>

@if ($rows->isEmpty())
    <p>Aucune annonce trouvée.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>Titre</th><th>Publication</th><th>Expiration</th><th>Statut</th><th>Auteur</th><th></th></tr></thead>
        <tbody>
            @foreach ($rows as $a)
                <tr>
                    <td>{{ $a->titre }}</td>
                    <td>{{ $a->date_publication->format('d/m/Y') }}</td>
                    <td>{{ $a->date_expiration?->format('d/m/Y') ?? '—' }}</td>
                    <td><span class="badge {{ $classes[$a->statut] ?? '' }}">{{ $a->statut }}</span></td>
                    <td>{{ $a->administrateur ? $a->administrateur->prenom . ' ' . $a->administrateur->nom : '—' }}</td>
                    <td>
                        <div class="row-actions">
                            <a href="{{ route('admin.annonces.edit', $a) }}">Modifier</a>
                            <form class="inline" action="{{ route('admin.annonces.destroy', $a) }}" method="post" onsubmit="return confirm('Supprimer cette annonce ?')">
                                @csrf @method('DELETE')
                                <button class="btn light" type="submit">Supprimer</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif

{{ $rows->links() }}
