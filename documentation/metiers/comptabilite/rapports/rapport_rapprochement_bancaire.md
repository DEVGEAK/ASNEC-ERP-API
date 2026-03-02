# Rapprochement Bancaire
### Mois de décembre 2026 — Compte 512 Banque Nationale SA

---

## Présentation générale

Le rapprochement bancaire est un **contrôle de cohérence mensuel obligatoire** entre le solde du compte 512 (comptabilité) et le solde du relevé bancaire. Ces deux soldes ne coïncident jamais exactement à cause des décalages de temps entre l'enregistrement comptable et le traitement bancaire.

> **Principe :** Les deux soldes partent du même point mais à des vitesses différentes. L'objectif est d'**expliquer l'écart** — pas d'égaliser les deux colonnes.

### Les deux types d'écarts

| Type | Côté comptabilité | Côté banque | Explication |
|---|---|---|---|
| **Chèque émis non encaissé** | Crédité (sortie) | Pas encore débité | La banque n'a pas encore traité le chèque |
| **Virement reçu non comptabilisé** | Pas encore débité | Crédité (entrée) | La banque a reçu avant l'avis de crédit |
| **Frais bancaires non comptabilisés** | Pas encore enregistrés | Débités | À régulariser en comptabilité |
| **Chèque remis non crédité** | Débité (entrée) | Pas encore crédité | La banque traite avec décalage |

---

## I. SOLDES DE DÉPART

| | Solde (€) |
|---|---|
| **Solde relevé bancaire au 31/12/2026** | 51 840,00 |
| **Solde compte 512 en comptabilité au 31/12/2026** | 48 500,00 |
| **Écart à expliquer** | **3 340,00** |

---

## II. RAPPROCHEMENT — CÔTÉ RELEVÉ BANCAIRE

*Ajustements à apporter au solde du relevé pour le ramener au solde comptable*

### Éléments dans la comptabilité mais pas encore sur le relevé
*(enregistrés en 512 mais pas encore traités par la banque)*

| Date compta | Libellé | Référence | Montant (€) |
|---|---|---|---|
| 28/12/2026 | Chèque émis fournisseur Dupont | Chèque n°0045821 | -2 400,00 |
| 29/12/2026 | Virement fournisseur Martin | Ordre n°VIR-1245 | -1 800,00 |
| 30/12/2026 | Chèque remis à l'encaissement | Remise n°R-2612 | +1 860,00 |
| **Sous-total ajustements relevé** | | | **-2 340,00** |

---

## III. RAPPROCHEMENT — CÔTÉ COMPTABILITÉ

*Éléments sur le relevé mais pas encore en comptabilité*
*(à enregistrer dans les écritures)*

| Date relevé | Libellé | Montant (€) | Écriture à passer |
|---|---|---|---|
| 31/12/2026 | Frais de tenue de compte | -85,00 | 627 / 512 |
| 31/12/2026 | Intérêts débiteurs (découvert) | -120,00 | 6615 / 512 |
| 30/12/2026 | Virement client SA Technologie | +4 200,00 | 512 / 411 |
| 31/12/2026 | Prélèvement assurance locaux | -655,00 | 6161 / 512 |
| **Sous-total ajustements comptabilité** | | **+3 340,00** | |

---

## IV. TABLEAU DE RAPPROCHEMENT FINAL

| | Relevé bancaire (€) | Comptabilité 512 (€) |
|---|---|---|
| **Solde de départ** | **51 840,00** | **48 500,00** |
| Chèques émis non encaissés | -2 400,00 | — |
| Virements émis non traités | -1 800,00 | — |
| Remises non créditées | +1 860,00 | — |
| Frais bancaires à comptabiliser | — | -85,00 |
| Intérêts débiteurs à comptabiliser | — | -120,00 |
| Virement client à comptabiliser | — | +4 200,00 |
| Prélèvement assurance à comptabiliser | — | -655,00 |
| **Solde rapproché** | **49 500,00** | **51 840,00** |

> **Attention :** Le solde rapproché doit être identique des deux côtés. Si ce n'est pas le cas, il reste des écarts non identifiés à investiguer.

---

## V. ÉCRITURES À RÉGULARISER EN COMPTABILITÉ

### Frais bancaires (détectés sur relevé)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 627 | Frais bancaires | 85,00 | |
| 31/12/2026 | 512 | Banque | | 85,00 |

### Intérêts débiteurs

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 6615 | Intérêts débiteurs | 120,00 | |
| 31/12/2026 | 512 | Banque | | 120,00 |

### Virement client reçu (non encore comptabilisé)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 30/12/2026 | 512 | Banque | 4 200,00 | |
| 30/12/2026 | 411 | SA Technologie Plus | | 4 200,00 |

### Prélèvement assurance

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 486 | CCA assurance (prorata N+1) ou 6161 | 655,00 | |
| 31/12/2026 | 512 | Banque | | 655,00 |

---

## VI. SOLDE 512 APRÈS RÉGULARISATIONS

| | Montant (€) |
|---|---|
| Solde 512 avant régularisations | 48 500,00 |
| + Virement client | +4 200,00 |
| − Frais bancaires | -85,00 |
| − Intérêts débiteurs | -120,00 |
| − Prélèvement assurance | -655,00 |
| **Solde 512 après régularisations** | **51 840,00** |
| Solde rapproché relevé bancaire | 51 840,00 |
| **Écart résiduel** | **0,00 €** ✓ |

---

## VII. SUIVI DES CHÈQUES EN TRANSIT

### Chèques émis non encaissés (à surveiller)

| Date émission | Bénéficiaire | Référence | Montant (€) | Délai | Statut |
|---|---|---|---|---|---|
| 28/12/2026 | Fournisseur Dupont | 0045821 | 2 400,00 | 3 jours | Normal |
| 29/12/2026 | Fournisseur Martin | VIR-1245 | 1 800,00 | 2 jours | Normal |

> Un chèque non encaissé après **30 jours** doit faire l'objet d'un contact avec le bénéficiaire. Après **1 an et 8 jours**, le chèque est prescrit.

---

## VIII. CALENDRIER DU RAPPROCHEMENT MENSUEL

| Étape | Action | Délai |
|---|---|---|
| 1 | Réception du relevé bancaire | J+3 après fin de mois |
| 2 | Export du compte 512 depuis le logiciel | J+3 |
| 3 | Pointage ligne par ligne | J+4 |
| 4 | Identification des écarts | J+5 |
| 5 | Passage des écritures de régularisation | J+5 |
| 6 | Validation du solde rapproché | J+6 |
| 7 | Archivage (relevé + tableau de rapprochement) | J+6 |
