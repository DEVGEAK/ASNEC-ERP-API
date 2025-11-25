-- ========================================
-- EXEMPLES DE MODIFICATION DES TEMPLATES
-- Configuration Email - Proposition Commerciale
-- ========================================

-- ========================================
-- 1. VOIR LA CONFIGURATION ACTUELLE
-- ========================================
SELECT
    id,
    company_name,
    proposition_email_subject,
    proposition_email_body,
    is_active
FROM email_configurations
WHERE is_active = 1;


-- ========================================
-- 2. MODIFIER LE SUJET DE L'EMAIL
-- ========================================

-- Sujet simple
UPDATE email_configurations
SET proposition_email_subject = 'Proposition Commerciale - {code_opportunite}{code_tiers}'
WHERE is_active = 1;

-- Sujet avec numéro
UPDATE email_configurations
SET proposition_email_subject = 'Proposition N° {code_opportunite}{code_tiers}'
WHERE is_active = 1;

-- Sujet avec nom de l'entreprise
UPDATE email_configurations
SET proposition_email_subject = '[ASNEC] Proposition Commerciale - Ref: {code_opportunite}{code_tiers}'
WHERE is_active = 1;


-- ========================================
-- 3. MODIFIER LE CORPS DE L'EMAIL
-- ========================================

-- Corps formel
UPDATE email_configurations
SET proposition_email_body = 'Madame, Monsieur {nom_complet}{raison_sociale},

Suite à votre demande, nous vous prions de trouver ci-joint notre proposition commerciale détaillée.

Cette offre fait référence au dossier {code_opportunite}{code_tiers} et reste valable pendant 30 jours.

Pour toute information complémentaire, notre équipe commerciale reste à votre disposition.

Cordialement,
L''équipe ASNEC'
WHERE is_active = 1;

-- Corps convivial
UPDATE email_configurations
SET proposition_email_body = 'Bonjour {nom_complet}{raison_sociale} 👋

Merci pour votre intérêt !

Vous trouverez en pièce jointe notre proposition commerciale concernant votre projet {code_opportunite}{code_tiers}.

N''hésitez pas à nous contacter si vous avez des questions !

À très vite,
L''équipe ASNEC'
WHERE is_active = 1;

-- Corps court et simple
UPDATE email_configurations
SET proposition_email_body = '{nom_complet}{raison_sociale},

Votre proposition commerciale en pièce jointe.

Référence : {code_opportunite}{code_tiers}

Cordialement,
ASNEC'
WHERE is_active = 1;

-- Corps détaillé avec instructions
UPDATE email_configurations
SET proposition_email_body = 'Bonjour {nom_complet}{raison_sociale},

Nous avons le plaisir de vous transmettre notre proposition commerciale.

📄 RÉFÉRENCE : {code_opportunite}{code_tiers}

Vous trouverez en pièce jointe :
- Le détail de notre offre
- Les conditions tarifaires
- Les délais de réalisation

Cette proposition reste valable 30 jours à compter de ce jour.

Pour toute question ou modification, n''hésitez pas à nous contacter :
📧 Email : contact@asnec.com
📞 Tél : +242 06 123 45 67

Nous restons à votre disposition.

Cordialement,
L''équipe Commerciale ASNEC'
WHERE is_active = 1;


-- ========================================
-- 4. MODIFIER SUJET ET CORPS EN MÊME TEMPS
-- ========================================

UPDATE email_configurations
SET
    proposition_email_subject = 'Votre Proposition Commerciale - {code_opportunite}{code_tiers}',
    proposition_email_body = 'Bonjour {nom_complet}{raison_sociale},

Nous sommes ravis de vous présenter notre proposition commerciale.

📋 Référence : {code_opportunite}{code_tiers}
📎 Document en pièce jointe

N''hésitez pas à nous contacter pour toute question.

Cordialement,
L''équipe ASNEC'
WHERE is_active = 1;


-- ========================================
-- 5. TEMPLATES PAR LANGUE
-- ========================================

