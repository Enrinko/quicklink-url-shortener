# Canonical project commands. Everything runs inside containers.

.PHONY: up down build restart logs sh test test-filter pint pint-fix stan audit fresh assets tinker

up: ## Start the full stack (first run: composer install + migrations happen automatically)
	docker compose up -d --build

down: ## Stop the stack
	docker compose down

build: ## Rebuild images
	docker compose build

restart:
	docker compose restart app queue nginx

logs:
	docker compose logs -f --tail=100

sh: ## Shell inside the app container
	docker compose exec app sh

test: ## Run the full test suite (Pest) against the quicklink_test database
	docker compose exec -T app php artisan test

test-filter: ## Run a subset: make test-filter F=LinkTest
	docker compose exec -T app php artisan test --filter=$(F)

pint: ## Check code style
	docker compose exec -T app ./vendor/bin/pint --test

pint-fix: ## Fix code style
	docker compose exec -T app ./vendor/bin/pint

stan: ## Static analysis (PHPStan / Larastan)
	docker compose exec -T app ./vendor/bin/phpstan analyse --no-progress --memory-limit=1G

audit: ## Dependency vulnerability audit
	docker compose exec -T app composer audit

fresh: ## Drop and re-run all migrations
	docker compose exec -T app php artisan migrate:fresh --force

assets: ## Force-rebuild frontend assets
	docker compose run --rm -e FORCE_BUILD=1 assets

tinker:
	docker compose exec app php artisan tinker
