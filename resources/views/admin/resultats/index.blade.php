<h1>Résultats</h1>

<div class="bar">
    <form action="{{ route('admin.resultats.index') }}" method="get">
        <label class="sr" for="semestre">Semestre</label>
        <select id="semestre" name="semestre" required>
            <option value="">— choisir un semestre —</option>
            @foreach ($semestres as $s)
                <option value="{{ $s->id }}" @selected($semestreId === $s->id)>{{ $s->formation->intitule }} – {{ $s->libelle }}</option>
            @endforeach
        </select>
        <button class="btn light" type="submit">Afficher</button>
    </form>

    @if ($semestreId)
        <form action="{{ route('admin.resultats.calculer') }}" method="post">
            @csrf
            <input type="hidden" name="semestre_id" value="{{ $semestreId }}">
            <button class="btn" type="submit">Calculer les résultats</button>
        </form>
    @endif
</div>

@if (! $semestreId)
    <p class="hint">Choisissez un semestre pour voir les moyennes et décisions. Les notes se saisissent depuis la page <a href="{{ route('admin.examens.index') }}">Examens</a>.</p>
@elseif ($resultats->isEmpty())
    <p>Aucun résultat pour ce semestre. Saisissez des notes puis cliquez sur « Calculer les résultats ».</p>
@else
    <p class="hint">Moyenne pondérée par les coefficients des modules ; validé à partir de {{ rtrim(rtrim(number_format($seuil, 2, ',', ''), '0'), ',') }}/20.</p>
    <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>CNE</th><th>Nom</th><th>Prénom</th><th class="num">Moyenne /20</th><th>Décision</th></tr></thead>
        <tbody>
            @foreach ($resultats as $r)
                <tr>
                    <td>{{ $r->etudiant->cne }}</td>
                    <td>{{ $r->etudiant->nom }}</td>
                    <td>{{ $r->etudiant->prenom }}</td>
                    <td class="num">{{ $r->moyenne !== null ? number_format($r->moyenne, 2, ',', '') : '—' }}</td>
                    <td><span class="badge{{ $r->decision === 'VALIDE' ? '' : ' off' }}">{{ match ($r->decision) { 'VALIDE' => 'Validé', 'NON_VALIDE' => 'Non validé', 'AJOURNE' => 'Ajourné', default => '—' } }}</span></td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif
