
# English version

## About

**vite-php-skel** is a template for integrating [Vite](https://vitejs.dev/) into a PHP project's frontend.

This approach is especially useful for projects that are developed **on a remote server rather than locally**, where the application runs behind **Nginx + PHP**.

The `Vite` PHP class automatically detects whether the Vite Dev Server is running and accessible:

* if the Vite Dev Server is available, Vite development resources are included in the HTML with HMR support;
* if the Vite Dev Server is unavailable, the application uses the built JS and CSS files from `manifest.json`.

This means that the PHP application does not need to manually switch between development and production modes.

## Project structure

```text
vite-php-skel/
├── dist/
├── node_modules/
├── src/
├── .env
├── package.json
├── package-lock.json
├── vite.config.js
└── Vite.php
```

## Installation

Copy the repository contents into your PHP project:

```text
project/
├── ...
├── vite-php-skel/
│   ├── dist/
│   ├── src/
│   ├── .env
│   ├── package.json
│   ├── vite.config.js
│   └── Vite.php
└── ...
```

Install the dependencies:

```bash
cd vite-php-skel
npm install
composer require vlucas/phpdotenv
```

## `.env` configuration

Edit the `.env` file.

### Vite Dev Server

```env
# Vite HMR server settings
VITE_DEV_SERVER_HOST=127.0.0.1
VITE_DEV_SERVER_PORT=5184
```

`VITE_DEV_SERVER_HOST` and `VITE_DEV_SERVER_PORT` define the address and port used by the Vite Dev Server.

### Production manifest

```env
# Production build manifest
VITE_MANIFEST=vite-php-skel/dist/.vite/manifest.json
```

`manifest.json` is used by the `Vite` PHP class when the Dev Server is unavailable.

It contains information about the generated JS and CSS files that should be included in the HTML.

### CORS

```env
# Site origin
VITE_ALLOW_ORIGIN=https://project.site.tld
```

This value is used as the allowed origin for CORS.

### Vite domain in HTML

```env
# Vite server domain used in HTML includes
VITE_DOMAIN_SITE=https://vite-project.site.tld
```

This is the public domain used to access the Vite Dev Server from the browser.

For example, if Vite is running locally on:

```text
http://127.0.0.1:5184
```

and is exposed through Nginx at:

```text
https://vite-project.site.tld
```

then `VITE_DOMAIN_SITE` should contain the public Vite server URL.

### Allowed Vite hosts

```env
VITE_ALLOWED_HOSTS=["vite-projects.site.tld"]
```

This defines the hosts that are allowed to access the Vite Dev Server.

## Nginx

Since the Vite Dev Server runs locally on the remote server, Nginx is used as a reverse proxy to make it accessible from the browser.

Example configuration:

```nginx
server {
    listen 80;
    server_name vite-projects.site.tld;

    access_log /var/log/nginx/vite-projects.site.tld.access.log main;
    error_log /var/log/nginx/vite-projects.site.tld.error.log debug;

    location / {
        # Vite Dev Server host and port
        proxy_pass http://127.0.0.1:5184;
        proxy_http_version 1.1;

        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;

        # WebSocket / HMR
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection "upgrade";
    }
}
```

After changing the Nginx configuration:

```bash
nginx -t
systemctl reload nginx
```

## PHP integration

Include `Vite.php` during your PHP application's initialization:

```php
require __DIR__ . '/vite-php-skel/Vite.php';

$vite = new Vite(
    __DIR__ . '/vite-php-skel/dist/', // absolute path to dist
    '/vite-php-skel/dist/'             // URL path to built assets
);
```

The first argument must be an **absolute filesystem path** to the `dist` directory.

It is required by the class to locate and read `manifest.json`.

The second argument is a **relative URL path** used when including JS and CSS files from the production `manifest.json`.

## Including assets in the template

Add the following to your HTML/PHP template:

```php
<?php echo $vite->tags(); ?>
```

The class will automatically determine which assets should be included.

### Development

If the Vite Dev Server is available, development resources will be included:

```text
Vite Dev Server
       │
       ▼
    Nginx
       │
       ▼
   Browser
```

This enables HMR and allows frontend changes to appear immediately in the browser.

### Production

If the Vite Dev Server is unavailable, the class uses:

```text
dist/.vite/manifest.json
          │
          ▼
     JS / CSS
          │
          ▼
       Browser
```

This allows the PHP application to work without a running Vite Dev Server after a production build.

## Running Vite

For development:

```bash
npm run dev
```

Once the Vite Dev Server is running, the `Vite` PHP class will detect it automatically.

For a production build:

```bash
npm run build
```

The generated assets and `manifest.json` will be placed in `dist/`.

## How it works

The integration flow looks like this:

```text
                    PHP application
                           │
                           ▼
                      Vite::tags()
                           │
                  ┌────────┴────────┐
                  │                 │
          Vite available?     Vite unavailable
                  │                 │
                 Yes                No
                  │                 │
                  ▼                 ▼
          Vite Dev Server       manifest.json
                  │                 │
                  ▼                 ▼
                HMR            dist/*.js
                               dist/*.css
                  │                 │
                  └────────┬────────┘
                           ▼
                        Browser
```

The key feature of this approach is that the **PHP application does not need to explicitly switch between development and production modes**. The availability of the Vite Dev Server automatically determines whether development or production assets are used.

---

## License

Add the project license here.
