# 🧪 Guide de test de l'application

Ce guide vous aide à tester l'application de réservation complètes.

## 🚀 Démarrage rapide

### 1. Configuration initiale

```bash
# Installer les dépendances
composer install

# Créer la base de données
php bin/console doctrine:database:create

# Exécuter les migrations
php bin/console doctrine:migrations:migrate --no-interaction

# Charger les données de base
php bin/console app:init-data
```

### 2. Lancer l'application

```bash
# Avec PHP built-in server
php -S localhost:8000 -t public

# Ou avec Symfony CLI (si installé)
symfony server:start
```

L'application sera disponible à: **http://localhost:8000**

## 📝 Scénarios de test

### Scénario 1: Inscription et connexion

1. **Accès à l'accueil** 
   - URL: `http://localhost:8000`
   - Vérify: Page d'accueil avec services affichés

2. **Inscription d'un nouvel utilisateur**
   - URL: `http://localhost:8000/register`
   - Email: `utilisateur@test.com`
   - Mot de passe: `mdp123456` (min 6 chars)
   - Confirmer: `mdp123456`
   - ✓ Redirection vers login avec message de succès

3. **Connexion**
   - URL: `http://localhost:8000/login`
   - Email: `utilisateur@test.com`
   - Mot de passe: `mdp123456`
   - ✓ Redirection vers accueil avec utilisateur connecté

### Scénario 2: Consulter les services

1. **Liste des services**
   - URL: `http://localhost:8000/service`
   - ✓ 4 services affichés: Spa, Massage, Salle de sport, Espace détente

2. **Détail d'un service**
   - Cliquer sur "Spa"
   - ✓ Affiche description et sélecteur de date

### Scénario 3: Consulter le calendrier (sans réservation)

1. **Calendrier du Spa**
   - URL: `http://localhost:8000/calendar/spa/2026-02-15`
   - ✓ Affiche:
     - Créneaux de 30 minutes de 08h00 à 19h00
     - Calendrier du mois
     - Tous les créneaux disponibles

### Scénario 4: Créer une réservation (connecté)

1. **Accès au formulaire de réservation**
   - Aller au calendrier: `/calendar/spa/2026-02-15`
   - ✓ Formulaire visible pour utilisateur connecté

2. **Créer une réservation valide**
   - Heure début: `09:00`
   - Heure fin: `10:30` (durée: 1h30, entre 30min et 4h ✓)
   - ✓ Réservation créée avec succès

3. **Vérifier la réservation**
   - URL: `http://localhost:8000/reservation`
   - ✓ Affiche "Spa - 15/02/2026 09:00-10:30"

### Scénario 5: Validation des règles

#### Tester les cas invalides

1. **Durée trop courte**
   - Début: `09:00`
   - Fin: `09:00`
   - ✗ Erreur: "L'heure de fin doit être strictement supérieure"

2. **Durée trop longue**
   - Début: `08:00`
   - Fin: `13:00` (5h)
   - ✗ Erreur: "La durée maximale est de 4 heures"

3. **Pas aligné sur 30min**
   - Début: `09:15`
   - Fin: `10:15`
   - ✗ Erreur: "Les heures doivent être alignées sur des tranches de 30 minutes"

4. **Chevauchement**
   - Créer réservation A: 10:00 - 11:00
   - Créer réservation B: 10:30 - 11:30
   - ✗ Erreur: "Ce créneau chevauche une réservation existante"

5. **Après 19h00**
   - Début: `18:00`
   - Fin: `19:30`
   - ✗ Erreur: "La réservation doit se terminer avant 19h00"

6. **Le dimanche**
   - Date: Dimanche
   - ✗ Erreur: "Les réservations ne sont pas possibles le dimanche"

### Scénario 6: Modifier une réservation

1. **Accès à mes réservations**
   - URL: `http://localhost:8000/reservation`
   - Cliquer sur "Modifier"

2. **Changer l'heure**
   - Nouvelle heure: `11:00 - 12:00`
   - ✓ Modifications enregistrées

### Scénario 7: Supprimer une réservation

1. **Depuis la liste**
   - Cliquer sur "Supprimer"
   - Confirmer la suppression
   - ✓ Réservation supprimée

## 🧮 Vérifications de sécurité

### Authentification

```bash
# Tenter d'accéder à /reservation sans se connecter
curl http://localhost:8000/reservation
# ✓ Redirection vers /login
```

### CSRF Protection

```bash
# Vérifier que les formulaires incluent le token CSRF
# Dans le HTML source, chercher: <input type="hidden" name="_token" ...>
```

### Hash de mot de passe

```bash
# Vérifier dans la base de données que les mots de passe ne sont pas en clair
# SELECT email, password FROM user WHERE email = 'utilisateur@test.com';
# ✓ Le mot de passe doit commencer par $2a$ ou $2y$ (bcrypt)
```

## 📊 Vérifications de la base de données

### Compter les réservations

```bash
php bin/console doctrine:query:sql "SELECT COUNT(*) FROM reservation"
```

### Lister les services

```bash
php bin/console doctrine:query:sql "SELECT * FROM service"
```

### Vérifier les dépassements de capacité

```bash
php bin/console doctrine:query:sql "
SELECT s.name, COUNT(r.id) as reservations
FROM service s
LEFT JOIN reservation r ON s.id = r.service_id
GROUP BY s.id
"
```

## 🐛 Commandes utiles

```bash
# Lister toutes les routes
php bin/console debug:router

# Vérifier la santé de l'app
php bin/console about

# Vider le cache
php bin/console cache:clear

# Voir les logs
tail -f var/log/dev.log

# Tests unitaires (si configurés)
php bin/phpunit
```

## 📱 Tests sur mobile

1. Trouver votre IP locale:
   ```bash
   ipconfig getifaddr en0  # macOS
   # ou
   hostname -I            # Linux
   ```

2. Accéder depuis le mobile:
   ```
   http://<votre-ip>:8000
   ```

3. Tester le responsive design:
   - Inscription
   - Calendrier
   - Réservation

## ✅ Checklist de validation

- [ ] Inscription avec validation d'email
- [ ] Connexion avec bcrypt
- [ ] Déconnexion sécurisée
- [ ] Liste des services
- [ ] Calendrier mensuel
- [ ] Créneaux de 30 minutes
- [ ] Réservation sans chevauchement
- [ ] Durée 30min à 4h
- [ ] Pas de résa dans le passé
- [ ] Pas de résa le dimanche
- [ ] Modification de réservation
- [ ] Suppression de réservation
- [ ] Messages flash
- [ ] Responsive design
- [ ] CSRF protection
- [ ] Sécurité authentification

---

**Besoin d'aide ?** Consultez le README.md

