run:
	docker compose up -d
	symfony serve -d
	php bin/console messenger:consume async