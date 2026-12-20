@php($editing = $annonce !== null)
<h1>{{ $pageTitle }}</h1>

<div class="panel wide">
    <form action="{{ $editing ? route('admin.annonces.update', $annonce) : route('admin.annonces.store') }}" method="post" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <fieldset>
            <legend>Annonce</legend>
            <div class="form-grid">
                <div class="field full">
                    <label for="titre">Titre</label>
                    <input id="titre" name="titre" type="text" maxlength="150" value="{{ old('titre', $annonce?->titre) }}" autocomplete="off" required autofocus>
                    <x-admin.err name="titre" />
                </div>
                <div class="field full">
                    <label for="contenu">Contenu <span class="muted">({{ $maxContent }} caractères maximum)</span></label>
                    <textarea id="contenu" name="contenu" rows="7" maxlength="{{ $maxContent }}" required>{{ old('contenu', $annonce?->contenu) }}</textarea>
                    <x-admin.err name="contenu" />
                </div>
                <div class="field">
                    <label for="date_publication">Date de publication</label>
                    <input id="date_publication" name="date_publication" type="date" value="{{ old('date_publication', $annonce?->date_publication?->format('Y-m-d') ?? date('Y-m-d')) }}" required>
                    <x-admin.err name="date_publication" />
                </div>
                <div class="field">
                    <label for="date_expiration">Date d’expiration <span class="muted">(optionnelle)</span></label>
                    <input id="date_expiration" name="date_expiration" type="date" value="{{ old('date_expiration', $annonce?->date_expiration?->format('Y-m-d')) }}">
                    <x-admin.err name="date_expiration" />
                </div>
                <div class="field full">
                    <label class="check"><input type="checkbox" name="actif" value="1" @checked(old('actif', $annonce?->actif ?? true))> Annonce active (visible sur la page d’accueil à partir de sa date de publication)</label>
                </div>
            </div>
        </fieldset>

        <div class="actions">
            <button class="btn" type="submit">{{ $editing ? 'Enregistrer' : 'Publier l’annonce' }}</button>
            <a class="btn light" href="{{ route('admin.annonces.index') }}">Annuler</a>
        </div>
    </form>
</div>
