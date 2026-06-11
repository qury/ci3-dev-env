# AGENTS.md

## Repo

Docker dev environment for CodeIgniter 3 (PHP 7.4, Alpine, nginx+php-fpm, redis/memcache).

| Path | Purpose |
|---|---|
| `app/` | CI3 app root |
| `app/public/index.php` | Entry point (front controller) |
| `app/application/` | App code (unexposed) |
| `app/system/` | CI3 framework (unexposed) |
| `app/vendor/` | Composer deps (unexposed) |
| `docker/` | Dockerfile, nginx.conf, entrypoint.sh, xdebug/opcache ini |
| `docker/nginx.conf` | Bind-mounted — edit on host, `nginx -s reload` to apply |
| `docker-compose.yml` | `app` (nginx+php-fpm, port 8081) + `redis` (valkey) |

## Commands

```sh
docker compose up -d
```

Builds and serves the app at `http://localhost:8081`. The `app/` directory is bind-mounted — PHP changes take effect immediately. `docker/nginx.conf` is also bind-mounted — edit and run `docker compose exec app nginx -s reload` to apply without rebuild. Redis connection hostname is `redis:6379`.

```sh
docker compose up -d --build
```

Force rebuild (needed when `docker/Dockerfile` or its copied files change).

```sh
docker compose exec app nginx -s reload
```

Reload nginx config after editing `docker/nginx.conf`.

```sh
composer test:coverage
```

Runs `phpunit --coverage-text --configuration tests/travis/sqlite.phpunit.xml` with `XDEBUG_MODE=coverage`.

Post-install/update workaround patches `vfsStream.php` (`sed -i s/name{0}/name[0]/ vendor/mikey179/vfsstream/...`). Run `composer install`/`update` if deps change.

## Config notes

| Setting | File | Value |
|---|---|---|
| nginx root | `docker/nginx.conf` | `/app/public` |
| `$config['composer_autoload']` | `app/application/config/config.php` | `'../vendor/autoload.php'` |
| opcache | `docker/opcache.ini` | Enabled (128MB, 4000 files, 2s reval) |
| xdebug | `docker/xdebug.ini` | Debug mode, port 9003, VSCODE key |

## Framework

Standard CI3. `php >=5.3.7`. Dev deps: `phpunit ^9` (or 4/5), `mikey179/vfsstream 1.6.*`.
