# Docker Development Environment for CodeIgniter 3

PHP 7.4 + Alpine + nginx + php-fpm, with Redis (Valkey) for caching/sessions and Xdebug for step-debugging.

## Quick start

```sh
docker compose up -d
```

App is served at `http://localhost:8081`. The `app/` directory is bind-mounted — PHP changes take effect immediately.

## Services

| Service | Image | Hostname | Purpose |
|---|---|---|---|
| `app` | `php:7.4-fpm-alpine` + nginx | — | Serves CI3 on port 8081 |
| `redis` | `valkey/valkey:7-alpine` | `redis:6379` | Session & cache storage |

## Xdebug

Pre-configured for remote debugging on port `9003`. `xdebug.start_with_request=yes` and IDE key is `VSCODE`.

Tweak `docker/xdebug.ini` if you need a different `client_host`, port, or `idekey`.

### VS Code / VSCodium setup

1. Install the **PHP Debug** extension (Felix Becker).
2. Open the project root in your editor.
3. Ensure `.vscode/launch.json` contains:

```json
{
    "version": "0.2.0",
    "configurations": [
        {
            "name": "Listen for Xdebug",
            "type": "php",
            "request": "launch",
            "port": 9003,
            "pathMappings": {
                "/app": "${workspaceFolder}/app"
            }
        }
    ]
}
```

4. Open the Run & Debug panel (`Ctrl+Shift+D`), select **"Listen for Xdebug"**, and click the green play button.
5. Set breakpoints in `app/application/` and load `http://localhost:8081/` in your browser.

## Redis session & cache

CI3 is configured to use Redis for both sessions (`sess_driver = redis`) and caching. The connection points to `redis:6379` via Docker DNS.

## PHP extensions installed

- redis (via `mlocati/php-extension-installer`)
- xdebug (via `mlocati/php-extension-installer`)

## Assumptions

- Databases are expected to be external (only caching uses Redis)
- No built-in SSL; requires a reverse proxy for TLS termination
