# Deploying to production (VPS with GitHub Actions)

This guide sets up automatic deployment of the Aviadrones website to a Linux VPS that **already hosts another project**. After the one-time setup, every push to `main` is tested and, if the tests pass, goes live within a few minutes.

It is written for Ubuntu 22.04/24.04 with Nginx. On Debian the commands are the same apart from the PHP package source (step 2).

## How it works

```
push to main ──► GitHub Actions
                  1. runs the test suite and builds the CSS/JS
                  2. installs production PHP packages (vendor/)
                  3. uploads the finished release over SSH ──► VPS: /var/www/aviadrones/releases/<time>-<commit>/
                  4. on the VPS: links shared .env and storage, runs migrations,
                     adds new website content, caches config/routes/views,
                     switches "current" to the new release, reloads PHP-FPM
                  5. checks https://aviadrones.com/en responds, rolls back if not
```

The workflow is [.github/workflows/deploy.yml](../.github/workflows/deploy.yml) and the server-side steps are in [.github/scripts/release.sh](../.github/scripts/release.sh).

The switch is a single symlink change, so visitors never see a half-updated site and no maintenance page is needed. The last 5 releases are kept on the server for instant rollback.

### Living next to the other project

The VPS **never pulls from GitHub**. GitHub uploads the release to it. That avoids the usual problem when two repositories from the same GitHub account are deployed to one server: a deploy key can only be attached to one repository ("Key is already in use"). Nothing about the other project's keys, remotes or deploy process needs to change.

Everything this site needs is kept separate:

| | This site | Your other project |
|---|---|---|
| Linux user | your existing deploy user `usir` | unchanged |
| Folder | `/var/www/aviadrones` (new) | unchanged |
| PHP-FPM | own pool and socket, `/run/php/aviadrones.sock` | unchanged |
| Nginx | own file, `/etc/nginx/sites-available/aviadrones.com` | unchanged |
| Database | own PostgreSQL database and user | unchanged |
| HTTPS certificate | own Let's Encrypt certificate | unchanged |
| SSH key used by GitHub | new key for `usir`, only in this repository's secrets | unchanged |
| GitHub secrets | this repository's `production` environment | unchanged |

Shared, and only **reloaded** (never restarted or reconfigured): Nginx and the PHP-FPM service. A reload is graceful: requests in progress on the other project finish normally.

## Before you start

- SSH access to the VPS as a user with `sudo`.
- The domain's DNS: `aviadrones.com` and `www.aviadrones.com` must point to the VPS (A/AAAA records) before step 9. If the domain currently serves another website, changing DNS takes that site offline. Do it when this site is ready.
- SMTP details for sending email (inquiry notifications and visitor confirmations).
- Admin rights on the GitHub repository.

In the commands below, replace `YOUR_SERVER_IP` with the VPS address. Everything else can be used as written.

---

## Step 1: Look at what is already on the server

```bash
nginx -v                                 # Nginx installed? (this guide assumes Nginx)
ls /etc/nginx/sites-enabled/             # sites already served
ls /etc/php/                             # PHP versions installed, e.g. 8.3
systemctl list-units 'php*-fpm*' --no-pager
php -v                                   # the default PHP command-line version
psql --version                           # PostgreSQL installed?
ps -o user= -C nginx | sort -u           # user Nginx runs as (usually www-data)
```

Write down:

- **Which PHP version the other project uses.** You will keep it as the default.
- **Whether PHP 8.5 (or at least 8.4) is installed.** This site needs **PHP 8.4.1 or newer**. It is developed and tested on 8.5.
- **The Nginx user** (`www-data` on Ubuntu and Debian).

If the server runs Apache, or Docker with Traefik/Caddy on ports 80/443, instead of Nginx, steps 1–8 and 10–12 still apply. In step 9, point that web server at `/var/www/aviadrones/current/public` and at the PHP-FPM socket from step 5.

## Step 2: Install PHP 8.5 next to the existing PHP

Skip this step if `/etc/php/8.5` already exists with the extensions below.

