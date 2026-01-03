# Symfony 6 + PHP 8.1 — Cheat Sheet des commandes (`php bin/console ...`)

> Environnement détecté : **Symfony 6.1.12**, **PHP 8.1.10**, Windows (Laragon).  
> Utilise la CLI Symfony (`symfony`) **ou** le serveur PHP natif.

---

## Sommaire
- [Symfony 6 + PHP 8.1 — Cheat Sheet des commandes (`php bin/console ...`)](#symfony-6--php-81--cheat-sheet-des-commandes-php-binconsole-)
  - [Sommaire](#sommaire)
  - [1) Lancement \& environnements](#1-lancement--environnements)
  - [2) Cache, logs, debug](#2-cache-logs-debug)
  - [3) Qualité \& lint](#3-qualité--lint)
  - [4) MakerBundle (génération de code)](#4-makerbundle-génération-de-code)
  - [5) Doctrine ORM \& Migrations](#5-doctrine-orm--migrations)
  - [6) Données de test (Fixtures)](#6-données-de-test-fixtures)
  - [7) Sécurité / Utilisateurs](#7-sécurité--utilisateurs)
  - [8) Mailer, Notifier, Messenger](#8-mailer-notifier-messenger)
  - [9) Serializer, Validator, API](#9-serializer-validator-api)
  - [10) Twig \& Assets](#10-twig--assets)
  - [11) Tests \& couverture](#11-tests--couverture)
  - [12) Gestion env \& secrets](#12-gestion-env--secrets)
  - [13) Composer \& PHP (utile au quotidien)](#13-composer--php-utile-au-quotidien)
  - [Raccourcis “workflow” typiques](#raccourcis-workflow-typiques)
    - [Notes](#notes)

---

## 1) Lancement & environnements

**CLI Symfony (recommandé)**
```bash
symfony serve
symfony serve -d           # daemon
symfony server:stop
```

**Alternative PHP natif (sans CLI)**
```bash
php -S localhost:8000 -t public
```

**Infos projet**
```bash
php bin/console about
php bin/console            # liste toutes les commandes
```

> 💡 Sous Windows PowerShell pour définir des variables d’env :
```powershell
$env:APP_ENV = 'prod'
$env:APP_DEBUG = '0'
symfony serve
```

---

## 2) Cache, logs, debug

```bash
php bin/console cache:clear
php bin/console cache:warmup
php bin/console debug:router
php bin/console router:match /une/url
php bin/console debug:container [mot-clé]
php bin/console debug:autowiring [Type]
php bin/console debug:event-dispatcher
php bin/console debug:config <nom-du-bundle>
php bin/console server:dump            # VarDumper
php bin/console server:log             # Monolog (si configuré)
```

---

## 3) Qualité & lint

```bash
php bin/console lint:twig templates/
php bin/console lint:yaml config/
php bin/console lint:container
php bin/console translation:update --force fr
php bin/console translation:extract fr --force --dir=src --dir=templates
```

---

## 4) MakerBundle (génération de code)

> Assure-toi d’avoir **symfony/maker-bundle** en dev.

```bash
php bin/console make:controller
php bin/console make:entity
php bin/console make:migration
php bin/console make:crud
php bin/console make:form
php bin/console make:command
php bin/console make:subscriber
php bin/console make:service
php bin/console make:user
php bin/console make:auth
php bin/console make:reset-password     # si bundle installé
php bin/console make:test               # PHPUnit
```

---

## 5) Doctrine ORM & Migrations

**Base de données**
```bash
php bin/console doctrine:database:create
php bin/console doctrine:database:drop --force
```

**Schéma / entités**
```bash
php bin/console doctrine:mapping:info
php bin/console doctrine:schema:validate
php bin/console doctrine:schema:update --force   # déconseillé en prod
```

**Migrations**
```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
php bin/console doctrine:migrations:status
```

**Requêtes**
```bash
php bin/console doctrine:query:sql "SELECT * FROM user"
php bin/console doctrine:query:dql "SELECT u FROM App\Entity\User u"
```

---

## 6) Données de test (Fixtures)

```bash
php bin/console make:fixture
php bin/console doctrine:fixtures:load          # --append pour ne pas vider
```

---

## 7) Sécurité / Utilisateurs

```bash
php bin/console security:hash-password
php bin/console make:user
php bin/console make:auth
php bin/console debug:security
```

---

## 8) Mailer, Notifier, Messenger

**Mailer**
```bash
php bin/console debug:config framework mailer
# si envoi via Messenger
php bin/console messenger:consume async
```

**Notifier**
```bash
php bin/console debug:config framework notifier
```

**Messenger (queues)**
```bash
php bin/console messenger:consume async -vv
php bin/console messenger:failed:show
php bin/console messenger:failed:retry
php bin/console messenger:setup-transports
```

---

## 9) Serializer, Validator, API

```bash
php bin/console debug:validator     # contraintes dispo
php bin/console debug:serializer    # normalizers / encoders
```

**API Platform (si installé)**
```bash
php bin/console api:openapi:export > openapi.json
# Sous Windows, filtrer les routes API :
php bin/console debug:router | find "api_"
```

---

## 10) Twig & Assets

```bash
php bin/console debug:twig
```

**Webpack Encore (si utilisé)**
```bash
npm run dev
npm run watch
npm run build
```

---

## 11) Tests & couverture

```bash
php bin/phpunit                # ou vendor/bin/phpunit
# Avec couverture (Xdebug activé)
php -d xdebug.mode=coverage vendor/bin/phpunit --coverage-html var/coverage
```

---

## 12) Gestion env & secrets

**Changer d’environnement au run**
```bash
APP_ENV=prod APP_DEBUG=0 symfony serve
# PowerShell :
$env:APP_ENV='prod'; $env:APP_DEBUG='0'; symfony serve
```

**Secrets (si utilisés)**
```bash
php bin/console secrets:set NOM_CLEF
php bin/console secrets:list
php bin/console secrets:remove NOM_CLEF
```

---

## 13) Composer & PHP (utile au quotidien)

**Dépendances**
```bash
composer install
composer update
composer require symfony/asset
composer dump-autoload -o
```

**Version / extensions PHP**
```bash
php -v
php -m
php --ini
```

---

## Raccourcis “workflow” typiques

**Créer entité + migration + maj DB**
```bash
php bin/console make:entity
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

**Générer CRUD complet**
```bash
php bin/console make:crud
```

**Lancer serveur + vider cache**
```bash
symfony serve -d
php bin/console cache:clear
```

**Chasser un bug de routing**
```bash
php bin/console debug:router
php bin/console router:match /mon/url
```

---

### Notes
- `server:run` (ancien WebServerBundle) **n’existe plus** dès Symfony 5+. Utilise `symfony serve` ou `php -S`.
- Évite `doctrine:schema:update --force` en production : préfère toujours les **migrations**.
- Sur Laragon, vérifie que **DocumentRoot** pointe vers `public/` pour les vhosts Symfony.
