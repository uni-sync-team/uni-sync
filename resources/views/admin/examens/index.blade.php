@php($fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', ''), '0'), ','))
<h1>Examens</h1>

<div class="bar">
    <form action="{{ route('admin.examens.index') }}" method="get">
        <label class="sr" for="module">Module</label>
        <select id="module" name="module">
            <option value="">Tous les modules</option>
            @foreach ($modules as $m)
                <option value="{{ $m->id }}" @selected($moduleId === $m->id)>{{ $m->code }} – {{ $m->intitule }}</option>
            @endforeach
        </select>
        <label class="sr" for="type">Type</label>
        <select id="type" name="type">
            <option value="">Tous les types</option>
            @foreach ($types as $t)
                <option value="{{ $t }}" @selected($type === $t)>{{ $t }}</option>
            @endforeach
        </select>
        <button class="btn light" type="submit">Filtrer</button>
    </form>
    <a class="btn" href="{{ route('admin.examens.create') }}">Nouvel examen</a>
</div>

@if ($examens->isEmpty())
    <p>Aucun examen trouvé.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>Date</th><th>Module</th><th>Type</th><th class="num">Barème</th><th class="num">Coef.</th><th class="num">Notes</th><th></th></tr></thead>
        <tbody>
            @foreach ($examens as $x)
                <tr>
                    <td>{{ $x->date_evaluation?->format('d/m/Y') ?? '—' }}</td>
                    <td>{{ $x->module->code }} – {{ $x->module->intitule }}<br><span class="muted">{{ $x->module->semestre->formation->intitule }}</span></td>
                    <td>{{ $x->type }}</td>
                    <td class="num">{{ $fmt($x->bareme) }}</td>
                    <td class="num">{{ $fmt($x->coefficient) }}</td>
                    <td class="num">{{ $x->notes_count }}</td>
                    <td>
                        <a href="{{ route('admin.resultats.notes', $x) }}">Notes</a> ·
                        <a href="{{ route('admin.examens.edit', $x) }}">Modifier</a> ·
                        <form class="inline-form" action="{{ route('admin.examens.destroy', $x) }}" method="post" onsubmit="return confirm('Supprimer cet examen ?');">
                            @csrf @method('DELETE')
                            <button class="linklike" type="submit">Supprimer</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif
