<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $facture->code ?? 'Facture' }} — {{ $entreprise->nom_commercial ?? '' }}</title>
    @if(!$forPdf)<meta name="viewport" content="width=device-width, initial-scale=1.0">@endif
    @if($forPdf && $embeddedFontsCss)<style>{!! $embeddedFontsCss !!}</style>@endif
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Helvetica Neue', Arial, DejaVu Sans, sans-serif;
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
        .header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 35px; }
        .logo { font-size: 34px; font-weight: 700; color: {{ $palette['primary'] }}; letter-spacing: -1.2px; line-height: 1; }
        .logo span { font-weight: 300; color: {{ $palette['secondary'] }}; }
        .doc-title { text-align: right; }
        .doc-title h1 { font-size: 22px; color: #1a1a1a; font-weight: 700; margin-bottom: 8px; }
        .doc-title .meta { font-size: 12px; color: #4a4a4a; line-height: 1.8; }

        /* PARTIES */
        .parties { display: grid; grid-template-columns: 1fr 1fr; gap: 25px; margin-bottom: 30px; }
        .party-label { font-size: 12px; color: #4a4a4a; margin-bottom: 6px; }
        .party-box { padding: 18px 20px; border: 1px solid #c8c8c8; min-height: 170px; }
        .party-box.emetteur { background-color: #ececec; border-color: #c0c0c0; }
        .party-box strong { display: block; font-weight: 700; margin-bottom: 10px; color: #1a1a1a; font-size: 13px; }
        .party-box .info { color: #333; line-height: 1.7; }

        .currency-note { text-align: right; font-size: 11px; color: #5a5a5a; margin-bottom: 6px; }

        /* TABLEAU */
        table.main-table { width: 100%; border-collapse: collapse; border: 1px solid #a8a8a8; font-size: 12px; }
        table.main-table thead th { background-color: #fff; border: 1px solid #a8a8a8; padding: 11px 12px; font-weight: 700; color: #1a1a1a; font-size: 12px; }
        table.main-table thead th.right { text-align: right; }
        table.main-table thead th.center { text-align: center; }
        table.main-table tbody td { padding: 14px 12px; vertical-align: top; border: 1px solid #a8a8a8; color: #333; }
        table.main-table tbody td.right { text-align: right; }
        table.main-table tbody td.center { text-align: center; }

        /* BAS */
        .bottom-section { margin-top: 25px; display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        .payment-info { font-size: 11px; line-height: 1.7; }
        .payment-info .section { margin-bottom: 12px; }
        .payment-info .section .title { font-weight: 700; color: #1a1a1a; }

        /* TOTAUX */
        table.totals-table { border: 1px solid #a8a8a8; border-collapse: collapse; width: 100%; font-size: 13px; margin-bottom: 18px; }
        table.totals-table td { padding: 9px 12px; border: 1px solid #a8a8a8; }
        table.totals-table td.label { font-weight: 700; color: #1a1a1a; }
        table.totals-table td.value { text-align: right; color: #333; }
        table.totals-table tr.ttc td { background-color: {{ $palette['light'] }}; font-weight: 700; color: {{ $palette['dark'] }}; }

        .signature-label { font-size: 11px; margin-bottom: 5px; color: #2c2c2c; }
        .signature-box { border: 1px solid #a8a8a8; min-height: 95px; padding: 8px; background: #fff; }

        /* PIED */
        footer { margin-top: auto; padding-top: 25px; border-top: 1px solid #d0d0d0; font-size: 11px; color: #4a4a4a; line-height: 1.7; }
        .footer-grid { display: grid; grid-template-columns: 1fr 1fr 1.3fr; gap: 25px; }
        .footer-col strong { display: block; color: #1a1a1a; font-weight: 700; margin-bottom: 6px; font-size: 12px; }
        .footer-col.bank strong { color: {{ $palette['primary'] }}; }
        .footer-col.bank .bank-line { display: block; }
        .footer-col.bank .bank-label { font-weight: 600; color: #1a1a1a; }

        @@media print { body { background: #fff; padding: 0; } .facture { box-shadow: none; } }
    </style>
</head>
<body>
<div class="facture">

    <header class="header">
        <div class="logo">
            @if($logoUrl)
                <img src="{{ $logoUrl }}" style="height:90px;" alt="Logo">
            @else
                {{ $entreprise->nom_commercial ?? '' }}
            @endif
        </div>
        <div class="doc-title">
            <h1>{{ strtoupper($facture->type ?? 'facture') }} {{ $facture->code ?? '' }}</h1>
            <div class="meta">
                Date : {{ $facture->date_facture ?? '' }}<br>
                @if(!empty($facture->date_expedition))Date d'expédition : {{ $facture->date_expedition }}<br>@endif
                @if(!empty($facture->date_livraison))Date de livraison : {{ $facture->date_livraison }}<br>@endif
                Échéance : {{ $facture->date_echeance ?? '' }}
            </div>
        </div>
    </header>

    <div class="parties">
        <div>
            <div class="party-label">Émetteur</div>
            <div class="party-box emetteur">
                <strong>{{ $entreprise->raison_sociale ?? $entreprise->nom_commercial ?? '' }}</strong>
                <div class="info">
                    {{ $entreprise->adresse ?? '' }}<br><br>
                    @if($entreprise->telephone1)Tél. : {{ $entreprise->telephone1 }}<br>@endif
                    @if($entreprise->telephone2)Mobile : {{ $entreprise->telephone2 }}<br>@endif
                    @if($entreprise->email)Email : {{ $entreprise->email }}<br>@endif
                    @if($entreprise->site_web)Web : {{ $entreprise->site_web }}@endif
                </div>
            </div>
        </div>
        <div>
            <div class="party-label">Adressé à</div>
            <div class="party-box">
                <strong>{{ $client->nom ?? '' }}</strong>
                <div class="info">{{ $client->adresse ?? '' }}</div>
            </div>
        </div>
    </div>

    @if(!empty($facture->objet))
    <div style="margin-bottom:18px; padding:14px 18px; background:#f5f5f5; border-left:3px solid {{ $palette['primary'] }}; font-size:12px;">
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
        <div class="payment-info">
            <div class="section">
                <span class="title">Condition de règlement :</span><br>
                Payable à 30 jours à compter de la date de facturation.
            </div>
            <div class="section">
                <span class="title">Mode de paiement :</span><br>
                {{ $facture->mode_reglement ?? 'Virement bancaire' }}
            </div>
            @if($entreprise->nom_banque || $entreprise->iban)
            <div class="section">
                <span class="title">Coordonnées bancaires :</span><br>
                @if($entreprise->nom_banque)Banque : {{ $entreprise->nom_banque }}<br>@endif
                @if($entreprise->iban)IBAN : {{ $entreprise->iban }}<br>@endif
                @if($entreprise->swift)BIC/Swift : {{ $entreprise->swift }}@endif
            </div>
            @endif
        </div>

        <div>
            <table class="totals-table">
                <tr>
                    <td class="label">Total HT</td>
                    <td class="value">{{ number_format($totaux['ht'], 0, ',', ' ') }}</td>
                </tr>
                <tr>
                    <td class="label">Total TVA</td>
                    <td class="value">{{ number_format($totaux['tva'], 0, ',', ' ') }}</td>
                </tr>
                <tr class="ttc">
                    <td class="label">Total TTC</td>
                    <td class="value">{{ number_format($totaux['ttc'], 0, ',', ' ') }} {{ $totaux['devise'] }}</td>
                </tr>
            </table>
            <div class="signature-label">Cachet, Date, Signature et mention « Bon pour Accord »</div>
            <div class="signature-box"></div>
        </div>
    </div>

    <footer>
        <div class="footer-grid">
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
                @if($entreprise->email)Email : {{ $entreprise->email }}<br>@endif
                @if($entreprise->site_web)Web : {{ $entreprise->site_web }}@endif
            </div>
            <div class="footer-col bank">
                <strong>Coordonnées bancaires</strong>
                @if($entreprise->nom_banque)<span class="bank-line"><span class="bank-label">Banque :</span> {{ $entreprise->nom_banque }}</span>@endif
                @if($entreprise->iban)<span class="bank-line"><span class="bank-label">IBAN :</span> {{ $entreprise->iban }}</span>@endif
                @if($entreprise->swift)<span class="bank-line"><span class="bank-label">BIC/Swift :</span> {{ $entreprise->swift }}</span>@endif
            </div>
        </div>
    </footer>

</div>
</body>
</html>
