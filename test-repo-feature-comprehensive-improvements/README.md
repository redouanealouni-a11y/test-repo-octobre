# 🏦 Application de Gestion de Caisse Régie - Version PHP/PostgreSQL

## 📋 Description

Application web complète de gestion de caisse régie développée en PHP avec base de données PostgreSQL. Cette version convertit l'application JavaScript/localStorage originale vers une architecture serveur robuste tout en conservant exactement la même interface utilisateur.

### ✨ Fonctionnalités principales

- **💰 Gestion des transactions** : Recettes, dépenses et virements entre comptes
- **🏦 Comptes multiples** : Gestion des caisses et comptes bancaires
- **👥 Gestion des tiers** : Clients et fournisseurs avec historique complet
- **📊 Tableau de bord** : Statistiques et graphiques en temps réel
- **📈 Rapports** : Génération de rapports personnalisés avec export
- **⚙️ Configuration** : Paramètres personnalisables et gestion des catégories
- **🔄 Virements automatisés** : Transferts entre comptes avec traçabilité complète

### 🆕 Nouveautés de la version PHP/PostgreSQL

- **🗄️ Base de données robuste** : PostgreSQL avec transactions ACID
- **🔐 Sécurité renforcée** : Validation serveur et protection SQL injection
- **📊 Performance optimisée** : Index et requêtes optimisées
- **🔄 Sauvegarde automatique** : Plus de risque de perte de données
- **🌐 Multi-utilisateurs** : Architecture préparée pour plusieurs utilisateurs
- **📱 API REST** : Architecture modulaire et extensible

## 🛠️ Prérequis système

### Logiciels requis

- **PHP 7.4+** (8.0+ recommandé)
- **PostgreSQL 12+** (14+ recommandé)
- **Serveur web** (Apache, Nginx ou PHP intégré pour développement)
- **Extensions PHP requises** :
  - `pdo`
  - `pdo_pgsql`
  - `pgsql`
  - `json`
  - `mbstring`
  - `openssl`

### Extensions PHP recommandées

- `curl` : Pour les intégrations externes
- `gd` : Pour la manipulation d'images
- `zip` : Pour les exports compressés

## 📥 Installation

### Méthode 1 : Installation automatique (Windows)

1. **Téléchargement et préparation**
   ```bash
   # Extraire l'application dans un dossier (ex: C:\caisse-regie)
   cd C:\caisse-regie
   ```

2. **Vérification des prérequis**
   ```bash
   php install/check_requirements.php
   ```

3. **Installation automatique**
   ```bash
   # Exécuter en tant qu'administrateur
   install/install.bat
   ```

4. **Démarrage de l'application**
   ```bash
   # Double-cliquer sur le fichier généré
   install/start_server.bat
   ```

### Méthode 2 : Installation manuelle

#### Étape 1 : Configuration de PostgreSQL

1. **Créer la base de données**
   ```sql
   # Se connecter en tant que postgres
   psql -U postgres
   
   # Exécuter le script de création
   \i install/create_database.sql
   ```

2. **Créer les tables**
   ```sql
   # Se connecter à la nouvelle base
   \c caisse_regie caisse_user
   
   # Créer la structure
   \i database/schema.sql
   ```

#### Étape 2 : Configuration PHP

1. **Copier le fichier de configuration**
   ```bash
   cp config/config_example.php config/config_local.php
   ```

2. **Éditer la configuration**
   ```php
   # config/config_local.php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'caisse_regie');
   define('DB_USER', 'caisse_user');
   define('DB_PASS', 'votre_mot_de_passe');
   ```

#### Étape 3 : Démarrage

1. **Serveur PHP intégré (développement)**
   ```bash
   php -S localhost:8080
   ```

2. **Apache/Nginx (production)**
   - Configurer un virtual host pointant vers le dossier racine
   - S'assurer que les réécritures d'URL fonctionnent pour les APIs

## 🚀 Utilisation

### Première connexion

1. Ouvrir un navigateur sur `http://localhost:8080`
2. L'application démarre avec des données d'exemple
3. Commencer par configurer les paramètres dans la section "Paramètres"

