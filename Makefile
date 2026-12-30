.DEFAULT_GOAL := help

export UID := $(shell id -u)
export GID := $(shell id -g)

RUN = docker compose run --rm api
EXEC = docker compose exec api

.PHONY: help install up down clean logs sh migrate seed admin crud test lint audit

help: ## Affiche cette aide
	@grep -E '^[a-z-]+:.*## ' $(MAKEFILE_LIST) | awk -F ':.*## ' '{printf "%-10s %s\n", $$1, $$2}'

.env:
	cp .env.example .env

install: .env ## Première installation : dépendances, clé, base de données
	docker compose build
	$(RUN) composer install
	$(RUN) sh -c 'grep -q "^APP_KEY=base64" .env || php artisan key:generate'
	$(RUN) sh -c 'grep -q "^VAPID_PUBLIC_KEY=." .env || php artisan webpush:vapid'
	$(RUN) php artisan migrate --seed --force
	docker compose up -d

up: .env ## Démarre
	docker compose up -d --build

down: ## Arrête, garde les données
	docker compose down

clean: ## Arrête et supprime les données
	docker compose down -v

logs: ## Logs (SERVICE=api pour un seul service)
	docker compose logs -f $(SERVICE)

sh: ## Terminal dans le conteneur
	$(EXEC) bash

migrate: ## Applique les migrations
	$(EXEC) php artisan migrate

seed: ## Enregistre les permissions des routes et les donne au rôle ADMIN
	$(EXEC) php artisan db:seed

admin: ## Crée un administrateur (email=moi@exemple.fr)
	$(EXEC) php artisan rivet:user:create "$(email)" ADMIN

crud: ## Génère un CRUD depuis une table (table=articles)
	$(EXEC) php artisan rivet:make:crud $(table)

test: ## Tests
	$(EXEC) php artisan test

lint: ## Formate le code
	$(EXEC) vendor/bin/pint

audit: ## Cherche les CVE connues des dépendances
	$(EXEC) composer audit
