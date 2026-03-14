# Crypto Balance Module (Laravel)

Простой модуль учёта крипто-баланса пользователя для личного кабинета.

## Что умеет

- Зачислять депозит после достижения нужного числа подтверждений сети.
- Резервировать средства при создании вывода (`hold`).
- Финализировать списание после успешной отправки on-chain (`debit`).
- Снимать резерв при неуспешном выводе (`release`).
- Вести неизменяемый журнал операций (`ledger`).

## Основные сущности

- `wallets` — баланс и резерв пользователя по активу.
- `wallet_ledger_entries` — журнал `credit/debit/hold/release`.
- `blockchain_deposits` — входящие транзакции и подтверждения.
- `withdrawal_requests` — заявки на вывод и их статусы.

## Логика зачисления

1. Приходит событие по депозиту (`tx_hash`, `address`, `amount`, `confirmations`).
2. Депозит сохраняется идемпотентно (уникальность `tx_hash + address`).
3. Пока подтверждений меньше порога, статус `pending`.
4. После достижения `min_confirmations`:
   - создаётся `credit` в ledger,
   - увеличивается `wallet.balance`,
   - депозит становится `confirmed`.

## Логика списания

1. При создании вывода считается `total = amount + fee`.
2. Проверяется `available = balance - reserved`.
3. Если средств достаточно:
   - создаётся заявка `withdrawal_request (pending)`,
   - увеличивается `wallet.reserved` (`hold` в ledger).
4. При успешной отправке on-chain:
   - уменьшается `wallet.reserved`,
   - уменьшается `wallet.balance`,
   - создаётся `debit` в ledger,
   - заявка переводится в `completed`.
5. При ошибке:
   - резерв снимается (`release`),
   - заявка переводится в `failed`.

## Риски, которые учитываются

- Дубликаты webhook/повторов — через идемпотентные ключи и уникальные индексы.
- Гонки при одновременных списаниях — через `DB::transaction` + `lockForUpdate()`.
- Асинхронность блокчейна — зачисление только после подтверждений.
- Ошибки округления — суммы в минимальных единицах (`integer`).

## API (текущие маршруты)

- `GET /api/wallet` — получить баланс.
- `GET /api/wallet/ledger` — получить историю операций.
- `POST /api/webhooks/deposits` — принять событие депозита.
- `POST /api/withdrawals` — создать вывод.
- `POST /api/withdrawals/{withdrawal}/complete` — подтвердить вывод.
- `POST /api/withdrawals/{withdrawal}/fail` — завершить вывод с ошибкой.
- `POST /api/transfers` — перевод между кошельками.

## Фоновые задачи

- `ConfirmDepositJob` — повторно проверяет `pending` депозиты и подтверждает зачисление.

## Важно

Этот репозиторий сейчас содержит модульную реализацию (миграции/модели/сервисы/контроллеры/тесты), но не полный Laravel-каркас приложения (`composer.json`, `artisan`, `bootstrap/app.php` и т.д.).

## Architecture Iteration (TransferFunds)

Добавлен первый production-итеративный срез с разделением слоёв:

- `app/Http/*` — входной HTTP-слой (`TransferController`, `TransferFundsRequest`).
- `app/Application/*` — use case + DTO + контракты (`TransferFundsService`).
- `app/Domain/*` — бизнес-модель кошелька, инварианты, domain events.
- `app/Infrastructure/*` — Eloquent-репозитории, event bus, idempotency store, jobs.

### Transfer Flow

1. Контроллер валидирует запрос и формирует `TransferFundsInput`.
2. Use case стартует транзакцию.
3. Проверяется `Idempotency-Key`.
4. Кошельки читаются с `lockForUpdate()` в фиксированном порядке (`sort(ids)`) для снижения риска deadlock.
5. Domain-методы выполняют инварианты (`same wallet`, `asset mismatch`, `insufficient funds`).
6. Сохраняются кошельки, создаются ledger-записи и запись transfer.
7. Сохраняется idempotency-result, публикуются domain events.
8. Listener отправляет async job для побочных эффектов (notification/audit hook).

### Double-Entry Ledger (Transfer)

Для `transfer` каждая операция фиксируется двумя записями в `wallet_ledger_entries`:

- `direction=debit`, `type=transfer` для кошелька-отправителя.
- `direction=credit`, `type=transfer` для кошелька-получателя.

Инвариант: сумма `debit` должна быть равна сумме `credit` для `type=transfer`.

### Новые таблицы

- `transfers` — реестр переводов.
- `idempotency_keys` — результат обработки idempotent-операций по `scope + key`.

### Регистрация провайдера

Для полноценного запуска в полном Laravel-каркасе нужно зарегистрировать
`App\\Infrastructure\\Providers\\WalletModuleServiceProvider`.

## Ledger Architecture

Введён выделенный доменный модуль `app/Domain/Ledger`:

- `LedgerEntry` — доменная запись журнала.
- `LedgerRepository` — контракт append-only хранилища.
- `LedgerService` — единая точка записи проводок (`appendDebit`, `appendCredit`, `appendTransferEntries`).
- `LedgerInvariantViolation` — исключение нарушения double-entry инварианта.

Ключевой принцип: ledger append-only. Обновление и удаление записей запрещены.

## Double-Entry Accounting

Для перевода создаются ровно две записи:

- debit в кошельке отправителя;
- credit в кошельке получателя.

Обе записи имеют `type=transfer`, общий `reference_id` (id перевода) и одинаковую сумму.
`LedgerService` гарантирует инвариант: `SUM(debit) == SUM(credit)`.

## Reconciliation Service

Добавлен `ReconciliationService` (`app/Application/Services/ReconciliationService.php`).

Проверка:

- `wallet.balance == signed_sum(ledger entries for wallet)`,
где `signed_sum = credits - debits`.

Если найдено расхождение, выбрасывается `ReconciliationException`.

Также добавлена CLI-команда:

- `php artisan wallet:reconcile`

Команда проходит по всем кошелькам и выводит:

- `OK wallets`
- `Inconsistent wallets`

## Transfer Flow Diagram

```mermaid
flowchart LR
    A["Transfer request"] --> B["Transfer use case"]
    B --> C["Create Transfer"]
    C --> D["LedgerService appendTransferEntries"]
    D --> E["Update Wallet Balances"]
    E --> F["Store Idempotency Result"]
    F --> G["Emit TransferCompleted event"]
    G --> H["Async processing (job/listeners)"]
```

## Stripe-Style Idempotency

Для `idempotency_keys` добавлен `request_hash`:

- при входящем запросе считается детерминированный hash payload;
- если ключ уже существует и hash совпадает, возвращается сохранённый response;
- если ключ существует и hash отличается, выбрасывается `IdempotencyConflictException`;
- если ключ новый, сохраняются key + request_hash + response.

Хеширование вынесено в:

- `app/Infrastructure/Idempotency/RequestHasher.php`

## Outbox Pattern

Добавлен transactional outbox:

- таблица `outbox_events` (`pending/processed/failed`);
- в транзакции пишутся бизнес-данные + outbox-событие;
- после commit отдельный worker публикует события в `EventBus`.

Доменные и инфраструктурные компоненты:

- `app/Domain/Outbox/OutboxEvent.php`
- `app/Domain/Outbox/OutboxRepository.php`
- `app/Infrastructure/Persistence/Eloquent/Repositories/EloquentOutboxRepository.php`
- `app/Infrastructure/Jobs/PublishOutboxEventsJob.php`

`PublishOutboxEventsJob` запускается каждую минуту через scheduler.

## Velocity Limits (Risk Layer)

Добавлен доменный risk-сервис:

- `app/Domain/Risk/VelocityLimitService.php`
- `app/Domain/Risk/Exceptions/VelocityLimitExceeded.php`

Базовые ограничения:

- не более 10 переводов в минуту на кошелёк;
- не более 100000 в час на кошелёк.

Проверка применяется в `TransferFundsService` до ledger-операций.

## Updated Architecture Diagram

```mermaid
flowchart LR
    A["API"] --> B["Use Case"]
    B --> C["Domain"]
    C --> D["Ledger"]
    D --> E["Outbox"]
    E --> F["Worker"]
    F --> G["Event Bus"]
```

## Distributed Locking

Для защиты от конкурентных переводов добавлен распределённый lock-слой:

- `app/Domain/Locking/WalletLockService.php` (доменный контракт)
- `app/Infrastructure/Locking/RedisWalletLockService.php` (Redis/Laravel lock)

`TransferFundsService` захватывает lock для обоих кошельков до начала транзакции.
Формат ключа: `wallet_lock:{wallet_id}`.

Lock имеет TTL и авто-истечение, что снижает риск вечных блокировок.

## Ledger Snapshotting

Добавлены снапшоты состояния кошелька для ускорения расчётов и сверок:

- таблица `wallet_snapshots` (`wallet_id`, `balance`, `last_ledger_id`, `created_at`)
- сервис `app/Application/Services/LedgerSnapshotService.php`
- команда `php artisan wallet:snapshot`

Снапшоты не изменяют ledger-историю (ledger остаётся append-only).

## Event Replay

Добавлена команда `php artisan ledger:replay`.

Она:

- читает ledger-записи по порядку;
- переигрывает их в derived state;
- сравнивает derived balance с текущим состоянием кошельков.

Использование: аудит, реконсиляция, восстановление аналитических read-model.

## Lock + Outbox Flow Diagram

```mermaid
flowchart LR
    A["API"] --> B["UseCase"]
    B --> C["Lock"]
    C --> D["Ledger"]
    D --> E["Wallet"]
    E --> F["Outbox"]
    F --> G["Worker"]
```
