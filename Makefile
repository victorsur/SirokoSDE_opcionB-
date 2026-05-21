.DEFAULT_GOAL := help
DOCKER_PHP    := docker compose exec php

##
## ─── ENTORNO ────────────────────────────────────────────────────────────────
##

.PHONY: up
up: ## Levanta todos los contenedores en segundo plano
		  docker compose up -d

.PHONY: start
start: ## Construye imágenes y levanta los contenedores (primera vez o tras cambios)
		  docker compose up --build -d

.PHONY: down
down: ## Para y elimina los contenedores (mantiene volúmenes)
		  docker compose down

.PHONY: destroy
destroy: ## Para contenedores y ELIMINA volúmenes (borra la base de datos)
		  docker compose down -v

.PHONY: restart
restart: down up ## Reinicia todos los contenedores

.PHONY: logs
logs: ## Muestra los logs en tiempo real de todos los servicios
		  docker compose logs -f

.PHONY: logs-php
logs-php: ## Muestra los logs solo del contenedor PHP
		  docker compose logs -f php

##
## ─── INSTALACIÓN ────────────────────────────────────────────────────────────
##

.PHONY: install
install: ## Instala las dependencias de Composer
	$(DOCKER_PHP) composer install

.PHONY: migrate
migrate: ## Ejecuta las migraciones de base de datos
	$(DOCKER_PHP) php bin/console doctrine:migrations:migrate --no-interaction

.PHONY: setup
setup: start install migrate ## Configuración completa: build + install + migrate
	@echo ""
	@echo "✅  Entorno listo en http://localhost:8080"
	@echo "📖  API docs:       http://localhost:8080/api/docs"
	@echo "📄  OpenAPI JSON:   http://localhost:8080/api/docs.json"

##
## ─── TESTS ──────────────────────────────────────────────────────────────────
##

.PHONY: tests
tests: ## Ejecuta TODOS los tests (unit + integration)
	$(DOCKER_PHP) php bin/phpunit

.PHONY: unit
unit: ## Ejecuta únicamente los tests unitarios (sin DB ni OpenAI)
	$(DOCKER_PHP) php bin/phpunit --testsuite Unit

.PHONY: phpunit
phpunit: unit ## Alias de 'unit'

.PHONY: integration
integration: ## Ejecuta los tests de integración (requiere postgres_test corriendo)
	$(DOCKER_PHP) php bin/phpunit --testsuite Integration

.PHONY: coverage
coverage: ## Ejecuta todos los tests con reporte de cobertura en consola
	$(DOCKER_PHP) php bin/phpunit --coverage-text

##
## ─── PERFORMANCE ────────────────────────────────────────────────────────────
##

.PHONY: seed
seed: ## Pobla la BD con 1000 productos de prueba (vectores aleatorios, sin OpenAI)
	$(DOCKER_PHP) php bin/console app:seed --count=1000

.PHONY: seed-large
seed-large: ## Pobla la BD con 10.000 productos de prueba
	$(DOCKER_PHP) php bin/console app:seed --count=10000

.PHONY: benchmark
benchmark: ## Mide la latencia de búsqueda vectorial (p50/p95/p99) con 200 queries
	$(DOCKER_PHP) php bin/console app:benchmark:search --queries=200 --limit=10

##
## ─── UTILIDADES ─────────────────────────────────────────────────────────────
##

.PHONY: shell
shell: ## Abre una shell bash en el contenedor PHP
		  docker compose exec php bash

.PHONY: console
console: ## Acceso a la consola de Symfony (uso: make console CMD="cache:clear")
	$(DOCKER_PHP) php bin/console $(CMD)

.PHONY: cache-clear
cache-clear: ## Limpia la caché de Symfony
	$(DOCKER_PHP) php bin/console cache:clear

##
## ─── AYUDA ──────────────────────────────────────────────────────────────────
##

.PHONY: help
help: ## Muestra esta ayuda
	@printf "\n\033[33mSemantic Discovery Engine — Comandos disponibles:\033[0m\n\n"
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) \
		| awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-18s\033[0m %s\n", $$1, $$2}'
	@printf "\n"

