<h1>Utilisateurs</h1>

<div class="bar">
    <form action="{{ route('admin.utilisateurs.index') }}" method="get" role="search">
        <label class="sr" for="q">Rechercher</label>
        <input id="q" name="q" type="search" value="{{ $q }}" placeholder="Login ou email">
        <button class="btn light" type="submit">Rechercher</button>
    </form>
    <a class="btn" href="{{ route('admin.utilisateurs.create') }}">Nouvel utilisateur</a>
</div>

@if ($users->isEmpty())
    <p>Aucun utilisateur trouvé.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>Login</th><th>Email</th><th>Rôle</th><th>Statut</th><th></th></tr></thead>
        <tbody>
            @foreach ($users as $u)
                <tr>
                    <td>{{ $u->login }}@if ($u->is(auth()->user())) <small>(vous)</small>@endif</td>
                    <td>{{ $u->email }}</td>
                    <td>{{ $u->roles->pluck('nom')->join(', ') ?: '—' }}</td>
                    <td><span class="badge{{ $u->actif ? '' : ' off' }}">{{ $u->actif ? 'Actif' : 'Désactivé' }}</span></td>
                    <td><a href="{{ route('admin.utilisateurs.edit', $u) }}">Modifier</a></td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif

{{ $users->links() }}
