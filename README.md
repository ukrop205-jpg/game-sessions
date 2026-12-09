# Ігрові сесії

Каталог ігрових зустрічей на Laravel 13, Blade, Tailwind CSS та JavaScript. Застосунок використовує MariaDB або MySQL.

## Запуск на цьому ноутбуці

Проєкт уже має локальну базу MariaDB із демонстраційними даними та зібрані стилі. Відкрийте PowerShell у цій папці й виконайте:

```powershell
powershell -NoProfile -ExecutionPolicy RemoteSigned -File .\Start-Local.ps1
```

Відкрийте [http://127.0.0.1:8001](http://127.0.0.1:8001). Порт портативної MariaDB — 33077. Запуск зупиняється клавішами Ctrl+C у терміналі сайту.

## Запуск зі свіжого Git-репозиторію

Потрібні PHP 8.5 із PDO MySQL, Composer, Node.js 22.12+ з npm та MySQL або MariaDB. Створіть порожню базу `game_sessions`.

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
npm ci
npm run build
```

Укажіть дані підключення до бази в `.env`, потім запустіть міграції й сервер:

```powershell
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8001
```

## Демонстрація

Усі три демонстраційні акаунти мають пароль `DemoSessions2026!`. Сідер доступний у середовищах `local` і `testing`.

| Роль | Електронна пошта |
| --- | --- |
| Адміністратор | `admin@example.test` |
| Гравець | `olena@example.test` |
| Гравець | `maksym@example.test` |

У базі 3 категорії, 15 сесій, з них 12 опублікованих, 10 активних і 2 скасовані заявки. У сесії «Вечір для новачків» зайнято обидва місця. Панель адміністратора відкривається через меню після входу. Створена сесія публікується окремою дією.

## Структура і перевірки

- `routes/web.php`, `app/Http/Controllers/` і `resources/views/` містять маршрути, контролери і шаблони.
- `database/migrations/` і `database/seeders/` містять схему та демодані.
- Запис і скасування блокують рядок сесії в транзакції. Одна пара користувач–сесія має один рядок заявки. Сесію з історією заявок можна архівувати.
- `php vendor/bin/phpunit` запускає Feature-тести зі стандартною конфігурацією SQLite у пам’яті. Для MariaDB задайте перед запуском `DB_CONNECTION=mysql` і `DB_DATABASE` із назвою окремої порожньої тестової бази. Тести виконують міграції зі скиданням таблиць, тому робочу базу для них використовувати не можна.

[ER-діаграма](docs/er-diagram.md) · [План матеріалів до здачі](docs/submission.md) · [Фактичні результати перевірок](docs/checks.md)
