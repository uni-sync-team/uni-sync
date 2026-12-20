<h1>Années universitaires</h1>

<div class="bar">
    <span></span>
    <a class="btn" href="{{ route('admin.annees.create') }}">Nouvelle année</a>
</div>

@if ($annees->isEmpty())
    <p>Aucune année universitaire trouvée.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>Libellé</th><th>Début</th><th>Fin</th><th></th></tr></thead>
        <tbody>
            @foreach ($annees as $a)
                <tr>
                    <td>{{ $a->libelle }}</td>
                    <td>{{ $a->date_debut->format('d/m/Y') }}</td>
                    <td>{{ $a->date_fin->format('d/m/Y') }}</td>
                    <td><a href="{{ route('admin.annees.edit', $a) }}">Modifier</a></td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif
