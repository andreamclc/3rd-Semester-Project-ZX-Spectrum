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

for the rdif demodata
```
docker compose exec app php artisan db:seed --class=RfidWorkflowSeeder

//or with migrations

docker compose exec app php artisan migrate --seed --seeder='Database\Seeders\RfidWorkflowSeeder'

//works for the other seeder as well

docker compose exec app php artisan migrate --seed --seeder='Database\Seeders\DatabaseSeeder'

// use migrate:fresh if you want to delete all tables
```
The RFID workflow seeder creates or updates:
- Six team accounts: Andrea, Bianka, Claudiu, Gosia, Martina and Vlad.
- One RFID card for each team member.
- Six database desk records (Desk 1 through Desk 6), creating them only when they do not already exist.
- One active booking per team member, for that member's assigned desk.
- Two spare RFID cards with no user assigned, for testing rejected scans.

Generate desk API tokens SAVE THESE (they are needed for curl commands)
```
docker compose exec app php artisan desks:token 1
docker compose exec app php artisan desks:token 2
docker compose exec app php artisan desks:token 3
docker compose exec app php artisan desks:token 4
docker compose exec app php artisan desks:token 5
docker compose exec app php artisan desks:token 6

//curl commands example andrea's rfid
API_URL="http://127.0.0.1:8080"
DESK1_TOKEN="PASTE_THE_DESK_1_TOKEN_HERE"

curl -X POST "$API_URL/api/rfid/tap" \
  -H "Authorization: Bearer $DESK1_TOKEN" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"uid":"6B 41 20 51"}'
```

The RFID cards:
- Andrea	6B 41 20 51
- Bianka	2B 5D 30 51
- Claudiu	9B 1F B1 4C
- Gosia	0B BE 8F 50
- Vlad	EB 69 1E 51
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
