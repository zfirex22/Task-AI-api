# Immagine per pubblicare il task manager (task-api, Laravel 13) su Render
# o su qualsiasi servizio che esegue container Docker.
FROM php:8.3-apache

# 1. Pacchetti di sistema ed estensioni PHP per Laravel,
#    MariaDB (pdo_mysql) e PostgreSQL (pdo_pgsql)
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
       git unzip ca-certificates libzip-dev libicu-dev libpq-dev \
    && docker-php-ext-install pdo_mysql pdo_pgsql zip intl bcmath opcache \
    && rm -rf /var/lib/apt/lists/*

# 2. Apache: la radice del sito e' la cartella public di Laravel
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
        /etc/apache2/sites-available/*.conf \
    && a2enmod rewrite
# Il file public/.htaccess di Laravel funziona solo con AllowOverride
COPY docker/laravel.conf /etc/apache2/conf-available/laravel.conf
RUN a2enconf laravel

# 3. Composer, copiato dall'immagine ufficiale
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# 4. Dipendenze PHP: prima solo composer.json e composer.lock,
#    cosi' Docker riusa questo passaggio se non cambiano
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader \
        --prefer-dist --no-interaction

# 5. Codice dell'applicazione
COPY . .
# Scribe e' installato solo in sviluppo (require-dev): senza il pacchetto
# il suo file di configurazione blocca l'avvio, quindi lo togliamo.
RUN rm -f config/scribe.php \
    && composer dump-autoload --optimize --no-dev \
    && chown -R www-data:www-data storage bootstrap/cache

# 6. Script di avvio
COPY docker/start.sh /usr/local/bin/start.sh
# sed toglie i fine riga di Windows (CRLF), che impedirebbero l'avvio
RUN sed -i 's/\r$//' /usr/local/bin/start.sh \
    && chmod +x /usr/local/bin/start.sh

CMD ["/usr/local/bin/start.sh"]
