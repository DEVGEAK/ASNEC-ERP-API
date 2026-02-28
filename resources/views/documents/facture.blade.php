<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Facture {{ $facture->code ?? '#'.$facture->id }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 11px;
            color: #1a1a1a;
            background: #fff;
        }

        a { color: #1a3a8b; text-decoration: none; }

        .page { padding: 30px 35px; }

        /* ── HEADER ── */
        .emetteur-label {
            font-size: 8px;
            color: #999;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .emetteur-line {
            border-bottom: 1px solid #ccc;
            margin-bottom: 6px;
        }
        .company-city  { font-size: 10px; color: #555; margin-bottom: 2px; }
        .company-name  { font-size: 13px; font-weight: bold; color: #1a1a1a; margin-bottom: 2px; }
        .company-info  { font-size: 10px; color: #555; margin-bottom: 1px; }
        .company-link  { font-size: 10px; color: #1a3a8b; margin-bottom: 1px; }

        .doc-type {
            font-size: 26px;
            font-weight: bold;
            color: #1a3a8b;
            text-align: right;
            letter-spacing: 2px;
            margin-bottom: 10px;
        }

        /* Table infos (DATE/REF/ID CLIENT) */
        .info-table { width: 100%; border-collapse: collapse; }
        .info-table tr td {
            padding: 6px 10px;
            font-size: 11px;
            border: 1px solid #ddd;
        }
        .info-table tr td:first-child {
            background: #1a3a8b;
            color: #fff;
            font-weight: bold;
            width: 40%;
            text-align: center;
        }
        .info-table tr td:last-child {
            background: #fff;
            color: #1a1a1a;
            text-align: right;
        }

        /* ── REMIT À ── */
        .remit-label {
            font-size: 8px;
            color: #999;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .remit-line   { border-bottom: 1px solid #ccc; margin-bottom: 8px; }
        .remit-name   { font-size: 12px; font-weight: bold; color: #1a1a1a; margin-bottom: 3px; }
        .remit-detail { font-size: 10px; color: #555; margin-bottom: 2px; }

        /* ── TITRE ── */
        .facture-titre {
            font-size: 12px;
            font-weight: bold;
            color: #1a1a1a;
            margin: 16px 0 6px 0;
        }

        /* ── CURRENCY NOTE ── */
        .currency-note {
            text-align: right;
            font-size: 9px;
            color: #888;
            margin-bottom: 4px;
            font-style: italic;
        }

        /* ── TABLE PRESTATIONS ── */
        .prestations-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .prestations-table thead tr { background: #1a3a8b; }
        .prestations-table thead th {
            padding: 9px 12px;
            color: #fff;
            font-size: 11px;
            font-weight: bold;
            text-align: left;
        }
        .prestations-table thead th.center { text-align: center; }
        .prestations-table thead th.right  { text-align: right; }

        .prestations-table tbody tr { border-bottom: 1px solid #e8e8e8; }
        .prestations-table tbody td {
            padding: 8px 12px;
            vertical-align: top;
            font-size: 11px;
        }
        .prestations-table tbody td.center { text-align: center; }
        .prestations-table tbody td.right  { text-align: right; }

        .ligne-nom    { font-weight: bold; margin-bottom: 3px; }
        .ligne-detail { font-size: 10px; color: #555; line-height: 1.6; }
        .ligne-taxe   { font-size: 9px; color: #1a3a8b; margin-top: 3px; font-style: italic; }

        /* ── TOTAUX ── */
        .totaux-table {
            width: 260px;
            border-collapse: collapse;
            margin-left: auto;
            margin-bottom: 24px;
        }
        .totaux-table tr td {
            padding: 5px 12px;
            font-size: 11px;
            border-bottom: 1px solid #f0f0f0;
        }
        .totaux-table tr td:first-child { text-align: right; color: #555; }
        .totaux-table tr td:last-child  { text-align: right; font-weight: bold; color: #1a1a1a; min-width: 100px; }
        .totaux-table tr.row-total {
            background: #1a3a8b;
        }
        .totaux-table tr.row-total td {
            color: #fff !important;
            font-size: 12px;
            font-weight: bold;
            padding: 8px 12px;
            border-bottom: none;
        }
        .totaux-table tr.row-reduction td:first-child { color: #dc2626; }
        .totaux-table tr.row-reduction td:last-child  { color: #dc2626; }

        /* ── NOTE ── */
        .note-box {
            border-left: 3px solid #1a3a8b;
            padding: 10px 14px;
            background: #f0f4ff;
            margin-bottom: 20px;
            font-size: 10px;
            color: #555;
            white-space: pre-wrap;
        }

        /* ── FOOTER ── */
        .footer {
            border-top: 1px solid #ddd;
            padding-top: 10px;
            text-align: center;
            color: #888;
            font-size: 9px;
            line-height: 1.8;
            margin-top: 20px;
        }
    </style>
</head>
<body>
<div class="page">

@php
    /* ── Calculs des taxes ── */
    $taxesMap = [];

    foreach ($facture->facture_prestations ?? [] as $ligne) {
        foreach ($ligne->taxes ?? [] as $taxeRecord) {
            // Taxes parentes uniquement (is_parent = true)
            if ($taxeRecord->is_parent) {
                $key = 'taxe_' . $taxeRecord->taxe_id;
                $nom = $taxeRecord->taxe?->nom_taxe
                    ?? $taxeRecord->taxe?->libelle
                    ?? "Taxe {$taxeRecord->taux}%";

                if (!isset($taxesMap[$key])) {
                    $taxesMap[$key] = ['nom' => $nom, 'montant' => 0, 'taux' => $taxeRecord->taux];
                }
                $taxesMap[$key]['montant'] += $taxeRecord->montant_taxe;

                // Taxes enfants
                foreach ($taxeRecord->enfantsTaxes ?? [] as $enfant) {
                    $keyE = 'taxe_' . $enfant->taxe_id;
                    $nomE = $enfant->taxe?->nom_taxe
                        ?? $enfant->taxe?->libelle
                        ?? "Taxe {$enfant->taux}%";

                    if (!isset($taxesMap[$keyE])) {
                        $taxesMap[$keyE] = ['nom' => $nomE, 'montant' => 0, 'taux' => $enfant->taux];
                    }
                    $taxesMap[$keyE]['montant'] += $enfant->montant_taxe;
                }
            }
        }
    }

    // Montant HT
    $montantHT = $facture->montant_ht
        ?? $facture->facture_prestations->sum('montant_prestation');

    $totalTaxes = array_sum(array_column($taxesMap, 'montant'));
    $montantTTC = $facture->montant_ttc ?? ($montantHT + $totalTaxes);
    $montantFinal = $facture->montant_a_payer ?? $montantTTC;

    // Infos client
    $clientNom     = $facture->tiers?->raison_sociale ?? $facture->lead?->entreprise ?? $facture->lead?->nom_complet ?? '—';
    $clientCode    = $facture->tiers?->code ?? ($facture->lead ? 'LEAD-' . $facture->lead->id : '—');
    $clientAdresse = $facture->tiers?->adresse ?? $facture->lead?->adresse ?? null;
    $clientEmail   = $facture->tiers?->email   ?? $facture->lead?->email   ?? null;
    $clientTel     = $facture->tiers?->telephone ?? $facture->lead?->telephone ?? null;
@endphp

    {{-- ══ HEADER ══ --}}
    <table style="width:100%; border-collapse:collapse; margin-bottom:22px;">
        <tr>
            {{-- Gauche : Logo + Émetteur --}}
            <td style="width:50%; vertical-align:top; padding-right:20px;">
                <img
                    src="{{ public_path('images/logo-asnec.png') }}"
                    style="width:65px; height:65px; margin-bottom:10px; display:block;"
                    alt="ASNEC-IT"
                />
                <div class="emetteur-label">Émetteur</div>
                <div class="emetteur-line"></div>
                <div class="company-city">Brazzaville, République du Congo</div>
                <div class="company-name">ASNEC-IT</div>
                <div class="company-info">12 Rue NVOUKANI, DIATA</div>
                <div class="company-info">(00242) 06 428 98 39 / 06 685 72 57</div>
                <div class="company-link">servicesclients@asnecit.com</div>
                <div class="company-link">www.asnecit.com</div>
            </td>

            {{-- Droite : FACTURE + table infos --}}
            <td style="width:50%; vertical-align:top;">
                <div class="doc-type">FACTURE</div>
                <table class="info-table">
                    <tr>
                        <td>DATE</td>
                        <td>
                            @if($facture->date_facture)
                                {{ \Carbon\Carbon::parse($facture->date_facture)->format('d/m/Y') }}
                            @else
                                {{ now()->format('d/m/Y') }}
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td>REF</td>
                        <td>{{ $facture->code ?? 'FAC-'.$facture->id }}</td>
                    </tr>
                    <tr>
                        <td>ID CLIENT</td>
                        <td>{{ $clientCode }}</td>
                    </tr>
                    @if($facture->modeReglement)
                    <tr>
                        <td>MODE RÈGLEMENT</td>
                        <td>{{ $facture->modeReglement->libelle ?? $facture->modeReglement->nom ?? '—' }}</td>
                    </tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>

    {{-- ══ REMIT À ══ --}}
    <div class="remit-label">Remit à</div>
    <div class="remit-line"></div>
    <div class="remit-name">{{ $clientNom }}</div>
    @if($clientAdresse)<div class="remit-detail">{{ $clientAdresse }}</div>@endif
    @if($clientEmail)<div class="remit-detail">{{ $clientEmail }}</div>@endif
    @if($clientTel)<div class="remit-detail">{{ $clientTel }}</div>@endif

    {{-- ══ TITRE ══ --}}
    @if($facture->titre)
        <div class="facture-titre">{{ strtoupper($facture->titre) }}</div>
    @endif

    {{-- ══ TABLE PRESTATIONS ══ --}}
    <div class="currency-note">Exprimé en FCFA</div>

    <table class="prestations-table">
        <thead>
            <tr>
                <th style="width:55%;">Description</th>
                <th class="center" style="width:10%;">Qté</th>
                <th class="right" style="width:35%;">Prix total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($facture->facture_prestations ?? [] as $ligne)
            @php
                // Collecter les noms de taxes de cette ligne (parentes uniquement)
                $taxesLigne = [];
                foreach ($ligne->taxes ?? [] as $taxeRecord) {
                    if ($taxeRecord->is_parent) {
                        $nom = $taxeRecord->taxe?->nom_taxe ?? $taxeRecord->taxe?->libelle ?? "Taxe {$taxeRecord->taux}%";
                        $taxesLigne[] = "{$nom} ({$taxeRecord->taux}%)";
                        foreach ($taxeRecord->enfantsTaxes ?? [] as $enfant) {
                            $nomE = $enfant->taxe?->nom_taxe ?? $enfant->taxe?->libelle ?? "Taxe {$enfant->taux}%";
                            $taxesLigne[] = "{$nomE} ({$enfant->taux}%)";
                        }
                    }
                }
            @endphp
            <tr>
                <td>
                    <div class="ligne-nom">
                        {{ $ligne->prestation?->nom ?? $ligne->prestation?->libelle ?? $ligne->prestation?->designation ?? 'Prestation' }}
                    </div>
                    @if($ligne->contenu)
                        @foreach(explode("\n", trim($ligne->contenu)) as $l)
                            @if(trim($l))
                                <div class="ligne-detail">{{ trim($l) }}</div>
                            @endif
                        @endforeach
                    @endif
                    @if(count($taxesLigne) > 0)
                        <div class="ligne-taxe">{{ implode(' + ', $taxesLigne) }}</div>
                    @endif
                </td>
                <td class="center">{{ $ligne->quantity }}</td>
                <td class="right">{{ number_format($ligne->montant_prestation, 0, ',', ' ') }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="3" style="text-align:center; color:#aaa; padding:20px; font-style:italic;">
                    Aucune prestation renseignée
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    {{-- ══ TOTAUX ══ --}}
    <table class="totaux-table">
        <tr>
            <td>TOTAL HT</td>
            <td>{{ number_format($montantHT, 0, ',', ' ') }}</td>
        </tr>

        {{-- Une ligne par taxe --}}
        @foreach($taxesMap as $taxe)
        <tr>
            <td>{{ strtoupper($taxe['nom']) }}</td>
            <td>{{ number_format($taxe['montant'], 0, ',', ' ') }}</td>
        </tr>
        @endforeach

        @if($facture->montant_reduction && $facture->montant_reduction > 0)
        <tr class="row-reduction">
            <td>RÉDUCTION</td>
            <td>- {{ number_format($facture->montant_reduction, 0, ',', ' ') }}</td>
        </tr>
        @endif

        <tr class="row-total">
            <td>TOTAL</td>
            <td>{{ number_format($montantFinal, 0, ',', ' ') }}</td>
        </tr>
    </table>

    {{-- ══ NOTE PUBLIQUE ══ --}}
    @if($facture->note_public)
    <div class="note-box">{{ $facture->note_public }}</div>
    @endif

    {{-- ══ FOOTER ══ --}}
    <div class="footer">
        <div>ASNEC-IT AU CAPITAL 2.000.000 FCFA</div>
        <div>RCCM : CG-BZV-01-2022-A10-00313, SCIEN : 1930321, SCIET : 1930321011, UBA-BANK : 90701600187</div>
        <div>Tel : +242 06 685 72 57 / 06 669 46 21 &nbsp;|&nbsp; www.asnecit.com</div>
    </div>

</div>
</body>
</html>
