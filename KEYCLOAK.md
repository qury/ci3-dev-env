# Keycloak SAML Configuration Guide

Step-by-step guide to configure Keycloak as a SAML IdP for this application.

---

## Prerequisites

- A running Keycloak instance (version 18+) — admin console accessible from your browser
- A realm created (e.g. `homelab`)
- This app running and accessible at `http://localhost:8081`
- The app container must be able to reach your Keycloak server (outbound HTTPS)

---

## 1. Select the Realm

1. Log in to your Keycloak admin console
2. Ensure the active realm (top-left) is the one you intend to use (e.g. `homelab`)

---

## 2. Create the SAML client

1. Go to **Clients** → **Create client**
2. **Client Type:** `saml`
3. **Client ID:** `ci3-saml-sp` (must match `sp.entityId` in `saml.php`)
4. **Name:** `CodeIgniter 3 SAML App` (optional, for display)
5. Click **Next**

### Client settings

| Field | Value |
|---|---|
| **Root URL** | `http://localhost:8081/` |
| **Home URL** | `http://localhost:8081/` |
| **Valid Redirect URIs** | `http://localhost:8081/auth/acs` |
| **Valid Post Logout Redirect URIs** | `http://localhost:8081/*` |
| **Master SAML Processing URL** | `http://localhost:8081/auth/acs` |
| **ID, Name, Format** (NameID format) | `email` |
| **Force POST Binding** | `Off` |
| **Force Name ID Format** | `On` |
| **Sign Documents** | `On` |
| **Sign Assertions** | `On` |
| **Signature Algorithm** | `RSA_SHA256` |
| **SAML Signature Key Name** | `NONE` |
| **Canonicalization Method** | `EXCLUSIVE` |
| **Encrypt Assertions** | `Off` |

6. Click **Save**

> **Note:** If the app is proxied under a different domain, replace `http://localhost:8081` in all URLs above with your actual domain (e.g. `https://app.example.com`).

---

## 3. Configure protocol mappers

SAML attributes from Keycloak need to be mapped to the names the app expects. Create these mappers under the **Client scopes** tab (or directly in the client's **Mappers** tab).

### Required mappers

Create one mapper per row below:

| Name | Mapper Type | Attribute Name | Friendly Name | SAML Attribute Name | User Attribute |
|---|---|---|---|---|---|
| `email` | User Property | `email` | `email` | — | `email` |
| `username` | User Property | `username` | `username` | — | `username` |
| `first_name` | User Property | `firstName` | `first_name` | — | `firstName` |
| `last_name` | User Property | `lastName` | `last_name` | — | `lastName` |
| `groups` | Group List | `groups` | `groups` | — | — |

For each mapper:

1. Go to **Clients** → `ci3-saml-sp` → **Client scopes** tab
2. Click `ci3-saml-sp-dedicated` (the dedicated scope)
3. Go to the **Mappers** tab
4. Click **Configure a new mapper**
5. Select **User Property**
6. Fill in the fields as shown above and click **Save**

The `groups` mapper uses mapper type **Group List** (not User Property).

### How attribute mapping works in the app

The app's `config/saml.php` defines a fallback chain for each field:

```php
'email'      => array('email', 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/emailaddress'),
'username'   => array('username', 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/name', 'uid'),
```

The first matching SAML attribute name wins. By creating mappers with Friendly Name values matching the first entry in each array (e.g. `email`, `username`, `first_name`, `last_name`, `groups`), the app will pick them up without needing to edit `saml.php`.

---

## 4. Create a test user

1. Go to **Users** → **Add user**
2. **Username:** `testuser`
3. **Email:** `testuser@example.com`
4. **First Name:** `Test`
5. **Last Name:** `User`
6. Click **Create**
7. Go to the **Credentials** tab, set a password, and toggle **Temporary** to `Off`
8. Click **Set Password**

---

## 5. Update app configuration

Since `config/saml.php` is now in `.gitignore`, use the template below to create your own copy. Replace all placeholders marked with `__...__`.

### Full template

```php
<?php
defined('BASEPATH') or exit('No direct script access allowed');

$config['saml'] = array(

    'idp_choice' => 'keycloak', // 'keycloak' or 'azure'

    'default_login_destination' => 'dashboard',
    'default_logout_destination' => 'auth/login',

    'sp' => array(
        'entityId' => 'ci3-saml-sp',
        'assertionConsumerService' => array(
            'url' => 'http://localhost:8081/auth/acs',
            'binding' => 'urn:oasis:names:tc:SAML:2.0:bindings:HTTP-POST',
        ),
        'singleLogoutService' => array(
            'url' => 'http://localhost:8081/auth/sls',
            'binding' => 'urn:oasis:names:tc:SAML:2.0:bindings:HTTP-Redirect',
        ),
        'NameIDFormat' => 'urn:oasis:names:tc:SAML:1.1:nameid-format:emailAddress',
        'x509cert' => '',
        'privateKey' => '',
    ),

    'attribute_mapping' => array(
        'email'      => array('email', 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/emailaddress'),
        'username'   => array('username', 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/name', 'uid'),
        'first_name' => array('first_name', 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/givenname', 'givenName'),
        'last_name'  => array('last_name', 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/surname', 'sn'),
        'groups'     => array('groups', 'http://schemas.microsoft.com/ws/2008/06/identity/claims/role', 'memberOf', 'Role'),
    ),

    'security' => array(
        'signatureAlgorithm' => 'http://www.w3.org/2001/04/xmldsig-more#rsa-sha256',
        'digestAlgorithm' => 'http://www.w3.org/2001/04/xmlenc#sha256',
        'wantAssertionsSigned' => true,
        'wantMessagesSigned' => false,
        'lowercaseUrlencoding' => false,
        'rejectUnsolicitedResponsesWithInResponseTo' => false,
    ),

);

$config['saml']['idp']['keycloak'] = array(
    'entityId' => 'https://__KEYCLOAK_HOST__/realms/__REALM__',
    'singleSignOnService' => array(
        'url' => 'https://__KEYCLOAK_HOST__/realms/__REALM__/protocol/saml',
        'binding' => 'urn:oasis:names:tc:SAML:2.0:bindings:HTTP-Redirect',
    ),
    'singleLogoutService' => array(
        'url' => 'https://__KEYCLOAK_HOST__/realms/__REALM__/protocol/saml',
        'binding' => 'urn:oasis:names:tc:SAML:2.0:bindings:HTTP-Redirect',
    ),
    'x509cert' => '__KEYCLOAK_CERT__',
);

$config['saml']['idp']['azure'] = array(
    'entityId' => 'https://login.microsoftonline.com/__TENANT_ID__/federationmetadata/2007-06/federationmetadata.xml?appid=__APP_ID__',
    'singleSignOnService' => array(
        'url' => 'https://login.microsoftonline.com/__TENANT_ID__/saml2',
        'binding' => 'urn:oasis:names:tc:SAML:2.0:bindings:HTTP-Redirect',
    ),
    'singleLogoutService' => array(
        'url' => 'https://login.microsoftonline.com/__TENANT_ID__/saml2',
        'binding' => 'urn:oasis:names:tc:SAML:2.0:bindings:HTTP-Redirect',
    ),
    'x509cert' => '__AZURE_CERT__',
);
```

### Getting the certificate

There are two ways:

**Option A — Export from Keycloak metadata:**

1. In Keycloak, go to **Clients** → `ci3-saml-sp` → **Action** (top-right) → **Download adapter config**
2. Choose **SAML Metadata** format
3. Open the downloaded XML and extract `<ds:X509Certificate>` (between `-----BEGIN CERTIFICATE-----` and `-----END CERTIFICATE-----` markers)

**Option B — Download from Keycloak realm keys:**

```sh
curl -s 'https://keycloak.your-domain.com/realms/your-realm/protocol/saml/descriptor' \
  | sed -n '/<ds:X509Certificate>/,/<\\/ds:X509Certificate>/p' \
  | sed 's/.*<ds:X509Certificate>//;s/<\\/ds:X509Certificate>.*//' \
  | tr -d '\n'
echo
```

Or manually:

1. Go to **Realm settings** → **Keys** tab
2. Find the active `RS256`/`RSA_SHA256` public key
3. Click the **Public key** button and copy the PEM content
4. Remove the `-----BEGIN PUBLIC KEY-----` / `-----END PUBLIC KEY-----` lines and newlines

> The certificate value in `saml.php` must be a single continuous string with no whitespace (the example in the file shows the format).

---

## 6. Verify the SP metadata URL

Before testing, verify that the app's SP metadata is accessible:

```sh
curl http://localhost:8081/auth/metadata
```

You should see an XML document with:
- `entityID="ci3-saml-sp"`
- An `AssertionConsumerService` URL pointing to `http://localhost:8081/auth/acs`
- A `SingleLogoutService` URL pointing to `http://localhost:8081/auth/sls`

Keycloak can optionally import this metadata URL. Go to **Clients** → `ci3-saml-sp` → **Action** → **Import from URL** and enter `http://localhost:8081/auth/metadata`. This will auto-fill ACS and SLS URLs if your Keycloak version supports it.

---

## 7. Test the flow

1. Visit `http://localhost:8081/dashboard` — you should be redirected to the Keycloak login page
2. Log in with the test user credentials
3. After successful authentication, you should be redirected back to the dashboard
4. The dashboard should display the user's name and email (from SAML attributes)

### Troubleshooting

| Symptom | Likely cause |
|---|---|
| `Invalid query string` or `SAML Response` errors | The ACS URL in Keycloak doesn't match `saml.php` |
| `Signature validation failed` | The `x509cert` in `saml.php` doesn't match Keycloak's key |
| Redirected back to login without error | `wantAssertionsSigned` is `true` but assertions aren't signed in Keycloak |
| Blank page after login | Check the PHP error logs: `docker compose exec app tail -f /var/log/php7/error.log` |
| RelayState contains wrong IP | `base_url` is empty in `config.php` and CI auto-detects it from the container IP. See `KEYCLOAK.md` or the `Saml_auth::login()` method for the fix. |

### Checking logs

```sh
# App error log
docker compose exec app tail -f /var/log/php7/error.log

# Nginx access log
docker compose exec app tail -f /var/log/nginx/access.log

# Keycloak logs (if you have access)
docker compose logs keycloak
```

---

## 8. Optional: Enable AuthnRequest signing

If you want the app to sign its SAML requests:

1. Generate a keypair:
   ```sh
   openssl req -x509 -nodes -days 3650 -newkey rsa:2048 \
     -keyout app/sp.key -out app/sp.crt
   ```
2. Set `sp.x509cert` and `sp.privateKey` in `saml.php` (remove newlines, single continuous string)
3. Set `security.authnRequestsSigned` to `true`
4. In Keycloak client settings, under **SAML Keys**, upload the certificate or import from SP metadata

---

## Reference: Configuration values

| Config path | `saml.php` value | Keycloak setting |
|---|---|---|
| `sp.entityId` | `ci3-saml-sp` | Client ID |
| `sp.assertionConsumerService.url` | `http://localhost:8081/auth/acs` | Valid Redirect URIs / Master SAML Processing URL |
| `sp.singleLogoutService.url` | `http://localhost:8081/auth/sls` | Included in SP metadata |
| `sp.NameIDFormat` | `urn:oasis:names:tc:SAML:1.1:nameid-format:emailAddress` | Name ID Format = `email` |
| `security.signatureAlgorithm` | `http://www.w3.org/2001/04/xmldsig-more#rsa-sha256` | Signature Algorithm = `RSA_SHA256` |
| `security.wantAssertionsSigned` | `true` | Sign Assertions = `On` |
