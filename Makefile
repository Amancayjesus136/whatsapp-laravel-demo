.PHONY: up down restart logs status shell artisan test tunnel-url

up:
	docker compose up --build -d

down:
	docker compose down

restart:
	docker compose down
	docker compose up --build -d

logs:
	docker compose logs -f --tail=100

status:
	docker compose ps

shell:
	docker compose exec app sh

artisan:
	docker compose exec app php artisan $(cmd)

test:
	docker compose exec app php artisan test

tunnel-url:
	curl -s http://localhost:4040/api/tunnels