### Interface utilisateur

#### 📊 Tableau de bord
- Vue d'ensemble des finances
- Graphiques interactifs
- Dernières transactions
- Statistiques en temps réel

#### 💸 Transactions
- **Nouvelle transaction** : Ajouter des recettes ou dépenses
- **Virement de fonds** : Transférer entre comptes
- **Filtres avancés** : Recherche par type, compte, mois
- **Actions** : Modification et suppression

#### 👥 Tiers
- **Clients** : Gestion des clients avec historique
- **Fournisseurs** : Suivi des fournisseurs
- **Import/Export** : Synchronisation des contacts

#### 🏦 Comptes
- **Caisses** : Gestion des caisses physiques
- **Banques** : Comptes bancaires avec détails
- **Soldes en temps réel** : Mise à jour automatique

#### 📈 Rapports
- **Rapports mensuels/annuels** : Génération automatique
- **Périodes personnalisées** : Analyses sur mesure
- **Export PDF/Excel** : Sauvegarde des rapports

#### ⚙️ Paramètres
- **Catégories** : Personnalisation des catégories
- **Configuration** : Devise, organisation
- **Sauvegarde** : Export/Import des données

### Gestion des virements

La nouvelle fonctionnalité de virement permet de transférer des fonds entre comptes :

1. Aller dans "Transactions"
2. Cliquer sur "Virement de fonds"
3. Sélectionner le compte source et destination
4. Saisir le montant et description
5. Valider le virement

Le système crée automatiquement deux transactions liées (débit/crédit) et met à jour les soldes.

## 🔧 Configuration avancée

### Variables d'environnement

Créer un fichier `.env` pour la configuration :

```env
DB_HOST=localhost
DB_PORT=5432
DB_NAME=caisse_regie
DB_USER=caisse_user
DB_PASS=mot_de_passe_securise
APP_DEBUG=false
APP_SECRET_KEY=cle_secrete_unique
```

### Optimisation PostgreSQL

```sql
-- Améliorer les performances
ALTER TABLE transactions SET (fillfactor = 90);
CREATE INDEX CONCURRENTLY idx_transactions_date_type ON transactions(date, type);
VACUUM ANALYZE;
```

### Sauvegarde automatique

```bash
# Script de sauvegarde quotidienne
#!/bin/bash
pg_dump -h localhost -U caisse_user caisse_regie > backup_$(date +%Y%m%d).sql
```

## 🔐 Sécurité

### Bonnes pratiques

1. **Mot de passe fort** pour PostgreSQL
2. **HTTPS en production** avec certificat SSL
3. **Sauvegarde régulière** des données
4. **Mise à jour** des composants PHP/PostgreSQL
5. **Firewall** pour limiter l'accès au serveur

### Configuration sécurisée

```php
# config/config_local.php
define('APP_DEBUG', false);        // Désactiver en production
ini_set('display_errors', 0);     // Masquer les erreurs
session_regenerate_id(true);       // Régénération session
```

## 📊 Architecture technique

### Structure du projet

```
caisse-regie/
├── api/                    # API REST endpoints
│   ├── transactions.php    # CRUD transactions
│   ├── comptes.php        # CRUD comptes
│   ├── tiers.php          # CRUD tiers
│   ├── categories.php     # CRUD catégories
│   └── settings.php       # Configuration
├── classes/               # Classes PHP métier
│   ├── Transaction.php    # Logique transactions
│   ├── Compte.php         # Logique comptes
│   └── Tiers.php          # Logique tiers
├── config/                # Configuration
│   ├── database.php       # Connexion BDD
│   └── config_local.php   # Config personnalisée
├── database/              # Base de données
│   └── schema.sql         # Structure tables
├── install/               # Scripts installation
│   ├── install.bat        # Installation Windows
│   ├── check_requirements.php
│   └── create_database.sql
├── js/                    # JavaScript frontend
│   └── main.js           # Application principale
├── logs/                  # Fichiers de log
├── index.php             # Page principale
└── README.md             # Documentation
```

