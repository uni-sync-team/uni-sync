@php($labels = [
    \App\Models\ReclamationNote::STATUT_EN_ATTENTE => ['En attente', 'warn'],
    \App\Models\ReclamationNote::STATUT_ACCEPTEE   => ['Acceptée', 'ok'],
    \App\Models\ReclamationNote::STATUT_REJETEE    => ['Rejetée', 'off'],
])
@php($num = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'))
<h1>Réclamations</h1>

<form class="filters" action="{{ route('admin.reclamations.index') }}" method="get" role="search">
    <div><label for="q">Rechercher</label><input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Étudiant, CNE ou module"></div>
    <div><label for="statut">Statut</label>
        <select id="statut" name="statut">
            <option value="">Tous</option>
            @foreach ($labels as $value => [$text])
                <option value="{{ $value }}" @selected($filters['statut'] === $value)>{{ $text }}</option>
            @endforeach
        </select></div>
    <button class="btn light" type="submit">Filtrer</button>
    <a class="btn light" href="{{ route('admin.reclamations.index') }}">Réinitialiser</a>
</form>

<p class="hint">{{ $rows->total() }} réclamation(s). Elles sont en principe traitées par l’enseignant du module ; l’administrateur peut intervenir. La décision est définitive et notifie l’étudiant.</p>

@if ($rows->isEmpty())
    <p>Aucune réclamation trouvée.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>Étudiant</th><th>Évaluation</th><th>Note</th><th>Motif</th><th>Statut</th><th></th></tr></thead>
        <tbody>
            @foreach ($rows as $r)
                @php([$text, $cls] = $labels[$r->statut] ?? [$r->statut, ''])
                @php($note = $r->note())
                <tr>
                    <td>{{ $r->etudiant->prenom }} {{ $r->etudiant->nom }}<br><small class="muted">{{ $r->etudiant->cne }}</small></td>
                    <td>{{ $r->evaluation->module->code }} – {{ $r->evaluation->module->intitule }}<br><small class="muted">{{ $r->evaluation->type }}@if ($r->evaluation->date_evaluation) · {{ $r->evaluation->date_evaluation->format('d/m/Y') }}@endif</small></td>
                    <td>{{ $note?->valeur !== null ? $num($note->valeur) . ' / ' . $num($r->evaluation->bareme) : '—' }}</td>
                    <td><details><summary>{{ \Illuminate\Support\Str::limit((string) $r->motif, 60) }}</summary><p>{!! nl2br(e((string) $r->motif)) !!}</p></details></td>
                    <td><span class="badge {{ $cls }}">{{ $text }}</span></td>
                    <td>
                        @if ($r->statut === \App\Models\ReclamationNote::STATUT_EN_ATTENTE)
                            <div class="row-actions">
                                <form class="inline" action="{{ route('admin.reclamations.accepter', $r) }}" method="post" onsubmit="return confirm('Accepter cette réclamation ?')">
                                    @csrf
                                    <button class="btn" type="submit">Accepter</button>
                                </form>
                                <form class="inline" action="{{ route('admin.reclamations.rejeter', $r) }}" method="post" onsubmit="return confirm('Rejeter cette réclamation ?')">
                                    @csrf
                                    <button class="btn light" type="submit">Rejeter</button>
                                </form>
                            </div>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif

{{ $rows->links() }}
