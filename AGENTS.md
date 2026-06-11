# AGENTS.md

## What this repo is

Docker dev environment for CodeIgniter 3. PHP 7.4, Alpine, nginx+php-fpm, redis/memcache.

## Structure

| Path | Purpose |
|---|---|
| `app/` | CodeIgniter 3 app (framework in `system/`, app code in `application/`) |
| `app/index.php` | Entry point |
| `docker/` | **Empty** — Docker config files are not yet created |
| `README.md` | Short feature overview (no setup instructions) |

## State

- Not a git repo. No docker-compose.yml, Dockerfile, Makefile, or .env exist yet.
- The project is in an initial scaffold state.

## Commands

```sh
# Run CI3 tests with coverage
composer test:coverage
```

Test script via `composer.json:20-22` — runs PHPUnit with SQLite config under `tests/travis/sqlite.phpunit.xml`.

A `post-install-cmd` / `post-update-cmd` workaround patches `vfsStream.php` (`sed -i s/name{0}/name[0]/ ...`) — run `composer install` / `composer update` if you modify deps.

No lint, typecheck, or CI commands are configured.

## Framework

Standard CodeIgniter 3. Composer requires `php >=5.3.7`. Dev deps: `phpunit ^9` (or 4/5), `mikey179/vfsstream 1.6.*`.
