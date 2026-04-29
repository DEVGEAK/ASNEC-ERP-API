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
    <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@500;600;700&family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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
            display: flex; flex-direction: column;
        }

        /* EN-TÊTE */
        .top-header { background: {{ $palette['primary'] }}; padding: 38px 60px; display: flex; justify-content: space-between; align-items: center; }
        .logo-wrap { display: flex; align-items: center; gap: 20px; }
        .logo-icon { width: 90px; height: 90px; flex-shrink: 0; }
        .logo-icon svg { width: 100%; height: 100%; }
        .logo-name { color: white; font-size: 36px; font-weight: 800; letter-spacing: -0.5px; line-height: 1; }
        .logo-img { height: 90px; object-fit: contain; }
        .invoice-meta { text-align: right; color: white; }
        .invoice-meta h1 { font-size: 32px; font-weight: 800; letter-spacing: 1.5px; line-height: 1; margin-bottom: 12px; }
        .invoice-meta .meta-row { font-size: 14px; font-weight: 400; line-height: 1.8; }

        /* CORPS */
        .body-section { padding: {{ $forPdf ? '28px 60px 20px' : '38px 60px 30px' }}; flex: 1; }

        /* CLIENT */
        .client-section { margin-bottom: 35px; }
        .client-label { color: {{ $palette['primary'] }}; font-weight: 700; font-size: 16px; margin-bottom: 8px; }
        .client-info { font-size: 14px; line-height: 1.7; }

        /* DATES */
        .dates-section { margin-bottom: 28px; font-size: 13.5px; line-height: 2; }
        .dates-section .row strong { color: {{ $palette['primary'] }}; font-weight: 700; margin-right: 6px; }

        /* OBJET */
        .invoice-object { margin-bottom: 32px; padding: 18px 22px; background: {{ $palette['soft'] }}; border-left: 3px solid {{ $palette['primary'] }}; }
        .invoice-object .object-label { display: block; color: {{ $palette['dark'] }}; font-weight: 700; font-size: 10.5px; letter-spacing: 2.5px; text-transform: uppercase; margin-bottom: 6px; }
        .invoice-object .object-title { font-size: 19px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; }

        /* TABLEAU */
        table { width: 100%; border-collapse: collapse; margin-bottom: 32px; }
        thead th { color: {{ $palette['primary'] }}; font-size: 15px; font-weight: 700; padding: 10px 18px; text-align: left; border-bottom: 1.5px solid {{ $palette['primary'] }}; }
        thead th + th { border-left: 1.5px solid {{ $palette['primary'] }}; }
        thead th.center { text-align: center; } thead th.right { text-align: right; }
        tbody td { padding: 26px 18px; font-size: 14px; border-bottom: 1.5px solid {{ $palette['light'] }}; vertical-align: middle; }
        tbody td + td { border-left: 1.5px solid {{ $palette['light'] }}; }
        tbody tr:last-child td { border-bottom: 0; }
        tbody td.center { text-align: center; } tbody td.right { text-align: right; }

        /* TOTAUX */
        .totals-wrapper { display: flex; justify-content: flex-end; margin-bottom: 35px; padding-right: 18px; }
        .totals { min-width: 320px; }
        .totals-row { display: flex; justify-content: space-between; padding: 7px 0; font-size: 16px; }
        .totals-row .label { color: {{ $palette['primary'] }}; font-weight: 700; }
        .totals-row .value { font-weight: 500; }
        .totals-row.total .label, .totals-row.total .value { color: {{ $palette['primary'] }}; font-weight: 800; font-size: 17px; }

        /* BAS */
        .bottom-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-bottom: 35px; align-items: start; }
        .payment-info { font-size: 13.5px; line-height: 2; }
        .signature-mention { font-size: 13.5px; line-height: 1.6; }

        /* MERCI CURSIVE */
        .thank-you { text-align: center; font-family: 'Caveat', cursive; font-size: 36px; color: {{ $palette['primary'] }}; margin: 30px 0 25px; font-weight: 600; letter-spacing: 0.5px; }

        /* BANDEAU LÉGAL */
        .legal-footer { padding: 18px 60px 28px; position: relative; z-index: 3; }
        .legal-info { text-align: center; font-size: 10.5px; line-height: 1.85; color: #4a4a4a; margin-bottom: 12px; }
        .legal-info .legal-name { color: #1a1a1a; font-weight: 700; font-size: 11.5px; margin-bottom: 4px; }
        .legal-info .sep { margin: 0 8px; color: {{ $palette['primary'] }}; opacity: 0.6; }
        .legal-info strong { color: {{ $palette['primary'] }}; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; font-size: 10px; margin-right: 4px; }
        .contacts-bar { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; align-items: center; border-top: 1.5px solid {{ $palette['light'] }}; padding-top: 16px; text-align: center; color: {{ $palette['primary'] }}; font-weight: 700; font-size: 13px; }

        @if($forPdf)
        /* ─── DOMPDF COMPAT : Grid → Table ─── */
        .bottom-grid { display: table; width: 100%; }
        .bottom-grid > div { display: table-cell; vertical-align: top; width: 50%; padding-right: 20px; }
        .bottom-grid > div:last-child { padding-right: 0; }
        .contacts-bar { display: table; width: 100%; }
        .contacts-bar > div { display: table-cell; vertical-align: middle; width: 33%; text-align: center; padding: 0 10px; }
        @endif
        @@media print { body { background: white; padding: 0; } .facture { box-shadow: none; } }
    </style>
</head>
<body>
<div class="facture">

    <header class="top-header">
        <div class="logo-wrap">
            @if($logoUrl)
                <img src="{{ $logoUrl }}" class="logo-img" alt="Logo">
            @else
                <div class="logo-icon">
                    <svg viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                        <path d="M50 4 C52 35 65 48 96 50 C65 52 52 65 50 96 C48 65 35 52 4 50 C35 48 48 35 50 4 Z" fill="white"/>
                    </svg>
                </div>
                <div class="logo-name">{{ $entreprise->nom_commercial ?? '' }}</div>
            @endif
        </div>
        <div class="invoice-meta">
            <h1>{{ strtoupper($facture->type ?? 'facture') }}</h1>
            <div class="meta-row">N° {{ $facture->code ?? '' }}</div>
            <div class="meta-row">Date : {{ $facture->date_facture ?? '' }}</div>
        </div>
    </header>

    <div class="body-section">

        <div class="client-section">
            <div class="client-label">Client</div>
            <div class="client-info">
                {{ $client->nom ?? '' }}
                @if(!empty($client->adresse))<br>{{ $client->adresse }}@endif
                @if(!empty($client->telephone))<br>Tél. : {{ $client->telephone }}@endif
                @if(!empty($client->email))<br>{{ $client->email }}@endif
                @if(!empty($client->rccm))<br>RCCM : {{ $client->rccm }}@endif
            </div>
        </div>

        <div class="dates-section">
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
                    <th class="center">Qté</th>
                    <th class="center">PU</th>
                    <th class="right">Montant</th>
                </tr>
            </thead>
            <tbody>
                @foreach($lignes as $ligne)
                <tr>
                    <td>{{ $ligne->designation ?? $ligne->description ?? '' }}</td>
                    <td class="center">{{ $ligne->quantite ?? '' }}</td>
                    <td class="center">{{ number_format($ligne->prix_unitaire_ht ?? 0, 0, ',', ' ') }} {{ $totaux['devise'] }}</td>
                    <td class="right">{{ number_format($ligne->total_ht ?? 0, 0, ',', ' ') }} {{ $totaux['devise'] }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals-wrapper">
            <div class="totals">
                <div class="totals-row"><span class="label">Sous total</span><span class="value">{{ number_format($totaux['ht'], 0, ',', ' ') }} {{ $totaux['devise'] }}</span></div>
                @foreach($totaux['taxes'] as $taxe)
                <div class="totals-row"><span class="label">{{ $taxe['nom'] }}</span><span class="value">{{ number_format($taxe['montant'], 0, ',', ' ') }} {{ $totaux['devise'] }}</span></div>
                @endforeach
                <div class="totals-row total"><span class="label">Total TTC</span><span class="value">{{ number_format($totaux['ttc'], 0, ',', ' ') }} {{ $totaux['devise'] }}</span></div>
            </div>
        </div>

        <div class="bottom-grid">
            <div class="payment-info">
                Mode de paiement : {{ $facture->mode_reglement ?? 'Virement bancaire' }}<br>
                Date d'échéance : {{ $facture->date_echeance ?? '' }}
                @if($entreprise->nom_banque || $entreprise->iban)
                <br><br>
                @if($entreprise->nom_banque)Banque : {{ $entreprise->nom_banque }}<br>@endif
                @if($entreprise->iban)IBAN : {{ $entreprise->iban }}<br>@endif
                @if($entreprise->swift)BIC : {{ $entreprise->swift }}@endif
                @endif
            </div>
            <div class="signature-mention">
                Signature suivie de la mention<br>
                « Lu et approuvé, bon pour accord » :
            </div>
        </div>

        <div class="thank-you">Merci pour votre confiance !</div>

    </div>

    <div class="legal-footer">
        <div class="legal-info">
            <div class="legal-name">{{ $entreprise->raison_sociale ?? $entreprise->nom_commercial ?? '' }} &mdash; {{ $entreprise->adresse ?? '' }}</div>
            <div>
                @if($entreprise->numero_registre_commerce)<strong>RCCM</strong> {{ $entreprise->numero_registre_commerce }}<span class="sep">&bull;</span>@endif
                @if($entreprise->numero_identification_fiscale)<strong>NIU</strong> {{ $entreprise->numero_identification_fiscale }}<span class="sep">&bull;</span>@endif
                @if($entreprise->capital_social)<strong>Capital social</strong> {{ number_format($entreprise->capital_social, 0, ',', ' ') }} {{ $entreprise->devise ?? 'XAF' }}@endif
            </div>
        </div>
        <div class="contacts-bar">
            <div>{{ $entreprise->telephone1 ?? '' }}{{ $entreprise->telephone2 ? ' / '.$entreprise->telephone2 : '' }}</div>
            <div>{{ $entreprise->email ?? '' }}</div>
            <div>{{ $entreprise->site_web ?? '' }}</div>
        </div>
    </div>

</div>
</body>
</html>
