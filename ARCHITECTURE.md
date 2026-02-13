# 🏗️ Architecture de l'application

## 📋 Structure des répertoires

```
reservation/
├── src/
│   ├── Controller/          # Contrôleurs HTTP
│   │   ├── AuthController.php         # Authentification
│   │   ├── ServiceController.php      # Services
│   │   ├── CalendarController.php     # Calendrier
│   │   ├── ReservationController.php  # Réservations
│   │   └── ApiController.php          # API REST
│   │
│   ├── Entity/              # Modèles de données
│   │   ├── User.php                # Utilisateur
│   │   ├── Service.php             # Service
│   │   └── Reservation.php         # Réservation
│   │
│   ├── Repository/          # Requêtes BD
│   │   ├── UserRepository.php
│   │   ├── ServiceRepository.php
│   │   └── ReservationRepository.php
│   │
│   ├── Service/             # Logique métier
│   │   └── ReservationValidator.php  # Validation
│   │
│   ├── Command/             # Commandes CLI
│   │   └── InitDataCommand.php       # Initialisation BD
│   │
│   └── Security/            # Authentification
│       └── UserProvider.php         # Provider utilisateur
│
├── templates/               # Vues Twig
│   ├── base.html.twig              # Template parent
│   ├── home.html.twig              # Accueil
│   ├── auth/
│   │   ├── login.html.twig         # Formulaire connexion
│   │   └── register.html.twig      # Formulaire inscription
│   ├── service/
│   │   ├── list.html.twig          # Liste services
│   │   └── detail.html.twig        # Détail service
│   ├── calendar/
│   │   └── show.html.twig          # Calendrier
│   └── reservation/
│       ├── index.html.twig         # Mes réservations
│       └── edit.html.twig          # Modification
│
├── config/
│   ├── bundles.php                 # Configuration bundles
│   ├── packages/
│   │   ├── doctrine.yaml           # Base de données
│   │   ├── framework.yaml          # Framework
│   │   ├── routing.yaml            # Routes
│   │   └── security.yaml           # Authentification
│   ├── routes.yaml                 # Routes principales
│   └── preload.php                 # Preload
│
├── public/
│   ├── index.php                   # Point d'entrée
│   ├── assets/
│   └── build/
│
├── migrations/                      # Migrations BD
│   └── Version*.php
│
├── var/
│   ├── cache/                       # Cache compilé
│   ├── log/                         # Fichiers logs
│   └── data_dev.db                  # BD SQLite (dev)
│
├── bin/
│   ├── console                      # CLI Symfony
│   ├── setup_db.php                 # Script setup BD
│   └── ...
│
├── composer.json                    # Dépendances PHP
├── .env                             # Variables d'environnement
├── .gitignore                       # Fichiers ignorés
├── README.md                        # Documentation
├── TESTING.md                       # Guide de test
├── ARCHITECTURE.md                  # This file
├── Dockerfile                       # Image Docker
└── compose.yaml                     # Docker Compose
```

## 🔄 Flux de requête

### 1. Requête entrant
```
HTTP Request
    ↓
public/index.php (Entry point)
    ↓
Kernel (Symfony)
    ↓
Router (Matching route)
    ↓
Controller Action
```

### 2. Exemple: Créer une réservation

```
POST /reservation/create/{service}/{date}
    ↓
ReservationController::create()
    ↓
Parse request data
    ↓
Create Reservation entity
    ↓
ReservationValidator::validate()
    ↓
    ├─ validateEndTimeAfterStartTime()
    ├─ validateDuration()
    ├─ validateNotInPast()
    ├─ validateBusinessHours()
    ├─ validateSlotAlignment()
    └─ validateNoOverlap()
    ↓
If valid: EntityManager::persist()
    ↓
EntityManager::flush()
    ↓
HTTP Redirect
```

## 🔐 Authentification

### Flow de connexion

```
1. Utilisateur va sur /login
2. Remplit email et mot de passe
3. Soumet le formulaire
4. AuthenticateListener intercepte
5. Kernel authentifie via UserProvider
6. UserProvider cherche l'email en base
7. PasswordHasher vérifie le hash bcrypt
8. Si valide: session créée
9. Redirection vers /reservation
```

### Classes impliquées

- **User** (Entity) → Implémente `UserInterface`
- **UserRepository** → Cherche l'utilisateur
- **UserPasswordHasherInterface** → Hash bcrypt
- **Security Guard** → Authentification

## 🗄️ Schéma base de données

