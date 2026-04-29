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
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    @endif
    @if($forPdf && $embeddedFontsCss)<style>{!! $embeddedFontsCss !!}</style>@endif
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: {{ $forPdf ? 'Helvetica, Arial, sans-serif' : "'Outfit', 'Segoe UI', Arial, sans-serif" }};
            background-color: {{ $forPdf ? '#ffffff' : '#d8d4d0' }};
            color: #1a1a1a; font-size: 13px; line-height: 1.5;
            padding: {{ $forPdf ? '0' : '30px 15px' }};
        }
        .facture {
            max-width: 820px; margin: 0 auto; background: #ffffff;
            position: relative; min-height: {{ $forPdf ? 'auto' : '1180px' }};
            {{ $forPdf ? '' : 'box-shadow: 0 12px 40px rgba(0,0,0,0.15);' }}
            overflow: hidden; display: flex; flex-direction: column;
        }

        /* BANDEAUX COINS */
        .deco-tr { position: absolute; top: 0; right: 0; width: 120px; height: 7px; background: {{ $palette['primary'] }}; z-index: 1; }
        .deco-tr-v { position: absolute; top: 0; right: 0; width: 7px; height: 120px; background: {{ $palette['primary'] }}; z-index: 1; }
        .deco-bl { position: absolute; bottom: 0; left: 0; width: 120px; height: 7px; background: {{ $palette['primary'] }}; z-index: 4; }
        .deco-bl-v { position: absolute; bottom: 0; left: 0; width: 7px; height: 120px; background: {{ $palette['primary'] }}; z-index: 4; }

        /* CONTENU */
        .content { padding: {{ $forPdf ? '35px 45px 100px' : '55px 65px 100px' }}; position: relative; z-index: 2; flex: 1; }

        /* LOGO */
        .logo-wrapper { display: flex; align-items: center; gap: 14px; margin-bottom: 30px; }
        .logo-icon {
            width: 90px; height: 90px;
            display: flex; align-items: center; justify-content: center;
            font-size: 24px; font-weight: 800; line-height: 1; overflow: hidden;
        }
        .logo-icon img { width: 100%; height: 100%; object-fit: cover; }
        .logo-text .logo-name { font-size: 21px; font-weight: 800; color: #1a1a1a; letter-spacing: -0.3px; line-height: 1.1; }
        .logo-text .logo-tagline { font-size: 10px; font-weight: 600; color: {{ $palette['dark'] }}; letter-spacing: 3.5px; text-transform: uppercase; margin-top: 4px; }

        /* TITRE */
        .header-title { font-size: 28px; font-weight: 800; letter-spacing: -0.5px; margin-bottom: 50px; line-height: 1.2; max-width: 65%; }

        /* PARTIES */
        .parties { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 35px; }
        .party { font-size: 13px; line-height: 1.85; }
        .party-label { font-size: 10px; letter-spacing: 2.5px; text-transform: uppercase; color: {{ $palette['primary'] }}; font-weight: 700; margin-bottom: 8px; }
        .party .name { font-weight: 700; color: #1a1a1a; margin-bottom: 2px; font-size: 14px; }
        .party .info { color: #4a4a4a; }

        /* DATES */
        .dates-section { margin-bottom: 30px; font-size: 13px; line-height: 1.95; color: #4a4a4a; }
        .dates-section .row strong { color: #1a1a1a; font-weight: 700; margin-right: 4px; }

        /* OBJET */
        .invoice-object { margin-bottom: 30px; padding: 18px 22px; background: {{ $palette['light'] }}; border-left: 3px solid {{ $palette['primary'] }}; }
        .invoice-object .object-label { display: block; font-size: 10.5px; letter-spacing: 2.5px; text-transform: uppercase; color: {{ $palette['dark'] }}; font-weight: 700; margin-bottom: 6px; }
        .invoice-object .object-title { font-size: 19px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; }

        /* TABLEAU */
        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        thead th { font-size: 12px; font-weight: 700; padding: 12px 14px; text-align: left; border-bottom: 1px solid #e5e5e5; background: #ffffff; }
        thead th.right { text-align: right; } thead th.center { text-align: center; }
        tbody tr { border-bottom: 1px solid #e5e5e5; }
        tbody tr:nth-child(even) { background: #f6f6f6; }
        tbody td { padding: 14px; font-size: 13px; vertical-align: middle; }
        tbody td.right { text-align: right; } tbody td.center { text-align: center; }

        /* TOTAUX */
        .bottom-grid { display: grid; grid-template-columns: 1.1fr 1fr; gap: 50px; align-items: start; margin: 25px 0 35px; }
        .modalites .label { color: {{ $palette['primary'] }}; font-weight: 700; font-size: 13.5px; margin-bottom: 10px; }
        .modalites .text { font-size: 12px; line-height: 1.75; color: #4a4a4a; margin-bottom: 20px; }
        .totals { text-align: right; }
        .totals-row { display: flex; justify-content: flex-end; gap: 60px; font-size: 14px; padding: 6px 0; }
        .totals-row .label { font-weight: 700; color: #1a1a1a; min-width: 90px; text-align: right; }
        .totals-row .value { color: #1a1a1a; font-weight: 600; min-width: 130px; text-align: right; }
        .totals-row.ttc { padding-top: 10px; margin-top: 6px; border-top: 1.5px solid #1a1a1a; }
        .totals-row.ttc .label, .totals-row.ttc .value { font-weight: 800; font-size: 15.5px; }

        /* SIGNATURE */
        .signature { display: flex; justify-content: flex-end; margin: 25px 0 30px; }
        .sig-block { width: 240px; }
        .sig-label { font-size: 13px; font-weight: 700; margin-bottom: 8px; }
        .sig-box { border: 1.5px solid #1a1a1a; height: 100px; background: #ffffff; }

        /* BANDEAU LÉGAL */
        .legal-footer {
            position: absolute; bottom: 0; left: 0; right: 0;
            background: {{ $palette['primary'] }};
            padding: 16px 65px 18px; text-align: center;
            font-size: 10.5px; line-height: 1.85; color: rgba(255,255,255,0.85); z-index: 3;
        }
        .legal-footer .legal-name { color: #ffffff; font-weight: 700; font-size: 11.5px; margin-bottom: 3px; }
        .legal-footer .sep { display: inline-block; margin: 0 8px; color: rgba(255,255,255,0.5); }
        .legal-footer strong { color: #ffffff; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; font-size: 10px; margin-right: 4px; }

        @if($forPdf)
        /* ─── DOMPDF COMPAT : Grid → Table, Flex → Block ─── */
        .facture { display: block; overflow: visible; }
        .content { display: block; }
        .parties { display: table; width: 100%; }
        .parties > div { display: table-cell; vertical-align: top; width: 50%; padding-right: 15px; }
        .parties > div:last-child { padding-right: 0; }
        .party.client { padding-top: 0; }
        .bottom-grid { display: table; width: 100%; }
        .bottom-grid > div { display: table-cell; vertical-align: top; width: 50%; padding-right: 20px; }
        .bottom-grid > div:last-child { padding-right: 0; }
        .legal-footer { position: static; margin-top: 30px; }
        @endif
        @@media print { body { background: white; padding: 0; } .facture { box-shadow: none; } }
    </style>
</head>
<body>
<div class="facture">

    <div class="deco-tr"></div>
    <div class="deco-tr-v"></div>
    <div class="deco-bl"></div>
    <div class="deco-bl-v"></div>

    <div class="content">
        <div class="logo-wrapper">
            <div class="logo-icon">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="Logo">
                @else
                    {{ strtoupper(substr($entreprise->nom_commercial ?? 'E', 0, 1)) }}
                @endif
            </div>
            <div class="logo-text">
                <div class="logo-name">{{ $entreprise->nom_commercial ?? '' }}</div>
                <div class="logo-tagline">{{ $entreprise->raison_sociale ?? '' }}</div>
            </div>
        </div>

        <h1 class="header-title">{{ strtoupper($facture->type ?? 'facture') }} N° {{ $facture->code ?? '' }}</h1>

        <div class="parties">
            <div class="party emetteur">
                <div class="party-label">Émetteur</div>
                <div class="name">{{ $entreprise->raison_sociale ?? $entreprise->nom_commercial ?? '' }}</div>
                <div class="info">{{ $entreprise->adresse ?? '' }}</div>
                @if($entreprise->telephone1)<div class="info">{{ $entreprise->telephone1 }}@if($entreprise->telephone2) / {{ $entreprise->telephone2 }}@endif</div>@endif
                @if($entreprise->email)<div class="info">{{ $entreprise->email }}</div>@endif
            </div>
            <div class="party client">
                <div class="party-label">Remis à</div>
                <div class="name">{{ $client->nom ?? '' }}</div>
                @if(!empty($client->adresse))<div class="info">{{ $client->adresse }}</div>@endif
                @if(!empty($client->telephone))<div class="info">Tél. : {{ $client->telephone }}</div>@endif
                @if(!empty($client->email))<div class="info">{{ $client->email }}</div>@endif
                @if(!empty($client->rccm))<div class="info">RCCM : {{ $client->rccm }}</div>@endif
            </div>
        </div>

        <div class="dates-section">
            <div class="row"><strong>Date de facture :</strong> {{ $facture->date_facture ?? '' }}</div>
            <div class="row"><strong>Échéance :</strong> {{ $facture->date_echeance ?? '' }}</div>
            @if(!empty($facture->date_expedition))<div class="row"><strong>Date d'expédition :</strong> {{ $facture->date_expedition }}</div>@endif
            @if(!empty($facture->date_livraison))<div class="row"><strong>Date de livraison :</strong> {{ $facture->date_livraison }}</div>@endif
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
                    <th>Description</th>
                    <th class="right">Prix unitaire HT</th>
                    <th class="center">Unité</th>
                    <th class="center">Quantité</th>
                    <th class="right">Montant HT</th>
                </tr>
            </thead>
            <tbody>
                @foreach($lignes as $ligne)
                <tr>
                    <td>{{ $ligne->designation ?? $ligne->description ?? '' }}</td>
                    <td class="right">{{ number_format($ligne->prix_unitaire_ht ?? 0, 0, ',', ' ') }} {{ $totaux['devise'] }}</td>
                    <td class="center">{{ $ligne->unite ?? 'u' }}</td>
                    <td class="center">{{ $ligne->quantite ?? '' }}</td>
                    <td class="right">{{ number_format($ligne->total_ht ?? 0, 0, ',', ' ') }} {{ $totaux['devise'] }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="bottom-grid">
            <div class="modalites">
                <div class="label">Modalités et conditions de règlement :</div>
                <div class="text">
                    Mode : {{ $facture->mode_reglement ?? 'Virement bancaire' }}<br>
                    Payable à 30 jours. En cas de retard, indemnité forfaitaire de recouvrement.
                </div>
                @if($entreprise->nom_banque || $entreprise->iban)
                <div class="label" style="margin-top:18px;">Coordonnées bancaires :</div>
                <div class="text">
                    @if($entreprise->nom_banque){{ $entreprise->nom_banque }}<br>@endif
                    @if($entreprise->iban)IBAN : {{ $entreprise->iban }}<br>@endif
                    @if($entreprise->swift)BIC : {{ $entreprise->swift }}@endif
                </div>
                @endif
                <div class="label" style="margin-top:18px;">Date d'échéance : {{ $facture->date_echeance ?? '' }}</div>
            </div>
            <div class="totals">
                <div class="totals-row"><span class="label">Total HT</span><span class="value">{{ number_format($totaux['ht'], 0, ',', ' ') }} {{ $totaux['devise'] }}</span></div>
                @foreach($totaux['taxes'] as $taxe)
                <div class="totals-row"><span class="label">{{ $taxe['nom'] }}</span><span class="value">{{ number_format($taxe['montant'], 0, ',', ' ') }} {{ $totaux['devise'] }}</span></div>
                @endforeach
                <div class="totals-row ttc"><span class="label">Total TTC</span><span class="value">{{ number_format($totaux['ttc'], 0, ',', ' ') }} {{ $totaux['devise'] }}</span></div>
            </div>
        </div>

        <div class="signature">
            <div class="sig-block">
                <div class="sig-label">Signature :</div>
                <div class="sig-box"></div>
            </div>
        </div>
    </div>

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
