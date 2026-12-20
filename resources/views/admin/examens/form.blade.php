@php($editing = $examen !== null)
<h1>{{ $pageTitle }}</h1>

<div class="panel wide">
    <form action="{{ $editing ? route('admin.examens.update', $examen) : route('admin.examens.store') }}" method="post" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <fieldset>
            <legend>Examen</legend>
            <div class="form-grid">
                <div class="field full">
                    <label for="module_id">Module</label>
                    <select id="module_id" name="module_id" required autofocus>
                        <option value="">— choisir —</option>
                        @foreach ($modules as $m)
                            <option value="{{ $m->id }}" @selected((string) old('module_id', $examen?->module_id ?? ($moduleId ?: '')) === (string) $m->id)>{{ $m->code }} – {{ $m->intitule }} ({{ $m->formation }}, {{ $m->semestre }})</option>
                        @endforeach
                    </select>
                    <x-admin.err name="module_id" />
                </div>
                <div class="field">
                    <label for="type">Type</label>
                    <select id="type" name="type" required>
                        <option value="">— choisir —</option>
                        @foreach ($types as $t)
                            <option value="{{ $t }}" @selected(old('type', $examen?->type) === $t)>{{ $t }}</option>
                        @endforeach
                    </select>
                    <x-admin.err name="type" />
                </div>
                <div class="field">
                    <label for="date_evaluation">Date <span class="muted">(optionnel)</span></label>
                    <input id="date_evaluation" name="date_evaluation" type="date" value="{{ old('date_evaluation', $examen?->date_evaluation?->format('Y-m-d')) }}">
                    <x-admin.err name="date_evaluation" />
                </div>
                <div class="field">
                    <label for="bareme">Barème</label>
                    <input id="bareme" name="bareme" type="number" min="0.01" max="999.99" step="0.01" value="{{ old('bareme', $examen?->bareme ?? 20) }}" required>
                    <x-admin.err name="bareme" />
                </div>
                <div class="field">
                    <label for="coefficient">Coefficient</label>
                    <input id="coefficient" name="coefficient" type="number" min="0.01" max="99.99" step="0.01" value="{{ old('coefficient', $examen?->coefficient ?? 1) }}" required>
                    <x-admin.err name="coefficient" />
                </div>
            </div>
        </fieldset>

        <div class="actions">
            <button class="btn" type="submit">{{ $editing ? 'Enregistrer' : "Ajouter l'examen" }}</button>
            <a class="btn light" href="{{ route('admin.examens.index') }}">Annuler</a>
        </div>
    </form>
</div>
