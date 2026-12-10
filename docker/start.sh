#!/bin/sh
# Eseguito a ogni avvio del container.
set -e

# Render comunica la porta nella variabile PORT (predefinita 10000):
# Apache deve ascoltare su quella porta invece che sulla 80.
PORT="${PORT:-10000}"
sed -i "s/Listen 80\$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/:80>/:${PORT}>/" \
    /etc/apache2/sites-available/000-default.conf

# Aggiorna la struttura del database.
# --force serve perche' in produzione Laravel chiede conferma.
php artisan migrate --force

# Progetti e tag: le liste delle tendine. Il seeder non crea doppioni,
# quindi si puo' eseguire a ogni avvio.
php artisan db:seed --class=DatiDiBaseSeeder --force

# Cache di configurazione, rotte, eventi e viste
php artisan optimize

# Apache in primo piano: il container resta attivo finche' gira
exec apache2-foreground
