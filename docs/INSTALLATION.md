# Installation locale

Le poste de développement tourne avec [DDEV](https://ddev.readthedocs.io). DDEV fournit PHP 8.4, nginx, PostgreSQL 16 avec pgvector, Redis 7, Node, Tesseract, OCRmyPDF et LibreOffice : rien d’autre n’est à installer sur la machine.

## 1. Prérequis

- Docker Desktop, OrbStack ou Colima, démarré.
- DDEV installé : `brew install ddev/ddev/ddev` sur macOS, puis `mkcert -install` une seule fois pour le HTTPS local.
- Git, et un accès au dépôt `AbnerPare/VigiMarches`.

## 2. Récupérer le projet

```bash
git clone https://github.com/AbnerPare/VigiMarches.git
cd VigiMarches
```

## 3. Démarrer les conteneurs

```bash
ddev start
```

Le premier démarrage construit les images. La configuration se trouve dans `.ddev/` :

- `config.yaml` : PHP 8.4, PostgreSQL 16, paquets `postgresql-16-pgvector` pour la base et `tesseract-ocr`, `tesseract-ocr-fra`, `ocrmypdf`, `libreoffice-writer-nogui` pour le conteneur web ;
- `docker-compose.redis.yaml` : le service Redis.

L’application répond ensuite sur <https://vigimarches.ddev.site>.

## 4. Installer les dépendances

```bash
ddev composer install
ddev exec npm install
```

## 5. Configurer l’environnement

```bash
cp .env.example .env
ddev exec php artisan key:generate
```

Dans `.env`, remplacez les valeurs de connexion par celles des conteneurs DDEV :

```dotenv
APP_URL=https://vigimarches.ddev.site

DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=db
DB_USERNAME=db
DB_PASSWORD=db

REDIS_HOST=redis
REDIS_PORT=6379
```

Les autres variables peuvent rester vides en local : l’IA, le stockage S3, les SMS et WhatsApp sont désactivés tant qu’ils ne sont pas renseignés, et l’application se replie sur le traitement sans eux.

## 6. Créer la base

```bash
ddev exec php artisan migrate --seed
```

- Les migrations activent l’extension `vector` dans PostgreSQL.
- Le seeder crée le compte `admin@vigimarches.local` avec le mot de passe `password`.
- L’entreprise Filinfo et son profil viennent de `config/vigimarches.php` et sont créés au premier accès.

## 7. Compiler l’interface

```bash
ddev exec npm run build
```

Pendant le développement, `ddev exec npm run dev` recompile à chaque modification. Si une page garde l’ancien style, rechargez-la sans cache (Cmd + Maj + R).

## 8. Premiers avis

```bash
ddev exec php artisan vigimarches:collect
```

Ou cliquez sur « Collecter » dans l’écran Avis. Les sources sont listées dans l’onglet Sources de cet écran.

## 9. Tâches automatiques en local (facultatif)

DDEV ne lance ni le planificateur ni les files d’attente. Pour les faire tourner, ouvrez deux terminaux :

```bash
ddev exec php artisan schedule:work   # collectes, revue, rappels, embeddings
ddev exec php artisan horizon         # files d’attente Redis
```

Sans eux, lancez les commandes à la main quand vous en avez besoin.

## 10. Recherche par le sens en local (facultatif)

Les embeddings peuvent tourner sur la machine, sans clé Infomaniak, avec [Ollama](https://ollama.com) :

```bash
brew install ollama
ollama serve                 # dans un terminal à part
ollama pull bge-m3
```

Puis dans `.env` :

```dotenv
OPENAI_BASE_URL=http://host.docker.internal:11434/v1
OPENAI_API_KEY=ollama
INFOMANIAK_AI_EMBEDDING_MODEL=bge-m3
# Les réponses de l’entreprise ne quittent pas la machine : elles peuvent être vectorisées.
INFOMANIAK_AI_EMBEDDING_PRIVATE=true
```

```bash
ddev exec php artisan config:clear
ddev exec php artisan vigimarches:embeddings
```

Remettez les valeurs Infomaniak avant tout passage en production.

## 11. Tests et style

```bash
ddev exec php artisan test
ddev exec ./vendor/bin/pint --test
```

Les tests utilisent SQLite en mémoire (`phpunit.xml`) : ils ne touchent pas la base de développement et n’appellent aucun service externe.

## Mise à jour après un `git pull`

```bash
git pull
ddev restart                         # si .ddev/ a changé
ddev composer install
ddev exec php artisan migrate
ddev exec npm install
ddev exec npm run build
ddev exec php artisan optimize:clear
```

## Problèmes fréquents

| Symptôme | Solution |
| --- | --- |
| `could not find driver` ou connexion refusée à la base | Vérifier `DB_HOST=db` dans `.env`, puis `ddev restart` |
| `extension "vector" is not available` | `ddev restart` pour reconstruire l’image de la base avec pgvector |
| Styles absents ou anciens | `ddev exec npm run build`, puis rechargement sans cache |
| Vue Blade non mise à jour | `ddev exec php artisan view:clear` |
| « Embeddings désactivés » | Normal sans modèle configuré : la recherche reste par mots |
