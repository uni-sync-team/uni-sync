@php($fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', ''), '0'), ','))
<h1>{{ $pageTitle }}</h1>

<form class="bar" action="{{ route('enseignant.notes') }}" method="get">
    <div>
        <label class="sr" for="module_id">Module</label>
        <select id="module_id" name="module_id" onchange="this.form.submit()">
            <option value="0">Tous mes modules</option>
            @foreach ($modules as $m)
                <option value="{{ $m->id }}" @selected($m->id === $moduleId)>{{ $m->code }} – {{ $m->intitule }}</option>
            @endforeach
        </select>
    </div>
</form>

@if ($evaluations->isEmpty())
    <p class="muted">Aucune évaluation pour vos modules. Les évaluations sont créées par l'administration.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead>
            <tr><th>Date</th><th>Module</th><th>Type</th><th class="num">Barème</th><th class="num">Coef.</th><th class="num">Notes saisies</th><th></th></tr>
        </thead>
        <tbody>
            @foreach ($evaluations as $e)
                <tr>
                    <td>{{ $e->date_evaluation?->format('d/m/Y') ?? '—' }}</td>
                    <td>{{ $e->module->code }} – {{ $e->module->intitule }}</td>
                    <td>{{ $e->type }}</td>
                    <td class="num">{{ $fmt($e->bareme) }}</td>
                    <td class="num">{{ $fmt($e->coefficient) }}</td>
                    <td class="num">{{ $e->notes_count }}</td>
                    <td><a class="btn light" href="{{ route('enseignant.notes.feuille', $e) }}">Saisir / modifier</a></td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif
