# Opérations Spécifiques — SYSCOHADA

> Immobilisations incorporelles · Contrats de location · Portefeuille titres
> Basé sur le Guide d'application du SYSCOHADA

## Comptes clés

| Compte | Libellé |
|--------|---------|
| 211 | Frais de développement |
| 2121 | Brevets |
| 2122 | Licences |
| 2131 | Logiciels |
| 2193 | Logiciels en cours |
| 214 | Marques |
| 215 | Fonds commercial |
| 216 | Droit au bail |
| 6261 | Études et recherches |
| 6342 | Redevances pour brevets et licences |
| 6812 | Dotations aux amortissements des immob. incorporelles |
| 721 | Production immobilisée — incorporelles |
| 173 | Dettes de location acquisition / crédit-bail |
| 623 | Redevances de location acquisition |
| 672 | Intérêts dans loyers de location acquisition |
| 2714 | Créances de location financement |
| 775 | Intérêts dans loyers de location-financement |
| 50x | Titres de placement |
| 261 | Titres de participation |
| 274x | Titres immobilisés |
| 2746 | Titres immobilisés — actions |
| 2741 | Titres immobilisés de l'activité de portefeuille (TIAP) |
| 472 | Versements restant à effectuer sur titres non libérés |
| 816 | Valeurs comptables des cessions d'immob. financières |
| 826 | Produits des cessions d'immob. financières |
| 6771 | Pertes sur cessions de titres de placement |
| 777 | Gains sur cessions de titres de placement |

---

## 1. Immobilisations incorporelles

### 1.1 Frais de recherche et de développement

**Règle fondamentale :**
- Frais de **recherche fondamentale et appliquée** → toujours en **charges (classe 6)**, jamais activables
- Frais de **développement** → activables en **211** via le compte **721** si les 6 conditions SYSCOHADA sont réunies

**6 conditions d'activation des frais de développement :**
1. Faisabilité technique d'achèvement
2. Intention d'achever et d'utiliser ou vendre
3. Capacité à utiliser ou vendre
4. Probabilité d'avantages économiques futurs
5. Disponibilité des ressources pour achever
6. Capacité à évaluer les dépenses de façon fiable

**En cours d'exercice N — Charges R&D par nature :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6261 | Études et recherches (frais fondamentaux/appliqués) | 220 000 000 | |
| 401/521 | Fournisseurs / Banque | | 220 000 000 |

**Au 31/12/N — Activation des frais de développement éligibles :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 211 | Frais de développement (coût activable fin N) | 110 000 000 | |
| 721 | Production immobilisée — incorporelles | | 110 000 000 |

**Dépôt de brevet lié au développement :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 2121 | Brevets (frais développement 110M + frais dépôt 750K) | 110 750 000 | |
| 211 | Frais de développement (soldé) | | 110 000 000 |
| 521 | Banque (frais de dépôt) | | 750 000 |

**Au 31/12/N+1 — Dotation aux amortissements (durée 5 ans) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6812 | Dotations aux amortissements des immob. incorp. | 22 150 000 | |
| 2812 | Amortissements des brevets (110 750 000 / 5) | | 22 150 000 |

> L'amortissement commence **dès la mise en service**, pas dès l'activation.

### 1.2 Brevets acquis avec redevances périodiques

**Deux traitements selon la prévisibilité du CA :**

| Situation | Traitement |
|-----------|-----------|
| CA évaluable de façon fiable | Valeur d'entrée = partie fixe + valeur actualisée des redevances probables |
| CA non évaluable | Seule la partie fixe est immobilisée ; redevances variables en **6342** |

**01/01/N — Activation (CA évaluable) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 2121 | Brevets (50 000 fixe + 62 170 actualisé) | 112 170 | |
| 521 | Banque (versement immédiat) | | 50 000 |
| 4811 | Fournisseurs d'investissements — immo. incorp. | | 62 170 |

**31/12/N — Paiement redevance réelle (CA évaluable) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4811 | Fournisseurs d'investissements | 32 500 | |
| 521 | Banque | | 32 500 |

**31/12/N — Paiement redevance (CA non évaluable) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6342 | Redevances pour brevets, licences | 32 500 | |
| 521 | Banque | | 32 500 |

### 1.3 Marques — compte 214

**Règles :**
- Marque **développée en interne** → charges (classe 6), **jamais immobilisable**
- Marque **acquise** → immobilisée en **214** au coût d'acquisition
- Durée d'utilité **indéfinie** → pas d'amortissement, test de dépréciation annuel obligatoire
- Durée d'utilité **devenant définie** → amortissement sur la durée restante

