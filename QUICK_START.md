# 🎮 Guide interactif de test

Application: Réservation Spa & Services Hôtel
Framework: Symfony 8.0
Date: février 2026

## 🚀 Démarrer l'application

### Option 1: Bash (Linux/Mac)
```bash
# Rendre le script exécutable
chmod +x setup.sh

# Exécuter
./setup.sh

# Puis démarrer le serveur
php -S localhost:8000 -t public
```

### Option 2: Batch (Windows)
```cmd
setup.bat
```

### Option 3: Manuel
```bash
composer install
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console app:init-data
php -S localhost:8000 -t public
```

## 🌐 Accès rapide

```
Accueil:         http://localhost:8000/
Services:        http://localhost:8000/service
Inscription:     http://localhost:8000/register
Connexion:       http://localhost:8000/login
Calendrier:      http://localhost:8000/calendar/spa/2026-02-15
API Status:      http://localhost:8000/api/status
```

## 👤 Utilisateurs de test

### Créé automatiquement par `app:init-data`
```
Email:    test@example.com
Mot passe: password123
Rôle:     ROLE_USER
```

### Créer un nouvel utilisateur
1. Aller à http://localhost:8000/register
2. Email: `votre@email.com`
3. Mot de passe: `motdepasse123` (6+ caractères)
4. Confirmer
5. Cliquer sur "S'inscrire"

## 🎬 Scénarios rapides

### 1️⃣ Test d'inscription (5 min)
```
1. http://localhost:8000/register
2. Email: nouveau_test@test.com
3. Mot de passe: test123456
4. Confirmer: test123456
5. Cliquer "S'inscrire"
✓ Page login affichée
✓ Message "Inscription réussie"
```

### 2️⃣ Test de connexion (3 min)
```
1. http://localhost:8000/login
2. Email: test@example.com
3. Mot de passe: password123
4. Cocher "Se souvenir de moi" (optionnel)
5. Cliquer "Se connecter"
✓ Redirection vers accueil
✓ "Déconnexion" affichée (utilisateur connecté)
```

### 3️⃣ Test calendrier (2 min)
```
1. http://localhost:8000/calendar/spa/2026-02-20
2. Observer:
   ✓ Affichage des créneaux 08:00-19:00
   ✓ Pas de dimanche
   ✓ Allignement 30 minutes
   ✓ Calendrier mois visible
```

### 4️⃣ Test réservation valide (5 min)
```
1. Se connecter (test@example.com / password123)
2. http://localhost:8000/service
3. Cliquer "Spa"
4. Sélectionner date: 15 février 2026
5. Cliquer "Voir le calendrier"
6. Heure début: 09:00
7. Heure fin: 10:30
8. Cliquer "Réserver maintenant"
✓ Message "Réservation créée avec succès"
✓ Redirection vers "Mes réservations"
✓ Réservation visible dans la liste
```

### 5️⃣ Test validation durée courte (3 min)
```
1. Aller à http://localhost:8000/calendar/massage/2026-02-20
2. Heure début: 10:00
3. Heure fin: 10:00 (ERREUR: durée 0)
4. Cliquer "Réserver"
✓ Erreur: "L'heure de fin doit être strictement supérieure"
✓ Formulaire pré-rempli conservé
```

### 6️⃣ Test validation durée trop longue (3 min)
```
1. http://localhost:8000/calendar/salle-de-sport/2026-02-20
2. Heure début: 08:00
3. Heure fin: 13:00 (ERREUR: 5h > 4h max)
4. Cliquer "Réserver"
✓ Erreur: "La durée maximale est de 4 heures"
```

### 7️⃣ Test validation non aligné 30min (3 min)
```
1. http://localhost:8000/calendar/espace-detente/2026-02-20
2. Via DevTools, modifier JSON payload:
   "start_time": "09:15"
   "end_time": "10:15"
3. POST
✓ Erreur: "Les heures doivent être alignées sur des tranches de 30 minutes"
```

### 8️⃣ Test modification réservation (5 min)
```
1. http://localhost:8000/reservation
2. Cliquer "Modifier" sur une réservation
3. Changer heure fin: 11:00
4. Cliquer "Enregistrer"
✓ Message "Réservation modifiée avec succès"
✓ Heure mise à jour en base
```

### 9️⃣ Test suppression (3 min)
```
1. http://localhost:8000/reservation
2. Cliquer "Supprimer" sur une réservation
3. Confirmer la suppression
✓ Message "Réservation supprimée avec succès"
✓ Réservation disparaît de la liste
```

### 🔟 Test chevauchement (5 min)
```
Étape 1: Créer réservation A
- Date: 20 février 2026
- Spa
- Heure: 10:00-11:00
✓ Créée avec succès

Étape 2: Créer réservation B (chevauchement)
- Date: 20 février 2026
- Spa
- Heure: 10:30-11:30
✓ Erreur: "Ce créneau chevauche une réservation existante"

Étape 3: Créer réservation C (adjacent OK)
- Date: 20 février 2026
- Spa
- Heure: 11:00-12:00
✓ Créée avec succès (pas de chevauchement)
```

## 🔍 Vérifications avancées

### Base de données
```bash
# Vérifier les réservations
php bin/console doctrine:query:sql "SELECT * FROM reservation"

# Compter par service
php bin/console doctrine:query:sql "
SELECT s.name, COUNT(r.id) 
FROM service s 
LEFT JOIN reservation r ON s.id = r.service_id 
GROUP BY s.id
"

# Vérifier les utilisateurs
php bin/console doctrine:query:sql "SELECT id, email FROM user"
```

### Logs
```bash
# Voir les erreurs
tail -f var/log/dev.log

# Chercher spécifiquement
cat var/log/dev.log | grep "ERROR\|CRITICAL"
```

### Routes
```bash
# Lister toutes les routes
php bin/console debug:router

# Filtrer
php bin/console debug:router | grep reservation
```

### Cache
```bash
# Vider le cache (si besoin)
php bin/console cache:clear
```

## 🐛 Troubleshooting

### Erreur: Base de données non trouvée
```
Solution: php bin/console doctrine:database:create
```

### Erreur: Migrations non exécutées
```
Solution: php bin/console doctrine:migrations:migrate --no-interaction
```

### Erreur: Services non créés
```
Solution: php bin/console app:init-data
```

### Erreur: Port 8000 déjà utilisé
```
Solution: php -S localhost:8001 -t public
Puis accéder à: http://localhost:8001
```

### Erreur: Fichiers CSS non chargés
```
Solution: Actualiser la page (Ctrl+F5 ou Cmd+Shift+R)
CSS est en ligne dans le HTML
```

### Erreur de sécurité CSRF
```
Cause: Form token expiré ou formule directe
Solution: Rejouer via le formulaire HTML
```

## 📊 Tableau de suivi

Copier la formation dans un tableur pour suivre les tests:

```
Test | Date | Statut | Notes
-----|------|--------|----
Inscription | | ✓ | 
Connexion | | ✓ |
Calendrier | | ✓ |
Rés. Simple | | ✓ |
Rés. Erreur | | ✓ |
Modification | | ✓ |
Suppression | | ✓ |
Chev. Conflit | | ✓ |
Permis. Auth | | ✓ |
API Status | | ✓ |
```

## ✨ Bonus

### Créer plusieurs réservations
```
Pour tester le chevauchement et la validation:

Service: Spa
Date: 20/02/2026

A: 08:00-09:00 ✓
B: 09:00-10:00 ✓
C: 10:00-11:00 ✓
D: 10:30-11:30 ✗ (Conflit avec C)
E: 14:00-18:00 ✓ (4h max, OK)
F: 14:00-18:30 ✗ (4h30, > 4h)
```

### Test sur mobile
```
1. Trouver IP locale: ipconfig getifaddr en0 (Mac) ou hostname -I (Linux)
2. Sur mobile: http://<IP>:8000
3. Tester responsive design
```

### Deconnexion
```
Cliquer sur "Déconnexion" dans le header
Redirection vers login
```

---

**Tips**: 
- Les heures doivent être en format HH:30 ou HH:00
- Pas de dimanche (jour 7)
- Min 30min, Max 4h
- Pas dans le passé
- Pas les heures fermées (19h+ ou avant 8h)

Bon courage pour les tests! 🎉

