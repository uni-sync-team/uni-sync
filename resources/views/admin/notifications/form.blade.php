<h1>Nouvelle notification</h1>

<div class="panel">
    <form action="{{ route('admin.notifications.store') }}" method="post">
        @csrf

        @php($cible = old('cible', 'utilisateur'))
        <label for="cible">Destinataire</label>
        <select id="cible" name="cible" required>
            <option value="utilisateur" @selected($cible === 'utilisateur')>Un utilisateur</option>
            <option value="role" @selected($cible === 'role')>Tous les comptes actifs d’un rôle</option>
            <option value="tous" @selected($cible === 'tous')>Tous les comptes actifs</option>
        </select>
        <x-admin.err name="cible" />

        <label for="login">Login (si « Un utilisateur »)</label>
        <input id="login" name="login" type="text" value="{{ old('login') }}" autocomplete="off">
        <x-admin.err name="login" />

        <label for="role">Rôle (si « rôle »)</label>
        <select id="role" name="role">
            <option value="">— choisir —</option>
            @foreach ($roles as $r)
                <option value="{{ $r->nom }}" @selected(old('role') === $r->nom)>{{ $r->nom }} – {{ $r->description }}</option>
            @endforeach
        </select>
        <x-admin.err name="role" />

        <label for="message">Message ({{ $maxLength }} caractères maximum)</label>
        <textarea id="message" name="message" rows="5" maxlength="{{ $maxLength }}" required>{{ old('message') }}</textarea>
        <x-admin.err name="message" />

        <button class="btn" type="submit">Envoyer</button>
        <a class="btn light" href="{{ route('admin.notifications.index') }}">Annuler</a>
    </form>
</div>
