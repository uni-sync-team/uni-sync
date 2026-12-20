@php($fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', ''), '0'), ','))
<h1>{{ $pageTitle }}</h1>

<p class="hint">
    {{ $examen->module->intitule }} – {{ $examen->module->semestre->formation->intitule }}
    · barème {{ $fmt($examen->bareme) }}
    · coef. {{ $fmt($examen->coefficient) }}
    @if ($examen->date_evaluation) · {{ $examen->date_evaluation->format('d/m/Y') }} @endif
    @if ($stats && (int) $stats->nb_notes > 0)
        <br>Statistiques : {{ (int) $stats->nb_notes }} note(s), moyenne {{ $fmt($stats->moyenne) }}, min {{ $fmt($stats->minimum) }}, max {{ $fmt($stats->maximum) }}
    @endif
</p>

<form class="bar" action="{{ route('enseignant.notes.feuille', $examen) }}" method="get">
    <div>
        <label class="sr" for="session">Session</label>
        <select id="session" name="session" onchange="this.form.submit()">
            @foreach ($sessions as $s)
                <option value="{{ $s }}" @selected($s === $session)>{{ ucfirst(strtolower($s)) }}</option>
            @endforeach
        </select>
    </div>
    <a class="btn light" href="{{ route('enseignant.notes', ['module_id' => $examen->module_id]) }}">Retour aux évaluations</a>
</form>

@if ($rows->isEmpty())
    <p>Aucun étudiant avec une inscription validée dans cette formation.</p>
@else
    <form action="{{ route('enseignant.notes.feuille.save', $examen) }}" method="post" novalidate>
        @csrf
        <input type="hidden" name="session" value="{{ $session }}">

        <div class="tbl-wrap"><table class="tbl">
            <thead><tr><th>CNE</th><th>Nom</th><th>Prénom</th><th class="num">Note /{{ $fmt($examen->bareme) }}</th></tr></thead>
            <tbody>
                @foreach ($rows as $r)
                    @php($cur = $override[$r->id] ?? $r->valeur)
                    @php($cur = $cur === null ? '' : (is_numeric($cur) ? $fmt($cur) : (string) $cur))
                    <tr>
                        <td>{{ $r->cne }}</td>
                        <td>{{ $r->nom }}</td>
                        <td>{{ $r->prenom }}</td>
                        <td class="num">
                            <label class="sr" for="note-{{ $r->id }}">Note de {{ $r->nom }} {{ $r->prenom }}</label>
                            <input class="note" id="note-{{ $r->id }}" name="notes[{{ $r->id }}]" type="text" inputmode="decimal" value="{{ $cur }}" autocomplete="off">
                            @if (isset($rowErrors[$r->id]))
                                <p class="err" role="alert">{{ $rowErrors[$r->id] }}</p>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>

        <p class="hint">Laisser une case vide n'efface pas une note existante.</p>
        <div class="actions"><button class="btn" type="submit">Enregistrer les notes</button></div>
    </form>
@endif
