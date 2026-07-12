# QuickLink — сервис сокращения ссылок

Тестовое задание на позицию Middle PHP-разработчика (Laravel) в финтех-стартап
QuickPay: сервис сокращения ссылок с личным кабинетом. Реализованы регистрация и
авторизация по API, CRUD коротких ссылок с опциональным сроком жизни, публичный
редирект с учётом статистики переходов, `410 Gone` для просроченных ссылок,
эндпоинт статистики и веб-интерфейс личного кабинета.

Журнал принятых решений: [docs/DECISIONS.md](docs/DECISIONS.md).

## Стек

| Компонент | Версия | Роль |
|---|---|---|
| PHP | 8.5 (fpm-alpine) | рантайм |
| Laravel | 13.x | фреймворк |
| PostgreSQL | 18 | основная и тестовая БД |
| Redis | 8 | кеш резолва кодов + очередь статистики |
| Laravel Sanctum | 4.x | API-токены |
| Vue 3 + Vite + Tailwind CSS 4 | — | SPA личного кабинета |
| Pest | 4.x | тесты |
| Larastan (PHPStan) | level 8 | статанализ |
| Laravel Pint | — | код-стайл |
| dedoc/scramble | — | генерация OpenAPI |

## Запуск

Единственный поддерживаемый способ запуска — Docker (Compose v2). Локальные
PHP/Node/Composer не нужны.

```bash
git clone <репозиторий> quicklink && cd quicklink
cp .env.example .env
docker compose up -d
```

Первый запуск занимает несколько минут: контейнеры сами ставят
composer-зависимости, генерируют `APP_KEY`, прогоняют миграции и собирают
фронтенд (Vite). Готовность можно отслеживать через `docker compose logs -f`.

Дальше:

- Личный кабинет: **http://localhost:8110**
- Документация API (Swagger UI): **http://localhost:8110/docs/api**
- Health-check: http://localhost:8110/up

Необязательно: демо-аккаунт с примерами ссылок —

```bash
docker compose exec app php artisan db:seed --class=DemoSeeder
# логин: demo@quickpay.dev, пароль: demo-password
```

Наружу публикуется только порт `8110` (nginx); БД и Redis доступны только
внутри compose-сети.

## Тесты и качество

```bash
make test    # docker compose exec -T app php artisan test
make pint    # код-стайл (проверка)
make stan    # PHPStan / Larastan, level 8
make audit   # composer audit
```

Тесты выполняются на PostgreSQL (`quicklink_test`, создаётся автоматически) —
тем же движком, что и дев-БД. Полный список команд — в `Makefile`.

## Архитектура

Слоистый монолит: осознанный выбор для этого домена — богатых инвариантов нет,
и DDD здесь был бы оверинжинирингом.

```
Edge            контроллеры, Form Requests (валидация), API Resources, Policies
Application     сервисы: LinkService (создание/удаление), LinkResolver (кеш)
Domain          Eloquent-модели User, Link (прагматичный выбор уровня задачи)
Infrastructure  Redis (кеш, очередь), PostgreSQL, RecordLinkVisit job
```

Горячий путь редиректа:

```mermaid
sequenceDiagram
    participant B as Браузер
    participant N as nginx
    participant A as Laravel
    participant R as Redis
    participant Q as Queue worker
    participant P as PostgreSQL

    B->>N: GET /r/{code}
    N->>A: fastcgi
    A->>R: cache get shortlink:code:{code}
    alt промах
        A->>P: SELECT ... WHERE code = ?
        A->>R: cache put (TTL ограничен сроком жизни)
    end
    A->>R: dispatch RecordLinkVisit
    A-->>B: 302 Location: оригинальный URL
    Q->>P: UPDATE clicks_count + 1, last_visited_at (GREATEST)
```

### Паттерны, которые тянут реальный вес

- **Cache-aside** (`LinkResolver`): без него каждый переход — запрос в БД.
  Инвалидация при удалении ссылки; TTL ограничен остатком срока жизни; истечение
  проверяется на каждом запросе — закешированная запись не «оживит» просроченную
  ссылку.
- **Отложенная запись статистики через очередь** (`RecordLinkVisit`, Redis
  queue): редирект не пишет в БД синхронно. Один атомарный UPDATE на переход;
  `GREATEST()` сохраняет корректный `last_visited_at` при обработке вне очереди
  поступления.

## API

Базовый префикс — `/api/v1`, аутентификация — Bearer-токен Sanctum.
Единый формат ошибок: `{"message": "...", "errors": {...}}` (стандарт Laravel).