### Table `user`
```sql
id          INTEGER PRIMARY KEY
email       VARCHAR(255) UNIQUE
password    VARCHAR(255)  -- Bcrypt hash
roles       VARCHAR(255)  -- JSON: ["ROLE_USER"]
```

### Table `service`
```sql
id          INTEGER PRIMARY KEY
name        VARCHAR(255) UNIQUE
description VARCHAR(255)
```

### Table `reservation`
```sql
id          INTEGER PRIMARY KEY
user_id     INTEGER -> user.id (FK, CASCADE)
service_id  INTEGER -> service.id (FK, CASCADE)
start_at    DATETIME
end_at      DATETIME
created_at  DATETIME
```

### Relations
```
User 1----< Reservation >----< Service
   └ OneToMany       ManyToOne ─┘
                    └─ ManyToOne ─┘
```

## 🎯 Validation métier

Centralisée dans `ReservationValidator` service:

1. **Durée**
   - `endAt > startAt`
   - Min: 30 minutes
   - Max: 4 heures

2. **Horaires**
   - 08h00 - 19h00
   - Lundi à samedi (pas dimanche)
   - Alignés sur 30 minutes (00 ou 30)

3. **Conflit**
   - Pas de chevauchement avec autres résa
   - Cas: A[10-11] VS B[10:30-11:30] = CONFLIT

4. **Passé**
   - startAt > now

## 🛡️ Sécurité

### Protection CSRF
```twig
<form method="post">
    <input type="hidden" name="_token" value="{{ csrf_token('form_id') }}">
</form>
```

### Hash mots de passe
```php
UserPasswordHasherInterface::hashPassword($user, $plainPassword)
// Produit: $2y$12$... (Bcrypt)
```

### Autorisations
```yaml
access_control:
  - { path: ^/reservation, roles: ROLE_USER }
  - { path: ^/calendar, roles: ROLE_USER }
  - { path: ^/login$, roles: PUBLIC_ACCESS }
```

## 🔧 Services & Dépendances

### ReservationValidator
- Injection: `ReservationRepository`
- Utilisé par: `ReservationController`

### EntityManager
- Injection: Automatique (service container)
- Utilisé par: Tous les contrôleurs

### PasswordHasher
- Injection: `UserPasswordHasherInterface`
- Utilisé par: `AuthController`

### Repositories
- `UserRepository`
- `ServiceRepository`
- `ReservationRepository`

## 📡 Endpoints

### Public
- `GET /` → Accueil
- `GET /service` → Liste services
- `GET /service/{id}` → Détail service
- `GET /login` → Formulaire connexion
- `POST /login` → Authentifier
- `GET /register` → Formulaire inscription
- `POST /register` → Créer compte

### Protégés (ROLE_USER)
- `GET /calendar/{service}/{date}` → Calendrier
- `GET /reservation` → Mes réservations
- `GET/POST /reservation/create/{service}/{date}` → Créer
- `GET/POST /reservation/{id}/edit` → Modifier
- `POST /reservation/{id}/delete` → Supprimer

### API
- `GET /api/status` → Statut API

## 🎨 Template Hierarchy

```
base.html.twig (Header/Footer/Styles)
    ├── home.html.twig
    ├── auth/login.html.twig
    ├── auth/register.html.twig
    ├── service/list.html.twig
    ├── service/detail.html.twig
    ├── calendar/show.html.twig
    └── reservation/
        ├── index.html.twig
        └── edit.html.twig
```

## ⚙️ Configuration

### .env
```
APP_ENV=dev
APP_DEBUG=true
DATABASE_URL="sqlite:///%kernel.project_dir%/var/data_dev.db"
APP_SECRET=<random-secret>
```

### doctrine.yaml
```yaml
dbal:
  url: '%env(resolve:DATABASE_URL)%'
orm:
  auto_mapping: true
  mappings:
    App:
      type: attribute
      dir: '%kernel.project_dir%/src/Entity'
```

### security.yaml
```yaml
password_hashers:
  App\Entity\User: bcrypt
providers:
  app_user_provider:
    entity:
      class: App\Entity\User
      property: email
```

## 🔍 Débogage

### Logs
```
cat var/log/dev.log
```

### SQL Queries
```yaml
# config/packages/doctrine.yaml
orm:
  query_cache_driver:
    type: pool
```

### Profiler
- `http://localhost:8000/_profiler`

## 🚀 Déploiement

### Docker
```bash
docker-compose up
```

### Manuel
```bash
php bin/console doctrine:migrations:migrate
php bin/console cache:clear --env=prod
php bin/console assets:install public
```

---

Pour plus de détails, voir README.md et TESTING.md
