# 📁 Structure complète du projet - Application de Gestion de Caisse PHP/PostgreSQL

## 🌳 Arborescence des fichiers

```
caisse-regie-php/
├── 📄 .htaccess                       # Configuration Apache (sécurité, réécritures)
├── 📄 index.php                       # Page principale de l'application
├── 📄 README.md                       # Documentation principale
├── 📄 INSTALL_GUIDE.md               # Guide d'installation détaillé
├── 📄 STRUCTURE_PROJET.md            # Ce fichier - structure du projet
│
├── 📂 api/                            # Endpoints API REST
│   ├── 📄 categories.php             # CRUD catégories de transactions
│   ├── 📄 comptes.php                # CRUD comptes (caisses/banques)
│   ├── 📄 settings.php               # Configuration application
│   ├── 📄 tiers.php                  # CRUD tiers (clients/fournisseurs)
│   └── 📄 transactions.php           # CRUD transactions et virements
│
├── 📂 classes/                        # Classes PHP métier
│   ├── 📄 Compte.php                 # Logique de gestion des comptes
│   ├── 📄 Tiers.php                  # Logique de gestion des tiers
│   └── 📄 Transaction.php            # Logique de gestion des transactions
│
├── 📂 config/                         # Configuration de l'application
│   ├── 📄 config_example.php         # Exemple de configuration complète
│   └── 📄 database.php               # Configuration base de données
│
├── 📂 database/                       # Scripts de base de données
│   └── 📄 schema.sql                 # Structure complète des tables PostgreSQL
│
├── 📂 install/                        # Scripts d'installation
│   ├── 📄 check_requirements.php     # Vérification des prérequis PHP
│   ├── 📄 create_database.sql        # Script de création rapide BDD
│   ├── 📄 install.bat                # Installation automatique Windows
│   ├── 📄 setup_postgresql.sql       # Configuration détaillée PostgreSQL
│   └── 📄 start_server.bat           # Script de démarrage serveur web
│
├── 📂 js/                             # JavaScript frontend
│   └── 📄 main.js                    # Application JavaScript principale
│
└── 📂 logs/                           # Dossier de logs (créé automatiquement)
    └── 📄 .gitkeep                   # Maintenir le dossier vide
```

## 📋 Description détaillée des fichiers

### 🚀 Fichiers principaux

#### **index.php**
- Interface utilisateur principale
- HTML/CSS/JavaScript intégré
- Point d'entrée de l'application
- Inclut tous les modals et sections

#### **README.md**
- Documentation complète de l'application
- Guide d'utilisation
- Fonctionnalités détaillées
- Architecture technique

#### **INSTALL_GUIDE.md**
- Guide d'installation pas-à-pas
- Compatible Windows/Linux/macOS
- Résolution de problèmes
- Configuration production

### 🔌 API REST (dossier api/)

#### **transactions.php**
- `GET /api/transactions` : Liste des transactions avec filtres
- `POST /api/transactions` : Nouvelle transaction
- `POST /api/transactions/transfer` : Virement de fonds
- `DELETE /api/transactions/{id}` : Suppression
- `GET /api/transactions/stats` : Statistiques

#### **comptes.php**
- `GET /api/comptes` : Liste des comptes par type
- `POST /api/comptes` : Création de compte
- `PUT /api/comptes/{id}` : Modification
- `DELETE /api/comptes/{id}` : Suppression
- `GET /api/comptes/{id}/stats` : Statistiques du compte

#### **tiers.php**
- `GET /api/tiers` : Liste des tiers (clients/fournisseurs)
- `POST /api/tiers` : Création
- `PUT /api/tiers/{id}` : Modification
- `DELETE /api/tiers/{id}` : Suppression
- `GET /api/tiers/search` : Recherche

#### **categories.php**
- `GET /api/categories` : Liste des catégories
- `POST /api/categories` : Nouvelle catégorie
- `PUT /api/categories/{id}` : Modification
- `DELETE /api/categories/{id}` : Suppression

#### **settings.php**
- `GET /api/settings` : Configuration application
- `PUT /api/settings` : Sauvegarde paramètres
- `GET /api/settings/export` : Export données JSON
- `POST /api/settings/import` : Import données

