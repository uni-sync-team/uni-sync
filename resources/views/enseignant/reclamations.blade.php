<h1>{{ $pageTitle }}</h1>
<p class="hint">Les réclamations sont tranchées par l'administration. Si une correction est nécessaire, modifiez la note depuis la feuille de notes.</p>

<form class="bar" action="{{ route('enseignant.reclamations') }}" method="get">
    <div>
        <label class="sr" for="statut">Statut</label>
        <select id="statut" name="statut" onchange="this.form.submit()">
            <option value="">Tous les statuts</option>
            @foreach ($statuts as $s)
                <option value="{{ $s }}" @selected($s === $statut)>{{ $s }}</option>
            @endforeach
        </select>
    </div>
</form>

@if ($reclamations->isEmpty())
    <p class="muted">Aucune réclamation.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead>
            <tr><th>Date</th><th>Étudiant</th><th>Module</th><th>Évaluation</th><th class="num">Note</th><th>Motif</th><th>Statut</th><th></th></tr>
        </thead>
        <tbody>
            @foreach ($reclamations as $r)
                @php($note = $r->note())
                <tr>
                    <td>{{ $r->created_at?->format('d/m/Y') ?? '—' }}</td>
                    <td>{{ $r->etudiant->cne }} – {{ $r->etudiant->prenom }} {{ $r->etudiant->nom }}</td>
                    <td>{{ $r->evaluation->module->code }}</td>
                    <td>{{ $r->evaluation->type }}</td>
                    <td class="num">{{ $note?->valeur === null ? '—' : rtrim(rtrim(number_format($note->valeur, 2, ',', ''), '0'), ',') . ' / ' . rtrim(rtrim(number_format($r->evaluation->bareme, 2, ',', ''), '0'), ',') }}</td>
                    <td>{{ $r->motif }}</td>
                    <td>
                        <span class="badge {{ match($r->statut) { 'EN_ATTENTE' => 'warn', 'ACCEPTEE' => 'ok', 'REJETEE' => 'off', default => '' } }}">{{ $r->statut }}</span>
                    </td>
                    <td><a class="btn light" href="{{ route('enseignant.notes.feuille', $r->evaluation_id) }}">Feuille de notes</a></td>
                </tr>
            @endforeach
        </tbody>
    </table></div>

    {{ $reclamations->links() }}
@endif
