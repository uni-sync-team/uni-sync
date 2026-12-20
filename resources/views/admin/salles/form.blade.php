@php($editing = $salle !== null)
<h1>{{ $pageTitle }}</h1>

<div class="panel wide">
    <form action="{{ $editing ? route('admin.salles.update', $salle) : route('admin.salles.store') }}" method="post" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <fieldset>
            <legend>Salle</legend>
            <div class="form-grid">
                <div class="field">
                    <label for="nom">Nom</label>
                    <input id="nom" name="nom" type="text" maxlength="50" value="{{ old('nom', $salle?->nom) }}" autocomplete="off" required autofocus>
                    <x-admin.err name="nom" />
                </div>
                <div class="field">
                    <label for="capacite">Capacité</label>
                    <input id="capacite" name="capacite" type="number" min="1" max="2000" value="{{ old('capacite', $salle?->capacite) }}" required>
                    <x-admin.err name="capacite" />
                </div>
                <div class="field full">
                    <label for="type_salle">Type <span class="muted">(optionnel)</span></label>
                    <select id="type_salle" name="type_salle">
                        <option value="">— aucun —</option>
                        @foreach (\App\Models\Salle::TYPES as $t)
                            <option value="{{ $t }}" @selected(old('type_salle', $salle?->type_salle) === $t)>{{ $t }}</option>
                        @endforeach
                    </select>
                    <x-admin.err name="type_salle" />
                </div>
            </div>
        </fieldset>

        <div class="actions">
            <button class="btn" type="submit">{{ $editing ? 'Enregistrer' : 'Ajouter la salle' }}</button>
            <a class="btn light" href="{{ route('admin.salles.index') }}">Annuler</a>
        </div>
    </form>
</div>
