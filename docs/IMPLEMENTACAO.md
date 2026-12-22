# Implementação — O Cantinho da Mariana

Guia único para pôr o sistema a funcionar: servidor (staging e produção), Raspberry Pi da TV, redes sociais e lançamento. Os detalhes de cada peça estão em `OPERATIONS_RUNBOOK.md`, `RASPBERRY_PI.md`, `PI_INSTALLATION_CHECKLIST.md`, `SIGNAGE.md` e `SOCIAL.md`. Este documento diz **a ordem** e **os comandos**.

> **Estado em 2026-12-22:** o núcleo está implementado (pratos do dia, carta, site, TV, redes sociais, fidelização ao balcão, gestão de contas) e os 104 testes PHPUnit passam. As encomendas online existem mas estão desligadas por defeito (`ENCOMENDAS.md`). Fica de fora a fidelização do lado do cliente, à espera da decisão entre visitas e pontos. **Nada deste guia foi ainda executado num servidor real nem num Raspberry Pi.** Cada passo tem uma verificação; só se avança com ela a verde.

---

## 0. Ordem e responsabilidades

| # | Fase | Quem | Depende de |
|---|---|---|---|
| 1 | Reunir pré-requisitos | Dono / responsável | — |
| 2 | Inventário do VPS (só leitura) | Técnico | Acesso SSH |
| 3 | Pacotes do servidor | Técnico | 2 |
| 4 | Staging em subdomínio, ao lado do site actual | Técnico | 3, DNS |
| 5 | Backups com cópia fora do servidor + restore testado | Técnico | 4 |
| 6 | Raspberry Pi: instalar e ligar ao staging | Técnico + presença física | 4 |
| 7 | Testes físicos do Pi + 72 h | Técnico + presença física | 6 |
| 8 | Redes sociais (Meta) | Dono (contas) + técnico | 4 |
| 9 | Factos do restaurante e conteúdo | Dono | 4 |
| 10 | Passagem a produção (domínio principal) | Técnico | 5, 7, 9 |
| 11 | Checklist de lançamento | Todos | 10 |

O site público actual (esta mesma app, versão antiga) **não é tocado** até à fase 10.

---

## 1. Pré-requisitos

**Fornecidos pelo dono / responsável**
- Acesso SSH ao VPS com chave (sem password), utilizador com `sudo`.
- Acesso ao DNS do domínio (ou alguém que crie os registos).
- Subdomínio de staging, ex.: `staging.<domínio>`.
- Factos do restaurante (obrigatórios antes do lançamento): telefone, morada, horário, nome legal, NIF, email de privacidade. Opcionais: código postal, localidade, nota de take-away, nota do menu do dia, link do Google Maps.
- Carta e preços finais, logótipo final.
- Email do primeiro administrador.
- Destino para a cópia de backups fora do servidor (outro servidor com SSH/rsync, ou storage equivalente).
- Para as redes sociais: página Facebook, conta Instagram profissional ligada à página, app Meta (ver fase 8).

**Hardware da TV**
- Raspberry Pi 4 ou 5, fonte oficial, caixa ventilada.
- microSD High Endurance ou SSD USB.
- Cabo de rede (preferível a Wi-Fi), cabo HDMI.
- Marca e modelo da TV (CEC, retoma após corte de energia e overscan dependem dela).

---

## 2. Inventário do VPS (só leitura, nada é alterado)

Antes de instalar o que quer que seja, registar o estado actual:

```bash
lsb_release -a; uname -m; nproc; free -h; df -h /
nginx -v; php -v; php -m | grep -Ei 'gd|redis|pdo_mysql|mbstring|intl|zip|bcmath'
mysql --version; redis-server --version 2>/dev/null
systemctl list-units --type=service | grep -Ei 'nginx|php|mysql|maria|redis|cantinho'
ls /etc/nginx/sites-enabled/; sudo nginx -T 2>/dev/null | grep -E 'server_name|root '
sudo certbot certificates 2>/dev/null
crontab -l; sudo crontab -l
```

Para a instalação existente da app (ajustar o caminho ao que o `nginx -T` mostrar):

```bash
cd /var/www/cantinho            # caminho real da produção
git log -1 --oneline 2>/dev/null || ls -la
grep -E '^(APP_ENV|APP_URL|DB_DATABASE|CACHE_STORE|QUEUE_CONNECTION|REDIS_PREFIX|REDIS_DB)=' .env
php artisan migrate:status | tail -20
```

