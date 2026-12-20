<h1>{{ $pageTitle }}</h1>

@if (empty($resultats))
    <p class="muted">Aucun résultat pour le moment.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead>
            <tr>
                <th>Semestre</th>
                <th>Moyenne</th>
                <th>Décision</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($resultats as $resultat)
                <tr>
                    <td>{{ $resultat->semestre->libelle ?? 'Semestre ' . ($resultat->semestre->numero ?? '—') }}</td>
                    <td class="num">{{ $resultat->moyenne !== null ? number_format($resultat->moyenne, 2) : '—' }}</td>
                    <td>
                        @php
                            $decisionClass = match($resultat->decision) {
                                'VALIDE' => 'ok',
                                'NON_VALIDE', 'AJOURNE' => 'warn',
                                default => ''
                            };
                        @endphp
                        <span class="badge {{ $decisionClass }}">{{ $resultat->decision }}</span>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif