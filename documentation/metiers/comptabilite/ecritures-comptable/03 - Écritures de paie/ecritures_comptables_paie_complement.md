# Écritures Comptables — Paie : Du Schéma Simplifié à la Réalité
### Comprendre l'ensemble du circuit de paie

---

## Pourquoi ce document ?

Le schéma classique enseigné en cours est le suivant :

```
641 Salaires bruts      →  421 Rémunérations dues   (bulletin de paie)
645 Charges patronales  →  431 URSSAF                (charges sociales)
421 Rémunérations dues  →  512 Banque                (paiement salarié)
```

Ce schéma est **juste dans son principe** mais **incomplet en pratique**. Il masque toute la mécanique interne de la paie. Ce document explique ce qu'il y a **entre** ces trois lignes, et comment tous les comptes s'articulent.

---

## Partie 1 — Anatomie d'un bulletin de paie

### Le bulletin de paie, pièce maîtresse

Le bulletin de paie est le **document source** de toutes les écritures de paie. Il décompose :

```
┌─────────────────────────────────────────────────────────┐
│                    BULLETIN DE PAIE                     │
├─────────────────────────────────────────────────────────┤
│  SALAIRE BRUT                              3 000,00 €   │
│                                                         │
│  Cotisations salariales                                 │
│  ├── URSSAF (maladie, vieillesse…)          -270,00 €   │
│  ├── Retraite complémentaire (AGIRC-ARRCO)   -90,00 €   │
│  ├── Assurance chômage                       -54,00 €   │
│  └── Mutuelle (part salarié)                 -36,00 €   │
│  Total retenues salariales                  -450,00 €   │
│                                                         │
│  NET À PAYER                               2 550,00 €   │
├─────────────────────────────────────────────────────────┤
│  (en dehors du bulletin, à la charge de l'employeur)    │
│  Charges patronales                        +1 050,00 €  │
│  ├── URSSAF patronal                         +630,00 €  │
│  ├── Retraite patronale                      +240,00 €  │
│  ├── Prévoyance patronale                    +120,00 €  │
│  └── Chômage patronal                         +60,00 €  │
│                                                         │
│  COÛT TOTAL EMPLOYEUR                      4 050,00 €   │
└─────────────────────────────────────────────────────────┘
```

### Ce que chaque ligne génère comme écriture

| Ligne du bulletin | Compte débité | Compte crédité | Explication |
|---|---|---|---|
| Salaire brut | **641** | — | La charge totale pour l'entreprise |
| Cotisations salariales | **641** (inclus) | **431/437x** | Prélevées sur le brut, dues aux organismes |
| Net à payer | — | **421** | Ce que reçoit le salarié |
| Charges patronales | **645x** | **431/437x** | Coût supplémentaire de l'employeur |

---

## Partie 2 — Les comptes 431 et 437 en détail

### Le schéma simplifié utilise "431 URSSAF" pour tout

En réalité, les dettes sociales se répartissent sur **plusieurs comptes** selon l'organisme :

| N° Compte | Organisme | Ce qu'il collecte |
|---|---|---|
| **4311** | URSSAF | Maladie, maternité, invalidité, décès, vieillesse, accidents du travail, allocations familiales, CSG/CRDS |
| **4371** | Caisse de retraite (AGIRC-ARRCO) | Retraite complémentaire cadres et non-cadres |
| **4372** | Autres caisses de retraite | Régimes spéciaux |
| **4374** | Organismes de prévoyance / mutuelle | Complémentaire santé, décès, incapacité |
| **4376** | Organismes de formation | OPCO (ex-OPCA) — financement de la formation |
| **4379** | Autres organismes sociaux | Action logement (1 %), médecine du travail… |

> **Pourquoi les distinguer ?** Parce que chaque organisme a son **RIB**, son **calendrier d'appel**, son **taux**, et sa **déclaration séparée**. Regrouper tout en 431 rend le rapprochement des paiements impossible.

---

## Partie 3 — La décomposition complète de l'écriture de paie

### Exemple fil rouge : salarié non-cadre, brut 3 000 €

| Élément | Montant |
|---|---|
| Salaire brut | 3 000,00 € |
| **Cotisations salariales** | |
| URSSAF salariale | -270,00 € |
| Retraite salariale (AGIRC-ARRCO) | -90,00 € |
| Chômage salariale | -54,00 € |
| Mutuelle salariale | -36,00 € |
| **Net à payer** | **2 550,00 €** |
| **Charges patronales** | |
| URSSAF patronale | +630,00 € |
| Retraite patronale (AGIRC-ARRCO) | +240,00 € |
| Prévoyance patronale | +120,00 € |
| Chômage patronal | +60,00 € |
| **Coût total employeur** | **4 050,00 €** |

### Écriture 1 — Constatation du brut et des cotisations salariales

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 6412 | Salaires bruts — non-cadres | 3 000,00 | |
| 31/03/2026 | 421 | Rémunérations dues (net à payer) | | 2 550,00 |
| 31/03/2026 | 4311 | URSSAF — cotisations salariales | | 270,00 |
| 31/03/2026 | 4371 | Retraite — cotisations salariales | | 90,00 |
| 31/03/2026 | 4311 | Chômage — cotisations salariales | | 54,00 |
| 31/03/2026 | 4374 | Mutuelle — cotisations salariales | | 36,00 |

> **Lecture :** Le 641 est débité du brut total (3 000 €). Le 421 est crédité du net (2 550 €). La différence (450 €) va aux organismes sociaux via les comptes 431x/437x. **L'équilibre débit/crédit est parfait : 3 000 = 2 550 + 270 + 90 + 54 + 36.**

### Écriture 2 — Constatation des charges patronales

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 6451 | Charges URSSAF patronales | 630,00 | |
| 31/03/2026 | 6453 | Charges retraite patronales | 240,00 | |
| 31/03/2026 | 6454 | Charges prévoyance patronales | 120,00 | |
| 31/03/2026 | 6457 | Charges chômage patronales | 60,00 | |
| 31/03/2026 | 4311 | URSSAF — cotisations patronales | | 630,00 |
| 31/03/2026 | 4371 | Retraite — cotisations patronales | | 240,00 |
| 31/03/2026 | 4374 | Prévoyance — cotisations patronales | | 120,00 |
| 31/03/2026 | 4311 | Chômage — cotisations patronales | | 60,00 |

> **Les comptes 431x/437x accumulent maintenant les deux parts :**
> - 4311 URSSAF : 270 (sal.) + 630 (pat.) = **900 €** à payer à l'URSSAF
> - 4371 Retraite : 90 (sal.) + 240 (pat.) = **330 €** à payer à l'AGIRC-ARRCO
> - 4374 Mutuelle : 36 (sal.) + 120 (pat.) = **156 €** à payer à l'assureur

### Écriture 3 — Paiement du salaire net

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 28/03/2026 | 421 | Rémunérations dues | 2 550,00 | |
| 28/03/2026 | 512 | Banque | | 2 550,00 |

### Écriture 4 — Paiement des cotisations aux organismes

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 05/04/2026 | 4311 | URSSAF (sal. + pat.) | 900,00 | |
| 05/04/2026 | 4371 | Retraite AGIRC-ARRCO (sal. + pat.) | 330,00 | |
| 05/04/2026 | 4374 | Mutuelle/Prévoyance (sal. + pat.) | 156,00 | |
| 05/04/2026 | 4311 | Chômage (sal. + pat.) | 114,00 | |
| 05/04/2026 | 512 | Banque | | 1 500,00 |

---

## Partie 4 — Schéma de flux complet (vision globale)

```
                        ┌──────────────────────────────────────────┐
                        │           BULLETIN DE PAIE               │
                        │         Brut : 3 000 €                   │
                        └──────────────┬───────────────────────────┘
                                       │
              ┌────────────────────────┼────────────────────────┐
              │                        │                        │
              ▼                        ▼                        ▼
     641 Salaires bruts      421 Rémunérations      431/437 Organismes
        3 000,00 €           dues (NET)              sociaux
           │                  2 550,00 €             450,00 € (sal.)
           │                       │                    +
           │                       │              645 Charges pat.
           │                       │               1 050,00 €
           │                       │                    │
           │                       │              431/437 Organismes
           │                       │               1 050,00 € (pat.)
           │                       │                    │
           ▼                       ▼                    ▼
        CHARGE               512 BANQUE            512 BANQUE
      (résultat)            Paiement net          Paiement cotis.
                             2 550,00 €            1 500,00 €

TOTAL SORTIE BANQUE = 2 550 + 1 500 = 4 050 € = COÛT TOTAL EMPLOYEUR ✓
```

---

## Partie 5 — Réconciliation : du schéma simplifié au détail

### Ce que dit le schéma simplifié

```
641 / 421    →  Salaire brut en une ligne
645 / 431    →  Toutes les charges en une ligne
421 / 512    →  Paiement
```

### Ce que ça représente réellement

| Écriture simplifiée | Ce qu'elle regroupe réellement |
|---|---|
| **641 / 421** | 641 crédite le net en 421 ET crédite les cotisations salariales ventilées en 4311, 4371, 4374 |
| **645 / 431** | Plusieurs lignes 645x (URSSAF, retraite, prévoyance, chômage) créditées chacune dans leur 431x/437x |
| **421 / 512** | Inchangé — solde exact du net à payer |
| *(oubliée)* | **431x / 512** : paiement des cotisations salariales + patronales aux organismes |

> **Ce que le schéma simplifié oublie complètement :** le paiement des cotisations aux organismes sociaux. Sans lui, les comptes 431x restent indéfiniment créditeurs (dettes non soldées).

---

## Partie 6 — Les comptes 641 vs 645 : quelle différence ?

| Compte | Nom | Contenu | Exemple |
|---|---|---|---|
| **6411** | Salaires bruts — cadres | Rémunération brute versée aux cadres | Salaire mensuel, primes |
| **6412** | Salaires bruts — non-cadres | Rémunération brute versée aux non-cadres | Salaire mensuel, heures sup |
| **6413** | Salaires des apprentis | Rémunération des apprentis | Salaire apprenti |
| **6414** | Indemnités et avantages divers | Primes, indemnités, avantages en nature | 13e mois, prime vacances |
| **6415** | Congés payés | Charge de congés | CP pris ou provisionnés |
| **6416** | Indemnités de licenciement | Indemnités de rupture | Licenciement, rupture conv. |
| **6451** | Cotisations URSSAF patronales | Part employeur URSSAF | Maladie, famille, vieillesse |
| **6453** | Cotisations retraite patronales | Part employeur retraite | AGIRC-ARRCO |
| **6454** | Cotisations prévoyance/mutuelle | Part employeur prévoyance | Mutuelle ANI, décès |
| **6457** | Cotisations chômage patronales | Part employeur chômage | Assurance chômage |
| **6458** | Autres cotisations sociales | Autres charges patronales | Formation, médecine du travail |

