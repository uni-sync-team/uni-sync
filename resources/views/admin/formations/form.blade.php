@php($editing = $formation !== null)
<h1>{{ $pageTitle }}</h1>

<div class="panel wide">
    <form action="{{ $editing ? route('admin.formations.update', $formation) : route('admin.formations.store') }}" method="post" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <fieldset>
            <legend>Formation</legend>
            <div class="form-grid">
                <div class="field full">
                    <label for="intitule">Intitulé</label>
                    <input id="intitule" name="intitule" type="text" maxlength="150" value="{{ old('intitule', $formation?->intitule) }}" autocomplete="off" required autofocus>
                    <x-admin.err name="intitule" />
                </div>
                <div class="field full">
                    <label for="filiere_id">Filière</label>
                    <select id="filiere_id" name="filiere_id" required>
                        <option value="">— choisir —</option>
                        @foreach ($filieres as $f)
                            <option value="{{ $f->id }}" @selected((string) old('filiere_id', $formation?->filiere_id) === (string) $f->id)>{{ $f->nom }}</option>
                        @endforeach
                    </select>
                    <x-admin.err name="filiere_id" />
                </div>
                <div class="field">
                    <label for="niveau">Niveau <span class="muted">(optionnel)</span></label>
                    <select id="niveau" name="niveau">
                        <option value="">— aucun —</option>
                        @foreach ($niveaux as $n)
                            <option value="{{ $n }}" @selected(old('niveau', $formation?->niveau) === $n)>{{ $n }}</option>
                        @endforeach
                    </select>
                    <x-admin.err name="niveau" />
                </div>
                <div class="field">
                    <label for="duree">Durée en années <span class="muted">(optionnel)</span></label>
                    <input id="duree" name="duree" type="number" min="1" max="10" value="{{ old('duree', $formation?->duree) }}">
                    <x-admin.err name="duree" />
                </div>
            </div>
        </fieldset>

        <div class="actions">
            <button class="btn" type="submit">{{ $editing ? 'Enregistrer' : 'Ajouter la formation' }}</button>
            <a class="btn light" href="{{ route('admin.formations.index') }}">Annuler</a>
        </div>
    </form>
</div>

@if ($editing)
    <h2>Semestres</h2>
    <div class="panel wide">
        @if ($semestres->isEmpty())
            <p>Aucun semestre pour cette formation.</p>
        @else
            <div class="tbl-wrap"><table class="tbl">
                <thead><tr><th>N°</th><th>Libellé</th></tr></thead>
                <tbody>
                    @foreach ($semestres as $s)
                        <tr><td>{{ $s->numero }}</td><td>{{ $s->libelle }}</td></tr>
                    @endforeach
                </tbody>
            </table></div>
        @endif

        <form action="{{ route('admin.formations.semestres.store', $formation) }}" method="post" novalidate>
            @csrf
            <fieldset>
                <legend>Ajouter un semestre</legend>
                <div class="form-grid">
                    <div class="field">
                        <label for="sem-numero">Numéro</label>
                        <input id="sem-numero" name="numero" type="number" min="1" max="20" value="{{ old('numero', $semestres->count() + 1) }}" required>
                        <x-admin.err name="numero" />
                    </div>
                    <div class="field">
                        <label for="sem-libelle">Libellé <span class="muted">(optionnel)</span></label>
                        <input id="sem-libelle" name="libelle" type="text" maxlength="50" placeholder="Semestre {{ $semestres->count() + 1 }}" value="{{ old('libelle') }}">
                        <x-admin.err name="libelle" />
                    </div>
                </div>
            </fieldset>
            <div class="actions"><button class="btn light" type="submit">Ajouter le semestre</button></div>
        </form>
    </div>
@endif
