FROM php:8.2-fpm-alpine

WORKDIR /app

# Installer les dépendances
RUN apk add --no-cache \
    git \
    curl \
    libpq-dev \
    sqlite-dev \
    && docker-php-ext-install \
    pdo \
    pdo_mysql \
    pdo_pgsql \
    pdo_sqlite

# Installer Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Copier le code
COPY . .

# Installer les dépendances PHP
RUN composer install --no-interaction --optimize-autoloader

# Exposer le port
EXPOSE 8000

# Commande de démarrage
CMD ["php", "-S", "0.0.0.0:8000", "-t", "public"]
