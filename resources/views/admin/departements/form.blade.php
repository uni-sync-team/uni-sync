@php($editing = $departement !== null)
<h1>{{ $pageTitle }}</h1>

<div class="panel wide">
    <form action="{{ $editing ? route('admin.departements.update', $departement) : route('admin.departements.store') }}" method="post" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <fieldset>
            <legend>Département</legend>
            <div class="form-grid">
                <div class="field full">
                    <label for="nom">Nom</label>
                    <input id="nom" name="nom" type="text" maxlength="100" value="{{ old('nom', $departement?->nom) }}" autocomplete="off" required autofocus>
                    <x-admin.err name="nom" />
                </div>
                <div class="field full">
                    <label for="description">Description <span class="muted">(optionnel)</span></label>
                    <input id="description" name="description" type="text" maxlength="255" value="{{ old('description', $departement?->description) }}" autocomplete="off">
                    <x-admin.err name="description" />
                </div>
            </div>
        </fieldset>

        <div class="actions">
            <button class="btn" type="submit">{{ $editing ? 'Enregistrer' : 'Ajouter le département' }}</button>
            <a class="btn light" href="{{ route('admin.departements.index') }}">Annuler</a>
        </div>
    </form>
</div>
