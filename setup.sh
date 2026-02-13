#!/bin/bash

# 🚀 Quick Start Script for Reservation System

echo "═══════════════════════════════════════════════════════════"
echo "  Système de Réservation Spa & Services Hôtel"
echo "═══════════════════════════════════════════════════════════"
echo ""

# Colors
GREEN='\033[0;32m'
BLUE='\033[0;34m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Check PHP
echo -e "${BLUE}[1/5]${NC} Vérification PHP..."
php -v | head -1
echo ""

# Install dependencies
echo -e "${BLUE}[2/5]${NC} Installation des dépendances Composer..."
composer install --no-interaction
echo -e "${GREEN}✓ Dépendances installées${NC}"
echo ""

# Create database
echo -e "${BLUE}[3/5]${NC} Création de la base de données..."
php bin/console doctrine:database:create --if-not-exists 2>/dev/null || echo "Base déjà existante"
echo -e "${GREEN}✓ Base de données créée/vérifiée${NC}"
echo ""

# Run migrations
echo -e "${BLUE}[4/5]${NC} Exécution des migrations..."
php bin/console doctrine:migrations:migrate --no-interaction
echo -e "${GREEN}✓ Migrations exécutées${NC}"
echo ""

# Initialize data
echo -e "${BLUE}[5/5]${NC} Initialisation des données..."
php bin/console app:init-data
echo -e "${GREEN}✓ Données initialisées${NC}"
echo ""

# Summary
echo "═══════════════════════════════════════════════════════════"
echo -e "${GREEN}✓ Installation terminée!${NC}"
echo "═══════════════════════════════════════════════════════════"
echo ""
echo -e "${YELLOW}Démarrer l'application:${NC}"
echo "  php -S localhost:8000 -t public"
echo ""
echo -e "${YELLOW}Puis accédez à:${NC}"
echo "  http://localhost:8000"
echo ""
echo -e "${YELLOW}Utilisateur de test:${NC}"
echo "  Email: test@example.com"
echo "  Mot de passe: password123"
echo ""
echo -e "${YELLOW}Documentation:${NC}"
echo "  - README.md (Installation et usage)"
echo "  - TESTING.md (Scénarios de test)"
echo "  - ARCHITECTURE.md (Architecture technique)"
echo "  - IMPLEMENTATION.md (Détails d'implémentation)"
echo ""