### 🧩 Classes métier (dossier classes/)

#### **Transaction.php**
- Gestion des transactions financières
- Virements automatisés entre comptes
- Calcul des soldes en temps réel
- Validation des données

#### **Compte.php**
- Gestion des comptes bancaires et caisses
- Historique des mouvements
- Statistiques par compte
- Contrôles de cohérence

#### **Tiers.php**
- Gestion des clients et fournisseurs
- Génération automatique des codes
- Recherche avancée
- Suivi des soldes

### ⚙️ Configuration (dossier config/)

#### **database.php**
- Connexion PostgreSQL (classe Database)
- Fonctions utilitaires globales
- Gestion des erreurs et transactions
- Validation des données

#### **config_example.php**
- Modèle de configuration complète
- Paramètres de sécurité
- Configuration régionale
- Optimisations performance

### 🗄️ Base de données (dossier database/)

#### **schema.sql**
- Structure complète des tables
- Index pour les performances
- Contraintes et relations
- Données d'initialisation
- Vues optimisées

**Tables créées :**
- `settings` : Paramètres application
- `comptes` : Comptes bancaires et caisses
- `categories` : Catégories de transactions
- `tiers` : Clients et fournisseurs
- `transactions` : Toutes les opérations financières

### 🔧 Installation (dossier install/)

#### **install.bat**
- Installation automatique Windows
- Vérification des prérequis
- Configuration de la base de données
- Génération des fichiers de config

#### **check_requirements.php**
- Test des extensions PHP
- Vérification PostgreSQL
- Test de connexion
- Rapport détaillé

#### **create_database.sql**
- Script de création rapide
- Utilisateur et base de données
- Permissions et privilèges

### 🎨 Frontend (dossier js/)

#### **main.js**
- Application JavaScript principale
- Communication avec les APIs PHP
- Gestion de l'interface utilisateur
- Graphiques Chart.js
- Notifications et validations

## 🔒 Sécurité

### Fichiers protégés par .htaccess
- `config/` : Configuration sensible
- `database/` : Scripts SQL
- `install/` : Scripts d'installation
- `logs/` : Fichiers de log
- `*.sql`, `*.bat`, `*.md` : Fichiers système

### Mesures de sécurité implémentées
- ✅ Protection contre l'injection SQL (PDO prepared statements)
- ✅ Validation côté serveur de toutes les données
- ✅ Headers de sécurité HTTP
- ✅ Masquage des erreurs en production
- ✅ Contrôle d'accès aux fichiers sensibles

## 📊 Flux de données

```
Frontend (JavaScript) 
    ↓ HTTP/JSON
API PHP (api/*.php)
    ↓ PDO
Classes métier (classes/*.php)
    ↓ SQL
Base PostgreSQL (database/schema.sql)
```

## 🚀 Déploiement

### Développement
```bash
# Serveur PHP intégré
php -S localhost:8080

# Ou utiliser le script
install/start_server.bat
```

### Production
- Apache/Nginx avec virtual host
- HTTPS avec certificat SSL
- Configuration .htaccess activée
- Logs centralisés

## 📈 Extensions possibles

### Architecture modulaire
- Ajout de nouveaux endpoints API
- Nouvelles classes métier
- Modules complémentaires
- Thèmes personnalisés

### Intégrations
- APIs bancaires externes
- Systèmes comptables
- Solutions de sauvegarde
- Notifications email/SMS

## 📞 Maintenance

### Fichiers de log
- `logs/php_errors.log` : Erreurs PHP
- `logs/application.log` : Logs application
- `/var/log/postgresql/` : Logs PostgreSQL

### Sauvegarde recommandée
```bash
# Base de données
pg_dump -h localhost -U caisse_user caisse_regie > backup.sql

# Fichiers application
tar -czf caisse-backup.tar.gz caisse-regie/
```

### Mise à jour
1. Sauvegarder la base et les fichiers
2. Remplacer les fichiers application
3. Exécuter les migrations SQL
4. Tester les fonctionnalités

---

**Total : ~50 fichiers et dossiers pour une application complète, sécurisée et prête pour la production !**