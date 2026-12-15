# Déploiement en production

Deux chemins : [Render](#render) (fichier `render.yaml` à la racine), ou un serveur Linux que vous administrez (la suite de ce guide).

## Render

Le blueprint crée, dans la région Francfort :

| Ressource | Rôle | Taille |
| --- | --- | --- |
| Service web Docker | nginx, PHP 8.4, Horizon, planificateur | 1 CPU, 2 Go |
| Disque persistant | documents dans `storage/` | 10 Go |
| PostgreSQL 16 | base, extension `vector` créée par les migrations | 0,5 CPU, 1 Go |
| Key Value | Redis pour le cache et Horizon | 256 Mo |

Les pièces (réponses, revues, logos) sont écrites sur le disque local, et un disque Render n’est visible que par un seul service. Le conteneur fait donc tourner le site, Horizon et `schedule:work` ensemble. Chaque mise à jour coupe le service quelques secondes, le temps de rattacher le disque. Ne passez pas le service à plusieurs instances.

L’image installe Tesseract (français), OCRmyPDF et LibreOffice Writer. Les plans gratuits ne conviennent pas : pas de disque persistant, et pas de commande de pré-déploiement pour les migrations.

1. Poussez la branche sur le dépôt que Render peut lire.
2. Générez une clé, sans l’écrire dans `.env` :

```bash
php artisan key:generate --show
```

3. Dans le tableau de bord Render : **New → Blueprint**, choisissez le dépôt. Collez la clé quand Render demande `APP_KEY`.
4. Le premier déploiement lance `php artisan migrate --force`, qui active `pgvector` si l’extension est disponible.
5. Créez l’administrateur sans le shell : dans **Environment**, ajoutez `ADMIN_EMAIL` et `ADMIN_PASSWORD`, puis enregistrez. Au démarrage, le compte est créé s’il n’existe pas. Ne lancez pas `db:seed`.

`APP_URL` reprend l’adresse `onrender.com`. Après un domaine personnalisé, remplacez `APP_URL` par `https://ce-domaine`. Le courrier part dans les journaux (`MAIL_MAILER=log`) tant que le SMTP n’est pas renseigné dans l’onglet Environment. Pour le formulaire de contact de la page d’accueil, ajoutez `CONTACT_EMAIL` (destinataire) ; sans SMTP, le message reste dans les journaux. Ajoutez au même endroit les clés déjà décrites plus bas (`OPENAI_*`, `AWS_*`, `SMS_*`) : ne les mettez pas dans `render.yaml`.

Postgres et Redis n’acceptent que le réseau privé de Render. Pour un `psql` depuis votre machine, ouvrez temporairement la liste d’adresses dans le tableau de bord.

## Serveur Linux

Ce qui suit décrit un serveur Ubuntu 24.04 LTS ou Debian 12 avec nginx, PHP-FPM 8.4, PostgreSQL 16 avec pgvector et Redis 7. Les chemins utilisés sont `/var/www/vigimarches` pour l’application et `www-data` pour l’utilisateur web : adaptez-les à votre serveur.

## 1. Paquets du serveur

```bash
sudo apt update
sudo apt install -y nginx git unzip curl redis-server \
  postgresql-16 postgresql-16-pgvector \
  php8.4-fpm php8.4-cli php8.4-pgsql php8.4-mbstring php8.4-xml php8.4-curl \
  php8.4-zip php8.4-intl php8.4-bcmath php8.4-gd \
  tesseract-ocr tesseract-ocr-fra ocrmypdf libreoffice-writer-nogui \
  supervisor
```

- PHP 8.4 et PostgreSQL 16 ne sont pas toujours dans les dépôts de base : ajoutez au besoin le dépôt `ppa:ondrej/php` et le dépôt officiel `apt.postgresql.org`.
- Installez [Composer 2](https://getcomposer.org/download/) et Node.js 22 LTS. Node ne sert qu’à compiler l’interface.
- Tesseract, OCRmyPDF et LibreOffice servent à lire les PDF scannés et à convertir les documents Word. S’ils sont installés hors du `PATH`, renseignez `TESSERACT_PATH`, `OCRMYPDF_PATH` et `LIBREOFFICE_PATH`.

## 2. Base de données

```bash
sudo -u postgres psql <<'SQL'
CREATE ROLE vigimarches LOGIN PASSWORD 'mot-de-passe-solide';
CREATE DATABASE vigimarches OWNER vigimarches;
\c vigimarches
CREATE EXTENSION IF NOT EXISTS vector;
SQL
```

L’extension `vector` doit être créée par un superutilisateur, car le compte de l’application n’en a pas le droit. Sans elle, l’application fonctionne mais la recherche par le sens reste désactivée.

## 3. Code de l’application

```bash
sudo mkdir -p /var/www/vigimarches
sudo chown "$USER":www-data /var/www/vigimarches
git clone https://github.com/AbnerPare/VigiMarches.git /var/www/vigimarches
cd /var/www/vigimarches

composer install --no-dev --optimize-autoloader
npm ci
npm run build

cp .env.example .env
php artisan key:generate
```

Le dépôt est privé : utilisez une clé de déploiement SSH en lecture seule. N’écrivez jamais de jeton GitHub dans l’URL du dépôt ou dans la configuration git du serveur.

## 4. Variables d’environnement

Valeurs à modifier dans `.env` :

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://vigimarches.example.bf

LOG_STACK=daily
LOG_LEVEL=warning

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=vigimarches
DB_USERNAME=vigimarches
DB_PASSWORD=mot-de-passe-solide

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=redis
CACHE_STORE=redis
REDIS_HOST=127.0.0.1

MAIL_MAILER=smtp
MAIL_HOST=…
MAIL_PORT=587
MAIL_USERNAME=…
MAIL_PASSWORD=…
MAIL_FROM_ADDRESS=veille@example.bf
```

Services facultatifs, désactivés tant qu’ils sont vides :

| Variables | Rôle |
| --- | --- |
| `OPENAI_API_KEY`, `OPENAI_BASE_URL`, `INFOMANIAK_AI_*` | IA Infomaniak : rédaction, lecture, recherche par le sens |
| `INFOMANIAK_AI_EMBEDDING_PRIVATE` | `false` par défaut : les réponses de l’entreprise ne sont pas envoyées au service d’IA. Mettez `true` seulement si le modèle tourne sur un serveur que vous contrôlez |
| `GEMINI_*`, `ANTHROPIC_*` | Modèles de repli |
| `AWS_*` | Stockage des documents sur S3 Infomaniak |
| `SMS_*`, `WHATSAPP_*` | Alertes aux abonnés ; `SMS_*` sert aussi aux codes de connexion de secours |

Double authentification, facultative : chaque utilisateur l’active depuis le menu du profil, « Sécurité ».

| Variable | Rôle |
| --- | --- |
| `TWO_FACTOR_TRUST_DAYS` | Durée pendant laquelle un appareil de confiance ne redemande pas le code (30 jours par défaut) |
| `SMS_URL`, `SMS_TOKEN` | Adresse et clé de la passerelle SMS. Sans `SMS_URL`, seule l’application d’authentification et les codes de récupération sont proposés |
| `SMS_METHOD`, `SMS_FORMAT` | `POST` et `json` par défaut ; `form` pour un envoi en formulaire |
| `SMS_HEADERS` | En-têtes séparés par `\|`, `:token` est remplacé par `SMS_TOKEN` (par défaut `Authorization: Bearer :token`) |
| `SMS_TO_FIELD`, `SMS_MESSAGE_FIELD`, `SMS_SENDER_FIELD`, `SMS_SENDER` | Noms des champs attendus par la passerelle (`to`, `message`, `from`) et nom d’expéditeur |

Un utilisateur qui a perdu son téléphone et ses codes de récupération est débloqué par un administrateur : Utilisateurs, fiche de la personne, « Réinitialiser la double authentification ».

Protégez le fichier : `chmod 640 .env` et `chown "$USER":www-data .env`.

## 5. Migrations et caches

```bash
php artisan migrate --force
php artisan storage:link
php artisan optimize
```

- Ne lancez pas `db:seed` en production : le seeder crée un compte au mot de passe connu.
- Créez le premier administrateur avec Tinker, en choisissant un mot de passe solide :

```bash
php artisan tinker --execute="App\Models\User::query()->create(['name' => 'Administrateur', 'email' => 'admin@example.bf', 'password' => 'MOT-DE-PASSE', 'group_id' => App\Models\UserGroup::idFor('administrateur'), 'email_verified_at' => now()]);"
```

## 6. Droits sur les fichiers

```bash
sudo chown -R "$USER":www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
```

## 7. nginx

`/etc/nginx/sites-available/vigimarches` :

```nginx
server {
    listen 80;
    server_name vigimarches.example.bf;
    root /var/www/vigimarches/public;
    index index.php;
    client_max_body_size 50M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    }

    location ~ /\.(?!well-known) {
        deny all;
    }
}
```

```bash
sudo ln -s /etc/nginx/sites-available/vigimarches /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d vigimarches.example.bf
```

Alignez `upload_max_filesize` et `post_max_size` de PHP-FPM sur `client_max_body_size` si vous déposez de gros PDF.

## 8. Tâches planifiées

Une seule ligne de cron suffit. Laravel lance ensuite chaque tâche à son heure, sur le fuseau `Africa/Ouagadougou` :

```bash
sudo crontab -u www-data -e
```

```cron
* * * * * cd /var/www/vigimarches && php artisan schedule:run >> /dev/null 2>&1
```

| Tâche | Heure |
| --- | --- |
| `vigimarches:collect` | 03:00, 08:00, 12:00 et 16:00 |
| `vigimarches:revue` | 03:30 |
| `vigimarches:alertes` | 04:00 |
| `vigimarches:coffre` | 04:15 |
| `vigimarches:embeddings` | Toutes les 30 minutes |

Vérification : `php artisan schedule:list`.

## 9. Files d’attente (Horizon)

`/etc/supervisor/conf.d/vigimarches-horizon.conf` :

```ini
[program:vigimarches-horizon]
process_name=%(program_name)s
command=php /var/www/vigimarches/artisan horizon
user=www-data
autostart=true
autorestart=true
stopwaitsecs=3600
redirect_stderr=true
stdout_logfile=/var/www/vigimarches/storage/logs/horizon.log
```

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl status vigimarches-horizon
```

Le tableau de bord `/horizon` n’est ouvert qu’aux administrateurs.

## 10. Recherche par le sens

Une fois `OPENAI_API_KEY`, `OPENAI_BASE_URL` et `INFOMANIAK_AI_EMBEDDING_MODEL` renseignés :

```bash
php artisan config:cache
php artisan vigimarches:embeddings            # premier calcul : tous les avis, textes, résultats et profils
php artisan vigimarches:embeddings --type=notice --limit=50   # pour essayer sur un petit lot
```

La tâche planifiée ne recalcule ensuite que les enregistrements nouveaux ou modifiés. Après un changement de modèle, la commande recalcule tout automatiquement.

## Mettre à jour une version

```bash
cd /var/www/vigimarches
php artisan down --retry=60
git pull --ff-only
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
php artisan horizon:terminate     # Supervisor relance Horizon avec le nouveau code
sudo systemctl reload php8.4-fpm
php artisan up
```

## Revenir en arrière

```bash
php artisan down
git log --oneline -5                     # repérer la version précédente
git checkout <commit-precedent>
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate:rollback --step=1    # seulement si la version annulée ajoutait une migration
php artisan optimize
php artisan horizon:terminate
php artisan up
```

Faites une sauvegarde avant chaque mise à jour qui contient une migration.

## Sauvegardes

```bash
pg_dump -Fc -U vigimarches vigimarches > /var/backups/vigimarches-$(date +%F).dump
tar czf /var/backups/vigimarches-storage-$(date +%F).tgz -C /var/www/vigimarches storage/app
```

Restauration : `pg_restore -c -U vigimarches -d vigimarches fichier.dump`. Gardez au moins une copie hors du serveur. Le fichier `.env` se sauvegarde à part, dans un coffre de mots de passe.

## Vérifications après déploiement

- La page de connexion s’ouvre en HTTPS, et `APP_DEBUG=false` (une URL inconnue affiche une page 404 simple).
- `php artisan about` indique `production`, le pilote `pgsql` et `redis`.
- `php artisan schedule:list` liste les tâches, et `supervisorctl status` montre Horizon `RUNNING`.
- Une collecte manuelle (`php artisan vigimarches:collect`) se termine sans erreur et l’onglet Sources affiche l’heure de la dernière collecte.
- `storage/logs/laravel-*.log` ne contient pas d’erreur.
