# Система продажу товарів у супермаркеті — Лабораторна робота №6

[![PHP CI Application](https://github.com/ViktorBobak/ci-cd-lab/actions/workflows/php-ci.yml/badge.svg?branch=main)](https://github.com/ViktorBobak/ci-cd-lab/actions/workflows/php-ci.yml)

Навчальний вебзастосунок предметної галузі **«Система продажу товарів у супермаркеті»**
(варіант 3), побудований на **Laravel 12.77.0** (PHP 8.2+). Лабораторна робота №6
присвячена роботі з базою даних: міграціям, Eloquent-моделям, зв'язкам
`hasOne` / `hasMany` / `belongsTo` / `belongsToMany`, фабрикам, сідерам і
рефакторингу контролерів на Eloquent.

## Мета роботи

Навчитися керувати структурою бази даних за допомогою міграцій Laravel, будувати
Eloquent-моделі зі зв'язками між сутностями предметної галузі, наповнювати базу
тестовими даними через фабрики й сідери та використовувати Eloquent у
контролерах замість статичних масивів.

## Схема бази даних

Реалізовано всі 10 сутностей діаграми класів ЛР №2 та додано сутність `Supplier`
із проміжною таблицею `product_supplier` для обов'язкового зв'язку M:M.

| Сутність | Таблиця | Міграція | Модель | Ключові зв'язки |
|---|---|---|---|---|
| Користувач | `users` | `0001_01_01_000000_create_users_table`, `2026_12_21_100004_add_profile_fields_to_users_table` | `User` | `hasOne(Employee)` |
| Працівник | `employees` | `2026_12_21_100005_create_employees_table` | `Employee` | `belongsTo(User)`, `hasMany(Sale)` |
| Клієнт | `customers` | `2026_12_21_100006_create_customers_table` | `Customer` | `hasOne(LoyaltyCard)`, `hasMany(Sale)` |
| Картка лояльності | `loyalty_cards` | `2026_12_21_100007_create_loyalty_cards_table` | `LoyaltyCard` | `belongsTo(Customer)` |
| Категорія | `categories` | `2026_12_21_100001_create_categories_table` | `Category` | `belongsTo(Category)` (parent), `hasMany(Category)` (children), `hasMany(Product)` |
| Товар | `products` | `2026_12_21_100003_create_products_table` | `Product` | `belongsTo(Category)`, `hasMany(SaleItem)`, `belongsToMany(Supplier)` |
| Постачальник | `suppliers` | `2026_12_21_100002_create_suppliers_table` | `Supplier` | `belongsToMany(Product)` |
| Продаж | `sales` | `2026_12_21_100008_create_sales_table` | `Sale` | `belongsTo(Employee)`, `belongsTo(Customer)`, `hasMany(SaleItem)`, `hasMany(Payment)`, `hasOne(Receipt)` |
| Позиція продажу | `sale_items` | `2026_12_21_100009_create_sale_items_table` | `SaleItem` | `belongsTo(Sale)`, `belongsTo(Product)` |
| Оплата | `payments` | `2026_12_21_100010_create_payments_table` | `Payment` | `belongsTo(Sale)` |
| Чек | `receipts` | `2026_12_21_100011_create_receipts_table` | `Receipt` | `belongsTo(Sale)` |
| Проміжна таблиця M:M | `product_supplier` | `2026_12_21_100012_create_product_supplier_table` | — | `product_id`, `supplier_id`, `supply_price`, `lead_time_days`, `is_primary` |

Усі зовнішні ключі (12 зв'язків) мають каскадні правила: `cascadeOnDelete()` для
залежних записів продажу/чеку/позицій/оплати та `nullOnDelete()` для
необов'язкових посилань (`categories.parent_id`, `sales.customer_id`).

## Eloquent-моделі

Моделі розташовані в `app/Models`: `Category`, `Supplier`, `Product`, `User`,
`Employee`, `Customer`, `LoyaltyCard`, `Sale`, `SaleItem`, `Payment`, `Receipt`.
Кожна модель містить `$fillable`, `$casts`, методи зв'язків і предметні
scopes/методи (наприклад, `Product::scopeActive()`, `Product::isAvailable()`,
`Sale::scopeCompleted()`, `LoyaltyCard::scopeActive()`).

Попередні не-Eloquent класи ЛР №1–4 збережено в `app/Models/Legacy/Product.php`
та `app/Models/Legacy/User.php`, тому 38 модульних тестів ЛР №1–4 залишилися
зеленими.

## Фабрики, сідери та наповнення БД

Фабрики `database/factories/*Factory.php` створені для всіх 11 моделей.
`DatabaseSeeder` у транзакції наповнює базу даних:

- 5 категорій, 8 постачальників, 24 товари (кожен із 1–2 постачальниками через M:M);
- 4 користувачі/працівники (менеджер і 3 касири), 8 клієнтів із картками лояльності;
- 12 продажів із 2–3 позиціями, оплатою та чеком (разом 34 позиції `sale_items`, 12 оплат, 12 чеків).

## Контролери та маршрути

| Метод | URI | Назва | Обробник | Middleware |
|---|---|---|---|---|
| GET | `/` | `home` | Blade `welcome` | `web` |
| GET | `/health` | `health` | `SystemController@health` | `web` |
| GET | `/system-info` | `system-info` | `SystemController@info` | `web` |
| GET | `/products` | `products.index` | `ProductController@index` (`with(['category','suppliers'])`, пагінація) | `web` |
| POST | `/products` | `products.store` | `ProductController@store` (валідація `category_id`, `suppliers.*`, `sync()`) | `web`, `product.access` |
| GET | `/products/{id}` | `products.show` | `ProductController@show` | `web`, `whereNumber('id')` |
| PUT/PATCH | `/products/{id}` | `products.update` | `ProductController@update` | `web`, `product.access`, `whereNumber('id')` |
| DELETE | `/products/{id}` | `products.destroy` | `ProductController@destroy` | `web`, `product.access`, `whereNumber('id')` |
| GET | `/categories` | `categories.index` | `CategoryController@index` | `web` |
| POST | `/categories` | `categories.store` | `CategoryController@store` | `web`, `product.access` |
| GET | `/categories/{id}` | `categories.show` | `CategoryController@show` | `web`, `whereNumber('id')` |
| GET | `/suppliers` | `suppliers.index` | `SupplierController@index` | `web` |
| POST | `/suppliers` | `suppliers.store` | `SupplierController@store` | `web`, `product.access` |
| GET | `/suppliers/{id}` | `suppliers.show` | `SupplierController@show` | `web`, `whereNumber('id')` |
| GET | `/customers` | `customers.index` | `CustomerController@index` | `web` |
| POST | `/customers` | `customers.store` | `CustomerController@store` | `web`, `product.access` |
| GET | `/customers/{id}` | `customers.show` | `CustomerController@show` | `web`, `whereNumber('id')` |
| GET | `/sales` | `sales.index` | `SaleController@index` | `web` |
| POST | `/sales` | `sales.store` | `SaleController@store` (транзакція: продаж, позиції, оплата, чек) | `web`, `product.access` |
| GET | `/sales/{id}` | `sales.show` | `SaleController@show` | `web`, `whereNumber('id')` |
| GET | `/employees` | `employees.index` | `EmployeeController@index` | `web` |
| GET | `/employees/{id}` | `employees.show` | `EmployeeController@show` | `web`, `whereNumber('id')` |
| GET | `/loyalty-cards` | `loyalty-cards.index` | `LoyaltyCardController@index` | `web` |
| GET | `/loyalty-cards/{id}` | `loyalty-cards.show` | `LoyaltyCardController@show` | `web`, `whereNumber('id')` |
| GET | `/payments` | `payments.index` | `PaymentController@index` | `web` |
| GET | `/payments/{id}` | `payments.show` | `PaymentController@show` | `web`, `whereNumber('id')` |
| GET | `/receipts` | `receipts.index` | `ReceiptController@index` | `web` |
| GET | `/receipts/{id}` | `receipts.show` | `ReceiptController@show` | `web`, `whereNumber('id')` |

Middleware `product.access` (`EnsureManagerAccess`) захищає всі операції запису
заголовком `X-Manager-Token` (значення з `PRODUCT_MANAGER_TOKEN`). CSRF-винятки
для JSON-маршрутів налаштовані в `bootstrap/app.php`.

## Тестування та CI

- `tests/Feature/ProductDatabaseTest.php` — 5 тестів: читання зі зв'язками,
  створення товару з категорією й постачальниками, відсутність N+1 запитів
  (eager loading), каскадне видалення, валідація зовнішніх ключів.
- `tests/Feature/DatabaseRelationsTest.php` — 8 тестів усіх типів зв'язків,
  `attach`/`sync`/`detach`, `new` + `save()`, транзакційний продаж через API.
- `ProductControllerTest`, `ProductAccessTest` адаптовані до БД (`RefreshDatabase`).
- Разом: **68 тестів, 305 перевірок**.

`.github/workflows/php-ci.yml` створює `database/database.sqlite`, виконує
`php artisan migrate --force`, перевіряє стиль Pint і запускає всі тести.

## Локальний запуск

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File database\database.sqlite -Force
php artisan migrate:fresh --seed
php artisan serve
```

Маршрути: `php artisan route:list`; перевірка стилю й тестів:

```powershell
.\vendor\bin\pint --test
php artisan test
```

## Приклади HTTP-запитів

```bash
# Каталог товарів із категорією та постачальниками (eager loading)
curl -i http://127.0.0.1:8000/products

# Створення товару з категорією й постачальниками (M:M)
curl -i -X POST http://127.0.0.1:8000/products \
  -H "Content-Type: application/json" \
  -H "X-Manager-Token: supermarket-manager-2026" \
  -d '{"category_id":1,"sku":"LAB6-001","barcode":"4820006000017","name":"Кефір 2.5% 500 г","price":39.90,"stock_quantity":12,"suppliers":[1,2]}'

# Оновлення товару з пересинхронізацією постачальників
curl -i -X PUT http://127.0.0.1:8000/products/25 \
  -H "Content-Type: application/json" \
  -H "X-Manager-Token: supermarket-manager-2026" \
  -d '{"price":42.50,"suppliers":[2]}'

# Продаж із позиціями, оплатою та чеком
curl -i -X POST http://127.0.0.1:8000/sales \
  -H "Content-Type: application/json" \
  -H "X-Manager-Token: supermarket-manager-2026" \
  -d '{"employee_id":2,"customer_id":1,"items":[{"product_id":1,"quantity":2}],"payment_method":"cash","tendered":500}'
```