Nunca imprimir o `.env` completo (tem passwords e chaves).

**Decidir com base no inventário:** há memória e disco para duas instalações? Que versão de PHP serve a produção (o staging precisa de 8.3)? Os backups actuais existem e saem do servidor?

---

## 3. Pacotes do servidor (Ubuntu 24.04 / Debian 12)

Instalar só o que faltar no inventário:

```bash
sudo apt update
sudo apt install -y nginx mysql-server redis-server certbot python3-certbot-nginx \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-gd php8.3-redis php8.3-mbstring php8.3-xml \
  php8.3-curl php8.3-zip php8.3-intl php8.3-bcmath unzip git rsync
# Composer (se não existir): https://getcomposer.org/download/ — verificar o hash do instalador
```

- O GD tem de ter **FreeType** (`php -r 'var_dump(gd_info()["FreeType Support"]);'` → `true`): a imagem das redes sociais usa as fontes Mona Sans.
- `php8.3-redis` é obrigatório: `CACHE_STORE` e `QUEUE_CONNECTION` são `redis` e a app **não** inclui o pacote `predis`.
- Se a produção correr noutra versão de PHP, instalar o 8.3 ao lado; cada vhost aponta para o seu socket FPM.

---

## 4. Staging em subdomínio

### 4.1 DNS e pastas
1. Criar o registo `A` (e `AAAA` se houver IPv6) de `staging.<domínio>` para o IP do VPS. Confirmar: `dig +short staging.<domínio>`.
2. Pastas:
   ```bash
   sudo mkdir -p /var/www/cantinho-staging /var/www/letsencrypt
   sudo chown -R deploy:www-data /var/www/cantinho-staging   # "deploy" = utilizador de deploy
   ```

### 4.2 Base de dados (separada da produção)
```sql
CREATE DATABASE cantinho_staging CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'cantinho_stg'@'localhost' IDENTIFIED BY '<password forte gerada>';
GRANT ALL PRIVILEGES ON cantinho_staging.* TO 'cantinho_stg'@'localhost';
```

### 4.3 Código
No PC de desenvolvimento (Git Bash, com `composer` e `git`), a partir do commit a instalar:
```bash
ops/build-release.sh            # → dist/cantinho-<rev>.tar.gz + .sha256
scp dist/cantinho-<rev>.tar.gz* deploy@<vps>:/tmp/
```
No servidor:
```bash
cd /tmp && sha256sum -c cantinho-<rev>.tar.gz.sha256
mkdir -p /tmp/rel && tar -C /tmp/rel -xzf cantinho-<rev>.tar.gz
rsync -a --delete --exclude=.env --exclude=storage/ /tmp/rel/ /var/www/cantinho-staging/
rsync -a --ignore-existing /tmp/rel/storage/ /var/www/cantinho-staging/storage/
rm -rf /tmp/rel
```
O arquivo não leva testes, docs, `device/`, PDFs nem `.env`.

### 4.4 `.env` do staging
Copiar `.env.example` para `.env` e ajustar:

```dotenv
APP_ENV=production            # o staging corre como produção para provar a configuração real
APP_DEBUG=false
APP_URL=https://staging.<domínio>
APP_KEY=                      # gerar com: php artisan key:generate

DB_DATABASE=cantinho_staging
DB_USERNAME=cantinho_stg
DB_PASSWORD=<password>

# Redis partilhado com a produção: isolar prefixo e bases para que filas e cache não se misturem
REDIS_PREFIX=cantinho_staging_
REDIS_DB=2
REDIS_CACHE_DB=3

META_ENABLED=false            # ligar só na fase 8

MAIL_MAILER=smtp              # convites e recuperação de palavra-passe
MAIL_HOST=<servidor SMTP>
MAIL_PORT=587
MAIL_USERNAME=<utilizador>
MAIL_PASSWORD=<password>
MAIL_FROM_ADDRESS=<remetente>
BOOTSTRAP_ADMIN_EMAIL=        # deixar vazios: o admin é criado com cantinho:create-user (4.7),
BOOTSTRAP_ADMIN_PASSWORD=     # para a password nunca ficar escrita no .env
```

`chmod 640 .env; chown deploy:www-data .env`. Remover `BACKUP_DISK`, `SIGNAGE_*` e `SOCIAL_AUTOPUBLISH` se quiser: não são lidos pela app.

### 4.5 nginx + HTTPS
1. Copiar `ops/nginx.conf.example` para `/etc/nginx/sites-available/cantinho-staging` e substituir:
   - `example.invalid` → `staging.<domínio>` (4 sítios);
   - `root` → `/var/www/cantinho-staging/public`;
   - socket FPM se não for `php8.3-fpm.sock`.
2. As duas linhas `limit_req_zone` vão **uma só vez** em `/etc/nginx/conf.d/cantinho-limits.conf` (partilhadas com a produção; se a produção já as tiver, não duplicar).
3. Certificado: activar primeiro só o bloco `listen 80` (com o `location /.well-known/acme-challenge/`), depois
   ```bash
   sudo certbot certonly --webroot -w /var/www/letsencrypt -d staging.<domínio>
   sudo ln -s /etc/nginx/sites-available/cantinho-staging /etc/nginx/sites-enabled/
   sudo nginx -t && sudo systemctl reload nginx
   ```
4. Verificar: `curl -I https://staging.<domínio>` (certificado válido) e que o site de produção continua a responder.

### 4.6 Worker e scheduler (cópias próprias do staging)
Os ficheiros em `ops/systemd/` apontam para `/var/www/cantinho`. Para o staging, criar cópias com outro nome e caminho:

```bash
for u in worker scheduler; do
  sed 's#/var/www/cantinho#/var/www/cantinho-staging#g; s#Cantinho Laravel#Cantinho STAGING#' \
    ops/systemd/cantinho-$u.service | sudo tee /etc/systemd/system/cantinho-staging-$u.service >/dev/null
done
sudo systemctl daemon-reload
```
Activar só depois da primeira migração (4.7).

### 4.7 Primeira instalação
```bash
cd /var/www/cantinho-staging
php artisan key:generate --force
ops/preflight.sh                       # vai falhar em admin/ecrã/factos: normal nesta fase
ops/deploy.sh                          # composer, migrate, caches, queue:restart, /health
php artisan db:seed --class=ProductionBootstrapSeeder --force   # nome e localidade do restaurante
php artisan db:seed --class=CantinhoMenuSeeder --force          # carta inicial (idempotente)
php artisan cantinho:create-user <email> --name="Nome" --admin --generate
sudo systemctl enable --now cantinho-staging-worker cantinho-staging-scheduler
```
- `--generate` grava email, password e endereço de entrada em `storage/app/private/bootstrap/login-<hash>.txt`; entregar ao dono e apagar o ficheiro (o backup exclui-o).
- Sem `--generate`, a consola pede a password duas vezes (mínimo 12 caracteres); nunca a passar como argumento.
- As outras contas criam-se por convite em `/operacao/utilizadores`. Cada administrador deve ligar a verificação em dois passos em «A minha conta».
- A `APP_KEY` cifra os segredos dos dois passos: se mudar, é preciso `cantinho:reset-two-factor <email>` para cada conta.

### 4.8 Verificação do staging
```bash
ops/smoke.sh https://staging.<domínio>      # páginas públicas, login, API da TV fecha a anónimos
php artisan cantinho:readiness              # lista o que ainda falta
```
No browser: entrar em `/entrar`, publicar os pratos de hoje, confirmar site, pré-visualização da TV e o painel «Redes sociais» (estado «Não configurado» + publicar à mão).

Esperado do `readiness` nesta fase: `[FAIL] signage screen provisioned` (fase 6) e `[FAIL] restaurant facts confirmed` (fase 9). `email delivery configured` só fica `[OK]` com SMTP. Tudo o resto `[OK]`.

---

## 5. Backups

1. Ficheiro de ambiente privado `/etc/cantinho/backup-staging.env` (modo 600):
   ```
   DB_DATABASE=cantinho_staging
   DB_USERNAME=cantinho_stg
   DB_PASSWORD=<password>
   APP_ROOT=/var/www/cantinho-staging
   BACKUP_DIR=/var/backups/cantinho-staging
   BACKUP_RETENTION_DAYS=14
   BACKUP_REMOTE=backup@<destino>:/srv/backups/cantinho-staging/
   ```
2. Cron (root ou utilizador de backup), diário às 03:30:
   ```
   30 3 * * * set -a; . /etc/cantinho/backup-staging.env; /var/www/cantinho-staging/ops/backup.sh >> /var/log/cantinho-backup.log 2>&1
   ```
   Sem `BACKUP_REMOTE` o script sai com código 3: um backup só no próprio servidor não conta.
