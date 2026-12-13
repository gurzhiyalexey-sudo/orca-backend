# ORCA Backend (Laravel 12 API)

REST API для «Готовим с ORCA»: публичный каталог рецептов и защищённая админка (Laravel Sanctum).

Требования: PHP 8.2+ с расширениями `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `zip`, `bcmath`, `openssl`, `tokenizer`, `xml`, `ctype`, `curl`; MySQL 8 / MariaDB 10.6+; Composer 2.

## Локально через Docker

Из корня репозитория (`orca/`):

```bash
docker compose up -d --build
docker compose exec backend php artisan migrate --force --seed
docker compose exec backend php artisan make:admin
```

Тесты (in-memory SQLite, рабочую базу не трогают):

```bash
docker compose exec backend php artisan test
```

## Деплой на хостинг

### 1. Загрузить код

Через `git clone` по SSH или загрузкой архива. Папку `vendor/` загружать не нужно, если на хостинге есть Composer.

### 2. Установить зависимости

```bash
composer install --no-dev --optimize-autoloader
```

`composer.lock` собран под PHP 8.2, поэтому установка работает на PHP 8.2, 8.3 и 8.4. Если на хостинге несколько версий PHP, в панели выберите 8.2 или новее и для консоли тоже (часто это `php8.2 /usr/local/bin/composer install ...`).

Если Composer на хостинге нет, выполните эту команду локально и загрузите папку `vendor/` вместе с проектом.

### 3. Настроить окружение

```bash
cp .env.example .env
php artisan key:generate
```

Заполните в `.env`:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.example.ru

DB_HOST=localhost          # хост БД из панели хостинга
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...

SANCTUM_STATEFUL_DOMAINS=example.ru,admin.example.ru
```

### 4. База данных и файлы

```bash
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan make:admin
```

Если хостинг запрещает символические ссылки и `storage:link` падает, создайте ссылку `public/storage → ../storage/app/public` в файловом менеджере панели или попросите поддержку.

### 5. Права на запись

Папки `storage/` и `bootstrap/cache/` должны быть доступны веб-серверу на запись:

```bash
chmod -R 775 storage bootstrap/cache
```

### 6. Корень сайта

- **Правильно:** в панели хостинга указать корень сайта (document root) на папку `public/`.
- **Если корень сменить нельзя:** в корне проекта лежит `.htaccess`, который переадресует все запросы в `public/` (Apache). `.env`, `vendor/` и `storage/` при этом снаружи недоступны.

На nginx нужен стандартный конфиг Laravel с `root .../public;` и `try_files $uri $uri/ /index.php?$query_string;`.

### 7. Кэш для продакшена

После каждого обновления кода:

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
```

Если правили `.env`, выполните `php artisan optimize:clear`, затем `php artisan optimize`.

### Проверка

- `https://api.example.ru/up` → 200
- `https://api.example.ru/api/recipes` → JSON со списком рецептов
- Ошибки: `storage/logs/laravel.log`
