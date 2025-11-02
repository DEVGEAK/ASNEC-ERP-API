<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Templates d'emails pour le CRM
    |--------------------------------------------------------------------------
    |
    | Templates prédéfinis pour l'envoi d'emails aux leads et clients
    | Variables disponibles : :lead_entreprise, :lead_nom, :lead_prenom, :lead_secteur, :agent_nom, etc.
    |
    */

    'crm_bienvenue_lead' => [
        'code' => 'crm_bienvenue_lead',
        'nom' => 'Bienvenue nouveau lead',
        'description' => 'Email de bienvenue envoyé lors de la création d\'un nouveau lead',
        'canal' => 'email',
        'sujet' => 'Bienvenue chez ASNEC - :lead_entreprise',
        'contenu' => '
            <html>
            <body style="font-family: Arial, sans-serif; color: #333;">
                <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
                    <h2 style="color: #2c3e50;">Bienvenue chez ASNEC</h2>

                    <p>Bonjour <strong>:lead_nom :lead_prenom</strong>,</p>

                    <p>Nous sommes ravis de vous compter parmi nos prospects pour <strong>:lead_entreprise</strong>.</p>

                    <p>Notre équipe commerciale est à votre disposition pour vous accompagner dans vos projets
                    dans le domaine de <strong>:lead_secteur</strong>.</p>

                    <h3 style="color: #3498db;">Prochaines étapes</h3>
                    <ul>
                        <li>Un de nos conseillers vous contactera sous 48h</li>
                        <li>Nous analyserons vos besoins spécifiques</li>
                        <li>Nous vous proposerons une solution adaptée</li>
                    </ul>

                    <p style="margin-top: 30px;">
                        <a href="mailto:commercial@asnec.cg" style="background-color: #3498db; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px;">
                            Nous contacter
                        </a>
                    </p>

                    <p style="margin-top: 40px; font-size: 12px; color: #7f8c8d;">
                        Cordialement,<br>
                        L\'équipe ASNEC<br>
                        Email: commercial@asnec.cg<br>
                        Tél: +242 XX XXX XXX
                    </p>
                </div>
            </body>
            </html>
        ',
        'variables_requises' => ['lead_entreprise', 'lead_nom', 'lead_prenom', 'lead_secteur']
    ],

    'crm_suivi_lead' => [
        'code' => 'crm_suivi_lead',
        'nom' => 'Suivi de lead',
        'description' => 'Email de suivi après contact initial',
        'canal' => 'email',
        'sujet' => 'Suivi de votre demande - :lead_entreprise',
        'contenu' => '
            <html>
            <body style="font-family: Arial, sans-serif; color: #333;">
                <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
                    <h2 style="color: #2c3e50;">Suivi de votre demande</h2>

                    <p>Bonjour <strong>:lead_nom :lead_prenom</strong>,</p>

                    <p>Nous faisons suite à notre dernier échange concernant <strong>:lead_entreprise</strong>.</p>

                    <p>:message_personnalise</p>

                    <p>N\'hésitez pas à nous contacter pour toute question ou information complémentaire.</p>

                    <p style="margin-top: 40px; font-size: 12px; color: #7f8c8d;">
                        Cordialement,<br>
                        <strong>:agent_nom</strong><br>
                        Commercial ASNEC<br>
                        Email: :agent_email<br>
                        Tél: :agent_telephone
                    </p>
                </div>
            </body>
            </html>
        ',
        'variables_requises' => ['lead_entreprise', 'lead_nom', 'lead_prenom', 'agent_nom', 'agent_email', 'message_personnalise']
    ],

    'crm_proposition_commerciale' => [
        'code' => 'crm_proposition_commerciale',
        'nom' => 'Envoi proposition commerciale',
        'description' => 'Email d\'accompagnement d\'une proposition commerciale',
        'canal' => 'email',
        'sujet' => 'Proposition commerciale - :lead_entreprise',
        'contenu' => '
            <html>
            <body style="font-family: Arial, sans-serif; color: #333;">
                <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
                    <h2 style="color: #2c3e50;">Votre Proposition Commerciale</h2>

                    <p>Bonjour <strong>:lead_nom :lead_prenom</strong>,</p>

                    <p>Comme convenu lors de notre dernier échange, veuillez trouver ci-joint notre proposition commerciale
                    pour <strong>:lead_entreprise</strong>.</p>

                    <div style="background-color: #ecf0f1; padding: 15px; border-radius: 4px; margin: 20px 0;">
                        <h3 style="margin-top: 0; color: #3498db;">Récapitulatif de l\'offre</h3>
                        <p><strong>Domaine :</strong> :lead_secteur</p>
                        <p><strong>Budget estimatif :</strong> :budget_estimatif</p>
                        <p><strong>Durée du projet :</strong> :duree_projet</p>
                    </div>

                    <p>Notre équipe reste à votre entière disposition pour échanger sur cette proposition et
                    répondre à toutes vos questions.</p>

                    <p style="margin-top: 30px;">
                        <a href="tel::agent_telephone" style="background-color: #27ae60; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; margin-right: 10px;">
                            Nous appeler
                        </a>
                        <a href="mailto::agent_email" style="background-color: #3498db; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px;">
                            Répondre par email
                        </a>
                    </p>

                    <p style="margin-top: 40px; font-size: 12px; color: #7f8c8d;">
                        Cordialement,<br>
                        <strong>:agent_nom</strong><br>
                        Commercial ASNEC<br>
                        Email: :agent_email<br>
                        Tél: :agent_telephone
                    </p>
                </div>
            </body>
            </html>
        ',
        'variables_requises' => ['lead_entreprise', 'lead_nom', 'lead_prenom', 'lead_secteur', 'budget_estimatif', 'agent_nom', 'agent_email', 'agent_telephone']
    ],

    'crm_relance_lead' => [
        'code' => 'crm_relance_lead',
        'nom' => 'Relance lead',
        'description' => 'Email de relance d\'un lead inactif',
        'canal' => 'email',
        'sujet' => 'Nous restons à votre écoute - :lead_entreprise',
        'contenu' => '
            <html>
            <body style="font-family: Arial, sans-serif; color: #333;">
                <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
                    <h2 style="color: #2c3e50;">Toujours intéressé ?</h2>

                    <p>Bonjour <strong>:lead_nom :lead_prenom</strong>,</p>

                    <p>Nous n\'avons pas eu de nouvelles depuis notre dernier échange concernant votre projet pour <strong>:lead_entreprise</strong>.</p>

                    <p>Nous souhaitions prendre de vos nouvelles et savoir si vous étiez toujours intéressé par nos services
                    dans le domaine de <strong>:lead_secteur</strong>.</p>

                    <div style="background-color: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0;">
                        <p style="margin: 0;"><strong>Offre spéciale :</strong> Profitez de -10% sur nos services si vous confirmez votre intérêt avant :date_limite</p>
                    </div>

                    <p>N\'hésitez pas à nous contacter pour toute question ou pour planifier un nouvel échange.</p>

                    <p style="margin-top: 40px; font-size: 12px; color: #7f8c8d;">
                        Cordialement,<br>
                        <strong>:agent_nom</strong><br>
                        Commercial ASNEC<br>
                        Email: :agent_email<br>
                        Tél: :agent_telephone
                    </p>
                </div>
            </body>
            </html>
        ',
        'variables_requises' => ['lead_entreprise', 'lead_nom', 'lead_prenom', 'lead_secteur', 'agent_nom', 'agent_email', 'agent_telephone']
    ],

    'crm_lead_gagne' => [
        'code' => 'crm_lead_gagne',
        'nom' => 'Lead gagné - Confirmation',
        'description' => 'Email de confirmation lorsqu\'un lead devient client',
        'canal' => 'email',
        'sujet' => 'Bienvenue parmi nos clients ! - :lead_entreprise',
        'contenu' => '
            <html>
            <body style="font-family: Arial, sans-serif; color: #333;">
                <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
                    <div style="text-align: center; margin-bottom: 30px;">
                        <h1 style="color: #27ae60;">🎉 Félicitations !</h1>
                    </div>

                    <p>Bonjour <strong>:lead_nom :lead_prenom</strong>,</p>

                    <p>Nous sommes ravis de vous compter officiellement parmi nos clients !</p>

                    <p>Votre projet pour <strong>:lead_entreprise</strong> va maintenant pouvoir démarrer dans les meilleures conditions.</p>

                    <div style="background-color: #d4edda; border-left: 4px solid #27ae60; padding: 15px; margin: 20px 0;">
                        <h3 style="margin-top: 0; color: #27ae60;">Prochaines étapes</h3>
                        <ul>
                            <li>Réception du contrat signé</li>
                            <li>Planification du kick-off meeting</li>
                            <li>Mise en place de l\'équipe projet</li>
                            <li>Début des travaux : :date_debut</li>
                        </ul>
                    </div>

                    <p>Votre chargé de compte <strong>:agent_nom</strong> reste votre interlocuteur privilégié tout au long du projet.</p>

                    <p style="margin-top: 30px;">
                        <a href=":lien_portail_client" style="background-color: #3498db; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px;">
                            Accéder à votre espace client
                        </a>
                    </p>

                    <p style="margin-top: 40px; font-size: 12px; color: #7f8c8d;">
                        Cordialement,<br>
                        L\'équipe ASNEC<br>
                        <strong>:agent_nom</strong> - Votre chargé de compte<br>
                        Email: :agent_email<br>
                        Tél: :agent_telephone
                    </p>
                </div>
            </body>
            </html>
        ',
        'variables_requises' => ['lead_entreprise', 'lead_nom', 'lead_prenom', 'agent_nom', 'agent_email', 'agent_telephone', 'date_debut']
    ],

    'crm_lead_perdu' => [
        'code' => 'crm_lead_perdu',
        'nom' => 'Lead perdu - Au revoir',
        'description' => 'Email de clôture lorsqu\'un lead est perdu',
        'canal' => 'email',
        'sujet' => 'Merci de votre confiance - :lead_entreprise',
        'contenu' => '
            <html>
            <body style="font-family: Arial, sans-serif; color: #333;">
                <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
                    <h2 style="color: #2c3e50;">Au revoir et merci</h2>

                    <p>Bonjour <strong>:lead_nom :lead_prenom</strong>,</p>

                    <p>Nous prenons acte de votre décision de ne pas donner suite à notre proposition pour <strong>:lead_entreprise</strong>.</p>

                    <p>Nous vous remercions pour le temps que vous nous avez accordé et pour l\'intérêt que vous avez porté à nos services.</p>

                    <p>Si vous changez d\'avis ou si vous avez de nouveaux projets à l\'avenir, n\'hésitez surtout pas à nous recontacter.
                    Nous serons ravis de travailler avec vous.</p>

                    <div style="background-color: #f8f9fa; padding: 15px; border-radius: 4px; margin: 20px 0;">
                        <p style="margin: 0;"><strong>Votre feedback compte !</strong></p>
                        <p>Si vous le souhaitez, nous serions reconnaissants de connaître les raisons de votre choix.
                        Cela nous aidera à nous améliorer.</p>
                        <p><a href=":lien_feedback" style="color: #3498db;">Partager mon feedback</a></p>
                    </div>

                    <p>Nous vous souhaitons plein succès dans vos projets.</p>

                    <p style="margin-top: 40px; font-size: 12px; color: #7f8c8d;">
                        Cordialement,<br>
                        <strong>:agent_nom</strong><br>
                        Commercial ASNEC<br>
                        Email: :agent_email
                    </p>
                </div>
            </body>
            </html>
        ',
        'variables_requises' => ['lead_entreprise', 'lead_nom', 'lead_prenom', 'agent_nom', 'agent_email']
    ],
];