3. Provar o restore (obrigatório antes do lançamento):
   ```bash
   set -a; . /etc/cantinho/backup-staging.env; RESTORE_DATABASE=cantinho_restore_test
   /var/www/cantinho-staging/ops/restore-test.sh
   ```
   O utilizador MySQL precisa de poder criar/apagar `cantinho_restore_test`. O script recusa apontar à base real.

---

## 6. Raspberry Pi

### 6.1 Cartão
No Raspberry Pi Imager: **Raspberry Pi OS Lite (64-bit), Bookworm**. Em «Editar definições»:
- hostname `cantinho-tv-01` (etiqueta física com o mesmo nome);
- utilizador de administração com password própria;
- SSH activo **só com chave pública**;
- fuso `Europe/Lisbon`, teclado `pt`;
- Wi-Fi só se não houver cabo.

### 6.2 Registar o ecrã no servidor
Em `/operacao/ecras` (conta admin) → «Registar ecrã», ou por consola:
```bash
php artisan cantinho:create-screen "Sala principal"
```
Mostra **uma vez** o JSON com `server_url`, `device_id` e `device_token`. Guardar no cofre de suporte. Token perdido → `--rotate=<device_id>` (o anterior deixa de funcionar).

### 6.3 Instalar no Pi
Do PC de desenvolvimento, copiar **só** a pasta `device/`:
```bash
scp -r device admin@cantinho-tv-01.local:/tmp/device
ssh admin@cantinho-tv-01.local 'sudo /tmp/device/scripts/install.sh'
```
`install.sh` instala `cage`, Chromium, Python 3 e curl, cria o utilizador `cantinho`, os serviços (agente, quiosque, health-check), o watchdog de hardware e desliga o apagar de ecrã.

Depois, no Pi:
```bash
sudo nano /etc/cantinho/device.json     # colar o JSON de 6.2, mantendo data_dir, sync_seconds e port do exemplo
sudo chown cantinho:cantinho /etc/cantinho/device.json && sudo chmod 600 /etc/cantinho/device.json
sudo reboot
```
O `server_url` tem de ser `https://staging.<domínio>`; o agente recusa `http` (excepto localhost) e o token de exemplo.

### 6.4 Verificação
```bash
sudo /opt/cantinho/device/scripts/commission-check.sh     # nenhum [FAIL]
curl -s http://127.0.0.1:8765/health
```
No backoffice: o ecrã aparece «Online» no início e em `/operacao/ecras`; a TV mostra os pratos publicados; publicar uma alteração e ver a TV actualizar em ~1 minuto.

---

## 7. Testes físicos do Pi (Gate 3)

Registar data, quem testou e resultado de cada um (`PI_INSTALLATION_CHECKLIST.md`):

| Teste | Como | Esperado |
|---|---|---|
| Corte de rede | Tirar o cabo 30 min | Conteúdo continua; ao voltar, sincroniza e o backoffice volta a «Online» |
| Corte de energia ×3 | Tirar a ficha | Quiosque volta sozinho, sem cliques nem avisos do Chromium |
| Chromium cai | `sudo pkill -f chromium` | Volta em ~5 s |
| Agente cai | `sudo systemctl kill cantinho-agent` | Reinicia; conteúdo não é afectado |
| Watchdog | `systemctl show -p RuntimeWatchdogUSec` | Valor activo (15 s) |
| Rollback | `rollback.sh`, `--status`, `--unpin` | Fixa a versão anterior e depois retoma |
| TV | Cortar energia à TV | Liga e volta à entrada HDMI; sem overscan nem protecção de ecrã |
| Conteúdo antigo | Parar a sincronização >10 min com publicação nova | Backoffice mostra «desatualizado» e alerta |
| 72 h | Deixar a correr | Sem quebras; memória e disco estáveis |

---

## 8. Redes sociais (Meta)

Detalhe em `SOCIAL.md`. Resumo:
1. App Meta em modo Live, com revisão aprovada para `pages_manage_posts`, `pages_read_engagement`, `pages_show_list`, `instagram_basic`, `instagram_content_publish`.
2. Instagram profissional ligado à página do Facebook.
3. Token de página de longa duração.
4. No `.env` do staging:
   ```dotenv
   META_ENABLED=true
   META_GRAPH_VERSION=v25.0
   META_PAGE_ID=<id da página de TESTE>
   META_INSTAGRAM_BUSINESS_ID=<id>      # vazio = só Facebook
   META_ACCESS_TOKEN=<token>
   ```
   `php artisan config:cache && php artisan queue:restart`.
