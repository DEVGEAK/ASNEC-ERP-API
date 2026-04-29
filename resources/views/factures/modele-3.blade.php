<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $facture->code ?? 'Facture' }} — {{ $entreprise->nom_commercial ?? '' }}</title>
    @if(!$forPdf)
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Great+Vibes&display=swap" rel="stylesheet">
    @endif
    @if($forPdf && $embeddedFontsCss)<style>{!! $embeddedFontsCss !!}</style>@endif
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: {{ $forPdf ? 'Helvetica, Arial, sans-serif' : "'Plus Jakarta Sans', 'Segoe UI', Arial, sans-serif" }};
            background-color: {{ $forPdf ? '#ffffff' : '#d8dde3' }};
            color: #1a2332; font-size: 13px; line-height: 1.5;
            padding: {{ $forPdf ? '0' : '30px 15px' }};
            -webkit-font-smoothing: antialiased;
        }
        .facture {
            max-width: 880px; margin: 0 auto; background: #ffffff;
            position: relative; min-height: {{ $forPdf ? 'auto' : '1240px' }};
            {{ $forPdf ? '' : 'box-shadow: 0 12px 40px rgba(13,52,97,0.18);' }}
            overflow: hidden;
        }

        /* EN-TÊTE */
        .header { position: relative; height: {{ $forPdf ? '140px' : '200px' }}; padding: 35px 50px 0; }
        .header-bg {
            position: absolute; top: 0; left: 0; right: 0; height: 100%;
            background: {{ $palette['primary'] }};
        }
        .logo { display: flex; align-items: center; gap: 14px; position: relative; z-index: 3; }
        .logo-shield {
            width: 90px; height: 90px;
            display: flex; align-items: center; justify-content: center;
            font-size: 24px; font-weight: 800; color: #ffffff;
            overflow: hidden;
        }
        .logo-shield img { width: 100%; height: 100%; object-fit: cover; }
        .logo-text { color: white; }
        .logo-name { font-size: 22px; font-weight: 800; letter-spacing: -0.5px; line-height: 1; }
        .logo-tag { font-size: 9.5px; font-weight: 500; letter-spacing: 3px; text-transform: uppercase; opacity: 0.9; margin-top: 6px; }

        .header-contacts {
            position: absolute; top: 35px; right: 50px; z-index: 3;
            display: flex; flex-direction: column; gap: 7px;
        }
        .contact-row { display: flex; align-items: center; gap: 10px; color: white; font-size: 11.5px; font-weight: 500; }

        .invoice-panel {
            position: absolute; bottom: 0; right: 0;
            background: {{ $palette['dark'] }};
            color: white; padding: 12px 50px 12px 60px;
            font-size: 26px; font-weight: 800; letter-spacing: 5px; text-transform: uppercase;
            z-index: 4;
        }

        /* CORPS */
        .body-section { padding: {{ $forPdf ? '20px 50px 30px' : '70px 50px 130px' }}; position: relative; z-index: 2; }
        .client-meta { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 35px; }
        .section-label {
            font-size: 10px; letter-spacing: 2.5px; text-transform: uppercase;
            color: {{ $palette['primary'] }}; font-weight: 700; margin-bottom: 10px;
        }
        .client-info .name { font-size: 18px; font-weight: 700; margin-bottom: 6px; }
        .client-info .info { font-size: 12px; line-height: 1.8; color: #4a5568; }
        .meta-info { text-align: right; }
        .meta-info .row { margin-bottom: 5px; font-size: 12px; }
        .meta-info .label { color: #4a5568; margin-right: 10px; }
        .meta-info .value { font-weight: 700; }

        /* OBJET */
        .invoice-object {
            margin-bottom: 25px; padding: 18px 22px;
            background: {{ $palette['soft'] }}; border-left: 4px solid {{ $palette['primary'] }};
            border-radius: 4px;
        }
        .invoice-object .object-label { font-size: 10px; letter-spacing: 2.5px; text-transform: uppercase; color: {{ $palette['primary'] }}; font-weight: 700; margin-bottom: 6px; display: block; }
        .invoice-object .object-title { font-size: 18px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; }

        /* TABLEAU */
        table { width: 100%; border-collapse: collapse; margin-bottom: 25px; border-radius: 8px; overflow: hidden; }
        thead tr { background: {{ $palette['primary'] }}; color: white; }
        thead th { padding: 14px 16px; text-align: left; font-size: 11px; letter-spacing: 1.5px; text-transform: uppercase; font-weight: 700; }
        thead th.right { text-align: right; } thead th.center { text-align: center; }
        tbody tr { background: #ffffff; border-bottom: 1px solid #e2e8f0; }
        tbody tr:nth-child(even) { background: #f5f7fa; }
        tbody td { padding: 16px; font-size: 13px; vertical-align: middle; }
        tbody td.right { text-align: right; } tbody td.center { text-align: center; }
        tbody td .desc-title { font-weight: 600; margin-bottom: 3px; }
        tbody td .desc-sub { font-size: 11px; color: #8a96a8; }

        /* TOTAUX */
        .totals-section { display: flex; justify-content: flex-end; margin: 20px 0 30px; }
        .totals-box { min-width: 340px; }
        .totals-row { display: flex; justify-content: space-between; padding: 9px 22px; font-size: 13px; }
        .totals-row .label { color: #4a5568; font-weight: 600; }
        .totals-row .value { font-weight: 700; }
        .totals-row.divider { border-bottom: 1px solid #e2e8f0; }
        .totals-row.total {
            background: {{ $palette['primary'] }};
            color: white; padding: 16px 22px; margin-top: 10px; border-radius: 6px; font-size: 15px;
        }
        .totals-row.total .label, .totals-row.total .value { color: white; font-weight: 800; }

        /* RÈGLEMENT */
        .footer-grid { margin-top: 40px; }
        .payment-info { font-size: 11.5px; line-height: 1.8; color: #4a5568; }
        .payment-info .label-pay { font-size: 10px; letter-spacing: 2px; text-transform: uppercase; color: {{ $palette['primary'] }}; font-weight: 700; margin-bottom: 8px; display: block; }
        .payment-info .row strong { color: #1a2332; font-weight: 700; }


        /* BANDEAU LÉGAL */
        .legal-footer {
            margin-top: 40px; padding: 20px 0 8px; border-top: 2px solid {{ $palette['primary'] }};
            text-align: center; font-size: 10.5px; line-height: 1.9; color: #4a5568;
        }
        .legal-footer .legal-name { font-size: 11.5px; color: #1a2332; margin-bottom: 6px; font-weight: 600; }
        .legal-footer strong { color: {{ $palette['dark'] }}; font-weight: 800; text-transform: uppercase; }
        .legal-footer .sep { display: inline-block; margin: 0 8px; color: {{ $palette['primary'] }}; opacity: 0.6; }

        @if($forPdf)
        /* ─── DOMPDF COMPAT : Grid → Table ─── */
        .facture { overflow: visible; }
        .client-meta { display: table; width: 100%; }
        .client-meta > div { display: table-cell; vertical-align: top; width: 50%; padding-right: 15px; }
        .client-meta > div:last-child { padding-right: 0; }
        @endif
        @@media print { body { background: white; padding: 0; } .facture { box-shadow: none; } }
    </style>
</head>
<body>
<div class="facture">

    <header class="header">
        <div class="header-bg"></div>
        <div class="logo">
            <div class="logo-shield">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="Logo">
                @else
                    {{ strtoupper(substr($entreprise->nom_commercial ?? 'E', 0, 1)) }}
                @endif
            </div>
            <div class="logo-text">
                <div class="logo-name">{{ $entreprise->nom_commercial ?? '' }}</div>
                <div class="logo-tag">{{ $entreprise->raison_sociale ?? '' }}</div>
            </div>
        </div>
        <div class="header-contacts">
            @if($entreprise->telephone1)
            <div class="contact-row">{{ $entreprise->telephone1 }}@if($entreprise->telephone2) / {{ $entreprise->telephone2 }}@endif</div>
            @endif
            @if($entreprise->email)
            <div class="contact-row">{{ $entreprise->email }}</div>
            @endif
        </div>
        <div class="invoice-panel">{{ strtoupper($facture->type ?? 'facture') }}</div>
    </header>

    <div class="body-section">
        <div class="client-meta">
            <div class="client-info">
                <div class="section-label">Facturé à</div>
                <div class="name">{{ $client->nom ?? '' }}</div>
                @if(!empty($client->adresse))<div class="info">{{ $client->adresse }}</div>@endif
                @if(!empty($client->telephone))<div class="info">Tél. : {{ $client->telephone }}</div>@endif
                @if(!empty($client->email))<div class="info">{{ $client->email }}</div>@endif
                @if(!empty($client->rccm))<div class="info">RCCM : {{ $client->rccm }}</div>@endif
            </div>
            <div class="meta-info">
                <div class="section-label" style="justify-content:flex-end;">Détails</div>
                <div class="row"><span class="label">N° facture :</span><span class="value">{{ $facture->code ?? '' }}</span></div>
                <div class="row"><span class="label">Date :</span><span class="value">{{ $facture->date_facture ?? '' }}</span></div>
                <div class="row"><span class="label">Échéance :</span><span class="value">{{ $facture->date_echeance ?? '' }}</span></div>
                @if(!empty($facture->date_expedition))<div class="row"><span class="label">Expédition :</span><span class="value">{{ $facture->date_expedition }}</span></div>@endif
                @if(!empty($facture->date_livraison))<div class="row"><span class="label">Livraison :</span><span class="value">{{ $facture->date_livraison }}</span></div>@endif
            </div>
        </div>

        @if(!empty($facture->objet))
        <div class="invoice-object">
            <span class="object-label">Objet</span>
            <h2 class="object-title">{{ $facture->objet }}</h2>
        </div>
        @endif

        <table>
            <thead>
                <tr>
                    <th>N°</th><th>Description</th>
                    <th class="center">Qté</th>
                    <th class="right">P.U HT</th>
                    <th class="right">Montant HT</th>
                </tr>
            </thead>
            <tbody>
                @foreach($lignes as $i => $ligne)
                <tr>
                    <td>{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</td>
                    <td><div class="desc-title">{{ $ligne->designation ?? $ligne->description ?? '' }}</div></td>
                    <td class="center">{{ $ligne->quantite ?? '' }}</td>
                    <td class="right">{{ number_format($ligne->prix_unitaire_ht ?? 0, 0, ',', ' ') }}</td>
                    <td class="right">{{ number_format($ligne->total_ht ?? 0, 0, ',', ' ') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals-section">
            <div class="totals-box">
                <div class="totals-row"><span class="label">Sous-total HT</span><span class="value">{{ number_format($totaux['ht'], 0, ',', ' ') }} {{ $totaux['devise'] }}</span></div>
                @foreach($totaux['taxes'] as $taxe)
                <div class="totals-row divider"><span class="label">{{ $taxe['nom'] }}</span><span class="value">{{ number_format($taxe['montant'], 0, ',', ' ') }} {{ $totaux['devise'] }}</span></div>
                @endforeach
                <div class="totals-row total"><span class="label">TOTAL TTC</span><span class="value">{{ number_format($totaux['ttc'], 0, ',', ' ') }} {{ $totaux['devise'] }}</span></div>
            </div>
        </div>

        <div class="footer-grid">
            <div class="payment-info">
                <span class="label-pay">Conditions &amp; Règlement</span>
                <div class="row"><strong>Mode :</strong> {{ $facture->mode_reglement ?? 'Virement bancaire' }}</div>
                <div class="row"><strong>Échéance :</strong> {{ $facture->date_echeance ?? '30 jours nets' }}</div>
                @if($entreprise->nom_banque)<div class="row"><strong>Banque :</strong> {{ $entreprise->nom_banque }}</div>@endif
                @if($entreprise->iban)<div class="row"><strong>IBAN :</strong> {{ $entreprise->iban }}</div>@endif
                @if($entreprise->swift)<div class="row"><strong>BIC :</strong> {{ $entreprise->swift }}</div>@endif
            </div>
        </div>

        <div class="legal-footer">
            <div class="legal-name"><strong>{{ $entreprise->raison_sociale ?? $entreprise->nom_commercial ?? '' }}</strong> &mdash; {{ $entreprise->adresse ?? '' }}</div>
            <div>
                @if($entreprise->telephone1)Tél. : {{ $entreprise->telephone1 }}@if($entreprise->telephone2) / {{ $entreprise->telephone2 }}
                @endif
                @endif
                @if($entreprise->email)<span class="sep">&bull;</span>{{ $entreprise->email }}@endif
                @if($entreprise->site_web)<span class="sep">&bull;</span>{{ $entreprise->site_web }}@endif
            </div>
            <div>
                @if($entreprise->numero_registre_commerce)<strong>RCCM</strong> {{ $entreprise->numero_registre_commerce }}<span class="sep">&bull;</span>@endif
                @if($entreprise->numero_identification_fiscale)<strong>NIU</strong> {{ $entreprise->numero_identification_fiscale }}<span class="sep">&bull;</span>@endif
                @if($entreprise->capital_social)<strong>Capital</strong> {{ number_format($entreprise->capital_social, 0, ',', ' ') }} {{ $entreprise->devise ?? 'XAF' }}@endif
            </div>
        </div>
    </div>

</div>
</body>
</html>
