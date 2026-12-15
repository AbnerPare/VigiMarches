# VigiMarchés

Veille et suivi des marchés publics du Burkina Faso pour Filinfo : collecte des avis (SECOP, DGCMEF, ARCOP, FasoMarchés, bailleurs), qualification, revue quotidienne, réponses, résultats, exécution et opportunités.

## Pile technique

| Élément | Version |
| --- | --- |
| PHP | 8.4 (8.2 minimum) |
| Laravel | 12 |
| Livewire | 4 |
| Tailwind CSS | 4 (compilé par Vite 7) |
| PostgreSQL | 16, avec l’extension pgvector |
| Redis | 7 (cache, files d’attente, Horizon) |
| Outils système | Tesseract (fra), OCRmyPDF, LibreOffice Writer |

## Documentation

- [Installation locale (DDEV)](docs/INSTALLATION.md) : première installation, mise à jour après un `git pull`, tests.
- [Déploiement en production](docs/DEPLOIEMENT.md) : Render, ou serveur Linux, variables d’environnement, tâches planifiées, files d’attente, mise à jour et retour arrière.

## Démarrage rapide

```bash
git clone https://github.com/AbnerPare/VigiMarches.git
cd VigiMarches
ddev start
ddev composer install
cp .env.example .env    # puis adapter, voir docs/INSTALLATION.md
ddev exec php artisan key:generate
ddev exec php artisan migrate --seed
ddev exec npm install
ddev exec npm run build
ddev launch
```

Compte créé par le seeder : `admin@vigimarches.local`, mot de passe `password`. Il est réservé au poste local : ne lancez jamais le seeder en production.

## Commandes utiles

| Commande | Rôle |
| --- | --- |
| `php artisan vigimarches:collect [--source=code]` | Collecte les avis de toutes les sources, ou d’une seule |
| `php artisan vigimarches:revue` | Prépare la revue quotidienne |
| `php artisan vigimarches:alertes` | Envoie les rappels de dates limites |
| `php artisan vigimarches:coffre` | Rappelle les pièces du coffre qui expirent |
| `php artisan vigimarches:embeddings [--type=…] [--all]` | Calcule les vecteurs de la recherche par le sens |
| `php artisan test` | Lance les tests (SQLite en mémoire) |

En local, préfixez chaque commande par `ddev exec`.