| Метод | Путь | Auth | Описание |
|---|---|---|---|
| POST | `/api/v1/auth/register` | — | регистрация → 201 + токен |
| POST | `/api/v1/auth/login` | — | вход → 200 + токен |
| POST | `/api/v1/auth/logout` | ✔ | отзыв текущего токена → 204 |
| GET | `/api/v1/me` | ✔ | текущий пользователь |
| GET | `/api/v1/links` | ✔ | свои ссылки, пагинация (`page`, `per_page` ≤ 100) |
| POST | `/api/v1/links` | ✔ | создать (`original_url`, `expires_at?`) → 201 |
| GET | `/api/v1/links/{id}` | ✔ | одна ссылка (только владелец) |
| DELETE | `/api/v1/links/{id}` | ✔ | удалить → 204 |
| GET | `/api/v1/links/{id}/stats` | ✔ | статистика переходов |
| GET | `/r/{code}` | — | 302 → оригинал; 404 неизвестный код; **410** просрочена |

Спецификация OpenAPI генерируется из кода (Scramble): интерактивная —
`/docs/api`, JSON — `/docs/api.json`, экспорт в репозитории —
[docs/openapi.json](docs/openapi.json).

Пример через curl:

```bash
TOKEN=$(curl -s -X POST http://localhost:8110/api/v1/auth/register \
  -H 'Content-Type: application/json' \
  -d '{"name":"Ann","email":"ann@example.com","password":"secret-123"}' | jq -r .token)

curl -s -X POST http://localhost:8110/api/v1/links \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"original_url":"https://laravel.com/docs","expires_at":"2027-01-01T00:00:00Z"}'
```

## Ключевые решения и трейд-оффы

- **PostgreSQL, а не MySQL** — вакансия допускает оба; PG строже к типам,
  тестовая БД поднимается тем же движком (никакого SQLite в тестах).
- **Sanctum-токены, а не cookie-сессии** — ТЗ просит «авторизацию (API)»;
  токен проверяется ревьюером одной curl-командой. Срок жизни токена — 7 дней.
- **Статистика — счётчик на строке ссылки**, без таблицы переходов: ровно то,
  что требует ТЗ (количество + дата последнего перехода). Отдельная таблица —
  YAGNI; переход на неё — одна миграция и правка одного job.
- **Статистика eventually consistent**: клик учитывается воркером очереди
  (миллисекунды в норме). Редирект от этого быстрее и устойчивее.
- **Просроченная ссылка не учитывает переход** (ТЗ не уточняет): редирект не
  состоялся — перехода не было.
- **predis, а не phpredis** — чистый PHP-клиент упрощает образ (без
  pecl-компиляции); на масштабе задания разница в производительности не важна.
- **Eloquent-модели как домен** — прагматика Middle-уровня: отдельный слой
  сущностей не окупился бы. Валидация — на границе (Form Requests), авторизация —
  Policies, бизнес-логика — в сервисах.
- **OPcache выключен в dev-образе** — ревалидация поверх bind-mount на
  Windows/macOS ненадёжна (пустые 500 после сбоев маунта); в prod-образе OPcache
  включён, код запечён в образ.
- Git-история — конвенциональные коммиты, каждая фича — ветка с merge-коммитом
  (описание = PR-описание). Проект по условию не публикуется, поэтому CI-файл
  (`.github/workflows/ci.yml`) приложен как артефакт и заработает при публикации.

## Интерфейс

SPA «QuickLink» (Vue 3): вход/регистрация и дашборд — создание ссылки с опциональным
сроком жизни, список с пагинацией, копирование короткого адреса, панель статистики
по каждой ссылке, удаление с подтверждением.

![Вход](docs/screenshots/login.png)

![Дашборд](docs/screenshots/dashboard.png)

![Статистика](docs/screenshots/stats.png)

## Что улучшил бы при большем бюджете времени

- Таблица `link_visits` (IP-хеш, referer, user-agent) и агрегаты по дням —
  сейчас ТЗ требует только счётчик и дату.
- Горизонт очистки: scheduled-команда, удаляющая ссылки, просроченные дольше N дней.
- E2E-тесты интерфейса (Playwright) — сейчас UI покрыт только ручной проверкой,
  серверная часть — Pest-тестами.
- Rate limiting на публичный редирект и защита от сканирования кодов
  (сейчас коды — 62^7 случайных комбинаций, перебор непрактичен).
- Кеширование отрицательных резолвов (несуществующие коды) при реальном трафике.