**Acquisition de la marque Y (durée indéfinie) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 214 | Marques (coût d'acquisition) | 100 000 | |
| 4811 | Fournisseurs d'investissements — immo. incorp. | | 100 000 |

**31/12/N+1 — Début d'amortissement (durée devenant définie : 2 ans) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6812 | Dotations aux amortissements des immob. incorp. | 50 000 | |
| 2814 | Amortissements des marques (100 000 / 2) | | 50 000 |

### 1.4 Logiciels créés en interne — comptes 2131 / 2193

**Phases par nature :**

| Phase | Traitement |
|-------|-----------|
| Étude préalable, analyse fonctionnelle | Charges (non activable) |
| Analyse organique, programmation, tests, documentation | Activable → 2193 via 721 |
| Maintenance | Toujours en charges (jamais immobilisable) |

**31/12/N-1 — Activation des dépenses éligibles :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 2193 | Logiciels en cours (analyse organique activable) | 54 000 000 | |
| 721 | Production immobilisée — incorporelles | | 54 000 000 |

**01/04/N — Achèvement et mise en service :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 2131 | Logiciels (coût total : 54M + 114M) | 168 000 000 | |
| 2193 | Logiciels en cours (soldé) | | 54 000 000 |
| 721 | Production immobilisée incorp. (T1 N) | | 114 000 000 |

**31/12/N — Dotation aux amortissements (9 mois, durée 5 ans) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6812 | Dotations aux amortissements des immob. incorp. | 25 200 000 | |
| 2813 | Amortissements des logiciels (168M/5 × 9/12) | | 25 200 000 |

### 1.5 Fonds commercial — compte 215

**Calcul** : Prix global d'acquisition − Somme des actifs identifiés à leur valeur de marché.

**Règles :**
- **Non amortissable** de façon systématique
- Test de dépréciation annuel **obligatoire**
- Dépréciation du fonds commercial : **définitive, jamais reprise**

**Acquisition d'un fonds de commerce (décomposition) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 2121 | Brevets (valeur identifiée) | 40 000 000 | |
| 2122 | Licences (valeur identifiée) | 5 000 000 | |
| 2411 | Matériel industriel | 60 000 000 | |
| 2412 | Outillage industriel | 27 500 000 | |
| 215 | Fonds commercial (250M − 182,5M) | 42 500 000 | |
| 216 | Droit au bail | 25 000 000 | |
| 2451 | Matériel automobile | 50 000 000 | |
| 481 | Fournisseurs d'investissements (prix global) | | 250 000 000 |

---

## 2. Contrats de location

### 2.1 Location-acquisition (crédit-bail) — chez le preneur

Le contrat transfère la quasi-totalité des risques et avantages au preneur. Le bien est **immobilisé dès la signature** et la dette de location est constatée en **173**.

**Comptabilisation initiale :**
- **2xx** : valeur totale du bien (dette + frais d'installation)
- **173** : dette de location
- **623** : redevances (loyer complet), puis éclatée

**01/01/N — Immobilisation et constatation de la dette :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 2411 | Matériel industriel (450 000 dette + 50 000 frais) | 500 000 | |
| 173 | Dettes de location acquisition / crédit-bail | | 450 000 |
| 4812 | Fournisseurs d'investissements (frais installation) | | 50 000 |

**31/12/N — Constatation et règlement du loyer :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 623 | Redevances de location acquisition (loyer annuel) | 80 650 | |
| 401 | Fournisseurs | | 80 650 |
| 401 | Fournisseurs | 80 650 | |
| 521 | Banque | | 80 650 |

**31/12/N — Éclatement du loyer : capital + intérêts :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 173 | Dettes de location acquisition (remboursement capital) | 44 650 | |
| 672 | Intérêts dans loyers de location acquisition (450 000×8%) | 36 000 | |
| 623 | Redevances de location acquisition (soldé) | | 80 650 |

**31/12/N — Dotation aux amortissements (durée d'utilité : 10 ans) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6813 | Dotations aux amortissements des immob. corp. | 50 000 | |
| 28411 | Amortissements du matériel industriel (500 000/10) | | 50 000 |

> Le bien est amorti sur sa **durée d'utilité**, indépendamment de la durée du contrat.

**31/12/N+6 — Levée d'option d'achat :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 623 | Redevances de location acquisition (prix de levée) | 51 600 | |
| 521 | Banque | | 51 600 |
| 173 | Dettes de location acquisition (soldé) | 51 600 | |
| 623 | Redevances de location acquisition (neutralisation) | | 51 600 |

### 2.2 Location-financement — chez le bailleur

Chez le bailleur : traité comme une **vente à crédit**. Le bien loué est décomptabilisé dès la signature et une créance de location-financement (**2714**) est constatée.

**01/01/N — Constatation de la vente et sortie du stock :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 2714 | Créances de location financement / location-vente | 450 000 | |
| 702 | Ventes de produits finis (prix de vente) | | 450 000 |
| 736 | Variation de stocks produits finis (déstockage) | 400 000 | |
| 361 | Stocks de produits finis (coût de fabrication) | | 400 000 |

**31/12/N — Encaissement du premier loyer et ventilation :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 521 | Banque | 70 000 | |
| 2714 | Créances de location financement (capital) | | 25 000 |
| 775 | Intérêts dans loyers de location-financement (10%×450K) | | 45 000 |

> Contrairement au preneur, le bailleur ne comptabilise **pas d'amortissement** sur le bien loué (il l'a sorti de son actif). Son produit = intérêts **775**.

---

## 3. Portefeuille titres

### Classification des titres

| Type | Compte | Critère | Frais d'acquisition |
|------|--------|---------|---------------------|
| Titres de placement | 50x | Court terme | 5016/5026 (sous-compte séparé) |
| Titres de participation | 261 | Contrôle / influence notable | Inclus dans le coût |
| TIAP (obligations durables) | 2741 | Détention durable sans contrôle | Inclus dans le coût |
| Titres immobilisés (actions) | 2746 | Détention durable (petite participation) | Inclus dans le coût |

### 3.1 Acquisition de titres

**Actions SICAV (placement court terme) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 5022 | Actions cotées SICAV (5 000 × 12 000) | 60 000 000 | |
| 5026 | Frais d'acquisition des actions (1,5%) | 900 000 | |
| 521 | Banque | | 60 900 000 |

**Titres de participation (80%) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 261 | Titres de participation (2 500 × 16 000 + 1,5%) | 40 600 000 | |
| 521 | Banque | | 40 600 000 |

**Obligations TIAP (durables) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 2741 | Titres immobilisés de l'activité de portefeuille | 30 450 000 | |
| 521 | Banque (1 500 × 20 000 + 1,5%) | | 30 450 000 |

**Actions détenues durablement (petite participation 2%) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 2746 | Titres immobilisés — Actions (1 000 × 18 000 + 1,5%) | 18 270 000 | |
| 521 | Banque | | 18 270 000 |

### 3.2 Titres non entièrement libérés

- À la souscription : débit **2746** pour la valeur totale (nominal + prime + frais)
- Versement restant dû → crédit **472 Versements restant à effectuer**
- À l'appel du capital → débit 472 / crédit 521

**Souscription (moitié libérée) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 2746 | Titres immobilisés actions (valeur totale + frais) | 241 000 000 | |
| 472 | Versements restant à effectuer sur titres non libérés | | 100 000 000 |
| 521 | Banque (moitié + frais) | | 141 000 000 |

**Libération de la 2ème moitié :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 472 | Versements restant à effectuer (soldé) | 100 000 000 | |
| 521 | Banque | | 100 000 000 |

### 3.3 Cession de titres de participation

**Sortie du patrimoine :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 816 | Valeurs comptables des cessions d'immob. financières | 50 000 000 | |
| 274 | Titres immobilisés (valeur d'origine) | | 50 000 000 |

**Constatation du produit :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4856 | Créances sur cessions d'immobilisations financières | 48 000 000 | |
| 826 | Produits des cessions d'immob. financières | | 48 000 000 |

**Reprise de dépréciation sur titres cédés :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 2974 | Dépréciations des titres immobilisés (reprise) | 6 000 000 | |
| 7972 | Reprises de dépréciations des immob. financières | | 6 000 000 |

> **Incidence sur le résultat** :
> - Résultat financier = +6 000 000 (reprise dépréciation)
> - Résultat HAO = 48 000 000 (produit 826) − 50 000 000 (valeur comptable 816) = **−2 000 000** (moins-value)
> - Impact net global = **+4 000 000**

### 3.4 Cession de titres de placement

Évaluation au coût d'entrée (**PEPS** ou **CMP**).

| Sens | Compte | Nature |
|------|--------|--------|
| Prix cession < coût d'entrée | 6771 | Perte sur cessions titres de placement |
| Prix cession > coût d'entrée | 777 | Gain sur cessions titres de placement |
| Dépréciation fin d'exercice | 6795 / 590 | Ajustée chaque fin d'exercice |

**31/12/N-1 — Dépréciation du portefeuille de placement :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6795 | Charges pour dépréciations sur titres de placement | 175 000 | |
| 590 | Dépréciations des titres de placement | | 175 000 |

**01/09/N — Cession 2 500 titres (méthode PEPS, perte sur cession) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4721 | Créances sur cession de titres de placement | 29 000 000 | |
| 6771 | Pertes sur cessions de titres de placement | 250 000 | |
| 50 | Titres de placement (PEPS : valeur entrée 29 250 000) | | 29 250 000 |

> Valeur d'entrée PEPS = 1 000×12 000 + 500×12 500 + 1 000×11 000 = 29 250 000. Prix de cession = 29 000 000. Perte = 250 000.

---

*Document établi sur la base du Guide d'application du SYSCOHADA.*
