@php($editing = $seance !== null)
<h1>{{ $pageTitle }}</h1>

<div class="panel wide">
    <form action="{{ $editing ? route('admin.seances.update', $seance) : route('admin.seances.store') }}" method="post" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <fieldset>
            <legend>Séance</legend>
            <div class="form-grid">
                <div class="field full">
                    <label for="module_id">Module</label>
                    <select id="module_id" name="module_id" required autofocus>
                        <option value="">— choisir —</option>
                        @foreach ($modules as $m)
                            <option value="{{ $m->id }}" @selected((string) old('module_id', $seance?->module_id) === (string) $m->id)>{{ $m->code }} – {{ $m->intitule }} ({{ $m->formation }}, {{ $m->semestre }})</option>
                        @endforeach
                    </select>
                    <x-admin.err name="module_id" />
                </div>
                <div class="field">
                    <label for="enseignant_id">Enseignant</label>
                    <select id="enseignant_id" name="enseignant_id" required>
                        <option value="">— choisir —</option>
                        @foreach ($enseignants as $e)
                            <option value="{{ $e->id }}" @selected((string) old('enseignant_id', $seance?->enseignant_id) === (string) $e->id)>{{ $e->nom }} {{ $e->prenom }}</option>
                        @endforeach
                    </select>
                    <x-admin.err name="enseignant_id" />
                </div>
                <div class="field">
                    <label for="salle_id">Salle</label>
                    <select id="salle_id" name="salle_id" required>
                        <option value="">— choisir —</option>
                        @foreach ($salles as $s)
                            <option value="{{ $s->id }}" @selected((string) old('salle_id', $seance?->salle_id) === (string) $s->id)>{{ $s->nom }} ({{ $s->capacite }} places)</option>
                        @endforeach
                    </select>
                    <x-admin.err name="salle_id" />
                </div>
                <div class="field">
                    <label for="date_debut">Début</label>
                    <input id="date_debut" name="date_debut" type="datetime-local" value="{{ old('date_debut', $seance?->date_debut?->format('Y-m-d\TH:i')) }}" required>
                    <x-admin.err name="date_debut" />
                </div>
                <div class="field">
                    <label for="date_fin">Fin</label>
                    <input id="date_fin" name="date_fin" type="datetime-local" value="{{ old('date_fin', $seance?->date_fin?->format('Y-m-d\TH:i')) }}" required>
                    <x-admin.err name="date_fin" />
                </div>
                <div class="field full">
                    <label for="type_seance">Type <span class="muted">(optionnel)</span></label>
                    <select id="type_seance" name="type_seance">
                        <option value="">— aucun —</option>
                        @foreach ($types as $t)
                            <option value="{{ $t }}" @selected(old('type_seance', $seance?->type_seance) === $t)>{{ $t }}</option>
                        @endforeach
                    </select>
                    <x-admin.err name="type_seance" />
                </div>
            </div>
        </fieldset>

        <div class="actions">
            <button class="btn" type="submit">{{ $editing ? 'Enregistrer' : 'Ajouter la séance' }}</button>
            <a class="btn light" href="{{ route('admin.seances.index') }}">Annuler</a>
        </div>
    </form>
</div>
