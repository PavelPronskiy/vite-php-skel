# vite-php-skel

Русская версия / English version

---

# Русская версия

## О проекте

**vite-php-skel** — шаблон для интеграции [Vite](https://vitejs.dev/) во frontend PHP-проекта.

Данный подход особенно подходит для проектов, которые разрабатываются **не локально, а на удалённом сервере**, где приложение работает через **Nginx + PHP**.

Класс `Vite` автоматически определяет, доступен ли Vite Dev Server:

* если Vite Dev Server запущен и доступен — в HTML подключаются ресурсы Vite в режиме разработки с поддержкой HMR;
* если Vite Dev Server недоступен — используются готовые JS и CSS-файлы из production-сборки через `manifest.json`.

Таким образом, PHP-проекту не требуется вручную переключаться между development и production-режимами.

## Структура проекта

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

## Установка

Скопируйте содержимое репозитория в директорию PHP-проекта:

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

Установите зависимости:

```bash
cd vite-php-skel
npm install
composer require vlucas/phpdotenv
```

## Настройка `.env`

Отредактируйте файл `.env`.

### Vite Dev Server

```env
# Настройки HMR-сервера Vite
VITE_DEV_SERVER_HOST=127.0.0.1
VITE_DEV_SERVER_PORT=5184
```

`VITE_DEV_SERVER_HOST` и `VITE_DEV_SERVER_PORT` определяют адрес и порт, на котором работает Vite Dev Server.

### Production manifest

```env
# Файл production-сборки
VITE_MANIFEST=vite-php-skel/dist/.vite/manifest.json
```

`manifest.json` используется PHP-классом `Vite`, когда Dev Server недоступен.

Из manifest определяются собранные JS и CSS-файлы, которые затем подключаются в HTML.

### CORS

```env
# Домен сайта
VITE_ALLOW_ORIGIN=https://project.site.tld
```

Данный параметр используется для настройки разрешённого origin.

### Домен Vite в HTML

```env
# Домен Vite-сервера, используемый в HTML-инклюдах
VITE_DOMAIN_SITE=https://vite-project.site.tld
```

Этот домен используется для подключения ресурсов Vite Dev Server из HTML.

Например, если Vite работает на:

```text
http://127.0.0.1:5184
```

а наружу он проксируется через:

```text
https://vite-project.site.tld
```

то именно `VITE_DOMAIN_SITE` должен содержать внешний адрес.

### Разрешённые hosts Vite

```env
VITE_ALLOWED_HOSTS=["vite-projects.site.tld"]
```

Список доменов, через которые разрешено обращаться к Vite Dev Server.

## Nginx

Поскольку Vite Dev Server работает только локально на сервере, для доступа к нему из браузера используется reverse proxy Nginx.

Пример конфигурации:

```nginx
server {
    listen 80;
    server_name vite-projects.site.tld;

    access_log /var/log/nginx/vite-projects.site.tld.access.log main;
    error_log /var/log/nginx/vite-projects.site.tld.error.log debug;

    location / {
        # Vite Dev Server host и port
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

После изменения конфигурации Nginx:

```bash
nginx -t
systemctl reload nginx
```

## Интеграция в PHP

Подключите класс `Vite.php` во время инициализации PHP-приложения:

```php
require __DIR__ . '/vite-php-skel/Vite.php';

$vite = new Vite(
    __DIR__ . '/vite-php-skel/dist/', // абсолютный путь к dist
    '/vite-php-skel/dist/'             // URL-путь к собранным ресурсам
);
```

Первый параметр — **абсолютный путь** к директории `dist`.

Он необходим классу для поиска и чтения `manifest.json`.

Второй параметр — **относительный URL-путь**, который используется при подключении JS и CSS-файлов из production `manifest.json`.

## Подключение в шаблоне

В нужном месте HTML-шаблона добавьте:

```php
<?php echo $vite->tags(); ?>
```

Класс самостоятельно определит, какой вариант подключения использовать.

### Development

Если Vite Dev Server доступен, будут подключены ресурсы dev-режима:

```text
Vite Dev Server
       │
       ▼
    Nginx
       │
       ▼
   Browser
```

Это позволяет использовать HMR и сразу видеть изменения frontend-кода в браузере.

### Production

Если Vite Dev Server недоступен, класс использует:

```text
dist/.vite/manifest.json
          │
          ▼
     JS / CSS
          │
          ▼
       Browser
```

Таким образом, после production-сборки PHP-приложение может работать без запущенного Vite Dev Server.

## Запуск Vite

Для разработки:

```bash
npm run dev
```

После запуска Vite Dev Server класс `Vite` обнаружит его автоматически.

Для production-сборки:

```bash
npm run build
```

После этого собранные файлы и `manifest.json` будут находиться в `dist/`.

## Как это работает

Логика интеграции выглядит следующим образом:

```text
                    PHP application
                           │
                           ▼
                      Vite::tags()
                           │
                  ┌────────┴────────┐
                  │                 │
           Vite доступен?      Vite недоступен
                  │                 │
                 Да                 Нет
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

Главная особенность подхода заключается в том, что **PHP-приложение не требует отдельного переключения режима**. Наличие доступного Vite Dev Server автоматически определяет, использовать development или production-ресурсы.

