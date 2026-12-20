# backend-php

PHP 8.4 REST API (Slim 4 + SQLite). It handles users and sessions, the sentiment-class
catalog and stored prediction records, and calls the Python `ml-service` for inference.

## Endpoints (all under `/api`)

| Method | Path | Auth | Description |
|---|---|---|---|
| GET | `/health` | – | Service, database and ML-service status |
| POST | `/auth/register` | – | `{name, email, password}` → `201 {user, token}` |
| POST | `/auth/login` | – | `{email, password}` → `{user, token}` |
| POST | `/auth/logout` | Bearer | Revokes the token → `204` |
| GET | `/auth/me` | Bearer | Current user |
| GET | `/catalog/classes` | – | The 4 sentiment classes with their emotions and dataset counts |
| GET | `/catalog/classes/{name}` | – | One class |
| POST | `/predictions` | Bearer | `{text}` → calls ml-service, stores and returns the record (`201`) |
| GET | `/predictions` | Bearer | The user's records, newest first |
| GET | `/predictions/{id}` | Bearer | One record (only the owner can read it) |

Errors are JSON: `400` (not a JSON object), `401` (no or invalid token), `404`, `409` (email taken),
`422` (validation, with `fields`), `502` (ML service unavailable).

## Configuration (environment variables)

| Variable | Default | Purpose |
|---|---|---|
| `ML_SERVICE_URL` | `http://127.0.0.1:5000` | Base URL of the Flask ML service |
| `CORS_ALLOWED_ORIGINS` | `http://localhost:4200` | Comma-separated origins, or `*` |
| `DB_PATH` | `var/app.sqlite` | SQLite database file |
| `TOKEN_TTL_SECONDS` | `86400` | Session token lifetime |
| `APP_VERSION` | `dev` | Reported by `/api/health` |
| `APP_DEBUG` | `false` | Show error details |

## Local development

```sh
cd backend-php
composer install
composer lint       # php -l on every file
composer analyse    # PHPStan level 8
composer test       # PHPUnit (36 tests, uses an in-memory DB and a fake ML client)
ML_SERVICE_URL=http://127.0.0.1:5000 composer serve   # http://127.0.0.1:8080/api/health
```

## Docker

`Dockerfile` builds Composer dependencies in a `composer:2` stage, then runs PHP-FPM and
Nginx in one `php:8.4-fpm-alpine` container on port 8080.
