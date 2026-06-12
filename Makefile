.PHONY: up down build install jwt-keys migrate fixtures test phpstan cs-check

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
