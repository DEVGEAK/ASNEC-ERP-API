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
            font-family: 'Helvetica Neue', Arial, DejaVu Sans, sans-serif;
            background-color: {{ $forPdf ? '#ffffff' : '#e9ecef' }};
            color: #333;
            padding: {{ $forPdf ? '0' : '30px 15px' }};
            line-height: 1.5;
        }

        .facture {
            max-width: 800px;
            margin: 0 auto;
            background-color: #ffffff;
            padding: {{ $forPdf ? '30px' : '50px 60px' }};
            {{ $forPdf ? '' : 'box-shadow: 0 4px 20px rgba(0,0,0,0.08);' }}
            border-radius: 4px;
        }

        /* EN-TÊTE */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 50px;
        }
        .header h1 {
            color: {{ $palette['primary'] }};
            font-size: 56px;
            font-weight: 700;
            letter-spacing: -1px;
        }
        .logo-circle {
            width: 90px; height: 90px;
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 22px;
            overflow: hidden;
        }
        .logo-circle img { width: 100%; height: 100%; object-fit: cover; }

        /* INFOS */
        .info-row { display: flex; margin-bottom: 30px; font-size: 14px; }
        .info-row .label { width: 110px; font-weight: 700; color: #2c2c2c; flex-shrink: 0; }
        .info-row .value strong { display: block; margin-bottom: 4px; font-weight: 700; }
        .info-row .value div { color: #5a5a5a; }

        /* MÉTA GRID */
        .meta-grid {
            display: grid; grid-template-columns: repeat(4, 1fr);
            gap: 20px; margin: 40px 0 30px; font-size: 13px;
        }
        .meta-grid .meta-label { font-weight: 700; color: #2c2c2c; margin-bottom: 6px; }
        .meta-grid .meta-value { color: #333; }

        /* OBJET */
        .additional-info { margin-bottom: 30px; font-size: 13px; }
        .additional-info .title { font-weight: 700; margin-bottom: 6px; color: #2c2c2c; }
        .additional-info .content { color: #5a5a5a; }

        /* TABLEAU */
        .table-wrapper { margin: 20px 0 25px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        thead { background-color: {{ $palette['primary'] }}; color: #ffffff; }
        thead th { padding: 14px 12px; text-align: left; font-weight: 600; font-size: 13px; }
        thead th.right { text-align: right; }
        thead th.center { text-align: center; }
        tbody tr { border-bottom: 1px solid #e8e8e8; }
        tbody td { padding: 16px 12px; color: #333; }
        tbody td.right { text-align: right; }
        tbody td.center { text-align: center; }

        /* TOTAUX */
        .totals { margin: 25px 0 35px; }
        .totals-row { display: flex; justify-content: flex-end; padding: 8px 12px; font-size: 14px; }
        .totals-row .totals-label { width: 130px; font-weight: 700; color: #2c2c2c; text-align: left; }
        .totals-row .totals-value { width: 130px; text-align: right; color: #333; }
        .totals-row.ttc { margin-top: 5px; padding-top: 14px; border-top: 1px solid #e8e8e8; }
        .totals-row.ttc .totals-label,
        .totals-row.ttc .totals-value { color: {{ $palette['primary'] }}; font-weight: 700; font-size: 15px; }

        /* CONDITIONS PAIEMENT */
        .payment-terms {
            display: grid; grid-template-columns: 1fr 1fr; gap: 30px;
            padding: 18px 20px; background-color: {{ $palette['soft'] }};
            border-left: 3px solid {{ $palette['primary'] }};
            margin-bottom: 50px; font-size: 13px;
        }
        .payment-terms .term-label { font-weight: 700; color: #2c2c2c; margin-bottom: 5px; }
        .payment-terms .term-value { color: #5a5a5a; }

        /* PIED DE PAGE */
        .footer {
            border-top: 1px solid #d0d0d0; padding-top: 20px;
            display: grid; grid-template-columns: 1fr 1fr 1fr;
            gap: 30px; font-size: 11px; color: #5a5a5a; line-height: 1.7;
        }
        .footer .footer-col strong { display: block; color: #2c2c2c; font-weight: 700; margin-bottom: 6px; font-size: 12px; }
        .footer .footer-col.bank strong { color: {{ $palette['primary'] }}; }
        .footer .bank-row { display: flex; justify-content: space-between; margin-bottom: 2px; }
        .footer .bank-row .bank-label { color: #2c2c2c; font-weight: 600; }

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
        </div>
    </div>

    <div class="info-row">
        <div class="label">Remit À</div>
        <div class="value">
            <strong>{{ $client->nom ?? '' }}</strong>
            <div>{{ $client->adresse ?? '' }}</div>
        </div>
    </div>

    <div class="meta-grid">
        <div class="meta-item">
            <div class="meta-label">Date de facturation</div>
            <div class="meta-value">{{ $facture->date_facture ?? '' }}</div>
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
        <div class="meta-item">
            <div class="meta-label">Échéance</div>
            <div class="meta-value">{{ $facture->date_echeance ?? '' }}</div>
        </div>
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
        <div class="totals-row">
            <div class="totals-label">Total TVA</div>
            <div class="totals-value">{{ number_format($totaux['tva'], 0, ',', ' ') }} {{ $totaux['devise'] }}</div>
        </div>
        <div class="totals-row ttc">
            <div class="totals-label">Total TTC</div>
            <div class="totals-value">{{ number_format($totaux['ttc'], 0, ',', ' ') }} {{ $totaux['devise'] }}</div>
        </div>
    </div>

    <div class="payment-terms">
        <div class="term-block">
            <div class="term-label">Condition de règlement</div>
            <div class="term-value">30 jours à compter de la date de facturation</div>
        </div>
        <div class="term-block">
            <div class="term-label">Mode de paiement</div>
            <div class="term-value">{{ $facture->mode_reglement ?? 'Virement bancaire' }}</div>
        </div>
    </div>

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
