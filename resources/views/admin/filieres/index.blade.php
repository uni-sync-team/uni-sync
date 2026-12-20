<h1>Formations et filières</h1>

@include('admin.parts.tabs_formations', ['tab' => 'filieres'])

<div class="bar">
    <span></span>
    <a class="btn" href="{{ route('admin.filieres.create') }}">Nouvelle filière</a>
</div>

@if ($filieres->isEmpty())
    <p>Aucune filière trouvée.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>Filière</th><th>Département</th><th>Description</th><th></th></tr></thead>
        <tbody>
            @foreach ($filieres as $f)
                <tr>
                    <td>{{ $f->nom }}</td>
                    <td>{{ $f->departement }}</td>
                    <td>{{ $f->description ?: '—' }}</td>
                    <td>
                        <a href="{{ route('admin.formations.index', ['filiere' => $f->id]) }}">Formations</a> ·
                        <a href="{{ route('admin.filieres.edit', $f->id) }}">Modifier</a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif
