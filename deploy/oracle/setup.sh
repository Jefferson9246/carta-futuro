#!/usr/bin/env bash
#
# Instalação do Lacre numa VM Ubuntu 24.04 (Oracle Cloud Always Free, ARM).
#
# Uso, como root (sudo), na própria VM:
#   sudo bash setup.sh [dominio]
#
# Sem domínio, usa <ip-com-tracos>.sslip.io, que aponta para o IP público da VM.
# Pode ser rodado de novo: não sobrescreve o .env nem o banco existentes.
#
set -euo pipefail

REPO_URL="https://github.com/Jefferson9246/carta-futuro.git"
APP_USER="lacre"
APP_DIR="/var/www/lacre"
PHP="8.4"

if [[ $EUID -ne 0 ]]; then
    echo "Rode como root: sudo bash setup.sh [dominio]" >&2
    exit 1
fi

DOMAIN="${1:-}"
if [[ -z "$DOMAIN" ]]; then
    PUBLIC_IP="$(curl -fsS https://api.ipify.org)"
    DOMAIN="${PUBLIC_IP//./-}.sslip.io"
fi
echo "==> Domínio: $DOMAIN"

as_app() {
    sudo -u "$APP_USER" -H bash -c "cd '$APP_DIR' && $1"
}

echo "==> Pacotes do sistema"
export DEBIAN_FRONTEND=noninteractive
apt-get update
apt-get -y upgrade
apt-get install -y software-properties-common ca-certificates curl gnupg git unzip sqlite3 \
    debian-keyring debian-archive-keyring apt-transport-https netfilter-persistent

echo "==> PHP $PHP"
add-apt-repository -y ppa:ondrej/php
apt-get update
apt-get install -y "php$PHP-fpm" "php$PHP-cli" "php$PHP-sqlite3" "php$PHP-mbstring" "php$PHP-xml" \
    "php$PHP-curl" "php$PHP-zip" "php$PHP-intl" "php$PHP-bcmath" "php$PHP-opcache"

echo "==> Composer"
if ! command -v composer >/dev/null; then
    EXPECTED="$(curl -fsSL https://composer.github.io/installer.sig)"
    curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
    ACTUAL="$(sha384sum /tmp/composer-setup.php | cut -d' ' -f1)"
    if [[ "$EXPECTED" != "$ACTUAL" ]]; then
        echo "Assinatura do instalador do Composer não confere." >&2
        exit 1
    fi
    php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
    rm /tmp/composer-setup.php
fi

echo "==> Node.js 22"
if ! command -v node >/dev/null || [[ "$(node -v)" != v22* ]]; then
    curl -fsSL https://deb.nodesource.com/setup_22.x | bash -
    apt-get install -y nodejs
fi

echo "==> Caddy"
if ! command -v caddy >/dev/null; then
    curl -1sLf 'https://dl.cloudsmith.io/public/caddy/stable/gpg.key' \
        | gpg --dearmor --yes -o /usr/share/keyrings/caddy-stable-archive-keyring.gpg
    curl -1sLf 'https://dl.cloudsmith.io/public/caddy/stable/debian.deb.txt' \
        > /etc/apt/sources.list.d/caddy-stable.list
    apt-get update
    apt-get install -y caddy
fi

echo "==> Usuário e código"
id "$APP_USER" >/dev/null 2>&1 || useradd --system --create-home --shell /bin/bash "$APP_USER"
mkdir -p /var/www
if [[ ! -d "$APP_DIR/.git" ]]; then
    git clone "$REPO_URL" "$APP_DIR"
fi
chown -R "$APP_USER:$APP_USER" "$APP_DIR"

echo "==> .env de produção"
if [[ ! -f "$APP_DIR/.env" ]]; then
    as_app "cp .env.example .env"
    as_app "sed -i \
        -e 's|^APP_ENV=.*|APP_ENV=production|' \
        -e 's|^APP_DEBUG=.*|APP_DEBUG=false|' \
        -e 's|^APP_URL=.*|APP_URL=https://$DOMAIN|' \
        -e 's|^LOG_STACK=.*|LOG_STACK=daily|' \
        -e 's|^LOG_LEVEL=.*|LOG_LEVEL=info|' \
        -e 's|^MAIL_FROM_ADDRESS=.*|MAIL_FROM_ADDRESS=\"nao-responda@$DOMAIN\"|' \
        .env"
    as_app "echo 'SESSION_SECURE_COOKIE=true' >> .env"
    as_app "touch database/database.sqlite"
    as_app "composer install --no-dev --optimize-autoloader --no-interaction"
    as_app "php artisan key:generate --force"
    chmod 600 "$APP_DIR/.env"
    echo "!! Guarde uma cópia do APP_KEY de $APP_DIR/.env fora do servidor: sem ela as cartas não podem ser lidas."
fi

echo "==> PHP-FPM"
cat > "/etc/php/$PHP/fpm/pool.d/lacre.conf" <<EOF
[lacre]
user = $APP_USER
group = $APP_USER
listen = /run/php/php$PHP-fpm-lacre.sock
listen.owner = caddy
listen.group = caddy
listen.mode = 0660
pm = dynamic
pm.max_children = 10
pm.start_servers = 2
pm.min_spare_servers = 1
pm.max_spare_servers = 4
php_admin_value[memory_limit] = 256M
; 5 imagens de 5 MB + 1 áudio de 10 MB por carta
php_admin_value[upload_max_filesize] = 10M
php_admin_value[post_max_size] = 40M
EOF
rm -f "/etc/php/$PHP/fpm/pool.d/www.conf"
systemctl restart "php$PHP-fpm"

echo "==> Build e banco"
as_app "bash deploy/oracle/deploy.sh --first-run"

echo "==> Caddy (HTTPS automático)"
cat > /etc/caddy/Caddyfile <<EOF
$DOMAIN {
    root * $APP_DIR/public
    encode zstd gzip
    php_fastcgi unix//run/php/php$PHP-fpm-lacre.sock
    file_server
}
EOF
systemctl reload caddy || systemctl restart caddy

echo "==> Fila (systemd)"
cat > /etc/systemd/system/lacre-queue.service <<EOF
[Unit]
Description=Lacre: worker da fila
After=network.target

[Service]
User=$APP_USER
Group=$APP_USER
WorkingDirectory=$APP_DIR
ExecStart=/usr/bin/php artisan queue:work --sleep=3 --tries=3 --max-time=3600
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
EOF
systemctl daemon-reload
systemctl enable --now lacre-queue

echo "==> Agendador e backup (cron)"
cat > /etc/cron.d/lacre <<EOF
* * * * * $APP_USER cd $APP_DIR && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
30 3 * * * $APP_USER /bin/bash $APP_DIR/deploy/oracle/backup.sh >> /home/$APP_USER/backup.log 2>&1
EOF
chmod 644 /etc/cron.d/lacre

echo "==> Firewall da VM (portas 80 e 443)"
for PORT in 80 443; do
    if ! iptables -C INPUT -p tcp -m state --state NEW --dport "$PORT" -j ACCEPT 2>/dev/null; then
        iptables -I INPUT 1 -p tcp -m state --state NEW --dport "$PORT" -j ACCEPT
    fi
done
netfilter-persistent save

echo
echo "Pronto: https://$DOMAIN"
echo "Se a página não abrir, confira as portas 80 e 443 na Security List da Oracle (veja o README)."
