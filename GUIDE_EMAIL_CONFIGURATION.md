# Guide de Configuration Email - Proposition Commerciale

## 📧 Configuration Créée

Une configuration email exemple a été créée dans votre base de données avec tous les paramètres nécessaires.

## 🏷️ Variables Disponibles dans les Templates

Vous pouvez utiliser ces variables dans les champs `proposition_email_subject` et `proposition_email_body` :

| Variable | Description | Exemple de Valeur | Utilisé Pour |
|----------|-------------|-------------------|--------------|
| `{nom_complet}` | Nom complet du lead | "Jean Dupont" | Opportunités |
| `{raison_sociale}` | Raison sociale du tiers/entreprise | "ASNEC SARL" | Tiers et Opportunités |
| `{code_opportunite}` | Code de l'opportunité | "OPP-2025-001" | Opportunités |
| `{code_tiers}` | Code du tiers | "TIERS-2025-001" | Tiers |

## 📝 Exemples de Templates

### Sujet d'Email (proposition_email_subject)

```
Proposition Commerciale - {code_opportunite}{code_tiers}
```

**Résultats possibles :**
- Pour opportunité : `Proposition Commerciale - OPP-2025-001`
- Pour tiers : `Proposition Commerciale - TIERS-2025-001`

### Corps d'Email (proposition_email_body)

```
Bonjour {nom_complet}{raison_sociale},

Nous avons le plaisir de vous transmettre notre proposition commerciale.

Vous trouverez en pièce jointe le détail de notre offre correspondant à votre demande concernant {code_opportunite}{code_tiers}.

N'hésitez pas à nous contacter pour toute question ou précision.

Cordialement,
L'équipe ASNEC
```

**Résultat pour opportunité avec lead "Jean Dupont" :**
```
Bonjour Jean Dupont,

Nous avons le plaisir de vous transmettre notre proposition commerciale.

Vous trouverez en pièce jointe le détail de notre offre correspondant à votre demande concernant OPP-2025-001.

N'hésitez pas à nous contacter pour toute question ou précision.

Cordialement,
L'équipe ASNEC
```

**Résultat pour tiers "ASNEC SARL" :**
```
Bonjour ASNEC SARL,

Nous avons le plaisir de vous transmettre notre proposition commerciale.

Vous trouverez en pièce jointe le détail de notre offre correspondant à votre demande concernant TIERS-2025-001.

N'hésitez pas à nous contacter pour toute question ou précision.

Cordialement,
L'équipe ASNEC
```

## 🎯 Comment les Variables Fonctionnent

### Logique de Remplacement

Les variables sont remplacées automatiquement selon le contexte :

1. **Pour une Opportunité :**
   - `{nom_complet}` → Nom du lead
   - `{raison_sociale}` → Raison sociale de l'entreprise du lead
   - `{code_opportunite}` → Code de l'opportunité
   - `{code_tiers}` → Vide (sera remplacé par "")

2. **Pour un Tiers :**
   - `{nom_complet}` → Nom du tiers
   - `{raison_sociale}` → Raison sociale du tiers
   - `{code_opportunite}` → Vide (sera remplacé par "")
   - `{code_tiers}` → Code du tiers

### Valeurs Vides

Si une variable n'a pas de valeur, elle sera remplacée par une chaîne vide.

**Exemple :**
```
Template : "Bonjour {nom_complet}{raison_sociale}"

Si nom_complet = "Jean" et raison_sociale = ""
Résultat : "Bonjour Jean"

Si nom_complet = "" et raison_sociale = "ASNEC SARL"
Résultat : "Bonjour ASNEC SARL"
```

## 🔧 Comment Modifier les Templates

### Via SQL (Base de données)

```sql
UPDATE email_configurations
SET
  proposition_email_subject = 'Votre nouveau sujet avec {code_opportunite}',
  proposition_email_body = 'Votre nouveau message avec {nom_complet}'
WHERE is_active = 1;
```

### Via l'API (si vous avez une interface d'admin)

**Endpoint :** `PUT /api/v1/communication/email/configuration/{id}`

**Payload :**
```json
{
  "proposition_email_subject": "Proposition Commerciale - {code_opportunite}{code_tiers}",
  "proposition_email_body": "Bonjour {nom_complet}{raison_sociale},\n\nVotre message personnalisé ici...\n\nCordialement"
}
```

## 📋 Templates Supplémentaires

### Template Formel

**Sujet :**
```
Proposition Commerciale N° {code_opportunite}{code_tiers}
```

**Corps :**
```
Madame, Monsieur {nom_complet}{raison_sociale},

Suite à votre demande, nous vous prions de trouver ci-joint notre proposition commerciale détaillée.

Cette offre fait référence au dossier {code_opportunite}{code_tiers} et reste valable pendant 30 jours.

Pour toute information complémentaire, notre équipe commerciale reste à votre disposition.

Nous vous remercions de l'intérêt que vous portez à nos services.

Cordialement,
L'équipe Commerciale
```

### Template Convivial

**Sujet :**
```
Votre Proposition Commerciale - Ref: {code_opportunite}{code_tiers}
```

**Corps :**
```
Bonjour {nom_complet}{raison_sociale} 👋

Merci pour votre intérêt !

Vous trouverez en pièce jointe notre proposition commerciale concernant votre projet {code_opportunite}{code_tiers}.

On reste dispo si vous avez des questions ! 😊

À très vite,
L'équipe ASNEC
```

### Template Court

**Sujet :**
```
Proposition {code_opportunite}{code_tiers}
```

**Corps :**
```
{nom_complet}{raison_sociale},

Votre proposition commerciale en pièce jointe.

Référence : {code_opportunite}{code_tiers}

Cordialement
```

## 🔍 Vérification de la Configuration

### Via API

```bash
curl -X GET "http://votre-api/api/v1/communication/email/proposition-templates" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Réponse attendue :**
```json
{
  "status": "success",
  "data": {
    "subject": "Proposition Commerciale - {code_opportunite}{code_tiers}",
    "body": "Bonjour {nom_complet}{raison_sociale},\n\nNous avons le plaisir..."
  }
}
```

### Via SQL

```sql
SELECT
  proposition_email_subject,
  proposition_email_body,
  is_active
FROM email_configurations
WHERE is_active = 1;
```

## ⚠️ Points Importants

1. **Une seule configuration active** : Seule la configuration avec `is_active = true` sera utilisée
2. **Variables sensibles à la casse** : Utilisez exactement `{nom_complet}` et non `{Nom_Complet}`
3. **Accolades obligatoires** : Les variables doivent être entre accolades `{variable}`
4. **Pas d'espaces** : `{nom_complet}` et non `{ nom_complet }`
5. **Fallback automatique** : Si pas de configuration, les valeurs par défaut sont utilisées

## 🚀 Ajout de Nouvelles Variables (Pour les Développeurs)

Si vous souhaitez ajouter de nouvelles variables :

1. **Backend** - Modifier le fichier `create.vue` (opportunités ou tiers)
```javascript
const variables: Record<string, string> = {
  nom_complet: opportunite.value?.lead?.nom_complet || '',
  code_opportunite: opportunite.value?.code_opportunite || '',
  // Ajouter votre nouvelle variable ici
  votre_variable: opportunite.value?.votre_champ || '',
}
```

2. **Utilisation** - Dans le template
```
Bonjour {nom_complet},
Votre référence : {votre_variable}
```

## 📞 Support

Pour toute question sur l'utilisation des templates :
- Consultez ce guide
- Vérifiez les logs de la console du navigateur
- Testez avec l'endpoint `/api/v1/communication/email/proposition-templates`
