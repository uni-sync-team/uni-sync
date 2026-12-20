@php($editing = $user !== null)
<h1>{{ $pageTitle }}</h1>

<div class="panel">
    <form action="{{ $editing ? route('admin.utilisateurs.update', $user) : route('admin.utilisateurs.store') }}" method="post">
        @csrf
        @if ($editing) @method('PUT') @endif

        <label for="login">Login</label>
        <input id="login" name="login" type="text" value="{{ $editing ? $user->login : old('login') }}" @if ($editing) readonly @else required autofocus @endif>
        <x-admin.err name="login" />

        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email', $user?->email) }}" required>
        <x-admin.err name="email" />

        <label for="password">Mot de passe{{ $editing ? ' (laisser vide pour ne pas changer)' : '' }}</label>
        <input id="password" name="password" type="password" autocomplete="new-password" @unless ($editing) required @endunless>
        <x-admin.err name="password" />

        @php($currentRole = old('role', $user?->primaryRole()))
        <label for="role">Rôle</label>
        <select id="role" name="role" required @disabled($isSelf)>
            <option value="">— choisir —</option>
            @foreach ($roles as $r)
                <option value="{{ $r->nom }}" @selected($currentRole === $r->nom)>{{ $r->nom }} – {{ $r->description }}</option>
            @endforeach
        </select>
        @if ($isSelf)<input type="hidden" name="role" value="{{ $currentRole }}">@endif
        <x-admin.err name="role" />

        @if ($editing)
            <label class="check"><input type="checkbox" name="actif" value="1" @checked(old('actif', $user->actif) || $isSelf) @disabled($isSelf)> Compte actif</label>
            @if ($isSelf)
                <p class="hint">Vous ne pouvez pas désactiver votre propre compte ni changer votre rôle.</p>
            @endif
        @else
            <p class="hint">Le profil étudiant ou enseignant se crée dans la section correspondante.</p>
        @endif

        <button class="btn" type="submit">{{ $editing ? 'Enregistrer' : 'Créer le compte' }}</button>
        <a class="btn light" href="{{ route('admin.utilisateurs.index') }}">Annuler</a>
    </form>
</div>
