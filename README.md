# 🏨 Système de Réservation de Services Hôtel

Application Symfony 8 pour gérer les réservations de services (Spa, Massage, Salle de sport, Espace détente) avec calendrier et authentification.

## 📋 Fonctionnalités

✅ **Authentification utilisateur**
- Inscription et connexion (email/password)
- Sécurité: hash bcrypt, CSRF protection

✅ **Gestion des réservations**
- Voir les disponibilités en temps réel
- Créer, modifier, annuler des réservations
- Historique des réservations

✅ **Calendrier**
- Vue mensuelle avec disponibilités
- Créneaux de 30 minutes
- Heures d'ouverture: 08h00 à 19h00
- Du lundi au samedi

✅ **Validation métier**
- Durée min: 30 minutes
- Durée max: 4 heures
- Pas de chevauchement
- Pas de réservation dans le passé

## 🚀 Installation

### Prérequis
- PHP 8.2+
- Composer
- Base de données (SQLite/MySQL/PostgreSQL)

### Étapes d'installation

```bash
# 1. Cloner le projet
git clone <repository-url>
cd reservation

# 2. Installer les dépendances
composer install

# 3. Configurer la base de données (.env)
DATABASE_URL="sqlite:///%kernel.project_dir%/var/data_dev.db"

# 4. Créer la base de données
php bin/console doctrine:database:create

# 5. Exécuter les migrations
php bin/console doctrine:migrations:migrate

# 6. Charger les données de base
php bin/console app:init-data

# 7. Lancer le serveur
php -S localhost:8000 -t public
```

Accédez à http://localhost:8000

## 📐 Architecture

### Entités
- **User** (id, email, password, roles)
- **Service** (id, name, description)
- **Reservation** (id, user, service, startAt, endAt, createdAt)

### Contrôleurs
- `AuthController` - Inscription/Connexion
- `ServiceController` - Liste des services
- `CalendarController` - Affichage du calendrier
- `ReservationController` - Gestion des réservations

### Service de validation
- `ReservationValidator` - Toutes les règles métier centralisées

## 🔒 Règles métier

### Durée des réservations
```
Minimum: 30 minutes
Maximum: 4 heures
Exemples valides:
  - 10:00 → 11:30 ✓
  - 09:30 → 10:30 ✓
Exemples invalides:
  - 10:00 → 10:00 ✗ (durée zéro)
  - 10:00 → 18:30 ✗ (> 4h)
```

### Créneaux réservables
- **Heures**: 08h00 à 19h00
- **Jours**: Lundi à samedi
- **Granularité**: 30 minutes (00 ou 30)
- **Exemples valides**: 08:00, 09:30, 17:30

### Aucun chevauchement
```
Réservation A: 10:00 → 11:00
Réservation B: 10:30 → 11:30  ✗ Conflit!

Réservation A: 10:00 → 11:00
Réservation B: 11:00 → 12:00  ✓ OK
```

## 🗄️ Base de données

### Schéma ERD

```
┌─────────────┐
│    User     │
├─────────────┤
│ id (PK)     │
│ email       │
│ password    │
│ roles       │
└─────────────┘
       │
       │ 1 : N
       ↓
┌──────────────────┐
│   Reservation    │
├──────────────────┤
│ id (PK)          │
│ user_id (FK)     │
│ service_id (FK)  │
│ startAt          │
│ endAt            │
│ createdAt        │
└──────────────────┘
       ↑
       │ N : 1
       │
┌─────────────┐
│   Service   │
├─────────────┤
│ id (PK)     │
│ name        │
│ description │
└─────────────┘
```

## 🧪 Utilisateur de test

Après `php bin/console app:init-data`:
- **Email**: test@example.com
- **Mot de passe**: password123

## 📚 Endpoints

- `GET /` - Accueil
- `GET/POST /register` - Inscription
- `GET/POST /login` - Connexion
- `GET /logout` - Déconnexion
- `GET /service` - Liste des services
- `GET /service/{id}` - Détail d'un service
- `GET /calendar/{service}/{date}` - Calendrier et créneaux
- `GET /reservation` - Mes réservations
- `GET/POST /reservation/create/{service}/{date}` - Créer une réservation
- `GET/POST /reservation/{id}/edit` - Modifier une réservation
- `POST /reservation/{id}/delete` - Supprimer une réservation

## 🎨 Interface utilisateur

Responsive design avec:
- Dégradé violet moderne
- Formulaires intuitifs
- Calendrier interactif
- Alerte claire des disponibilités

## ⚙️ Configuration

### `.env`
```
APP_ENV=dev
APP_DEBUG=true
DATABASE_URL="sqlite:///%kernel.project_dir%/var/data_dev.db"
```

### `security.yaml`
- Authentification par formulaire
- Provider: User par email
- Hash: bcrypt

## 🐛 Débogage

Pour les migrations :
```bash
php bin/console doctrine:migrations:status
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate --no-interaction
```

Pour les tests:
```bash
php bin/phpunit
```

## 📄 Licence

MIT

## 👤 Auteur

Développé pour un système de réservation hôtel moderne.

---

**Questions ?** Consultez la documentation Symfony: https://symfony.com/doc
