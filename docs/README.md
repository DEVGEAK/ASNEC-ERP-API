# Documentation ASNEC Health Backend

## 📚 Vue d'ensemble

Ce dossier contient la documentation complète du système ASNEC Health Backend, un système de gestion hospitalière modulaire développé en Laravel.

## 📋 Structure de la documentation

### 📖 Documentation générale

- **[README_MODULE_RAA.md](./README_MODULE_RAA.md)** - Documentation complète du module RAA (Réception, Accueil, Admission)
  - Vue d'ensemble et objectifs
  - Architecture et fonctionnalités
  - Guide d'utilisation
  - Évolutions futures

### 🏗️ Documentation technique

- **[ARCHITECTURE_RAA.md](./ARCHITECTURE_RAA.md)** - Architecture technique détaillée du module RAA
  - Diagrammes d'architecture
  - Structure de la base de données
  - Patterns de conception
  - Performance et optimisation

### 🌐 Documentation API

- **[API_RAA.md](./API_RAA.md)** - Documentation complète de l'API REST du module RAA
  - Endpoints détaillés
  - Exemples d'utilisation
  - Codes de réponse
  - Gestion des erreurs

## 🎯 Modules documentés

### Module RAA (Réception, Accueil, Admission)

Le module RAA est le cœur du système de gestion hospitalière, gérant :

- **Réception** : Enregistrement de l'arrivée des patients
- **Accueil** : Gestion des informations de contact et références
- **Admission** : Orientation vers les services appropriés
- **Gestion des types de patients** : Standard, Assuré, Abonné
- **Facturation automatique** : Calcul selon le type de patient
- **Gestion des urgences** : Traitement prioritaire

#### Fonctionnalités principales

1. **Gestion des réceptions**
   - Génération automatique de tickets et NEP
   - Support des urgences
   - Relations parent/enfant
   - Archivage sécurisé

2. **Gestion des patients**
   - Types de patients (Standard, Assuré, Abonné, Indigène)
   - Informations sanitaires complètes
   - Vérification des doublons
   - Création de patients urgents

3. **Système de facturation**
   - Calcul automatique selon le type de patient
   - Gestion des assurances (taux global/partiel)
   - Réductions et approbations
   - Historique des paiements

4. **Gestion des admissions**
   - Association patient/service
   - Suivi des dates d'entrée/sortie
   - Filtrage par département

## 🚀 Utilisation de la documentation

### Pour les développeurs

1. **Commencer par** : [README_MODULE_RAA.md](./README_MODULE_RAA.md)
   - Vue d'ensemble du module
   - Architecture et fonctionnalités
   - Guide d'installation

2. **Architecture technique** : [ARCHITECTURE_RAA.md](./ARCHITECTURE_RAA.md)
   - Patterns de conception
   - Structure de la base de données
   - Optimisations de performance

3. **Intégration API** : [API_RAA.md](./API_RAA.md)
   - Endpoints disponibles
   - Exemples d'utilisation
   - Gestion des erreurs

### Pour les utilisateurs finaux

1. **Guide d'utilisation** : Section dans [README_MODULE_RAA.md](./README_MODULE_RAA.md)
   - Processus de création de réception
   - Recherche de patients
   - Gestion des factures

2. **API Reference** : [API_RAA.md](./API_RAA.md)
   - Documentation complète des endpoints
   - Exemples de requêtes
   - Codes de réponse

## 🔧 Technologies utilisées

- **Framework** : Laravel 10.x
- **Base de données** : MySQL/PostgreSQL
- **API** : RESTful avec authentification JWT
- **Architecture** : Modulaire avec Service Layer Pattern
- **Documentation** : Markdown avec diagrammes Mermaid

## 📊 Métriques du projet

- **Modules** : 8 modules principaux
- **Endpoints API** : 50+ endpoints
- **Tables de base de données** : 30+ tables
- **Services** : 15+ services métier
- **Tests** : Couverture complète (en cours)

## 🔄 Évolutions futures

### Court terme (1-3 mois)
- [ ] Tests unitaires complets
- [ ] Documentation API Swagger
- [ ] Optimisation des requêtes
- [ ] Gestion des erreurs améliorée

### Moyen terme (3-6 mois)
- [ ] Système de notifications
- [ ] Tableau de bord analytique
- [ ] Intégration paiement
- [ ] API GraphQL

### Long terme (6-12 mois)
- [ ] Application mobile
- [ ] IA pour l'aide au diagnostic
- [ ] Intégration IoT
- [ ] Système de télémédecine

## 🤝 Contribution

### Comment contribuer

1. **Fork** le projet
2. **Créer** une branche pour votre fonctionnalité
3. **Développer** avec les standards du projet
4. **Tester** vos modifications
5. **Documenter** les nouvelles fonctionnalités
6. **Soumettre** une pull request

### Standards de code

- **PSR-12** pour le style de code
- **PHPDoc** pour la documentation
- **Tests unitaires** obligatoires
- **Validation des données** d'entrée

### Documentation

- **Markdown** pour tous les documents
- **Diagrammes Mermaid** pour les schémas
- **Exemples concrets** dans la documentation
- **Mise à jour** régulière

## 📞 Support

### Équipe de développement
- **Lead Developer** : Équipe ASNEC Health
- **Email** : dev@asnec-health.com
- **Documentation** : docs@asnec-health.com

### Ressources
- **Repository** : https://github.com/asnec/health-backend
- **Wiki** : https://wiki.asnec-health.com
- **Issues** : https://github.com/asnec/health-backend/issues

## 📝 Notes importantes

### Bonnes pratiques
- Toujours utiliser les transactions pour les opérations critiques
- Valider les données avant traitement
- Logger les erreurs pour le debugging
- Respecter les contraintes de sécurité

### Sécurité
- Authentification obligatoire pour toutes les routes
- Validation stricte des données d'entrée
- Gestion des permissions par rôle
- Audit des actions sensibles

### Performance
- Utiliser les relations Eloquent avec précaution
- Indexer les colonnes fréquemment recherchées
- Paginer les résultats volumineux
- Mettre en cache les données statiques

---

*Documentation générée le : 2024-12-19*
*Version du système : 1.0.0*
*Maintenu par : Équipe ASNEC Health* 