```bash
sudo add-apt-repository ppa:ondrej/php     # Debian: use https://packages.sury.org/php/ instead
sudo apt update
sudo apt install php8.5-fpm php8.5-cli php8.5-pgsql php8.5-intl php8.5-gd \
                 php8.5-mbstring php8.5-xml php8.5-curl php8.5-zip php8.5-bcmath
```

Versions install side by side. The other project keeps its own `php8.x-fpm` service.

**Important: keep the other project's default `php`.** Installing a newer PHP can switch the server-wide `php` command to it, which would affect the other project's cron jobs and scripts. Check, and switch it back if needed:

```bash
php -v                                            # if this now says 8.5 but the other project uses 8.3:
sudo update-alternatives --set php /usr/bin/php8.3
```

This site always calls `/usr/bin/php8.5` explicitly (the `PHP_BIN` setting in step 10), so it does not need the default.

Check the extensions. Image uploads need GD with **AVIF and WebP** support:

```bash
php8.5 -m | grep -Ei 'pdo_pgsql|intl|gd|mbstring|exif|fileinfo|curl|zip'
php8.5 -r 'echo gd_info()["AVIF Support"] ? "AVIF ok\n" : "AVIF MISSING\n"; echo gd_info()["WebP Support"] ? "WebP ok\n" : "WebP MISSING\n";'
```

If you choose PHP 8.4 instead, replace `8.5` with `8.4` everywhere in this guide, also install `php8.4-opcache`, and change `PHP_VERSION` at the top of the workflow file to `'8.4'`.

## Step 3: Create the database

If PostgreSQL is not installed: `sudo apt install postgresql`. Then create a database and a user for this site only. Choose a long random password and keep it for step 7:

```bash
sudo -u postgres psql -c "CREATE ROLE aviadrones LOGIN PASSWORD 'CHOOSE-A-LONG-RANDOM-PASSWORD';"
sudo -u postgres createdb --owner=aviadrones aviadrones
```

Generate a password with: `openssl rand -base64 30 | tr -d '/+='`.

If the other project also uses PostgreSQL, this adds a separate database and role and does not touch its data.

**Several PostgreSQL versions on one server.** Each version runs as its own "cluster" on its own port. `pg_lsclusters` lists them. The commands above use the default cluster (usually port 5432). To use another one, add its port to both commands (`psql -p 5434 ...`, `createdb -p 5434 ...`) and set the same `DB_PORT` in step 7. A role created in one cluster does not exist in the others.

Test the login exactly as the website will use it (it asks for the password):

```bash
psql -h 127.0.0.1 -p 5432 -U aviadrones -d aviadrones -c 'select 1'
```

## Step 4: Create the folders for the deploy user

This guide uses your existing deploy user, `usir`, the same one your other deployments use. It can already sign in over SSH, so no new Linux user is needed.

```bash
id usir                                   # confirms the user and shows its group
sudo mkdir -p /var/www/aviadrones/releases /var/www/aviadrones/shared
sudo chown -R usir:usir /var/www/aviadrones
sudo chmod 755 /var/www/aviadrones
```

If `id usir` shows a main group other than `usir`, use that group in the `chown` above and in step 5.

The site's files belong to `usir`, and its PHP code also runs as `usir` (step 5). That matters: the deployment runs `artisan` as `usir`, and the website writes the same logs and cache files, so both must be the same user. Nginx only needs to read files, which the default permissions allow.

## Step 5: Create a PHP-FPM pool for the site

Create `/etc/php/8.5/fpm/pool.d/aviadrones.conf`:

```bash
sudo tee /etc/php/8.5/fpm/pool.d/aviadrones.conf > /dev/null <<'EOF'
[aviadrones]
user = usir
group = usir

listen = /run/php/aviadrones.sock
listen.owner = www-data
listen.group = www-data
listen.mode = 0660

pm = dynamic
pm.max_children = 10
pm.start_servers = 2
pm.min_spare_servers = 1
pm.max_spare_servers = 3
pm.max_requests = 500

; Image uploads: up to 12 MB files and up to 8000 x 8000 pixels.
php_admin_value[upload_max_filesize] = 16M
php_admin_value[post_max_size] = 16M
php_admin_value[memory_limit] = 512M
php_admin_value[max_execution_time] = 120
php_admin_flag[expose_php] = off
EOF

sudo php-fpm8.5 -t && sudo systemctl reload php8.5-fpm
ls -l /run/php/aviadrones.sock        # the socket should now exist
```

