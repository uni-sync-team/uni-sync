<h1>Départements</h1>

<div class="bar">
    <form action="{{ route('admin.departements.index') }}" method="get" role="search">
        <label class="sr" for="q">Rechercher</label>
        <input id="q" name="q" type="search" value="{{ $q }}" placeholder="Nom du département">
        <button class="btn light" type="submit">Rechercher</button>
    </form>
    <a class="btn" href="{{ route('admin.departements.create') }}">Nouveau département</a>
</div>

@if ($departements->isEmpty())
    <p>Aucun département trouvé.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>Nom</th><th>Description</th><th></th></tr></thead>
        <tbody>
            @foreach ($departements as $d)
                <tr>
                    <td>{{ $d->nom }}</td>
                    <td>{{ $d->description ?: '—' }}</td>
                    <td><a href="{{ route('admin.departements.edit', $d) }}">Modifier</a></td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif
