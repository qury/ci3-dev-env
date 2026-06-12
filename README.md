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

- redis, xdebug (via `mlocati/php-extension-installer`)
- pgsql, pdo_pgsql (PostgreSQL)
- sqlsrv, pdo_sqlsrv (SQL Server via MS ODBC Driver 18)
- xsl (required by onelogin/php-saml)

## SAML Authentication (SSO)

The application supports SAML 2.0 single sign-on via [onelogin/php-saml](https://github.com/onelogin/php-saml), compatible with **Keycloak** and **Azure Entra ID**.

### Configuration

Edit `app/application/config/saml.php`:

| Setting | Default | Description |
|---|---|---|
| `idp_choice` | `keycloak` | Set to `keycloak` or `azure` |
| `sp.entityId` | `ci3-saml-sp` | Your SP identifier (must match IDP config) |
| `sp.assertionConsumerService.url` | `http://localhost:8081/auth/acs` | ACS endpoint the IDP sends responses to |
| `sp.singleLogoutService.url` | `http://localhost:8081/auth/sls` | SLS endpoint for logout |
| `default_login_destination` | `dashboard` | Where to redirect after successful login |
| `default_logout_destination` | `auth/login` | Where to redirect after logout |

Fill in the values under `idp.keycloak` or `idp.azure` with your IDP's metadata. Replace the placeholder `x509cert` with your IDP's signing certificate.

### IDP Setup Guides

**Keycloak** (`idp_choice: 'keycloak'`):
1. Create a client with protocol **SAML**
2. Set **Client ID** to match `sp.entityId` (default: `ci3-saml-sp`)
3. Add `sp.assertionConsumerService.url` to **Valid Redirect URIs**
4. Set **Master SAML Processing URL** to the ACS URL
5. In the **Installation** tab, select **SAML Metadata** and copy the entityId, SSO URL, SLO URL, and `x509cert` into the config

**Azure Entra ID** (`idp_choice: 'azure'`):
1. Register an app in **App registrations** → **New registration**
2. Set **Identifier URI** to match `sp.entityId` under **Expose an API** (see `sp.x509cert` for self-signed cert instructions)
3. Under **Single sign-on** → **SAML-based**, set the ACS URL
4. Download the **Federation Metadata XML** and extract the entityId, Login URL, Logout URL, and signing certificate

### Endpoints

| Route | Method | Purpose |
|---|---|---|
| `/auth/metadata` | GET | SP metadata XML (register with your IDP) |
| `/auth/login` | GET | Initiates SSO (redirects to IDP) |
| `/auth/acs` | POST | Assertion Consumer Service (IDP posts here) |
| `/auth/sls` | GET | Single Logout Service |
| `/auth/logout` | GET | Destroys local session and initiates SLO |

### Protecting controllers

Extend `MY_Controller` instead of `CI_Controller` to require authentication:

```php
class Dashboard extends MY_Controller
{
    public function index()
    {
        $user = $this->saml_user; // array of mapped attributes
        $this->load->view('dashboard', compact('user'));
    }
}
```

Controllers that extend `CI_Controller` directly (like `Auth` and `Welcome`) remain publicly accessible.

### Attribute mapping

SAML attributes from the IDP are mapped to friendly keys in `config/saml.php` under `attribute_mapping`. The library tries each possible claim name in order and uses the first match.

## Assumptions

- Databases are expected to be external (only caching uses Redis)
- No built-in SSL; requires a reverse proxy for TLS termination