5. `php artisan cantinho:readiness` → `social channels` `[OK]`.
6. Primeiro teste numa **página de teste**: publicar os pratos do dia; o painel deve passar a «Publicado». Testar também «Enviar a versão N».
7. Só depois apontar para a página real (e só em produção).

Até as contas existirem, o painel «Redes sociais» dá a imagem e o texto para publicar à mão.

---

## 9. Factos e conteúdo (dono)

Em `/operacao/definicoes`: telefone, morada, horário, nome legal, NIF, email de privacidade (obrigatórios), e o resto se aplicável. Rever a carta em `/operacao/carta`, fotografias (com texto alternativo) e conteúdos. `cantinho:readiness` deixa de mostrar «por confirmar».

---

## 10. Passagem a produção (domínio principal)

A produção actual já é esta app, numa versão anterior. Actualizá-la, não reinstalar.

1. **Backup completo da produção** (BD + `storage/`) e confirmar que existe fora do servidor.
2. Rever `migrate:status` da produção: as migrações novas desde a versão instalada são aplicadas pelo `deploy.sh` (forward-only; nenhuma apaga dados).
3. Rever o `.env` da produção contra `.env.example`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<domínio>`, Redis com prefixo próprio, `META_*` com a página real (quando aprovado).
4. Instalar o código como em 4.3, no caminho da produção (`--exclude=.env --exclude=storage/`).
5. `ops/deploy.sh` → `ops/smoke.sh https://<domínio>` → `php artisan cantinho:readiness` (tudo `[OK]`).
6. Activar/actualizar os serviços `cantinho-worker` e `cantinho-scheduler` (ficheiros de `ops/systemd/`) e o cron de backup da produção (como na fase 5, com as variáveis da produção).
7. **Pi:** criar o ecrã na produção (`cantinho:create-screen`) e substituir `/etc/cantinho/device.json` no Pi pelo novo JSON (`server_url` do domínio principal); reiniciar; `commission-check.sh`. Desactivar o ecrã no staging.
8. Vhost da produção: alinhar com `ops/nginx.conf.example` (`client_max_body_size 13m`, só `index.php` executa, rate limits).

**Se algo falhar:** `deploy.sh` volta a abrir o site automaticamente; repor o código anterior e, se a BD tiver mudado, o backup do passo 1.

O staging fica para testar actualizações futuras (sempre staging primeiro).

---

## 11. Checklist de lançamento

- [ ] `cantinho:readiness` da produção sem `[FAIL]`.
- [ ] `ops/smoke.sh` da produção `[OK]`.
- [ ] Backup diário com cópia fora do servidor; `restore-test.sh` passou (registar RPO e tempo).
- [ ] Pi comissionado na produção; testes da fase 7 registados; 72 h concluídas.
- [ ] Factos do restaurante confirmados; carta e preços finais; privacidade e Livro de Reclamações visíveis.
- [ ] Admin e operadores criados; passwords entregues; ficheiros de password apagados.
- [ ] Redes sociais: publicação real testada **ou** decisão de ficar com publicação manual.
- [ ] Certificados com renovação automática (`sudo certbot renew --dry-run`).
- [ ] Contactos de suporte e recuperação do token do Pi guardados.

---

## 12. Problemas comuns

| Sintoma | Causa provável | Ver |
|---|---|---|
| `/health` falha depois do deploy | `.env`, BD ou permissões de `storage/` | `storage/logs/laravel.log`, `cantinho:readiness` |
| Pratos agendados não publicam | Scheduler parado | `systemctl status cantinho-*-scheduler`; readiness «scheduler heartbeat» |
| Redes sociais ficam «Em fila» | Worker parado | `systemctl status cantinho-*-worker` |
| Erro `Class "Redis" not found` | Falta `php8.3-redis` | Fase 3 |
| Upload de fotos falha com 413 | nginx sem `client_max_body_size 13m` | Fase 4.5 |
| Filas de staging e produção misturadas | Mesmo `REDIS_PREFIX` | Fase 4.4 |
| TV mostra ecrã de reserva | `device.json` com token errado/exemplo ou `http://` | `journalctl -u cantinho-agent` no Pi |
| TV «desatualizado» | Pi sem rede ou sincronização a falhar | Fase 7; `curl 127.0.0.1:8765/health` no Pi |
| Instagram «Falhou», imagem inacessível | `APP_URL` não é https público | `SOCIAL.md` |