If Nginx runs as a user other than `www-data`, use that user for `listen.owner` and `listen.group`. On a small VPS (1–2 GB of RAM) lower `pm.max_children` to 5.

## Step 6: Let the deploy user reload PHP-FPM

After switching releases, the deployment reloads PHP-FPM so the new code is picked up. Allow exactly that one command without a password:

```bash
echo 'usir ALL=(root) NOPASSWD: /usr/bin/systemctl reload php8.5-fpm' | sudo tee /etc/sudoers.d/aviadrones-deploy > /dev/null
sudo chmod 440 /etc/sudoers.d/aviadrones-deploy
sudo visudo -cf /etc/sudoers.d/aviadrones-deploy      # must print "parsed OK"
sudo -u usir sudo -n -l systemctl reload php8.5-fpm   # must print the command, not ask for a password
```

This only adds one permission; whatever `usir` may already do with `sudo` for your other deployments stays as it is.

## Step 7: Create the production settings file

Generate the application key first. It encrypts sessions and must **never change** after launch:

```bash
php8.5 -r 'echo "base64:".base64_encode(random_bytes(32)).PHP_EOL;'
```

Then create `/var/www/aviadrones/shared/.env`:

```bash
sudo -u usir nano /var/www/aviadrones/shared/.env
```

Contents (start from this and fill in the marked values):

```dotenv
APP_NAME="Aviadrones & Energy"
APP_ENV=production
APP_KEY=base64:PASTE-THE-KEY-GENERATED-ABOVE
APP_DEBUG=false
APP_URL=https://aviadrones.com

APP_LOCALE=en
APP_FALLBACK_LOCALE=en

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=aviadrones
DB_USERNAME=aviadrones
DB_PASSWORD=THE-DATABASE-PASSWORD-FROM-STEP-3

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true
CACHE_STORE=file
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local

MAIL_MAILER=smtp
MAIL_HOST=YOUR-SMTP-HOST
MAIL_PORT=587
MAIL_USERNAME=YOUR-SMTP-USERNAME
MAIL_PASSWORD=YOUR-SMTP-PASSWORD
MAIL_FROM_ADDRESS="info@aviadrones.com"
MAIL_FROM_NAME="${APP_NAME}"

SITE_INQUIRY_EMAIL=info@aviadrones.com
GOOGLE_ANALYTICS_ID=
GOOGLE_SITE_VERIFICATION=
ADMIN_EMAIL=admin@aviadrones.com
ADMIN_PASSWORD=
SITE_SHOW_REVIEW_FLAGS=false
SEED_OVERWRITE_CONTENT=false
```

```bash
sudo chmod 600 /var/www/aviadrones/shared/.env
sudo chown usir:usir /var/www/aviadrones/shared/.env
```

Notes:

- `DB_PASSWORD` must be on a single line with no spaces around `=`. If the password contains anything other than letters and digits, wrap it in single quotes: `DB_PASSWORD='...'`. Unquoted, a `#` starts a comment and cuts the password short; inside double quotes, `$` is replaced.
- `DB_PORT` must be the port of the PostgreSQL cluster where you created the database in step 3.
- `APP_URL` must be the final `https://` address with no trailing slash. Canonical links, the sitemap and emails use it.
- `SEED_OVERWRITE_CONTENT` must stay `false`. Every deployment adds new website content, and `true` would reset all content edited in the admin.
- `SITE_INQUIRY_EMAIL`, `GOOGLE_ANALYTICS_ID` and `GOOGLE_SITE_VERIFICATION` are copied into **Admin › Site settings** on the first deployment. Change them in the admin afterwards.
- Every variable is described in the README, under "Environment variables".

## Step 8: Create the SSH key GitHub will use

