.PHONY: up down build install jwt-keys migrate fixtures test phpstan dev dev-deps

## ── Lokalny development bez kontenera PHP (odpowiednik php artisan serve) ──
## 1. Startuje tylko postgres + redis w Dockerze
## 2. Instaluje zależności lokalnie
## 3. Generuje klucze JWT
## 4. Uruchamia migracje
## 5. Ładuje fixtures
## 6. Startuje wbudowany serwer Symfony na http://127.0.0.1:8000
dev: dev-deps
	composer install
	php bin/console lexik:jwt:generate-keypair --skip-if-exists
	php bin/console doctrine:migrations:migrate --no-interaction
	php bin/console doctrine:fixtures:load --no-interaction --append || true
	symfony server:start

## Tylko infrastruktura (postgres + redis) bez PHP
dev-deps:
	docker compose -f docker-compose.deps.yml up -d

## Stop lokalnych zależności
dev-down:
	docker compose -f docker-compose.deps.yml down

## ── Docker (pełny stack) ──
## Start all containers
up:
	docker compose up -d

## Stop all containers
down:
	docker compose down

## Rebuild containers
build:
	docker compose build --no-cache

## Install PHP dependencies
install:
	docker compose exec php composer install

## Generate JWT keys
jwt-keys:
	docker compose exec php php bin/console lexik:jwt:generate-keypair --overwrite

## Run database migrations
migrate:
	docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction

## Load fixtures
fixtures:
	docker compose exec php php bin/console doctrine:fixtures:load --no-interaction

## Run all tests
test:
	docker compose exec php php bin/phpunit

## Run unit tests only
test-unit:
	docker compose exec php php bin/phpunit --testsuite Unit

## Run API tests only
test-api:
	docker compose exec php php bin/phpunit --testsuite Api

## Run PHPStan
phpstan:
	docker compose exec php vendor/bin/phpstan analyse

## Tail PHP-FPM logs
logs:
	docker compose logs -f php

## Open Bash in PHP container
bash:
	docker compose exec php sh

## Run Messenger worker manually
worker:
	docker compose exec php php bin/console messenger:consume async -vv

## Full reset: stop, rebuild, start, migrate, fixtures
reset: down build up migrate fixtures
