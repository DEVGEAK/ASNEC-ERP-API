<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Votre espace {{ $appName }} est prêt</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f4f5;font-family:'Segoe UI',Arial,sans-serif;">

  <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f4f5;padding:32px 16px;">
    <tr>
      <td align="center">
        <table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;">

          <!-- ── En-tête ── -->
          <tr>
            <td style="background-color:#7F1D1D;border-radius:12px 12px 0 0;padding:32px 40px;text-align:center;">
              <img
                src="{{ config('app.url') }}/images/logo-asnec.png"
                alt="{{ $appName }}"
                width="140"
                style="display:block;margin:0 auto 12px;max-height:50px;width:auto;"
              />
              <p style="margin:0;color:#fca5a5;font-size:12px;letter-spacing:3px;text-transform:uppercase;font-weight:600;">
                Plateforme de gestion
              </p>
            </td>
          </tr>

          <!-- ── Corps ── -->
          <tr>
            <td style="background-color:#ffffff;padding:40px 40px 32px;">

              <!-- Badge succès -->
              <div style="text-align:center;margin-bottom:28px;">
                <span style="display:inline-block;background-color:#fef2f2;border:1px solid #fecaca;color:#7F1D1D;font-size:13px;font-weight:600;padding:6px 16px;border-radius:20px;">
                  ✅ &nbsp;Espace créé avec succès
                </span>
              </div>

              <h1 style="margin:0 0 8px;font-size:22px;font-weight:700;color:#111827;text-align:center;">
                Votre espace est prêt&nbsp;!
              </h1>
              <p style="margin:0 0 28px;font-size:14px;color:#6b7280;text-align:center;">
                Bienvenue sur <strong style="color:#7F1D1D;">{{ $appName }}</strong>
              </p>

              <!-- Message principal -->
              <p style="margin:0 0 24px;font-size:15px;color:#374151;line-height:1.7;">
                Bonjour,<br><br>
                L'espace <strong>{{ $tenant->name }}</strong> a été configuré et est maintenant opérationnel.
                Vous pouvez vous connecter dès à présent avec les identifiants ci-dessous.
              </p>

              <!-- Bloc identifiants -->
              <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#fafafa;border:1px solid #e5e7eb;border-radius:8px;margin-bottom:28px;">
                <tr>
                  <td style="padding:20px 24px;">
                    <p style="margin:0 0 12px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:2px;color:#9ca3af;">Vos identifiants</p>

                    <table width="100%" cellpadding="0" cellspacing="0">
                      <tr>
                        <td style="padding:6px 0;border-bottom:1px solid #f3f4f6;">
                          <span style="font-size:12px;color:#9ca3af;display:inline-block;width:100px;">Email</span>
                          <strong style="font-size:14px;color:#111827;">{{ $email }}</strong>
                        </td>
                      </tr>
                      <tr>
                        <td style="padding:6px 0;">
                          @if($dnsCreated && $subdomain)
                            <span style="font-size:12px;color:#9ca3af;display:inline-block;width:100px;">URL dédiée</span>
                            <strong style="font-size:14px;color:#111827;">{{ $subdomain }}</strong>
                          @else
                            <span style="font-size:12px;color:#9ca3af;display:inline-block;width:100px;">Tenant</span>
                            <strong style="font-size:14px;color:#111827;">{{ $tenant->slug }}</strong>
                          @endif
                        </td>
                      </tr>
                    </table>
                  </td>
                </tr>
              </table>

              <!-- Bouton CTA -->
              <div style="text-align:center;margin-bottom:24px;">
                <a
                  href="{{ $loginUrl }}"
                  style="display:inline-block;background-color:#7F1D1D;color:#ffffff;font-size:15px;font-weight:600;text-decoration:none;padding:14px 36px;border-radius:8px;letter-spacing:0.3px;"
                >
                  Accéder à mon espace &rarr;
                </a>
              </div>

              <!-- Lien fallback -->
              <p style="margin:0 0 24px;font-size:12px;color:#9ca3af;text-align:center;">
                Si le bouton ne fonctionne pas, copiez ce lien :<br>
                <a href="{{ $loginUrl }}" style="color:#7F1D1D;word-break:break-all;">{{ $loginUrl }}</a>
              </p>

              @if($dnsCreated && $subdomain)
              <!-- Alerte DNS -->
              <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#fffbeb;border:1px solid #fde68a;border-radius:8px;margin-bottom:8px;">
                <tr>
                  <td style="padding:14px 18px;font-size:13px;color:#92400e;line-height:1.6;">
                    ⏱ &nbsp;<strong>Sous-domaine dédié :</strong> votre adresse <code style="background:#fef3c7;padding:1px 5px;border-radius:3px;">{{ $subdomain }}</code>
                    sera active dans quelques minutes à 24 h (propagation DNS).
                  </td>
                </tr>
              </table>
              @endif

            </td>
          </tr>

          <!-- ── Contact ── -->
          <tr>
            <td style="background-color:#fafafa;border-top:1px solid #e5e7eb;padding:24px 40px;">
              <p style="margin:0 0 10px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:2px;color:#9ca3af;">
                Besoin d'aide ?
              </p>
              <table cellpadding="0" cellspacing="0">
                <tr>
                  <td style="padding:3px 16px 3px 0;font-size:13px;color:#374151;">
                    ✉️ &nbsp;<a href="mailto:contact@asnec-it.com" style="color:#7F1D1D;text-decoration:none;">contact@asnec-it.com</a>
                  </td>
                </tr>
                <tr>
                  <td style="padding:3px 16px 3px 0;font-size:13px;color:#374151;">
                    📞 &nbsp;<a href="tel:+242064289839" style="color:#374151;text-decoration:none;">+242 06 428 98 39</a>
                  </td>
                </tr>
                <tr>
                  <td style="padding:3px 0;font-size:13px;color:#374151;">
                    📞 &nbsp;<a href="tel:+242055313233" style="color:#374151;text-decoration:none;">+242 05 531 32 33</a>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- ── Pied de page ── -->
          <tr>
            <td style="background-color:#7F1D1D;border-radius:0 0 12px 12px;padding:16px 40px;text-align:center;">
              <p style="margin:0;font-size:12px;color:#fca5a5;">
                &copy; {{ date('Y') }} ASNEC-IT &mdash; Tous droits réservés
              </p>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>

</body>
</html>
