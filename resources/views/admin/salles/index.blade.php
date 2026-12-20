<h1>Salles</h1>

<div class="bar">
    <span></span>
    <a class="btn" href="{{ route('admin.salles.create') }}">Nouvelle salle</a>
</div>

@if ($salles->isEmpty())
    <p>Aucune salle trouvée.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>Nom</th><th>Capacité</th><th>Type</th><th></th></tr></thead>
        <tbody>
            @foreach ($salles as $s)
                <tr>
                    <td>{{ $s->nom }}</td>
                    <td>{{ $s->capacite }}</td>
                    <td>{{ $s->type_salle ?: '—' }}</td>
                    <td><a href="{{ route('admin.salles.edit', $s) }}">Modifier</a></td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif
