@php($editing = $annee !== null)
<h1>{{ $pageTitle }}</h1>

<div class="panel wide">
    <form action="{{ $editing ? route('admin.annees.update', $annee) : route('admin.annees.store') }}" method="post" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <fieldset>
            <legend>Année universitaire</legend>
            <div class="form-grid">
                <div class="field full">
                    <label for="libelle">Libellé</label>
                    <input id="libelle" name="libelle" type="text" maxlength="50" placeholder="2025-2026" value="{{ old('libelle', $annee?->libelle) }}" autocomplete="off" required autofocus>
                    <x-admin.err name="libelle" />
                </div>
                <div class="field">
                    <label for="date_debut">Date de début</label>
                    <input id="date_debut" name="date_debut" type="date" value="{{ old('date_debut', $annee?->date_debut?->format('Y-m-d')) }}" required>
                    <x-admin.err name="date_debut" />
                </div>
                <div class="field">
                    <label for="date_fin">Date de fin</label>
                    <input id="date_fin" name="date_fin" type="date" value="{{ old('date_fin', $annee?->date_fin?->format('Y-m-d')) }}" required>
                    <x-admin.err name="date_fin" />
                </div>
            </div>
        </fieldset>

        <div class="actions">
            <button class="btn" type="submit">{{ $editing ? 'Enregistrer' : "Ajouter l'année" }}</button>
            <a class="btn light" href="{{ route('admin.annees.index') }}">Annuler</a>
        </div>
    </form>
</div>
