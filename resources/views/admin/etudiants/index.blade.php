<h1>Étudiants</h1>

<div class="bar">
    <form action="{{ route('admin.etudiants.index') }}" method="get" role="search">
        <label class="sr" for="q">Rechercher</label>
        <input id="q" name="q" type="search" value="{{ $q }}" placeholder="Nom, prénom ou CNE">
        <button class="btn light" type="submit">Rechercher</button>
    </form>
    <a class="btn" href="{{ route('admin.etudiants.create') }}">Nouvel étudiant</a>
</div>

@if ($etudiants->isEmpty())
    <p>Aucun étudiant trouvé.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>Nom</th><th>Prénom</th><th>CNE</th><th>Date de naissance</th><th>Téléphone</th><th>Statut</th><th></th></tr></thead>
        <tbody>
            @foreach ($etudiants as $e)
                <tr>
                    <td>{{ $e->nom }}</td>
                    <td>{{ $e->prenom }}</td>
                    <td>{{ $e->cne }}</td>
                    <td>{{ $e->date_naissance?->format('d/m/Y') ?? '—' }}</td>
                    <td>{{ $e->telephone ?: '—' }}</td>
                    <td><span class="badge{{ $e->actif ? '' : ' off' }}">{{ $e->actif ? 'Actif' : 'Désactivé' }}</span></td>
                    <td><a href="{{ route('admin.etudiants.edit', $e) }}">Modifier</a></td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif

{{ $etudiants->links() }}
