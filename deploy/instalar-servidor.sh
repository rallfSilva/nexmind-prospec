#!/usr/bin/env bash
# Prepara uma VPS Ubuntu 24.04 limpa para o NexMind Prospec.
# Uso (como root):  DOMINIO=prospec.seudominio.com.br bash deploy/instalar-servidor.sh
set -euo pipefail

DOMINIO="${DOMINIO:?Informe DOMINIO=prospec.seudominio.com.br}"
APP_DIR=/var/www/nexmind-prospec
DB_NAME=prospec
DB_USER=prospec
DB_PASS="${DB_PASS:-$(openssl rand -base64 24 | tr -d '/+=')}"

export DEBIAN_FRONTEND=noninteractive
apt-get update
apt-get install -y nginx mysql-server git unzip curl ufw certbot python3-certbot-nginx \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-zip php8.3-curl \
  php8.3-intl php8.3-bcmath php8.3-gd php8.3-sqlite3

# Composer
if ! command -v composer >/dev/null; then
  curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
fi

# PHP: limites para importar o ZIP do PNTP (300 MB) pela linha de comando e planilhas pela tela
sed -i 's/^upload_max_filesize.*/upload_max_filesize = 25M/; s/^post_max_size.*/post_max_size = 26M/; s/^memory_limit.*/memory_limit = 512M/' /etc/php/8.3/fpm/php.ini
systemctl restart php8.3-fpm

# Banco de dados
mysql -e "CREATE DATABASE IF NOT EXISTS ${DB_NAME} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -e "CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';"
mysql -e "ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';"
mysql -e "GRANT ALL PRIVILEGES ON ${DB_NAME}.* TO '${DB_USER}'@'localhost'; FLUSH PRIVILEGES;"

# Nginx
mkdir -p "$APP_DIR"
sed "s/prospec.exemplo.com.br/${DOMINIO}/" "$(dirname "$0")/nginx-prospec.conf" > /etc/nginx/sites-available/prospec
ln -sf /etc/nginx/sites-available/prospec /etc/nginx/sites-enabled/prospec
rm -f /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx

# Firewall: só SSH, HTTP e HTTPS
ufw allow OpenSSH
ufw allow 'Nginx Full'
ufw --force enable

echo
echo "Servidor pronto. Senha do banco (guarde no .env): ${DB_PASS}"
echo "Próximos passos: clonar o repositório em ${APP_DIR}, criar o .env e rodar deploy/atualizar.sh."
echo "HTTPS: certbot --nginx -d ${DOMINIO}"
