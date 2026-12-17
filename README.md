# PHP CI/CD Lab

[![PHP CI Application](https://github.com/YOUR_GITHUB_USERNAME/ci-cd-lab/actions/workflows/php-ci.yml/badge.svg?branch=main)](https://github.com/YOUR_GITHUB_USERNAME/ci-cd-lab/actions/workflows/php-ci.yml)

Навчальний PHP-проєкт для лабораторної роботи №1 з дисципліни
«Веб-програмування». Демонструє використання Git, GitHub Actions,
PHPUnit та Laravel Pint.

## Функціонал

- клас `App\Services\Calculator` з методами `add($x, $y)`, `subtract($x, $y)` і `multiply($x, $y)`;
- модульні тести PHPUnit у директорії `tests/Unit`;
- перевірка стилю коду лінтером Laravel Pint (стандарт Laravel);
- CI-пайплайн `.github/workflows/php-ci.yml`, який запускається для `push` і `pull_request` у гілку `main`;
- демонстраційний крок використання GitHub Secrets з маскуванням значень у логах.

## Запуск тестів

```bash
composer install
./vendor/bin/pint --test
./vendor/bin/phpunit tests/Unit
```

## Структура проєкту

- `.github/workflows/php-ci.yml` — конфігурація CI-пайплайну;
- `.github/PULL_REQUEST_TEMPLATE.md` — шаблон Pull Request;
- `app/Services/Calculator.php` — клас калькулятора;
- `tests/Unit/CalculatorTest.php` — модульні тести;
- `composer.json` — залежності та PSR-4 автозавантаження.
