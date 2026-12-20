<h1>Séances</h1>

<form class="filter-row" action="{{ route('admin.seances.index') }}" method="get">
    <div>
        <label for="module_id">Module</label>
        <select id="module_id" name="module_id">
            <option value="">Tous</option>
            @foreach ($modules as $m)
                <option value="{{ $m->id }}" @selected($filters['module_id'] === $m->id)>{{ $m->code }} – {{ $m->intitule }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="enseignant_id">Enseignant</label>
        <select id="enseignant_id" name="enseignant_id">
            <option value="">Tous</option>
            @foreach ($enseignants as $e)
                <option value="{{ $e->id }}" @selected($filters['enseignant_id'] === $e->id)>{{ $e->nom }} {{ $e->prenom }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="salle_id">Salle</label>
        <select id="salle_id" name="salle_id">
            <option value="">Toutes</option>
            @foreach ($salles as $s)
                <option value="{{ $s->id }}" @selected($filters['salle_id'] === $s->id)>{{ $s->nom }}</option>
            @endforeach
        </select>
    </div>
    <div><label for="du">Du</label><input id="du" name="du" type="date" value="{{ $filters['du'] }}"></div>
    <div><label for="au">Au</label><input id="au" name="au" type="date" value="{{ $filters['au'] }}"></div>
    <button class="btn" type="submit">Filtrer</button>
    <a class="btn light" href="{{ route('admin.seances.index') }}">Réinitialiser</a>
</form>

<div class="bar">
    <span class="hint">{{ $seances->total() }} séance(s).</span>
    <a class="btn" href="{{ route('admin.seances.create') }}">Nouvelle séance</a>
</div>

@if ($seances->isEmpty())
    <p>Aucune séance ne correspond à ces critères.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>Date</th><th>Horaire</th><th>Module</th><th>Type</th><th>Enseignant</th><th>Salle</th><th></th></tr></thead>
        <tbody>
            @foreach ($seances as $s)
                <tr>
                    <td>{{ $s->date_debut->format('d/m/Y') }}</td>
                    <td>{{ $s->date_debut->format('H:i') }} – {{ $s->date_fin->format('H:i') }}</td>
                    <td>{{ $s->module->code }} – {{ $s->module->intitule }}</td>
                    <td>{{ $s->type_seance ?: '—' }}</td>
                    <td>{{ $s->enseignant->nom }} {{ $s->enseignant->prenom }}</td>
                    <td>{{ $s->salle->nom }}</td>
                    <td>
                        <a href="{{ route('admin.seances.edit', $s) }}">Modifier</a> ·
                        <form class="inline-form" action="{{ route('admin.seances.destroy', $s) }}" method="post" onsubmit="return confirm('Supprimer cette séance ?');">
                            @csrf @method('DELETE')
                            <button class="linklike" type="submit">Supprimer</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif

{{ $seances->links() }}
