# mp-catalog

Сервис тянет данные с тестового API маркетплейса и складывает их в MySQL. Рабочая директория — корень репозитория.

## MySQL

| | |
|---|---|
| host | `127.0.0.1:3337` |
| database | `wb_sync` |
| user | `wb_user` |
| password | `wb_secret` |

## Внешний API

База: `http://109.73.206.144:6969`, ключ — `REMOTE_FEED_KEY` в `.env`.

Ручки: `/api/sales`, `/api/orders`, `/api/stocks`, `/api/incomes`. Пагинация через `page` и `limit` (до 500).

## Запуск

```bash
docker compose up -d --build
docker compose exec php php artisan catalog:import
```

Выборочно:

```bash
docker compose exec php php artisan catalog:import --resources=receipts --resources=orders
docker compose exec php php artisan catalog:import --since=2024-01-01 --until=2024-12-31
docker compose exec php php artisan catalog:import --resources=balances --balance-on=2026-01-28
```

## Таблицы

| таблица | что лежит | ключ |
|---|---|---|
| `wb_sales` | продажи | `account_id` + `g_number` |
| `wb_orders` | заказы | `account_id` + `g_number` |
| `wb_incomes` | поступления | `account_id` + `income_id` |
| `wb_stocks` | остатки | составной + `stock_date` |

## Настройки (.env)

- `REMOTE_FEED_URL`, `REMOTE_FEED_KEY`, `REMOTE_FEED_PROVIDER`, `REMOTE_FEED_AUTH_ORDER`
- `IMPORT_RANGE_START`, `IMPORT_RANGE_END`
- `REMOTE_FEED_RETRY_COUNT`, `REMOTE_FEED_RETRY_PAUSE_MS`
- `IMPORT_CRON_HOUR_MORNING`, `IMPORT_CRON_HOUR_EVENING`

## Команды для справочников

```bash
php artisan org:add "ООО Пример"
php artisan cabinet:add 1 "Основной кабинет"
php artisan auth-kind:define api-key "Query key"
php artisan provider:register demo "Demo API"
php artisan provider:allow-auth demo api-key
php artisan provider:grant 1 demo api-key --secret=YOUR_KEY
```

## Расписание и лимиты

`catalog:import` крутится дважды в сутки (часы из `IMPORT_CRON_HOUR_*`, по умолчанию 09:00 и 21:00).

При `429` / «too many requests» клиент `RemoteFeedGateway` ждёт и повторяет с растущей паузой.

Логи импорта — `docker compose logs -f php`, префикс `[feed]`.
