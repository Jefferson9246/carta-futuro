# Lacre na Oracle Cloud (Always Free)

Instala o Lacre numa VM gratuita da Oracle (Ubuntu 24.04, ARM). O servidor fica com:

- PHP 8.4 (FPM), Composer e Node 22 (para o build);
- Caddy com HTTPS automático;
- banco SQLite;
- worker da fila (systemd) e agendador (cron, a cada minuto);
- backup diário em `/home/lacre/backups`.

Os e-mails continuam indo para o log até um provedor SMTP ser configurado (passo 6).

## 1. Criar a conta e a VM

1. Crie a conta em <https://www.oracle.com/cloud/free/>. A **região de casa** não muda depois (São Paulo e Vinhedo ficam perto; regiões dos EUA costumam ter mais máquinas ARM livres).
2. **Compute → Instances → Create instance**:
   - Image: **Canonical Ubuntu 24.04**;
   - Shape: **VM.Standard.A1.Flex** (Ampere), 2 OCPUs e 12 GB;
   - SSH keys: baixe a chave privada gerada ou envie a sua chave pública;
   - disco: o padrão (50 GB) basta.
3. Se aparecer "Out of capacity", troque o *availability domain* ou tente mais tarde.
4. Anote o **IP público** da instância.

## 2. Liberar as portas 80 e 443 na rede da Oracle

Na página da instância: **Subnet → Security Lists → Default Security List → Add Ingress Rules**.

| Source CIDR | IP Protocol | Destination Port |
|---|---|---|
| `0.0.0.0/0` | TCP | `80` |
| `0.0.0.0/0` | TCP | `443` |

O `setup.sh` libera as mesmas portas no firewall da própria VM.

## 3. Rodar a instalação

```bash
ssh -i chave.key ubuntu@IP_PUBLICO
curl -fsSLO https://raw.githubusercontent.com/Jefferson9246/carta-futuro/main/deploy/oracle/setup.sh
sudo bash setup.sh            # usa IP-COM-TRACOS.sslip.io
# ou: sudo bash setup.sh lacre.seudominio.com.br
```

Ao final o script mostra o endereço. Com domínio próprio, crie antes um registro **A** apontando para o IP da VM.

**Guarde o `APP_KEY`** (está em `/var/www/lacre/.env`) num lugar seguro fora do servidor. Sem ele as cartas criptografadas não podem ser lidas, nem a partir dos backups.

## 4. Tornar sua conta administradora

Cadastre-se pelo site e depois, na VM:

```bash
cd /var/www/lacre
sudo -u lacre php artisan tinker --execute 'App\Models\User::where("email", "SEU_EMAIL")->update(["is_admin" => true]);'
```

Não rode `db:seed` em produção: ele cria contas de teste com a senha `password`.

## 5. Atualizar depois de novos commits

```bash
sudo -u lacre -H bash -c 'cd /var/www/lacre && bash deploy/oracle/deploy.sh'
```

## 6. Enviar e-mails de verdade

Enquanto `MAIL_MAILER=log`, os e-mails (inclusive os links de confirmação) ficam em `/var/www/lacre/storage/logs/`. Para enviar, crie uma conta num provedor SMTP com plano gratuito e ajuste em `/var/www/lacre/.env`:

```
MAIL_MAILER=smtp
MAIL_HOST=...
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS="nao-responda@seudominio"
```

Depois: `sudo -u lacre php artisan optimize && sudo systemctl restart lacre-queue`.

O provedor normalmente exige um domínio próprio verificado para o remetente; com `sslip.io` os e-mails tendem a cair no spam ou ser recusados.

## Backups

O cron roda `backup.sh` às 03:30: banco, anexos e `.env`, guardados por 14 dias em `/home/lacre/backups`. Eles ficam no mesmo disco da VM, então copie para fora de tempos em tempos, por exemplo do seu computador:

```bash
scp -i chave.key -r ubuntu@IP_PUBLICO:/home/lacre/backups ./backups-lacre
```

(Se o `scp` negar acesso, rode antes na VM `sudo cp -r /home/lacre/backups /home/ubuntu/ && sudo chown -R ubuntu /home/ubuntu/backups` e copie de `/home/ubuntu/backups`.)

## Problemas comuns

| Sintoma | Onde olhar |
|---|---|
| Página não abre | Security List (passo 2); `sudo systemctl status caddy` |
| Erro de certificado | `sudo journalctl -u caddy -n 50`; o `sslip.io` é compartilhado e pode bater no limite do Let's Encrypt; um domínio próprio resolve |
| Erro 500 | `/var/www/lacre/storage/logs/` |
| Cartas não saem | `sudo systemctl status lacre-queue`; `cat /etc/cron.d/lacre` |
