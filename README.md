# Directicimes

Site web, symfony, docker + make

## Requirements

- Make
- Docker
- Docker Compose

## Installation

```bash
git clone <repo>

cd <<project_dir>>

make up build ou docker compose up -d --build

make composer i ou docker compose exec php composer install

make migrations
ou
docker compose exec php php bin/console doctrine:migrations:migrate

#optionnel : charger les fixtures
# make fixtures
ou
docker compose exec php php bin/console doctrine:fixtures:load
```

## Variables d'environnement

- `.env` : commité, valeurs par défaut **sans aucun secret** (liste de toutes les variables).
- `.env.local` : **non versionné**, les vraies valeurs de la machine (base, `APP_SECRET`, `MAILER_DSN`, `DEEPL_API_KEY`…). Il écrase `.env`.

En local, après un clone : `cp .env .env.local` puis remplir les secrets.

### Serveur (prod)

`make deploy` envoie le `.env` commité mais jamais `.env.local` / `.env.local.php` : les secrets de prod vivent uniquement sur le serveur.
`make check-deploy` refuse de déployer s'il ne trouve ni `.env.local` ni `.env.local.php` sur le serveur.

Contenu attendu de `.env.local` sur le serveur : `APP_ENV=prod`, `APP_DEBUG=0` et toutes les valeurs secrètes.
Optionnel, plus rapide : `composer dump-env prod` génère `.env.local.php` à partir de ces fichiers (à relancer après chaque changement de variable, sinon `.env.local` est ignoré).
