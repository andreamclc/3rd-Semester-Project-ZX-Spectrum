# 3rd-Semester-Project-ZX-Spectrum
Semester Project :)

## run it (docker)
on windows clone it inside wsl (ubuntu), not on C:, from C: every page takes ~8 s
```
cp .env.exmaple .env
cp src/.env.example src/.env
docker compose up -d
docker compose exec -e COMPOSER_PROCESS_TIMEOUT=0 app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan desks:sync
chmod -R 777 src/storage src/bootstrap/cache
```
composer install takes a few minutes the first time. `desks:sync` links our desks to the simulator desks, the chmod is only needed on linux/wsl.

website: http://127.0.0.1:8080, phpmyadmin: http://127.0.0.1:8081, desk simulator: http://127.0.0.1:8082/api/v2/E9Y2LxT4g1hQZ7aD8nR3mWx5P0qK6pV7/desks, stop with `docker compose down`

logins: admin@, andrea@, bianka@, claudiu@, gosia@, martina@, vlad@example.com, password `password`

## after git pull
```
docker compose exec app composer install
docker compose exec app php artisan migrate
```

## keep your data
- stop with `docker compose down`, not `down -v` (`-v` deletes the database)
- `migrate:fresh` also deletes everything, only use it if you're fine with that
- changing a table? add a new migration (`php artisan make:migration add_x_to_desks_table`), don't edit an old one

## only the pages (faster for ui work)
```
cd src
cp .env.example .env
composer install
php artisan key:generate
php artisan serve
```
then open http://127.0.0.1:8000 (localhost is slow on windows)

## connect RFID reader to pico board

- VCC -> 3V# (Pin 36)
- GBD -> GND (Pin 38)
- RST (Reset) -> GPIO 9 (Pin 12)
- SDA (SS) -> GPIO 17 (Pin 22)
- SCK -> GPIO 18 (Pin 24)
- MOSI -> GPIO 19 (Pin 25)
- MISO -> GPIO 16 (Pin 21)

- Speaker (beeper) is already on the board. (GP20)
- Button is already on the board (GP10)

