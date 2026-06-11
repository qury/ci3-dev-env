# AGENTS.md

## Repo

Docker dev environment for CodeIgniter 3 (PHP 7.4, Alpine, nginx+php-fpm, redis/memcache).

| Path | Purpose |
|---|---|
| `app/` | CI3 app (framework `system/`, app code `application/`) |
| `app/index.php` | Entry point |
| `docker/` | Dockerfile, nginx.conf, entrypoint.sh |
| `docker-compose.yml` | `app` (nginx+php-fpm, port 8081) + `redis` (valkey) |

No Makefile, `.env`, git repo, or CI/tooling config exist yet. Initial scaffold state.

## Commands

```sh
docker compose up -d
```

Builds and serves the app at `http://localhost:8081`. The `app/` directory is bind-mounted — PHP changes take effect immediately. Redis connection hostname is `redis:6379`.

```sh
composer test:coverage
```

Runs `phpunit --coverage-text --configuration tests/travis/sqlite.phpunit.xml` with `XDEBUG_MODE=coverage`.

Post-install/update workaround patches `vfsStream.php` (`sed -i s/name{0}/name[0]/ vendor/mikey179/vfsstream/...`). Run `composer install`/`update` if deps change.

## Framework

Standard CI3. `php >=5.3.7`. Dev deps: `phpunit ^9` (or 4/5), `mikey179/vfsstream 1.6.*`.