-- Template en français
UPDATE email_configurations
SET
    proposition_email_subject = 'Proposition Commerciale - {code_opportunite}{code_tiers}',
    proposition_email_body = 'Bonjour {nom_complet}{raison_sociale},

Veuillez trouver ci-joint notre proposition commerciale.

Référence : {code_opportunite}{code_tiers}

Cordialement'
WHERE is_active = 1;

-- Template en anglais (si besoin)
UPDATE email_configurations
SET
    proposition_email_subject = 'Commercial Proposal - {code_opportunite}{code_tiers}',
    proposition_email_body = 'Hello {nom_complet}{raison_sociale},

Please find attached our commercial proposal.

Reference: {code_opportunite}{code_tiers}

Best regards'
WHERE is_active = 1;


-- ========================================
-- 6. VOIR TOUTES LES CONFIGURATIONS
-- ========================================

SELECT
    id,
    company_name,
    proposition_email_subject,
    LEFT(proposition_email_body, 50) as body_preview,
    is_active,
    created_at,
    updated_at
FROM email_configurations
ORDER BY is_active DESC, id DESC;


-- ========================================
-- 7. ACTIVER UNE CONFIGURATION SPÉCIFIQUE
-- ========================================

-- Désactiver toutes les configurations
UPDATE email_configurations SET is_active = 0;

-- Activer la configuration avec ID = 2
UPDATE email_configurations SET is_active = 1 WHERE id = 2;


-- ========================================
-- 8. CRÉER UNE NOUVELLE CONFIGURATION
-- ========================================

INSERT INTO email_configurations (
    company_name,
    company_email,
    company_phone,
    company_address,
    proposition_email_subject,
    proposition_email_body,
    is_active,
    created_at,
    updated_at
) VALUES (
    'Votre Entreprise',
    'contact@exemple.com',
    '+242 06 000 00 00',
    'Adresse de votre entreprise',
    'Proposition Commerciale - {code_opportunite}{code_tiers}',
    'Bonjour {nom_complet}{raison_sociale},

Votre proposition commerciale en pièce jointe.

Cordialement',
    1, -- Activer cette configuration
    NOW(),
    NOW()
);


-- ========================================
-- 9. SUPPRIMER UNE CONFIGURATION
-- ========================================

-- Attention : Cela supprimera définitivement la configuration
-- DELETE FROM email_configurations WHERE id = 3;

-- Mieux : Utiliser soft delete si disponible
UPDATE email_configurations SET deleted_at = NOW() WHERE id = 3;


-- ========================================
-- 10. TESTER LE REMPLACEMENT DES VARIABLES
-- ========================================

-- Voir comment les variables seront remplacées
SELECT
    REPLACE(
        REPLACE(
            REPLACE(
                REPLACE(
                    proposition_email_subject,
                    '{nom_complet}', 'Jean Dupont'
                ),
                '{raison_sociale}', 'ASNEC SARL'
            ),
            '{code_opportunite}', 'OPP-2025-001'
        ),
        '{code_tiers}', ''
    ) as sujet_apres_remplacement,
    REPLACE(
        REPLACE(
            REPLACE(
                REPLACE(
                    proposition_email_body,
                    '{nom_complet}', 'Jean Dupont'
                ),
                '{raison_sociale}', ''
            ),
            '{code_opportunite}', 'OPP-2025-001'
        ),
        '{code_tiers}', ''
    ) as corps_apres_remplacement
FROM email_configurations
WHERE is_active = 1;


-- ========================================
-- NOTES IMPORTANTES
-- ========================================

-- Les variables disponibles :
-- {nom_complet}       : Nom complet du lead (pour opportunités)
-- {raison_sociale}    : Raison sociale du tiers/entreprise
-- {code_opportunite}  : Code de l'opportunité
-- {code_tiers}        : Code du tiers

-- Règles :
-- 1. Une seule configuration peut être active (is_active = 1)
-- 2. Les variables doivent être entre accolades : {variable}
-- 3. Pas d'espaces dans les noms de variables
-- 4. Les variables vides sont remplacées par une chaîne vide
-- 5. Utilisez '' pour échapper les apostrophes dans les requêtes SQL
