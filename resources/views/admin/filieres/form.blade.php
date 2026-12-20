@php($editing = $filiere !== null)
<h1>{{ $pageTitle }}</h1>

<div class="panel wide">
    <form action="{{ $editing ? route('admin.filieres.update', $filiere) : route('admin.filieres.store') }}" method="post" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <fieldset>
            <legend>Filière</legend>
            <div class="form-grid">
                <div class="field">
                    <label for="nom">Nom</label>
                    <input id="nom" name="nom" type="text" maxlength="100" value="{{ old('nom', $filiere?->nom) }}" autocomplete="off" required autofocus>
                    <x-admin.err name="nom" />
                </div>
                <div class="field">
                    <label for="departement_id">Département</label>
                    <select id="departement_id" name="departement_id" required>
                        <option value="">— choisir —</option>
                        @foreach ($departements as $d)
                            <option value="{{ $d->id }}" @selected((string) old('departement_id', $filiere?->departement_id) === (string) $d->id)>{{ $d->nom }}</option>
                        @endforeach
                    </select>
                    <x-admin.err name="departement_id" />
                </div>
                <div class="field full">
                    <label for="description">Description <span class="muted">(optionnel)</span></label>
                    <input id="description" name="description" type="text" maxlength="255" value="{{ old('description', $filiere?->description) }}">
                    <x-admin.err name="description" />
                </div>
            </div>
        </fieldset>

        <div class="actions">
            <button class="btn" type="submit">{{ $editing ? 'Enregistrer' : 'Ajouter la filière' }}</button>
            <a class="btn light" href="{{ route('admin.filieres.index') }}">Annuler</a>
        </div>
    </form>
</div>
