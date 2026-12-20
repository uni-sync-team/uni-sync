@php($editing = $etudiant !== null)
<h1>{{ $pageTitle }}</h1>

<div class="panel wide">
    <form action="{{ $editing ? route('admin.etudiants.update', $etudiant) : route('admin.etudiants.store') }}" method="post" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        @unless ($editing)
            <fieldset>
                <legend>Compte</legend>
                <div class="form-grid">
                    <div class="field">
                        <label for="login">Login</label>
                        <input id="login" name="login" type="text" value="{{ old('login') }}" autocomplete="off" required autofocus>
                        <x-admin.err name="login" />
                    </div>
                    <div class="field">
                        <label for="email">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="off" required>
                        <x-admin.err name="email" />
                    </div>
                    <div class="field full">
                        <label for="password">Mot de passe</label>
                        <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
                        <x-admin.err name="password" />
                    </div>
                </div>
            </fieldset>
        @endunless

        <fieldset>
            <legend>Profil étudiant</legend>
            <div class="form-grid">
                <div class="field">
                    <label for="prenom">Prénom</label>
                    <input id="prenom" name="prenom" type="text" maxlength="100" value="{{ old('prenom', $etudiant?->prenom) }}" autocomplete="given-name" required>
                    <x-admin.err name="prenom" />
                </div>
                <div class="field">
                    <label for="nom">Nom</label>
                    <input id="nom" name="nom" type="text" maxlength="100" value="{{ old('nom', $etudiant?->nom) }}" autocomplete="family-name" required>
                    <x-admin.err name="nom" />
                </div>
                <div class="field">
                    <label for="cne">CNE</label>
                    <input id="cne" name="cne" type="text" maxlength="20" value="{{ old('cne', $etudiant?->cne) }}" style="text-transform:uppercase" autocomplete="off" required>
                    <x-admin.err name="cne" />
                </div>
                <div class="field">
                    <label for="date_naissance">Date de naissance</label>
                    <input id="date_naissance" name="date_naissance" type="date" max="{{ date('Y-m-d') }}" value="{{ old('date_naissance', $etudiant?->date_naissance?->format('Y-m-d')) }}">
                    <x-admin.err name="date_naissance" />
                </div>
                <div class="field full">
                    <label for="telephone">Téléphone</label>
                    <input id="telephone" name="telephone" type="tel" maxlength="20" inputmode="tel" placeholder="0612345678 ou +212612345678" value="{{ old('telephone', $etudiant?->telephone) }}" autocomplete="tel">
                    <x-admin.err name="telephone" />
                </div>
            </div>
        </fieldset>

        @if ($editing)
            <label class="check"><input type="checkbox" name="actif" value="1" @checked(old('actif', $etudiant->actif))> Compte actif</label>
        @endif

        <div class="actions">
            <button class="btn" type="submit">{{ $editing ? 'Enregistrer' : "Ajouter l'étudiant" }}</button>
            <a class="btn light" href="{{ route('admin.etudiants.index') }}">Annuler</a>
        </div>
    </form>
</div>
