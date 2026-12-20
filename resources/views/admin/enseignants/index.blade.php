<h1>Enseignants</h1>

<div class="bar">
    <form action="{{ route('admin.enseignants.index') }}" method="get" role="search">
        <label class="sr" for="q">Rechercher</label>
        <input id="q" name="q" type="search" value="{{ $q }}" placeholder="Nom ou prénom">
        <button class="btn light" type="submit">Rechercher</button>
    </form>
    <a class="btn" href="{{ route('admin.enseignants.create') }}">Nouvel enseignant</a>
</div>

@if ($enseignants->isEmpty())
    <p>Aucun enseignant trouvé.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>Nom</th><th>Prénom</th><th>Département</th><th>Grade</th><th>Email</th><th>Statut</th><th></th></tr></thead>
        <tbody>
            @foreach ($enseignants as $e)
                <tr>
                    <td>{{ $e->nom }}</td>
                    <td>{{ $e->prenom }}</td>
                    <td>{{ $e->departement?->nom }}</td>
                    <td>{{ $e->grade ?: '—' }}</td>
                    <td>{{ $e->user?->email }}</td>
                    <td><span class="badge{{ $e->user?->actif ? '' : ' off' }}">{{ $e->user?->actif ? 'Actif' : 'Désactivé' }}</span></td>
                    <td><a href="{{ route('admin.enseignants.edit', $e) }}">Modifier</a></td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif

{{ $enseignants->links() }}
