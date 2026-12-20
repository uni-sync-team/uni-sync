@php($editing = $enseignant !== null)
<h1>{{ $pageTitle }}</h1>

<div class="panel wide">
    <form action="{{ $editing ? route('admin.enseignants.update', $enseignant) : route('admin.enseignants.store') }}" method="post" novalidate>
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
            <legend>Profil enseignant</legend>
            <div class="form-grid">
                <div class="field">
                    <label for="prenom">Prénom</label>
                    <input id="prenom" name="prenom" type="text" maxlength="100" value="{{ old('prenom', $enseignant?->prenom) }}" autocomplete="given-name" required>
                    <x-admin.err name="prenom" />
                </div>
                <div class="field">
                    <label for="nom">Nom</label>
                    <input id="nom" name="nom" type="text" maxlength="100" value="{{ old('nom', $enseignant?->nom) }}" autocomplete="family-name" required>
                    <x-admin.err name="nom" />
                </div>
                <div class="field">
                    <label for="departement_id">Département</label>
                    <select id="departement_id" name="departement_id" required>
                        <option value="">— choisir —</option>
                        @foreach ($departements as $dep)
                            <option value="{{ $dep->id }}" @selected((string) old('departement_id', $enseignant?->departement_id) === (string) $dep->id)>{{ $dep->nom }}</option>
                        @endforeach
                    </select>
                    <x-admin.err name="departement_id" />
                </div>
                <div class="field">
                    <label for="grade">Grade <span class="muted">(optionnel)</span></label>
                    <select id="grade" name="grade">
                        <option value="">— aucun —</option>
                        @foreach (\App\Models\Enseignant::GRADES as $g)
                            <option value="{{ $g }}" @selected(old('grade', $enseignant?->grade) === $g)>{{ $g }}</option>
                        @endforeach
                    </select>
                    <x-admin.err name="grade" />
                </div>
            </div>
        </fieldset>

        @if ($editing)
            <label class="check"><input type="checkbox" name="actif" value="1" @checked(old('actif', $enseignant->user?->actif))> Compte actif</label>
        @endif

        <div class="actions">
            <button class="btn" type="submit">{{ $editing ? 'Enregistrer' : "Ajouter l'enseignant" }}</button>
            <a class="btn light" href="{{ route('admin.enseignants.index') }}">Annuler</a>
        </div>
    </form>
</div>
