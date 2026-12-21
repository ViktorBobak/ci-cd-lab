# Система продажу товарів у супермаркеті — Лабораторна робота №5

[![PHP CI Application](https://github.com/ViktorBobak/ci-cd-lab/actions/workflows/php-ci.yml/badge.svg?branch=main)](https://github.com/ViktorBobak/ci-cd-lab/actions/workflows/php-ci.yml)

Навчальний вебзастосунок предметної галузі **«Система продажу товарів у супермаркеті»**,
побудований на **Laravel 12.77.0** (PHP 8.2+). Лабораторна робота №5 присвячена
інфраструктурі Laravel, декларативному маршрутизатору, сервісним контролерам
та конвеєру Middleware.

## Мета роботи

Ознайомитися з процесом ініціалізації та структурою проєкту Laravel, навчитися
використовувати CLI `artisan` для генерації компонентів, розробити декларативну
маршрутизацію з параметрами й іменуванням, реалізувати контролери для обробки
HTTP-запитів та створити middleware для фільтрації й валідації вхідного трафіку
відповідно до бізнес-правил супермаркету.

## Реалізовані компоненти

| Компонент | Файл | Призначення |
|---|---|---|
| Головний ресурсний контролер | `app/Http/Controllers/ProductController.php` | `index()` — каталог товарів (200), `show()` — товар за ID (200/404), `store()` — створення товару з валідацією (201) |
| Допоміжний сервісний контролер | `app/Http/Controllers/SystemController.php` | `health()` — `/health` (200, статус `OK`), `info()` — `/system-info` (дані середовища) |
| Middleware бізнес-правила | `app/Http/Middleware/EnsureManagerAccess.php` | Захист `POST /products` заголовком `X-Manager-Token` (аліас `product.access`); на зворотному шляху додає `X-Security-Policy: Enforced` |
| Декларативні маршрути | `routes/web.php` | `/`, `/health`, `/system-info`, група `products` з `whereNumber('id')` та іменованими маршрутами |
| Реєстрація middleware і CSRF | `bootstrap/app.php` | Аліас `product.access`, тимчасові CSRF-винятки для `products`, `products/*` |
| Конфігурація токена | `config/products.php`, `.env.example` | `PRODUCT_MANAGER_TOKEN` (демонстраційне значення `supermarket-manager-2026`) |
| Функціональні тести | `tests/Feature/ProductAccessTest.php`, `tests/Feature/ProductControllerTest.php` | 403/201, заголовок пост-обробки, 200/404, 422, маршрути Health/System Info |
| CI/CD | `.github/workflows/php-ci.yml` | `.env`, `composer install`, `key:generate`, Pint, `php artisan test`, демонстрація Secrets |
| Попередні лабораторні | `app/Models`, `app/Services`, `app/Tasks`, `app/Core`, `index.php`, `tests/Unit` | Збережені класи та 38 модульних тестів ЛР №1–4 |

## Маршрути

| Метод | URI | Назва | Обробник | Middleware | Успішна відповідь |
|---|---|---|---|---|---|
| GET | `/` | `home` | Blade `welcome` | `web` | 200 HTML (стартова сторінка Laravel) |
| GET | `/health` | `health` | `SystemController@health` | `web` | 200 JSON `{"status":"OK", ...}` |
| GET | `/system-info` | `system-info` | `SystemController@info` | `web` | 200 JSON з версіями Laravel/PHP |
| GET | `/products` | `products.index` | `ProductController@index` | `web` | 200 JSON, 4 товари |
| POST | `/products` | `products.store` | `ProductController@store` | `web`, `product.access` | 201 JSON, заголовок `X-Security-Policy: Enforced` |
| GET | `/products/{id}` | `products.show` | `ProductController@show` | `web`, `whereNumber('id')` | 200 JSON або 404 JSON |

Вбудований маршрут Laravel `GET /up` також залишено для перевірки стану застосунку.

## Валідація товару в `store()`

Обов'язкові поля (5 предметних атрибутів `Product` із ЛР №2):

| Поле | Правила | Приклад |
|---|---|---|
| `sku` | `required`, `string`, `max:32`, унікальність у довіднику | `SKU-TEST-001` |
| `barcode` | `required`, `string`, `regex:/^\d{8,14}$/`, унікальність | `4820009990012` |
| `name` | `required`, `string`, `min:2`, `max:255` | `Чай чорний «Цейлон» 100 г` |
| `price` | `required`, `numeric`, `min:0.01` | `54.90` |
| `stock_quantity` | `required`, `integer`, `min:0`, `max` із `config/products.php` | `24` |

Необов'язкові поля: `cost_price` (numeric, ≥0; типово 80% ціни), `vat_rate`
(numeric, 0–100; типово 20), `min_stock` (integer, ≥0; типово 5), `is_active`
(boolean; типово `true`). Некоректні дані повертають `422 Unprocessable Entity`
з JSON-помилками валідації Laravel.

## Middleware `EnsureManagerAccess` (`product.access`)

Бізнес-правило: **UC-30 «Керувати асортиментом і цінами»** доступний лише
менеджеру (або уповноваженому терміналу менеджера). Для `POST /products`:

1. Без заголовка `X-Manager-Token` або з хибним токеном middleware повертає
   `403 Forbidden`:
   ```json
   {"status":"access_denied","message":"Відхилено: операція створення товару потребує чинного заголовка X-Manager-Token."}
   ```
2. Із чинним токеном запит проходить до `ProductController@store`; після
   формування відповіді middleware додає заголовок `X-Security-Policy: Enforced`.

Порівняння токена виконується функцією `hash_equals()`; очікуване значення
береться з `config('products.manager_token')` (змінна `PRODUCT_MANAGER_TOKEN`).
CSRF-перевірку для `products` і `products/*` тимчасово вимкнено в
`bootstrap/app.php` виключно для зручності тестування POST-запитів через
curl/Postman; у HTML-формах наступних робіт використовується `@csrf`.

## Локальний запуск

Потрібні PHP 8.2+ з розширеннями `fileinfo`, `mbstring`, `openssl`, `curl`,
`zip`, `pdo_sqlite`, `sqlite3`, а також Composer. На цьому етапі база даних ще
не використовується: у `.env.example` тимчасово встановлено файлові драйвери
сесій і кешу (`SESSION_DRIVER=file`, `CACHE_STORE=file`), тому міграції не
потрібні.

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan serve
```

Стартова сторінка: <http://127.0.0.1:8000>. Маршрути: `php artisan route:list`.
Тести й стиль коду:

```powershell
./vendor/bin/pint --test
php artisan test
```

## Приклади HTTP-запитів (curl)

```bash
# 200 OK — каталог товарів
curl -i http://127.0.0.1:8000/products

# 200 OK — товар за ID
curl -i http://127.0.0.1:8000/products/1

# 404 Not Found — неіснуючий товар
curl -i http://127.0.0.1:8000/products/999

# 403 Forbidden — POST без заголовка X-Manager-Token
curl -i -X POST http://127.0.0.1:8000/products \
  -H "Content-Type: application/json" \
  -d '{"sku":"SKU-2001","barcode":"4820007770015","name":"Мед натуральний 500 г","price":185.50,"stock_quantity":18}'

# 201 Created — POST із чинним токеном менеджера
curl -i -X POST http://127.0.0.1:8000/products \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "X-Manager-Token: supermarket-manager-2026" \
  -d '{"sku":"SKU-2001","barcode":"4820007770015","name":"Мед натуральний 500 г","price":185.50,"stock_quantity":18}'
```

У PowerShell для перевірки заголовків відповіді зручно використовувати
`curl.exe -i ...` або `Invoke-WebRequest`.

## Тестування

- `tests/Feature/ProductAccessTest.php` — 3 тести: блокування без заголовка,
  блокування з хибним токеном, успішне створення з `X-Security-Policy`.
- `tests/Feature/ProductControllerTest.php` — 10 тестів: `index()` 200,
  `show()` 200/404, нечисловий ID, `store()` 201 з типовими значеннями,
  необов'язкові атрибути, 422 для обов'язкових полів, дублікат SKU, формат
  штрихкоду, `/health`, `/system-info`.
- `tests/Unit/*` — 38 модульних тестів попередніх лабораторних та 1 тест
  скелета Laravel.
- `tests/Feature/ExampleTest.php` — тест стартової сторінки Laravel.

## Безперервна інтеграція

Workflow `.github/workflows/php-ci.yml` («PHP CI Application») запускається на
`push` у `main` і `pull_request` у `main`: PHP 8.2, копіювання `.env`,
`composer install`, `php artisan key:generate`, `./vendor/bin/pint --test`,
`php artisan test` та демонстраційний крок із `secrets.MY_SUPER_SECRET_KEY`.
