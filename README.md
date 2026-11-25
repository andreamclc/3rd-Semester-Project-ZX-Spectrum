# 3rd-Semester-Project-ZX-Spectrum
Semester Project :)

## run it (docker)
```
cp .env.exmaple .env
cp src/.env.example src/.env
docker compose up -d
docker compose exec -e COMPOSER_PROCESS_TIMEOUT=0 app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```
composer install takes a few minutes the first time.

website: http://127.0.0.1:8080, phpmyadmin: http://127.0.0.1:8081, stop with `docker compose down`

## only the pages (faster for ui work)
```
cd src
cp .env.example .env
composer install
php artisan key:generate
php artisan serve
```
then open http://127.0.0.1:8000 (localhost is slow on windows)