### API REST

L'application utilise une architecture REST avec les endpoints suivants :

| Méthode | Endpoint | Description |
|---------|----------|-------------|
| GET | `/api/transactions.php` | Liste des transactions |
| POST | `/api/transactions.php` | Nouvelle transaction |
| POST | `/api/transactions.php/transfer` | Virement de fonds |
| DELETE | `/api/transactions.php/{id}` | Supprimer transaction |
| GET | `/api/comptes.php` | Liste des comptes |
| POST | `/api/comptes.php` | Nouveau compte |
| PUT | `/api/comptes.php/{id}` | Modifier compte |
| DELETE | `/api/comptes.php/{id}` | Supprimer compte |

### Base de données

Le schéma PostgreSQL comprend :

- **transactions** : Toutes les opérations financières
- **comptes** : Caisses et comptes bancaires
- **tiers** : Clients et fournisseurs
- **categories** : Classification des transactions
- **settings** : Configuration de l'application

## 🐛 Dépannage

### Problèmes courants

#### Erreur de connexion PostgreSQL
```bash
# Vérifier que PostgreSQL fonctionne
sudo systemctl status postgresql

# Tester la connexion
psql -h localhost -U caisse_user -d caisse_regie
```

#### Extensions PHP manquantes
```bash
# Installer les extensions (Ubuntu/Debian)
sudo apt-get install php-pgsql php-json php-mbstring

# Redémarrer le serveur web
sudo systemctl restart apache2
```

#### Permissions de fichiers
```bash
# Donner les permissions d'écriture
chmod 755 config/ logs/
chown www-data:www-data config/ logs/
```

#### Erreurs JavaScript
- Vérifier la console du navigateur (F12)
- S'assurer que les APIs retournent du JSON valide
- Vérifier la configuration CORS si nécessaire

### Logs et debugging

#### Activer les logs détaillés
```php
# config/config_local.php
define('APP_DEBUG', true);
ini_set('log_errors', 1);
ini_set('error_log', 'logs/php_errors.log');
```

#### Logs PostgreSQL
```bash
# Localisation des logs (Ubuntu)
tail -f /var/log/postgresql/postgresql-14-main.log
```

## 📞 Support

### Ressources

- **Documentation** : Ce fichier README.md
- **Code source** : Commenté et structuré
- **Base de données** : Schéma documenté dans `database/schema.sql`
- **API** : Documentation inline dans les fichiers `api/`

### Résolution de problèmes

1. **Vérifier les prérequis** avec `php install/check_requirements.php`
2. **Consulter les logs** dans le dossier `logs/`
3. **Tester la base de données** avec les outils PostgreSQL
4. **Vérifier la configuration** dans `config/config_local.php`

## 🔄 Migration depuis la version localStorage

### Données existantes

Si vous utilisez déjà la version JavaScript/localStorage :

1. **Exporter les données** depuis l'ancienne version
2. **Convertir au format JSON** compatible
3. **Importer** via l'interface dans Paramètres > Import

### Compatibilité

L'interface utilisateur est identique à 99%, seuls changent :
- Les données sont persistées en base PostgreSQL
- Les performances sont améliorées
- La sécurité est renforcée
- Le bouton "Virement de fonds" est ajouté

## 📈 Évolutions futures

### Fonctionnalités prévues

- **Multi-utilisateurs** : Gestion des droits et sessions
- **API externe** : Intégration bancaire automatique
- **Mobile app** : Application mobile native
- **Notifications** : Alertes email et SMS
- **Analytics** : Analyses prédictives avancées
- **Audit** : Traçabilité complète des actions

### Contributions

Le code est structuré pour faciliter les extensions :
- Architecture modulaire
- API REST complète
- Base de données normalisée
- Code documenté et testé

---

## 📝 Licence

Cette application est développée pour un usage professionnel de gestion de caisse. Tous droits réservés.

**Version :** 2.0.0 (PHP/PostgreSQL)  
**Dernière mise à jour :** Décembre 2024  
**Compatibilité :** PHP 7.4+, PostgreSQL 12+