<h1>Formations et filières</h1>

@include('admin.parts.tabs_formations', ['tab' => 'formations'])

<div class="bar">
    <form action="{{ route('admin.formations.index') }}" method="get">
        <label class="sr" for="filiere">Filière</label>
        <select id="filiere" name="filiere">
            <option value="">Toutes les filières</option>
            @foreach ($filieres as $f)
                <option value="{{ $f->id }}" @selected($filiereId === $f->id)>{{ $f->nom }}</option>
            @endforeach
        </select>
        <button class="btn light" type="submit">Filtrer</button>
    </form>
    <a class="btn" href="{{ route('admin.formations.create') }}">Nouvelle formation</a>
</div>

@if ($formations->isEmpty())
    <p>Aucune formation trouvée.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>Intitulé</th><th>Filière</th><th>Niveau</th><th>Durée</th><th></th></tr></thead>
        <tbody>
            @foreach ($formations as $f)
                <tr>
                    <td>{{ $f->intitule }}</td>
                    <td>{{ $f->filiere }}</td>
                    <td>{{ $f->niveau ?: '—' }}</td>
                    <td>{{ $f->duree !== null ? $f->duree . ' an' . ($f->duree > 1 ? 's' : '') : '—' }}</td>
                    <td><a href="{{ route('admin.formations.edit', $f->id) }}">Modifier</a></td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif
