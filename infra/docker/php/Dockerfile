# =============================================================================
# Immagine PHP-FPM 8.4 per Laravel 13 (solo sviluppo, ADR 0013).
# =============================================================================
FROM php:8.4-fpm

# Pacchetti di sistema necessari alle estensioni PHP:
# - libicu: estensione intl (formattazione numeri/date, validazioni)
# - libzip: estensione zip (usata da Composer)
RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libicu-dev libzip-dev \
    && rm -rf /var/lib/apt/lists/*

# Estensioni PHP:
# - pdo_mysql: connessione a MySQL
# - bcmath:    calcoli decimali precisi (quantità, importi)
# - intl, zip: vedi sopra
# - pcntl:     gestione dei segnali, richiesta da Horizon e dai worker delle code
# - opcache:   cache del bytecode
RUN docker-php-ext-install pdo_mysql bcmath intl zip pcntl opcache

# Estensione Redis (PECL) per cache, code e impostazioni.
RUN pecl install redis && docker-php-ext-enable redis

# Composer copiato dall'immagine ufficiale, senza installazioni manuali.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Configurazione PHP per lo sviluppo.
COPY php.ini /usr/local/etc/php/conf.d/zz-myerp.ini

WORKDIR /var/www/api

# Tutto il container gira come www-data, lo stesso utente di PHP-FPM:
# i file creati da Composer e da artisan hanno così lo stesso proprietario
# di quelli scritti dall'applicazione (storage/, bootstrap/cache/) ed evitano
# errori di permessi. Composer usa una cartella home scrivibile da www-data.
ENV COMPOSER_HOME=/tmp/composer
USER www-data
