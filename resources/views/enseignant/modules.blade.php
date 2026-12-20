<h1>{{ $pageTitle }}</h1>

@if ($modules->isEmpty())
    <p class="muted">Aucun module ne vous est affecté pour le moment (les modules sont déduits de vos séances).</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead>
            <tr><th>Code</th><th>Module</th><th>Formation</th><th>Semestre</th><th class="num">Volume (h)</th><th class="num">Coef.</th><th class="num">Étudiants</th><th></th></tr>
        </thead>
        <tbody>
            @foreach ($modules as $m)
                <tr>
                    <td>{{ $m->code }}</td>
                    <td>{{ $m->intitule }}</td>
                    <td>{{ $m->semestre->formation->intitule }}</td>
                    <td>{{ $m->semestre->libelle }}</td>
                    <td class="num">{{ $m->volume_horaire }}</td>
                    <td class="num">{{ rtrim(rtrim(number_format($m->coefficient, 2, ',', ''), '0'), ',') }}</td>
                    <td class="num">{{ $m->inscriptions_count }}</td>
                    <td><a class="btn light" href="{{ route('enseignant.notes', ['module_id' => $m->id]) }}">Évaluations</a></td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif
