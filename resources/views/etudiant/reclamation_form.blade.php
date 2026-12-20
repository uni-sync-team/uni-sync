<h1>{{ $pageTitle }}</h1>



<form action="{{ route('etudiant.reclamations.store') }}" method="post">
    @csrf

    <label for="idEvaluation">Évaluation concernée</label>
    <div class="field">
        <select id="idEvaluation" name="idEvaluation" required>
            <option value="">— Choisir une évaluation —</option>
            @foreach ($options as $id => $note)
                <option value="{{ $id }}"
                    {{ (string) old('idEvaluation', $data['idEvaluation'] ?? '') === (string) $id ? 'selected' : '' }}>
                    {{ $note->evaluation?->type ?? '—' }} — {{ $note->evaluation?->module?->intitule ?? '—' }}
                    ({{ $note->valeur }} / {{ $note->evaluation?->bareme ?? 20 }})
                </option>
            @endforeach
        </select>
        @error('idEvaluation')
            <p class="err">{{ $message }}</p>
        @enderror
    </div>

    <label for="motif">Motif de la réclamation</label>
    <div class="field">
        <textarea id="motif" name="motif" rows="6" required
            minlength="{{ \App\Http\Controllers\Etudiant\EtudiantController::MOTIF_MIN }}"
            maxlength="{{ \App\Http\Controllers\Etudiant\EtudiantController::MOTIF_MAX }}">{{ old('motif', $data['motif'] ?? '') }}</textarea>
        @error('motif')
            <p class="err">{{ $message }}</p>
        @enderror
    </div>

    <div class="actions">
        <button class="btn" type="submit">Déposer la réclamation</button>
        <a class="btn light" href="{{ route('etudiant.reclamations') }}">Annuler</a>
    </div>
</form>