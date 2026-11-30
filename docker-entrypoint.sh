#!/bin/bash
set -e

mkdir -p /var/www/html/database
chown -R www-data:www-data /var/www/html/database

exec apache2-foreground