> **Règle simple :** Tout ce qui figure sur le **bulletin de paie avant la ligne "net à payer"** = compte 641x. Tout ce qui figure **en dehors** du bulletin (à la charge de l'employeur uniquement) = compte 645x.

---

## Partie 7 — Tableau de bord : qui doit quoi à qui ?

Après comptabilisation du bulletin (avant tout paiement), voici l'état des dettes de l'entreprise :

| Compte | Solde créditeur | À qui ? | Quand payer ? |
|---|---|---|---|
| **421** | 2 550,00 € | Au salarié | Dernier jour ouvrable du mois |
| **4311** | 900,00 € | À l'URSSAF | 5 ou 15 du mois suivant |
| **4371** | 330,00 € | À l'AGIRC-ARRCO | Selon accord (mensuel ou trimestriel) |
| **4374** | 156,00 € | À l'assureur mutuelle | Mensuel selon contrat |
| **4311** | 114,00 € | À l'UNEDIC (chômage, via URSSAF) | Avec l'URSSAF |
| **Total** | **4 050,00 €** | | |

> Ce tableau montre que le **coût total employeur (4 050 €) = somme de toutes les dettes** constatées après le bulletin. C'est ce montant qui sortira de la banque en deux temps : paiement salarié + paiement cotisations.

---

## Partie 8 — Les erreurs fréquentes à éviter

### Erreur 1 — Confondre la part salariale et la part patronale

| | Part salariale | Part patronale |
|---|---|---|
| **Qui la supporte ?** | Le salarié (déduite du brut) | L'employeur (en plus du brut) |
| **Impact sur le net ?** | Oui — réduit le net à payer | Non — n'affecte pas le 421 |
| **Compte de charge ?** | Inclus dans 641 (brut) | 645x |
| **Compte de dette ?** | 431x / 437x | 431x / 437x |

> Les deux parts atterrissent dans les mêmes comptes 431x/437x, mais n'ont pas la même origine comptable.

### Erreur 2 — Oublier le paiement des cotisations

Le schéma simplifié s'arrête souvent à **421/512** (paiement du salaire net). Mais les comptes 431x resteraient alors créditeurs indéfiniment. Le circuit n'est complet que quand **431x/437x sont soldés** par le virement aux organismes.

### Erreur 3 — Utiliser 431 pour tout

Mettre toutes les dettes sociales en **431** sans ventilation rend impossible le rapprochement avec les appels de cotisations de chaque organisme. En contrôle fiscal ou audit, c'est une anomalie immédiatement relevée.

### Erreur 4 — Confondre 421 et 425

| Compte | Nature | Sens | Solde normal |
|---|---|---|---|
| **421** | Dette envers le salarié | Créditeur | Créditeur (jusqu'au paiement) |
| **425** | Créance sur le salarié (acompte) | Débiteur | Débiteur (jusqu'à imputation) |

> Un **solde débiteur du 421** = on a payé trop au salarié → anomalie.
> Un **solde créditeur du 425** = le salarié a remboursé plus qu'il n'avait avancé → anomalie.

---

## Partie 9 — Vision mensuelle complète sur un exercice

### Calendrier des opérations de paie sur un mois type

| Quand | Opération | Comptes |
|---|---|---|
| **Courant du mois** | Versement éventuel d'acomptes | 425 / 512 |
| **Dernier jour du mois** | Comptabilisation du bulletin (brut + cotisations salariales) | 641 / 421 + 431x/437x |
| **Dernier jour du mois** | Comptabilisation des charges patronales | 645x / 431x/437x |
| **Dernier jour ouvrable** | Paiement du net au salarié | 421 / 512 |
| **Dernier jour ouvrable** | Imputation des acomptes (si applicable) | 421 / 425 |
| **5 ou 15 du mois suivant** | Paiement des cotisations sociales | 431x/437x / 512 |
| **15 du mois suivant** | Transmission de la DSN | Déclaratif — pas d'écriture |

---

## Partie 10 — Récapitulatif visuel : les 3 écritures deviennent 4

```
SCHÉMA SIMPLIFIÉ          SCHÉMA COMPLET
────────────────          ──────────────
                          ┌─────────────────────────────────────────────┐
641 / 421          →      │ 641x / 421 (net)                            │
                          │ 641x / 431x-437x (cotisations salariales)   │
                          └─────────────────────────────────────────────┘

                          ┌─────────────────────────────────────────────┐
645 / 431          →      │ 645x (URSSAF) / 4311                        │
                          │ 645x (retraite) / 4371                      │
                          │ 645x (prévoyance) / 4374                    │
                          │ 645x (chômage) / 4311                       │
                          └─────────────────────────────────────────────┘

                          ┌─────────────────────────────────────────────┐
421 / 512          →      │ 421 / 512 (paiement net salarié)            │
                          └─────────────────────────────────────────────┘

*(manquante)*      →      ┌─────────────────────────────────────────────┐
                          │ 4311 / 512 (paiement URSSAF)                │
                          │ 4371 / 512 (paiement retraite)              │
                          │ 4374 / 512 (paiement mutuelle)              │
                          └─────────────────────────────────────────────┘
```

---

## Récapitulatif des comptes utilisés

| N° Compte | Intitulé | Type |
|---|---|---|
| 421 | Personnel — rémunérations dues | Passif |
| 425 | Personnel — avances et acomptes | Actif |
| 4311 | URSSAF (sal. + pat.) | Passif |
| 4371 | Retraite complémentaire AGIRC-ARRCO | Passif |
| 4374 | Prévoyance / mutuelle | Passif |
| 512 | Banque | Actif |
| 6411 | Salaires bruts — cadres | Charge |
| 6412 | Salaires bruts — non-cadres | Charge |
| 6413 | Salaires des apprentis | Charge |
| 6414 | Indemnités et avantages divers | Charge |
| 6415 | Congés payés | Charge |
| 6416 | Indemnités de licenciement | Charge |
| 6451 | Cotisations URSSAF patronales | Charge |
| 6453 | Cotisations retraite patronales | Charge |
| 6454 | Cotisations prévoyance patronales | Charge |
| 6457 | Cotisations chômage patronales | Charge |

---

## En résumé — Ce qu'il faut retenir

Le schéma simplifié **641/421 — 645/431 — 421/512** est un point de départ pédagogique. La réalité comptable complète repose sur **4 écritures** et une ventilation précise des organismes :

1. **Bulletin de paie** → 641 au débit / 421 (net) + 431x/437x (cotisations salariales) au crédit
2. **Charges patronales** → 645x au débit / 431x/437x au crédit
3. **Paiement salarié** → 421 au débit / 512 au crédit
4. **Paiement cotisations** → 431x/437x au débit / 512 au crédit *(souvent oubliée)*

**La vérification finale :** Total débité sur la banque (512) = Net salarié + Cotisations totales = **Coût total employeur**. Si ce total ne correspond pas, une écriture manque.
