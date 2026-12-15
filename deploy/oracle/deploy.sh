#!/usr/bin/env bash
#
# Atualiza o Lacre no servidor com a versão mais recente do GitHub.
#
# Uso, como o usuário da aplicação, na pasta do app:
#   sudo -u lacre -H bash -c 'cd /var/www/lacre && bash deploy/oracle/deploy.sh'
#
# O setup.sh chama este script com --first-run (sem git pull e sem modo de manutenção).
#
set -euo pipefail

cd "$(dirname "$0")/../.."

FIRST_RUN=false
if [[ "${1:-}" == "--first-run" ]]; then
    FIRST_RUN=true
fi

if [[ "$FIRST_RUN" == false ]]; then
    php artisan down --retry=15 || true
    trap 'php artisan up' EXIT
    git pull --ff-only
fi

composer install --no-dev --optimize-autoloader --no-interaction
npm ci --no-audit --no-fund
npm run build

php artisan migrate --force
php artisan optimize

# O worker termina o job atual e o systemd o reinicia com o código novo.
php artisan queue:restart

echo "Atualização concluída."
