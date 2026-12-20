<h1>{{ $pageTitle }}</h1>

@if ($byWeek->isEmpty())
    <p class="muted">Aucune séance programmée pour le moment.</p>
@else
    @foreach ($byWeek as $weekStart => $semaine)
        <h2>Semaine du {{ \Carbon\Carbon::parse($weekStart)->locale('fr_FR')->isoFormat('D MMMM YYYY') }}</h2>
        <div class="tbl-wrap"><table class="tbl">
            <thead><tr><th>Jour</th><th>Horaire</th><th>Module</th><th>Type</th><th>Salle</th></tr></thead>
            <tbody>
                @foreach ($semaine as $s)
                    <tr>
                        <td>{{ $s->date_debut->locale('fr_FR')->isoFormat('dddd') }} {{ $s->date_debut->format('d/m/Y') }}</td>
                        <td>{{ $s->date_debut->format('H:i') }} – {{ $s->date_fin->format('H:i') }}</td>
                        <td>{{ $s->module->code }} – {{ $s->module->intitule }}</td>
                        <td>{{ $s->type_seance ?? '—' }}</td>
                        <td>{{ $s->salle->nom }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
    @endforeach
@endif
