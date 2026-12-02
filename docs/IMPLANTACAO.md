# Implantação na VPS (Hostinger)

Guia para publicar o NexMind Prospec numa VPS Ubuntu 24.04. O sistema é interno da
NexMind: use um subdomínio próprio (ex.: `prospec.nexmind.net.br`) e crie só os
usuários da equipe comercial.

## 1. Antes de começar

- VPS com Ubuntu 24.04, pelo menos 2 GB de RAM e 20 GB de disco.
- Acesso SSH como root.
- Um registro DNS do tipo A apontando o subdomínio para o IP da VPS.

## 2. Preparar o servidor

```bash
git clone https://github.com/rallfSilva/nexmind-prospec.git /var/www/nexmind-prospec
cd /var/www/nexmind-prospec
DOMINIO=prospec.nexmind.net.br bash deploy/instalar-servidor.sh
```

O script instala Nginx, PHP 8.3, MySQL 8, Composer e Certbot. Também cria o banco
`prospec`, configura o site no Nginx e liga o firewall (SSH, HTTP e HTTPS). No fim,
ele mostra a senha do banco.

## 3. Configurar o sistema

```bash
cp deploy/env.producao.exemplo .env
nano .env                      # APP_URL e DB_PASSWORD (a senha mostrada no passo 2)
composer install --no-dev --optimize-autoloader
php artisan key:generate
bash deploy/atualizar.sh       # migra o banco e gera os caches
php artisan prospec:criar-admin voce@nexmind.net.br "Seu Nome"
certbot --nginx -d prospec.nexmind.net.br
```

## 4. Carregar os dados do PNTP

Baixe os ZIPs em <https://pntp.atricon.org.br/dados-abertos/> para `/root/pntp` e rode:

```bash
php artisan pntp:importar /root/pntp/dados_pntp_2022.zip /root/pntp/dados_pntp_2023.zip \
  /root/pntp/dados_pntp_2024.zip /root/pntp/dados_pntp_2025.zip /root/pntp/dados_pntp_2026.zip
php artisan pntp:respostas /root/pntp/dados_pntp_2026.zip   # base do diagnóstico em PDF (10 a 20 min)
php artisan ibge:populacao
```

## 5. Atualizar depois de cada fase

```bash
cd /var/www/nexmind-prospec && bash deploy/atualizar.sh
```

## 6. Backup

Copia diária do banco, guardando 14 dias:

```bash
mkdir -p /root/backups
crontab -e
# 0 3 * * * mysqldump --single-transaction prospec | gzip > /root/backups/prospec-$(date +\%F).sql.gz && find /root/backups -name 'prospec-*.sql.gz' -mtime +14 -delete
```

Ative também o backup semanal da própria Hostinger no painel da VPS.