On **your own computer** (not the server), create a key used only for this deployment:

```bash
ssh-keygen -t ed25519 -C "github-actions aviadrone-website-new" -f aviadrones_deploy -N ""
```

This makes two files: `aviadrones_deploy` (private, goes to GitHub in step 10) and `aviadrones_deploy.pub` (public, goes on the server).

Add the public key to `usir`'s authorized keys on the server. `tee -a` **appends** a line, so the keys your other deployments use keep working:

```bash
echo 'PASTE THE ONE LINE FROM aviadrones_deploy.pub' | sudo -u usir tee -a /home/usir/.ssh/authorized_keys > /dev/null
sudo -u usir chmod 600 /home/usir/.ssh/authorized_keys
```

(If `usir`'s home is not `/home/usir`, `getent passwd usir` shows it.)

Test it from your computer. It should print the server's hostname without asking for a password:

```bash
ssh -i aviadrones_deploy -o IdentitiesOnly=yes usir@YOUR_SERVER_IP hostname
```

You could instead reuse the private key your other project's workflow uses, if you still have that file: SSH keys for logging in to your server are not tied to one GitHub repository, so there is no "Key is already in use" conflict. A separate key is still better, because each project's access can then be revoked on its own.

Record the server's host key, so GitHub can verify it is talking to your server:

```bash
ssh-keyscan -p 22 YOUR_SERVER_IP 2>/dev/null
```

Keep the output (several lines) for step 10. To be sure it is genuine, compare the fingerprint with `ssh-keygen -lf /etc/ssh/ssh_host_ed25519_key.pub` run on the server.

Scan exactly the address you will put in the `SSH_HOST` secret, and with the same port. The lines start with that address, and SSH only trusts them for it. If `SSH_HOST` will be a hostname, run `ssh-keyscan -p 22 your.hostname` instead.

Use this new key only for this site. The other project's keys stay as they are, and this one can be revoked on its own by deleting its line from `/home/usir/.ssh/authorized_keys`.

## Step 9: Configure Nginx and HTTPS

Make sure DNS for `aviadrones.com` and `www.aviadrones.com` already points to the server (`dig +short aviadrones.com` shows `YOUR_SERVER_IP`).

Until this step is done, Nginx answers `aviadrones.com` with its default HTTPS site, which is one of the other sites (usually the first file in `sites-enabled`). Visitors then get that site's certificate, its pages or a `403`.

**Domain proxied by Cloudflare (orange cloud)?** `dig` shows Cloudflare addresses instead of `YOUR_SERVER_IP`. Use a Cloudflare origin certificate instead of 9a and 9b:

1. In Cloudflare: **SSL/TLS › Origin Server › Create Certificate**, for `aviadrones.com` and `*.aviadrones.com`. Keep the page open.
2. On the server, save the two parts it shows:
   ```bash
   sudo mkdir -p /etc/ssl/cloudflare
   sudo nano /etc/ssl/cloudflare/aviadrones.com.pem   # paste "Origin Certificate"
   sudo nano /etc/ssl/cloudflare/aviadrones.com.key   # paste "Private Key"
   sudo chmod 600 /etc/ssl/cloudflare/aviadrones.com.key
   ```
3. In Cloudflare: **SSL/TLS › Overview**, set the mode to **Full (strict)**.
4. In 9c, change the `ssl_certificate` lines to `/etc/ssl/cloudflare/aviadrones.com.pem`, the `ssl_certificate_key` lines to `/etc/ssl/cloudflare/aviadrones.com.key`, and delete the `include /etc/letsencrypt/options-ssl-nginx.conf;` lines.

Browsers only ever see Cloudflare's own certificate; the origin certificate secures the connection from Cloudflare to the server and is valid for up to 15 years, so nothing needs renewing.

**9a. Temporary HTTP site to obtain the certificate**

```bash
sudo tee /etc/nginx/sites-available/aviadrones.com > /dev/null <<'EOF'
server {
    listen 80;
    listen [::]:80;
    server_name aviadrones.com www.aviadrones.com;
    root /var/www/aviadrones/current/public;
}
EOF

sudo ln -s /etc/nginx/sites-available/aviadrones.com /etc/nginx/sites-enabled/aviadrones.com
sudo nginx -t && sudo systemctl reload nginx
```

Always run `sudo nginx -t` before reloading. If it reports an error, nothing is reloaded and the other site keeps working.

**9b. Get the certificate.** If Certbot is missing: `sudo apt install certbot python3-certbot-nginx`.

```bash
sudo certbot certonly --nginx -d aviadrones.com -d www.aviadrones.com
```

`certonly` obtains the certificate without editing any Nginx files, and the existing renewal timer renews it automatically.

**9c. Final configuration.** This serves HTTPS and redirects `http://` and `www.` to `https://aviadrones.com`:

```bash
sudo tee /etc/nginx/sites-available/aviadrones.com > /dev/null <<'EOF'
server {
    listen 80;
    listen [::]:80;
    server_name aviadrones.com www.aviadrones.com;
    return 301 https://aviadrones.com$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name www.aviadrones.com;

    ssl_certificate /etc/letsencrypt/live/aviadrones.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/aviadrones.com/privkey.pem;
    include /etc/letsencrypt/options-ssl-nginx.conf;

    return 301 https://aviadrones.com$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name aviadrones.com;

    ssl_certificate /etc/letsencrypt/live/aviadrones.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/aviadrones.com/privkey.pem;
    include /etc/letsencrypt/options-ssl-nginx.conf;

    root /var/www/aviadrones/current/public;
    index index.php;
    charset utf-8;

    access_log /var/log/nginx/aviadrones.access.log;
    error_log /var/log/nginx/aviadrones.error.log;

    client_max_body_size 16m;

    gzip on;
    gzip_types text/css application/javascript application/json image/svg+xml application/xml text/plain;

    # Pages get their security headers (HSTS, nosniff, Referrer-Policy, ...)
    # from the app itself. Static files below never reach the app, so they
    # get nosniff here.

    # Built CSS/JS/fonts have a hash in their names: cache them forever.
    location ^~ /build/ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        add_header X-Content-Type-Options "nosniff" always;
        access_log off;
        try_files $uri =404;
    }

    # Images, videos and uploads keep their names when replaced: cache for 30 days.
    location ~* ^/(images|videos|storage)/ {
        expires 30d;
        add_header X-Content-Type-Options "nosniff" always;
        access_log off;
        try_files $uri =404;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { try_files $uri /index.php?$query_string; access_log off; }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/run/php/aviadrones.sock;
        fastcgi_split_path_info ^(.+\.php)(/.*)$;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ \.php$ { return 404; }
    location ~ /\.(?!well-known) { deny all; }
}
EOF

sudo nginx -t && sudo systemctl reload nginx
```

Keep `$realpath_root` as written: it makes PHP see the real release folder behind the `current` symlink, so each deployment takes effect immediately.

On Nginx 1.25.1 or newer, `nginx -t` warns that `listen ... http2` is deprecated. The warning is harmless. To silence it, write `listen 443 ssl;` plus a separate `http2 on;` line instead. Ubuntu 24.04 ships 1.24, which needs the form above.

If the server has no IPv6 (`nginx -t` reports "Address family not supported"), remove the `listen [::]:...` lines. Look at the other site's file in `/etc/nginx/sites-enabled/` and use the same `listen` lines it uses.

Nginx shares ports 80 and 443 between sites by `server_name`, so the other site keeps working. Do not add `default_server` to this file: the other site may already use it.

If `nginx -t` complains that `/etc/letsencrypt/options-ssl-nginx.conf` does not exist (it comes with the Certbot Nginx plugin), remove those two `include` lines. Until the first deployment in step 11, the site answers with a 404, which is expected.

## Step 10: Add the settings to GitHub

In the repository on GitHub: **Settings › Environments › New environment**, name it exactly `production`.

Optionally, under **Deployment branches and tags**, choose "Selected branches" and add `main`. Under **Required reviewers**, add yourself if every deployment should wait for your approval.

**Environment secrets** (Add environment secret):

| Name | Value |
|---|---|
| `SSH_HOST` | `YOUR_SERVER_IP` (or a hostname that points to it) |
| `SSH_PORT` | `22`, or your custom SSH port |
| `SSH_USER` | `usir` |
| `SSH_PRIVATE_KEY` | the full contents of `aviadrones_deploy` from step 8, including the `-----BEGIN` and `-----END` lines |
| `SSH_KNOWN_HOSTS` | the full `ssh-keyscan` output from step 8 |

**Environment variables** (Add environment variable):

| Name | Value |
|---|---|
| `DEPLOY_PATH` | `/var/www/aviadrones` |
| `PHP_BIN` | `/usr/bin/php8.5` |
| `PHP_FPM_SERVICE` | `php8.5-fpm` |
| `APP_URL` | `https://aviadrones.com` (used for the health check; leave it out to skip the check) |
| `KEEP_RELEASES` | `5` (optional; how many releases to keep for rollback) |

Secrets belong to this repository's environment only. The other project's repository and its secrets are not affected. If your GitHub organization defines secrets with the same names, these environment secrets take precedence.

After saving, delete the private key file `aviadrones_deploy` from your computer, or store it in a password manager.

## Step 11: First deployment

On GitHub, open **Actions › Test and deploy › Run workflow** and choose `main`, or push a commit to `main`.

The run has two jobs:

1. **Test and build assets** runs the full test suite and builds the CSS/JS.
2. **Deploy to production** uploads, activates and health-checks the release. If you added required reviewers, approve it first.

The first run takes about 4–6 minutes. The "Activate release" step shows the migrations and `--> Live: <release>`. When the run is green, the site is live at https://aviadrones.com.

## Step 12: Create the first administrator

Deployments add website content but never create user accounts. Create the first administrator once:

```bash
sudo -u usir bash -c 'cd /var/www/aviadrones/current && /usr/bin/php8.5 artisan db:seed --force'
```

The account uses `ADMIN_EMAIL` from `.env`. If `ADMIN_PASSWORD` was left empty in step 7, a random password is printed here **once**. Copy it, then sign in at https://aviadrones.com/admin and change the password.

If you had set `ADMIN_PASSWORD`, remove it from `.env` now and rebuild the config cache (see "Change a setting in `.env`" below), so the password no longer sits in the server's files.

Then work through "Before going live" in the README: confirm the flagged contact details, add Google Analytics and Search Console in **Admin › Site settings**, and send a test inquiry from the Contact page to check email.

---

## Everyday use

**Deploy:** merge or push to `main`. Pull requests run the tests only and never deploy. To deploy again without a code change, use **Actions › Test and deploy › Run workflow**.

**Roll back:** if the health check fails, the workflow switches back to the previous release by itself. To roll back by hand:

```bash
ls -1 /var/www/aviadrones/releases/*/.deployed      # releases that went live, oldest first
readlink /var/www/aviadrones/current                # the live one
sudo -u usir ln -sfn /var/www/aviadrones/releases/PREVIOUS-RELEASE /var/www/aviadrones/current
sudo systemctl reload php8.5-fpm
```

Pick a release that has a `.deployed` file. A release without one never went live (its deployment failed or was interrupted), and the next successful deployment removes it.

Rolling back changes the code only. Database migrations are not undone, so it is safe as long as the newer migrations only added things.

**Change a setting in `.env`:** edit `/var/www/aviadrones/shared/.env`, then rebuild the config cache:

```bash
sudo -u usir bash -c 'cd /var/www/aviadrones/current && /usr/bin/php8.5 artisan optimize'
sudo systemctl reload php8.5-fpm
```

**Logs:**

- Application: `/var/www/aviadrones/shared/storage/logs/laravel-YYYY-MM-DD.log`
- Nginx: `/var/log/nginx/aviadrones.error.log`
- Deployments: the GitHub Actions run log

**Uploads and data** live in `/var/www/aviadrones/shared/storage` and the `aviadrones` database. Both survive deployments. Back them up, for example nightly:

```bash
sudo -u postgres pg_dump aviadrones | gzip > /var/backups/aviadrones-$(date +%F).sql.gz
sudo tar -czf /var/backups/aviadrones-storage-$(date +%F).tar.gz -C /var/www/aviadrones/shared storage/app
```

**Updating PHP:** keep `PHP_VERSION` in the workflow file the same as the server's PHP version, because the PHP packages (`vendor/`) are built by GitHub Actions.

## Troubleshooting

| Symptom | Cause and fix |
|---|---|
| `Permission denied (publickey)` or `(publickey,password)` in "Test SSH connection" | The server refused the key. Compare the fingerprint printed by "Configure SSH" with `sudo ssh-keygen -lf /home/usir/.ssh/authorized_keys`. Check that `/home/usir` and `.ssh` belong to `usir` and are not group-writable, and that the `SSH_USER` secret is exactly `usir`. `sudo journalctl -u ssh -n 30 --no-pager` (or `/var/log/auth.log`) shows the server's reason. |
| `Permission denied (publickey)` in "Upload release" | The public key is missing or wrong in `/home/usir/.ssh/authorized_keys`, the `SSH_PRIVATE_KEY` secret is incomplete (it must include the BEGIN/END lines), or `sshd_config` has `AllowUsers` without `usir`. |
| `Host key verification failed` | `SSH_KNOWN_HOSTS` is empty or outdated (for example after reinstalling the server). Run `ssh-keyscan` again (step 8) and update the secret. |
| `ERROR: /var/www/aviadrones/shared/.env is missing` | Create the file (step 7). |
| `ERROR: APP_KEY in .../shared/.env is empty` | Generate a key (step 7) and put the whole value after `APP_KEY=`, including `base64:`. |
| `ERROR: the deploy user may not run 'sudo systemctl reload ...'` | The sudoers rule is missing or names a different PHP-FPM service than the `PHP_FPM_SERVICE` variable (step 6). Nothing was switched; fix it and re-run the workflow. |
| Migrations fail with `could not connect` or `password authentication failed` | Check `DB_*` in `.env` against step 3. |
| Migrations fail with `fe_sendauth: no password supplied` | Laravel read an empty `DB_PASSWORD`: the line is missing, empty, or cut short by an unquoted `#` (step 7 notes). |
| Migrations fail with `role "aviadrones" does not exist` | The role was created in a different PostgreSQL cluster than the one on `DB_PORT` (step 3). |
| Health check fails, `502 Bad Gateway` | PHP-FPM pool not running, or the socket path differs between step 5 and the Nginx file. Check `sudo systemctl status php8.5-fpm` and `ls -l /run/php/aviadrones.sock`. |
| Health check fails, `403` with an "nginx" error page | Nginx refused the request. `sudo tail -n 20 /var/log/nginx/aviadrones.error.log /var/log/nginx/error.log` names the reason: `Permission denied` (Nginx cannot read the release; `namei -l /var/www/aviadrones/current/public/index.php` shows which folder blocks it), `directory index ... is forbidden` (the temporary config from step 9a is still active), or nothing logged (another site's `server` block answered; check `sudo nginx -T \| grep -n 'server_name.*aviadrones'`). |
| Health check fails, `403` with a Cloudflare page | Cloudflare's bot protection blocks GitHub's servers. Allow the request in Cloudflare (Security › WAF: a skip rule for the path `/en` and the user agent `curl`), or remove the `APP_URL` variable to skip the check. |
| Health check fails, `500` | Read the newest file in `shared/storage/logs`. Usually a wrong `.env` value. |
| Health check fails, `404` or another site appears | The Nginx file is not enabled, or DNS does not point to this server yet (step 9). |
| Image uploads fail in the admin | GD lacks AVIF/WebP support (step 2 check), or the upload limits in the pool (step 5) or `client_max_body_size` in Nginx are too low. |
| "Unable to locate file in Vite manifest" | The `public-build` artifact was not downloaded. Re-run the whole workflow, not only the deploy job. |
| The other project broke after step 2 | Its `php` command changed version. Run `sudo update-alternatives --set php /usr/bin/php8.X` with its version (step 2). |
