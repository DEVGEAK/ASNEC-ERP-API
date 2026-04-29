<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $facture->code ?? 'Facture' }} — {{ $entreprise->nom_commercial ?? '' }}</title>
    @if(!$forPdf)
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @endif
    @if($forPdf && $embeddedFontsCss)
    <style>{!! $embeddedFontsCss !!}</style>
    @endif
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: {{ $forPdf ? 'Helvetica, Arial, sans-serif' : "'Helvetica Neue', Arial, sans-serif" }};
            background-color: {{ $forPdf ? '#ffffff' : '#e9ecef' }};
            color: #333;
            padding: {{ $forPdf ? '0' : '30px 15px' }};
            line-height: {{ $forPdf ? '1.3' : '1.5' }};
            font-size: {{ $forPdf ? '11px' : '13px' }};
        }
        .facture {
            max-width: 800px; margin: 0 auto; background-color: #ffffff;
            padding: {{ $forPdf ? '18px 24px 90px' : '50px 60px' }};
            {{ $forPdf ? '' : 'box-shadow: 0 4px 20px rgba(0,0,0,0.08); border-radius: 4px;' }}
        }

        /* ─── EN-TÊTE ─── */
        .header { margin-bottom: {{ $forPdf ? '30px' : '50px' }}; }
        .header h1 { color: {{ $palette['primary'] }}; font-size: {{ $forPdf ? '22px' : '56px' }}; font-weight: 700; letter-spacing: -1px; }
        .logo-circle { width: 90px; height: 90px; font-weight: 700; font-size: 22px; overflow: hidden; }
        .logo-circle img { width: 100%; height: 100%; object-fit: cover; }

        /* ─── INFOS ─── */
        .info-row { margin-bottom: {{ $forPdf ? '8px' : '30px' }}; font-size: {{ $forPdf ? '11px' : '14px' }}; }
        .info-row .value strong { display: block; margin-bottom: 4px; font-weight: 700; }
        .info-row .value div { color: #5a5a5a; }

        /* ─── MÉTA GRID ─── */
        .meta-grid { margin: {{ $forPdf ? '8px 0 8px' : '40px 0 30px' }}; font-size: {{ $forPdf ? '11px' : '13px' }}; }
        .meta-grid .meta-label { font-weight: 700; color: #2c2c2c; margin-bottom: 6px; }
        .meta-grid .meta-value { color: #333; }

        /* ─── OBJET ─── */
        .additional-info { margin-bottom: {{ $forPdf ? '8px' : '30px' }}; font-size: {{ $forPdf ? '11px' : '13px' }}; }
        .additional-info .title { font-weight: 700; margin-bottom: 6px; color: #2c2c2c; }
        .additional-info .content { color: #5a5a5a; }

        /* ─── TABLEAU ─── */
        .table-wrapper { margin: {{ $forPdf ? '8px 0 10px' : '20px 0 25px' }}; }
        table { width: 100%; border-collapse: collapse; font-size: {{ $forPdf ? '11px' : '13px' }}; }
        thead { background-color: {{ $palette['primary'] }}; color: #ffffff; }
        thead th { padding: {{ $forPdf ? '7px 9px' : '14px 12px' }}; text-align: left; font-weight: 600; font-size: {{ $forPdf ? '11px' : '13px' }}; }
        thead th.right { text-align: right; }
        thead th.center { text-align: center; }
        tbody tr { border-bottom: 1px solid #e8e8e8; }
        tbody td { padding: {{ $forPdf ? '7px 9px' : '16px 12px' }}; color: #333; font-size: {{ $forPdf ? '11px' : '13px' }}; }
        tbody td.right { text-align: right; }
        tbody td.center { text-align: center; }

        /* ─── TOTAUX (commun) ─── */
        .totals { margin: {{ $forPdf ? '10px 0 12px' : '25px 0 35px' }}; }
        .totals-row.ttc { padding-top: 14px; border-top: 2px solid #e8e8e8; }
        .totals-row.ttc .totals-label,
        .totals-row.ttc .totals-value { color: {{ $palette['primary'] }}; font-weight: 700; font-size: {{ $forPdf ? '12px' : '15px' }}; }

        /* ─── CONDITIONS PAIEMENT (commun) ─── */
        .payment-terms {
            padding: {{ $forPdf ? '8px 12px' : '14px 18px' }}; background-color: {{ $palette['soft'] }};
            border-left: 3px solid {{ $palette['primary'] }};
            margin-bottom: {{ $forPdf ? '10px' : '50px' }}; font-size: {{ $forPdf ? '11px' : '13px' }};
        }
        .payment-terms .term-label { font-weight: 700; color: #2c2c2c; margin-bottom: 5px; }
        .payment-terms .term-value { color: #5a5a5a; }

        /* ─── PIED DE PAGE (commun) ─── */
        .footer { border-top: 1px solid #d0d0d0; padding-top: {{ $forPdf ? '8px' : '20px' }}; font-size: {{ $forPdf ? '9px' : '11px' }}; color: #5a5a5a; line-height: {{ $forPdf ? '1.5' : '1.7' }}; }
        .footer .footer-col strong { display: block; color: #2c2c2c; font-weight: 700; margin-bottom: 6px; font-size: 12px; }
        .footer .footer-col.bank strong { color: {{ $palette['primary'] }}; }
        .footer .bank-row .bank-label { color: #2c2c2c; font-weight: 600; }

        @if(!$forPdf)
        /* ═══ WEB UNIQUEMENT : layout flex/grid ═══ */
        .header { display: flex; justify-content: space-between; align-items: flex-start; }
        .logo-circle { display: flex; align-items: center; justify-content: center; }
        .info-row { display: flex; }
        .info-row .label { width: 110px; font-weight: 700; color: #2c2c2c; flex-shrink: 0; }
        .meta-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; }
        .totals-row { display: flex; justify-content: flex-end; padding: 8px 12px; font-size: 13px; }
        .totals-row .totals-label { width: 130px; font-weight: 700; color: #2c2c2c; text-align: left; }
        .totals-row .totals-value { width: 130px; text-align: right; color: #333; }
        .payment-terms { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        .footer { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 30px; }
        .footer .bank-row { display: flex; justify-content: space-between; margin-bottom: 2px; }
        @endif

        @if($forPdf)
        /* ═══ PDF UNIQUEMENT : layout table (dompdf compat) ═══ */
        .facture { max-width: none; margin: 0; width: 100%; }
        .header { display: table; width: 100%; margin-bottom: 14px; }
        .header > div { display: table-cell; width: 70px; vertical-align: middle; }
        .header > h1 { display: table-cell; text-align: right; vertical-align: middle; font-size: 22px; }
        .logo-circle { width: 60px; height: 60px; font-size: 15px; }
        .info-row { display: table; width: 100%; margin-bottom: 6px; }
        .info-row .label { display: table-cell; width: 65px; font-weight: 700; color: #2c2c2c; vertical-align: top; }
        .info-row .value { display: table-cell; vertical-align: top; }
        .meta-grid { display: table; width: 100%; }
        .meta-grid > div { display: table-cell; vertical-align: top; padding-right: 10px; }
        .meta-grid > div:last-child { padding-right: 0; }
        .totals-row { display: table; width: 100%; font-size: 11px; }
        .totals-row .totals-label { display: table-cell; font-weight: 700; color: #2c2c2c; padding: 3px 8px; }
        .totals-row .totals-value { display: table-cell; text-align: right; color: #333; padding: 3px 8px; }
        .payment-terms { display: table; width: 100%; padding: 8px 12px; }
        .payment-terms > div { display: table-cell; vertical-align: top; padding-right: 14px; }
        .payment-terms > div:last-child { padding-right: 0; }
        footer.footer { position: fixed; bottom: 0; left: 0; right: 0; background: #fff; border-top: 1px solid #d0d0d0; padding: 8px 24px 6px; }
        .footer { display: table; width: 100%; }
        .footer > .footer-col { display: table-cell; vertical-align: top; padding-right: 14px; }
        .footer > .footer-col:last-child { padding-right: 0; }
        .bank-row { display: block; margin-bottom: 2px; }
        .bank-row .bank-label { font-weight: 600; }
        @endif

        @@media print { body { background: #fff; padding: 0; } .facture { box-shadow: none; } }
    </style>
</head>
<body>
<div class="facture">

    <header class="header">
        <div class="logo-circle">
            @if($logoUrl)
                <img src="{{ $logoUrl }}" alt="Logo">
            @else
                {{ strtoupper(substr($entreprise->nom_commercial ?? 'E', 0, 2)) }}
            @endif
        </div>
        <h1>{{ strtoupper($facture->type ?? 'facture') }}</h1>
    </header>

    <div class="info-row">
        <div class="label">Émetteur</div>
        <div class="value">
            <strong>{{ $entreprise->nom_commercial ?? '' }}</strong>
            <div>{{ $entreprise->adresse ?? '' }}</div>
            @if($entreprise->telephone1)<div>Tél. : {{ $entreprise->telephone1 }}{{ $entreprise->telephone2 ? ' / '.$entreprise->telephone2 : '' }}</div>@endif
            @if($entreprise->email)<div>{{ $entreprise->email }}</div>@endif
            @if($entreprise->numero_registre_commerce)<div>RCCM : {{ $entreprise->numero_registre_commerce }}</div>@endif
            @if($entreprise->numero_identification_fiscale)<div>NIU : {{ $entreprise->numero_identification_fiscale }}</div>@endif
        </div>
    </div>

    <div class="info-row">
        <div class="label">Remis À</div>
        <div class="value">
            <strong>{{ $client->nom ?? '' }}</strong>
            @if(!empty($client->adresse))<div>{{ $client->adresse }}</div>@endif
            @if(!empty($client->telephone))<div>Tél. : {{ $client->telephone }}</div>@endif
            @if(!empty($client->email))<div>{{ $client->email }}</div>@endif
            @if(!empty($client->rccm))<div>RCCM : {{ $client->rccm }}</div>@endif
        </div>
    </div>

    <div class="meta-grid">
        <div class="meta-item">
            @if(!empty($facture->date_proposition))
            <div class="meta-label">Date de proposition</div>
            <div class="meta-value">{{ $facture->date_proposition }}</div>
            @else
            <div class="meta-label">Date de facturation</div>
            <div class="meta-value">{{ $facture->date_facture ?? '' }}</div>
            @endif
        </div>
        <div class="meta-item">
            <div class="meta-label">Numéro de facture</div>
            <div class="meta-value">{{ $facture->code ?? '' }}</div>
        </div>
        @if(!empty($facture->date_expedition))
        <div class="meta-item">
            <div class="meta-label">Date d'expédition</div>
            <div class="meta-value">{{ $facture->date_expedition }}</div>
        </div>
        @endif
        @if(!empty($facture->date_livraison))
        <div class="meta-item">
            <div class="meta-label">Date de livraison</div>
            <div class="meta-value">{{ $facture->date_livraison }}</div>
        </div>
        @endif
    </div>

    @if(!empty($facture->objet))
    <div class="additional-info">
        <div class="title">Objet :</div>
        <div class="content">{{ $facture->objet }}</div>
    </div>
    @endif

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Description</th>
                    <th class="center">Quantité</th>
                    <th class="right">Prix unitaire HT</th>
                    <th class="right">Total HT</th>
                </tr>
            </thead>
            <tbody>
                @foreach($lignes as $ligne)
                <tr>
                    <td>{{ $ligne->designation ?? $ligne->description ?? '' }}</td>
                    <td class="center">{{ $ligne->quantite ?? '' }}</td>
                    <td class="right">{{ number_format($ligne->prix_unitaire_ht ?? 0, 0, ',', ' ') }} {{ $totaux['devise'] }}</td>
                    <td class="right">{{ number_format($ligne->total_ht ?? 0, 0, ',', ' ') }} {{ $totaux['devise'] }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="totals">
        <div class="totals-row">
            <div class="totals-label">Total HT</div>
            <div class="totals-value">{{ number_format($totaux['ht'], 0, ',', ' ') }} {{ $totaux['devise'] }}</div>
        </div>
        @foreach($totaux['taxes'] as $taxe)
        <div class="totals-row">
            <div class="totals-label">{{ $taxe['nom'] }}</div>
            <div class="totals-value">{{ number_format($taxe['montant'], 0, ',', ' ') }} {{ $totaux['devise'] }}</div>
        </div>
        @endforeach
        <div class="totals-row ttc">
            <div class="totals-label">Total TTC</div>
            <div class="totals-value">{{ number_format($totaux['ttc'], 0, ',', ' ') }} {{ $totaux['devise'] }}</div>
        </div>
    </div>

    @if(!empty($facture->condition_reglement) || !empty($facture->moyen_paiement))
    <div class="payment-terms">
        @if(!empty($facture->condition_reglement))
        <div class="term-block">
            <div class="term-label">Condition de règlement</div>
            <div class="term-value">{{ $facture->condition_reglement }}</div>
        </div>
        @endif
        @if(!empty($facture->moyen_paiement))
        <div class="term-block">
            <div class="term-label">Moyen de paiement</div>
            <div class="term-value">{{ $facture->moyen_paiement }}</div>
        </div>
        @endif
    </div>
    @endif

    <footer class="footer">
        <div class="footer-col">
            <strong>{{ $entreprise->raison_sociale ?? $entreprise->nom_commercial ?? '' }}</strong>
            {{ $entreprise->adresse ?? '' }}<br>
            @if($entreprise->numero_registre_commerce)RCCM : {{ $entreprise->numero_registre_commerce }}<br>@endif
            @if($entreprise->numero_identification_fiscale)NIU : {{ $entreprise->numero_identification_fiscale }}@endif
        </div>
        <div class="footer-col">
            <strong>Coordonnées</strong>
            @if($entreprise->telephone1)Téléphone : {{ $entreprise->telephone1 }}<br>@endif
            @if($entreprise->telephone2)Mobile : {{ $entreprise->telephone2 }}<br>@endif
            @if($entreprise->email)E-mail : {{ $entreprise->email }}<br>@endif
            @if($entreprise->site_web){{ $entreprise->site_web }}@endif
        </div>
        <div class="footer-col bank">
            <strong>Détails bancaires</strong>
            @if($entreprise->nom_banque)
            <div class="bank-row"><span class="bank-label">Banque</span><span>{{ $entreprise->nom_banque }}</span></div>
            @endif
            @if($entreprise->iban)
            <div class="bank-row"><span class="bank-label">IBAN</span><span>{{ $entreprise->iban }}</span></div>
            @endif
            @if($entreprise->swift)
            <div class="bank-row"><span class="bank-label">BIC/Swift</span><span>{{ $entreprise->swift }}</span></div>
            @endif
        </div>
    </footer>

</div>
</body>
</html>
