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
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=Manrope:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    @endif
    @if($forPdf && $embeddedFontsCss)<style>{!! $embeddedFontsCss !!}</style>@endif
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: {{ $forPdf ? 'Helvetica, Arial, sans-serif' : "'Manrope', 'Segoe UI', Arial, sans-serif" }};
            background-color: {{ $forPdf ? '#ffffff' : '#d8d4d0' }};
            color: #2a2622; font-size: 13px; line-height: 1.5;
            padding: {{ $forPdf ? '0' : '30px 15px' }};
        }
        .facture {
            max-width: 740px; margin: 0 auto; background: #ffffff;
            padding: {{ $forPdf ? '35px 45px' : '55px 65px 50px' }};
            {{ $forPdf ? '' : 'box-shadow: 0 12px 40px rgba(42,38,34,0.18);' }}
            min-height: {{ $forPdf ? 'auto' : '1050px' }};
        }

        /* EN-TÊTE */
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 35px; gap: 30px; }
        .brand { display: flex; align-items: center; gap: 16px; flex-shrink: 0; }
        .brand-circle {
            width: 90px; height: 90px;
            display: flex; align-items: center; justify-content: center;
            font-family: 'DM Serif Display', serif; font-size: 22px;
            overflow: hidden;
        }
        .brand-circle img { width: 100%; height: 100%; object-fit: cover; }
        .brand-name { font-family: 'DM Serif Display', serif; font-size: 26px; font-weight: 400; letter-spacing: 1.5px; color: #2a2622; text-transform: uppercase; line-height: 1; }
        .invoice-box { background: {{ $palette['primary'] }}; padding: 32px 70px; display: flex; align-items: center; justify-content: center; flex: 1; max-width: 380px; }
        .invoice-title { font-family: 'DM Serif Display', serif; font-size: 46px; font-weight: 400; color: #ffffff; letter-spacing: 2.5px; text-transform: uppercase; line-height: 1; }

        /* CLIENT + META */
        .client-meta { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 50px; }
        .invoice-to h3 { font-family: 'DM Serif Display', serif; font-size: 22px; font-weight: 400; color: #2a2622; margin-bottom: 12px; }
        .invoice-to .info { font-size: 13px; line-height: 1.75; color: #5a534e; }
        .invoice-to .info .name { font-weight: 600; color: #2a2622; }
        .meta-info { text-align: right; display: flex; flex-direction: column; gap: 6px; align-self: flex-end; }
        .meta-row { display: flex; justify-content: flex-end; gap: 30px; font-size: 13px; }
        .meta-row .label { color: #5a534e; }
        .meta-row .value { font-weight: 600; color: #2a2622; min-width: 110px; text-align: right; }

        /* OBJET */
        .invoice-object { margin-bottom: 35px; padding: 20px 24px; background: {{ $palette['soft'] }}; border-left: 3px solid {{ $palette['primary'] }}; }
        .invoice-object .object-label { display: block; font-size: 10.5px; letter-spacing: 2.5px; text-transform: uppercase; color: {{ $palette['primary'] }}; font-weight: 700; margin-bottom: 6px; }
        .invoice-object .object-title { font-family: 'DM Serif Display', serif; font-size: 22px; font-weight: 400; text-transform: uppercase; letter-spacing: 1.8px; }

        /* TABLEAU */
        table { width: 100%; border-collapse: collapse; margin-bottom: 50px; }
        thead tr { background: #ececec; }
        thead th { font-family: 'DM Serif Display', serif; font-size: 16px; font-weight: 400; padding: 14px 18px; text-align: left; }
        thead th.right { text-align: right; } thead th.center { text-align: center; }
        tbody tr { background: #ffffff; }
        tbody tr:nth-child(even) { background: {{ $palette['light'] }}; }
        tbody td { padding: 16px 18px; font-size: 13.5px; }
        tbody td.right { text-align: right; } tbody td.center { text-align: center; }

        /* BAS */
        .bottom-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 50px; align-items: start; margin-bottom: 30px; }
        .terms h4 { font-family: 'DM Serif Display', serif; font-size: 18px; font-weight: 400; color: #2a2622; margin-bottom: 6px; }
        .terms .text { font-size: 11.5px; line-height: 1.75; color: #5a534e; margin-bottom: 20px; }
        .totals { display: flex; flex-direction: column; gap: 4px; padding-top: 4px; }
        .totals-row { display: flex; justify-content: space-between; align-items: center; font-size: 14px; padding: 8px 22px; }
        .totals-row .label { color: #2a2622; font-weight: 500; }
        .totals-row .value { color: #2a2622; font-weight: 600; }
        .totals-row.total { background: {{ $palette['primary'] }}; padding: 16px 22px; margin-top: 12px; }
        .totals-row.total .label, .totals-row.total .value { font-family: 'DM Serif Display', serif; font-size: 22px; font-weight: 400; letter-spacing: 0.5px; color: #ffffff; }

        /* SIGNATURE */
        .signature { display: flex; justify-content: flex-end; margin-top: 40px; padding-right: 22px; }
        .sig-block { text-align: center; min-width: 240px; }
        .sig-line { border-top: 1.5px solid #2a2622; padding-top: 8px; font-size: 11px; color: #5a534e; letter-spacing: 1px; }

        /* BANDEAU LÉGAL */
        .legal-footer { margin-top: 45px; padding-top: 22px; border-top: 1.5px solid {{ $palette['primary'] }}; text-align: center; font-size: 10.5px; line-height: 1.85; color: #5a534e; }
        .legal-footer .legal-name { font-family: 'DM Serif Display', serif; font-style: italic; font-size: 15px; color: #2a2622; margin-bottom: 6px; }
        .legal-footer .sep { display: inline-block; margin: 0 8px; color: {{ $palette['primary'] }}; opacity: 0.7; }
        .legal-footer strong { color: {{ $palette['primary'] }}; font-weight: 700; text-transform: uppercase; letter-spacing: 1.2px; font-size: 10px; margin-right: 4px; }

        @if($forPdf)
        /* ─── DOMPDF COMPAT : Flex/Grid → Table ─── */
        .header { display: table; width: 100%; margin-bottom: 35px; }
        .header > div { display: table-cell; vertical-align: middle; }
        .brand { display: table; }
        .brand-circle { display: table-cell; vertical-align: middle; padding-right: 12px; }
        .brand-name { display: table-cell; vertical-align: middle; }
        .invoice-box { display: table-cell; vertical-align: middle; text-align: center; }
        .client-meta { display: table; width: 100%; }
        .client-meta > div { display: table-cell; vertical-align: top; width: 50%; padding-right: 15px; }
        .client-meta > div:last-child { padding-right: 0; }
        .bottom-grid { display: table; width: 100%; }
        .bottom-grid > div { display: table-cell; vertical-align: top; width: 50%; padding-right: 20px; }
        .bottom-grid > div:last-child { padding-right: 0; }
        @endif
        @@media print { body { background: white; padding: 0; } .facture { box-shadow: none; } }
    </style>
</head>
<body>
<div class="facture">

    <header class="header">
        <div class="brand">
            <div class="brand-circle">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="Logo">
                @else
                    {{ strtoupper(substr($entreprise->nom_commercial ?? 'E', 0, 1)) }}
                @endif
            </div>
            <div class="brand-name">{{ $entreprise->nom_commercial ?? '' }}</div>
        </div>
        <div class="invoice-box">
            <div class="invoice-title">{{ strtoupper($facture->type ?? 'facture') }}</div>
        </div>
    </header>

    <div class="client-meta">
        <div class="invoice-to">
            <h3>Facturer à :</h3>
            <div class="info">
                <span class="name">{{ $client->nom ?? '' }}</span>
                @if(!empty($client->adresse))<br>{{ $client->adresse }}@endif
                @if(!empty($client->telephone))<br>Tél. : {{ $client->telephone }}@endif
                @if(!empty($client->email))<br>{{ $client->email }}@endif
                @if(!empty($client->rccm))<br>RCCM : {{ $client->rccm }}@endif
            </div>
        </div>
        <div class="meta-info">
            <div class="meta-row"><span class="label">Facture N°</span><span class="value">{{ $facture->code ?? '' }}</span></div>
            <div class="meta-row"><span class="label">Date</span><span class="value">{{ $facture->date_facture ?? '' }}</span></div>
            <div class="meta-row"><span class="label">Échéance</span><span class="value">{{ $facture->date_echeance ?? '' }}</span></div>
            @if(!empty($facture->date_expedition))<div class="meta-row"><span class="label">Expédition</span><span class="value">{{ $facture->date_expedition }}</span></div>@endif
            @if(!empty($facture->date_livraison))<div class="meta-row"><span class="label">Livraison</span><span class="value">{{ $facture->date_livraison }}</span></div>@endif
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
                <th class="num"></th>
                <th>Description</th>
                <th class="right">Prix</th>
                <th class="center">Qté</th>
                <th class="right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($lignes as $i => $ligne)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $ligne->designation ?? $ligne->description ?? '' }}</td>
                <td class="right">{{ number_format($ligne->prix_unitaire_ht ?? 0, 0, ',', ' ') }}</td>
                <td class="center">{{ $ligne->quantite ?? '' }}</td>
                <td class="right">{{ number_format($ligne->total_ht ?? 0, 0, ',', ' ') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="bottom-grid">
        <div class="terms">
            <h4>Conditions de règlement</h4>
            <div class="text">
                Mode : {{ $facture->mode_reglement ?? 'Virement bancaire' }}<br>
                Payable à 30 jours. En cas de retard, indemnité forfaitaire de recouvrement.
            </div>
            @if($entreprise->nom_banque || $entreprise->iban)
            <h4>Coordonnées bancaires</h4>
            <div class="text">
                @if($entreprise->nom_banque)Banque : {{ $entreprise->nom_banque }}<br>@endif
                @if($entreprise->iban)IBAN : {{ $entreprise->iban }}<br>@endif
                @if($entreprise->swift)BIC : {{ $entreprise->swift }}@endif
            </div>
            @endif
        </div>
        <div class="totals">
            <div class="totals-row"><span class="label">Sous-total HT</span><span class="value">{{ number_format($totaux['ht'], 0, ',', ' ') }} {{ $totaux['devise'] }}</span></div>
            @foreach($totaux['taxes'] as $taxe)
            <div class="totals-row"><span class="label">{{ $taxe['nom'] }}</span><span class="value">{{ number_format($taxe['montant'], 0, ',', ' ') }} {{ $totaux['devise'] }}</span></div>
            @endforeach
            <div class="totals-row total"><span class="label">Total</span><span class="value">{{ number_format($totaux['ttc'], 0, ',', ' ') }} {{ $totaux['devise'] }}</span></div>
        </div>
    </div>

    <div class="signature"><div class="sig-block"><div class="sig-line">Signature</div></div></div>

    <div class="legal-footer">
        <div class="legal-name">{{ $entreprise->raison_sociale ?? $entreprise->nom_commercial ?? '' }} &mdash; {{ $entreprise->adresse ?? '' }}</div>
        <div>
            @if($entreprise->telephone1)Tél. : {{ $entreprise->telephone1 }}@if($entreprise->telephone2) / {{ $entreprise->telephone2 }}@endif
            @endif
            @if($entreprise->email)<span class="sep">&bull;</span>{{ $entreprise->email }}@endif
            @if($entreprise->site_web)<span class="sep">&bull;</span>{{ $entreprise->site_web }}@endif
        </div>
        <div>
            @if($entreprise->numero_registre_commerce)<strong>RCCM</strong> {{ $entreprise->numero_registre_commerce }}<span class="sep">&bull;</span>@endif
            @if($entreprise->numero_identification_fiscale)<strong>NIU</strong> {{ $entreprise->numero_identification_fiscale }}<span class="sep">&bull;</span>@endif
            @if($entreprise->capital_social)<strong>Capital social</strong> {{ number_format($entreprise->capital_social, 0, ',', ' ') }} {{ $entreprise->devise ?? 'XAF' }}@endif
        </div>
    </div>

</div>
</body>
</html>
