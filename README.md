# 3rd-Semester-Project---ZX-Spectrum
Semester Project :)

## Run with Docker

Copy `.env.example` to `.env` and replace the example database passwords. From
the repository root, run `docker compose up --build`. The website is available
at `http://localhost:8080`, and phpMyAdmin is available at
`http://localhost:8081`.

Nginx serves the root-level static website. The Laravel app remains mounted in
the PHP container under `src` and connects to the MariaDB service as `db`.
