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
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @endif
    @if($forPdf && $embeddedFontsCss)<style>{!! $embeddedFontsCss !!}</style>@endif
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: {{ $forPdf ? 'Helvetica, Arial, sans-serif' : "'Plus Jakarta Sans', 'Helvetica Neue', Arial, sans-serif" }};
            background-color: {{ $forPdf ? '#ffffff' : '#e9ecef' }};
            color: #2c2c2c; font-size: 12px; line-height: 1.5;
            padding: {{ $forPdf ? '0' : '30px 15px' }};
        }
        .facture {
            max-width: 880px; margin: 0 auto; background: #fff;
            padding: {{ $forPdf ? '25px' : '40px 45px' }};
            {{ $forPdf ? '' : 'box-shadow: 0 4px 20px rgba(0,0,0,0.08);' }}
            min-height: {{ $forPdf ? 'auto' : '1180px' }};
            display: flex; flex-direction: column;
        }

        /* EN-TÊTE */
        .header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; }
        .logo { font-size: 32px; font-weight: 700; color: {{ $palette['primary'] }}; letter-spacing: -1.2px; line-height: 1; }
        .doc-title { text-align: right; }
        .doc-title h1 { font-size: 20px; color: #1a1a1a; font-weight: 700; margin-bottom: 6px; letter-spacing: 0.3px; }
        .doc-title .meta { font-size: 11.5px; color: #4a4a4a; line-height: 1.75; }

        /* PARTIES */
        .parties { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 18px; }
        .party-label { font-size: 10px; color: #888; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; }
        .party-box { padding: 12px 14px; border: 1px solid #d0d0d0; }
        .party-box.emetteur { background-color: #f0f0f0; border-color: #c4c4c4; }
        .party-box strong { display: block; font-weight: 700; margin-bottom: 5px; color: #1a1a1a; font-size: 12.5px; }
        .party-box .info { color: #444; line-height: 1.65; font-size: 11px; }
        .party-box .info .info-row { display: block; }

        /* NOTE DEVISE */
        .currency-note { text-align: right; font-size: 10.5px; color: #777; margin-bottom: 5px; }

        /* TABLEAU PRINCIPAL */
        table.main-table { width: 100%; border-collapse: collapse; font-size: 12px; margin-bottom: 0; }
        table.main-table thead tr { background-color: {{ $palette['primary'] }}; }
        table.main-table thead th {
            padding: 10px 12px; font-weight: 600; color: #fff; font-size: 11.5px;
            text-align: left; border: none;
        }
        table.main-table thead th.right { text-align: right; }
        table.main-table thead th.center { text-align: center; }
        table.main-table tbody tr { border-bottom: 1px solid #e8e8e8; }
        table.main-table tbody tr:nth-child(even) { background-color: #f9f9f9; }
        table.main-table tbody td { padding: 10px 12px; vertical-align: top; color: #333; border: none; }
        table.main-table tbody td.right { text-align: right; }
        table.main-table tbody td.center { text-align: center; }

        /* BAS */
        .bottom-section { margin-top: 20px; display: grid; grid-template-columns: 1fr 1fr; gap: 20px; align-items: start; }

        /* PAIEMENT */
        .payment-block { background: #f7f7f7; border: 1px solid #e0e0e0; padding: 14px 16px; font-size: 11px; line-height: 1.7; color: #444; }
        .payment-block .p-title { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; color: #1a1a1a; margin-bottom: 10px; border-bottom: 1px solid #ddd; padding-bottom: 6px; }
        .payment-block .p-row { margin-bottom: 5px; }
        .payment-block .p-row .p-label { font-weight: 700; color: #1a1a1a; display: block; }
        .payment-block .p-row .p-val { color: #444; }

        /* TOTAUX */
        .totals-block { border: 1px solid #e0e0e0; overflow: hidden; }
        .totals-block-header { background: #f7f7f7; padding: 7px 14px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; color: #1a1a1a; border-bottom: 1px solid #e0e0e0; }
        table.totals-table { border-collapse: collapse; width: 100%; font-size: 12px; }
        table.totals-table tr { border-bottom: 1px solid #efefef; }
        table.totals-table td { padding: 7px 14px; }
        table.totals-table td.label { font-weight: 600; color: #1a1a1a; }
        table.totals-table td.value { text-align: right; color: #333; }
        table.totals-table tr.ttc { background-color: {{ $palette['primary'] }}; border-bottom: none; }
        table.totals-table tr.ttc td { font-weight: 700; color: #fff; font-size: 13px; padding: 10px 14px; }

        /* PIED */
        footer { margin-top: auto; }
        .footer-inner { background: transparent; border-top: 1px solid #d0d0d0; padding: 12px 16px; font-size: 11px; color: #444; line-height: 1.9; text-align: center; }
        .footer-row { display: block; }
        .footer-row.bank { margin-top: 8px; }
        .footer-sep { margin: 0 7px; color: #aaa; }
        .footer-label { font-weight: 400; color: #1a1a1a; margin-right: 2px; }

        @if($forPdf)
        footer { position: fixed; bottom: 0; left: 0; right: 0; margin-top: 0; }
        .facture { padding-bottom: 90px; }
        @endif

        @if($forPdf)
        /* ─── DOMPDF COMPAT : Flex/Grid → Table ─── */
        .facture { display: block; }
        .header { display: table; width: 100%; margin-bottom: 24px; }
        .header > div { display: table-cell; vertical-align: top; }
        .header .doc-title { text-align: right; }
        footer { margin-top: 20px; }
        .parties { display: table; width: 100%; }
        .parties > div { display: table-cell; vertical-align: top; width: 50%; padding-right: 8px; }
        .parties > div:last-child { padding-right: 0; }
        .bottom-section { display: table; width: 100%; margin-top: 20px; }
        .bottom-section > div { display: table-cell; vertical-align: top; width: 50%; padding-right: 10px; }
        .bottom-section > div:last-child { padding-right: 0; }
        .footer-inner { display: block; width: 100%; text-align: center; }
        .footer-row { display: block; }
        @endif
        @@media print { body { background: #fff; padding: 0; } .facture { box-shadow: none; } }
    </style>
</head>
<body>
<div class="facture">

    <header class="header">
        <div class="logo">
            @if($logoUrl)
                <img src="{{ $logoUrl }}" style="height:75px;" alt="Logo">
            @else
                {{ $entreprise->nom_commercial ?? '' }}
            @endif
        </div>
        <div class="doc-title">
            <h1>{{ strtoupper($facture->type ?? 'facture') }} {{ $facture->code ?? '' }}</h1>
            <div class="meta">
                @if(!empty($facture->date_proposition))
                    Date de proposition : {{ $facture->date_proposition }}<br>
                @elseif(!empty($facture->date_facture))
                    Date : {{ $facture->date_facture }}<br>
                @endif
                @if(!empty($facture->date_expedition))Date d'expédition : {{ $facture->date_expedition }}<br>@endif
                @if(!empty($facture->date_livraison))Date de livraison : {{ $facture->date_livraison }}<br>@endif
                @if(!empty($client->code))Code client : {{ $client->code }}@endif
            </div>
        </div>
    </header>

    <div class="parties">
        <div>
            <div class="party-label">Émetteur</div>
            <div class="party-box emetteur">
                <strong>{{ $entreprise->raison_sociale ?? $entreprise->nom_commercial ?? '' }}</strong>
                <div class="info">
                    @if($entreprise->adresse)<span class="info-row">{{ $entreprise->adresse }}</span>@endif
                    @if($entreprise->telephone1)<span class="info-row">Tél. : {{ $entreprise->telephone1 }}</span>@endif
                    @if($entreprise->telephone2)<span class="info-row">Mobile : {{ $entreprise->telephone2 }}</span>@endif
                    @if($entreprise->email)<span class="info-row">Email : {{ $entreprise->email }}</span>@endif
                    @if($entreprise->site_web)<span class="info-row">Web : {{ $entreprise->site_web }}</span>@endif
                </div>
            </div>
        </div>
        <div>
            <div class="party-label">Adressé à</div>
            <div class="party-box">
                <strong>{{ $client->nom ?? '' }}</strong>
                <div class="info">
                    @if(!empty($client->adresse))<span class="info-row">{{ $client->adresse }}</span>@endif
                    @if(!empty($client->telephone))<span class="info-row">Tél. : {{ $client->telephone }}</span>@endif
                    @if(!empty($client->email))<span class="info-row">{{ $client->email }}</span>@endif
                    @if(!empty($client->rccm))<span class="info-row">RCCM : {{ $client->rccm }}</span>@endif
                    @if(!empty($client->numero_identification_fiscale))<span class="info-row">NIU : {{ $client->numero_identification_fiscale }}</span>@endif
                </div>
            </div>
        </div>
    </div>

    @if(!empty($facture->objet))
    <div style="margin-bottom:14px; padding:10px 14px; background:#f5f5f5; border-left:3px solid {{ $palette['primary'] }}; font-size:11.5px;">
        <span style="font-weight:700; color:#1a1a1a;">Objet : </span>{{ $facture->objet }}
    </div>
    @endif

    <div class="currency-note">Montants exprimés en {{ $totaux['devise'] }}</div>

    <table class="main-table">
        <thead>
            <tr>
                <th>Désignation</th>
                <th class="center">Qté</th>
                <th class="right">P.U HT</th>
                <th class="right">Total HT</th>
            </tr>
        </thead>
        <tbody>
            @foreach($lignes as $ligne)
            <tr>
                <td>{{ $ligne->designation ?? $ligne->description ?? '' }}</td>
                <td class="center">{{ $ligne->quantite ?? '' }}</td>
                <td class="right">{{ number_format($ligne->prix_unitaire_ht ?? 0, 0, ',', ' ') }}</td>
                <td class="right">{{ number_format($ligne->total_ht ?? 0, 0, ',', ' ') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="bottom-section">
        <div>
            <div class="payment-block">
                <div class="p-title">Conditions de règlement</div>
                @if(!empty($facture->condition_reglement))
                <div class="p-row">
                    <span class="p-label">Condition</span>
                    <span class="p-val">{{ $facture->condition_reglement }}</span>
                </div>
                @endif
                @if(!empty($facture->moyen_paiement))
                <div class="p-row">
                    <span class="p-label">Moyen de paiement</span>
                    <span class="p-val">{{ $facture->moyen_paiement }}</span>
                </div>
                @endif
                @if(!empty($facture->mode_reglement))
                <div class="p-row">
                    <span class="p-label">Mode de règlement</span>
                    <span class="p-val">{{ $facture->mode_reglement }}</span>
                </div>
                @endif
            </div>
        </div>

        <div>
            <div class="totals-block">
                <div class="totals-block-header">Récapitulatif</div>
                <table class="totals-table">
                    <tr>
                        <td class="label">Total HT</td>
                        <td class="value">{{ number_format($totaux['ht'], 0, ',', ' ') }}</td>
                    </tr>
                    @foreach($totaux['taxes'] as $taxe)
                    <tr>
                        <td class="label">{{ $taxe['nom'] }}</td>
                        <td class="value">{{ number_format($taxe['montant'], 0, ',', ' ') }}</td>
                    </tr>
                    @endforeach
                    <tr class="ttc">
                        <td class="label">Total TTC</td>
                        <td class="value">{{ number_format($totaux['ttc'], 0, ',', ' ') }} {{ $totaux['devise'] }}</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <footer>
        <div class="footer-inner">
            <span class="footer-row">
                {{ $entreprise->raison_sociale ?? $entreprise->nom_commercial ?? '' }}
                @if($entreprise->adresse)<span class="footer-sep">&bull;</span>{{ $entreprise->adresse }}@endif
                @if($entreprise->numero_registre_commerce)<span class="footer-sep">&bull;</span><span class="footer-label">RCCM :</span>{{ $entreprise->numero_registre_commerce }}@endif
                @if($entreprise->numero_identification_fiscale)<span class="footer-sep">&bull;</span><span class="footer-label">NIU :</span>{{ $entreprise->numero_identification_fiscale }}@endif
            </span>
            <span class="footer-row">
                @if($entreprise->telephone1)
                    <span class="footer-label">Tél. :</span>{{ $entreprise->telephone1 }}{{ $entreprise->telephone2 ? ' / '.$entreprise->telephone2 : '' }}
                @endif
                @if($entreprise->email)<span class="footer-sep">&bull;</span><span class="footer-label">Email :</span>{{ $entreprise->email }}@endif
                @if($entreprise->site_web)<span class="footer-sep">&bull;</span><span class="footer-label">Web :</span>{{ $entreprise->site_web }}@endif
            </span>
            @if($entreprise->nom_banque || $entreprise->iban || $entreprise->swift)
            <span class="footer-row bank">
                @if($entreprise->nom_banque)<span class="footer-label">Banque :</span>{{ $entreprise->nom_banque }}@endif
                @if($entreprise->numero_compte)<span class="footer-sep">&bull;</span><span class="footer-label">N° compte :</span>{{ $entreprise->numero_compte }}@endif
                @if($entreprise->iban)<span class="footer-sep">&bull;</span><span class="footer-label">IBAN :</span>{{ $entreprise->iban }}@endif
                @if($entreprise->swift)<span class="footer-sep">&bull;</span><span class="footer-label">BIC/Swift :</span>{{ $entreprise->swift }}@endif
                @if($entreprise->mobile_money)<span class="footer-sep">&bull;</span><span class="footer-label">Mobile Money :</span>{{ $entreprise->mobile_money }}@endif
            </span>
            @endif
        </div>
    </footer>

</div>
</body>
</html>
