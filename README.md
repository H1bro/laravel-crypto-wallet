# Fintech Wallet Backend (Crypto Wallet Engine)

**Учебный проект.**

Этот репозиторий демонстрирует архитектуру backend‑системы для
финансовых операций\
(double‑entry ledger, idempotent API, transactional transfers и т.д.).

Проект вдохновлён архитектурными подходами, применяемыми в
финтех‑системах (Stripe, Coinbase).

Цель проекта --- показать инженерные решения, используемые при
разработке надёжных денежных систем.

------------------------------------------------------------------------

# 1. Overview

Проект реализует wallet‑систему с акцентом на:

-   финансовую консистентность
-   безопасную обработку повторных запросов
-   предсказуемое поведение при конкурентных операциях

Ключевые свойства системы:

• double‑entry ledger accounting\
• idempotent API (Stripe‑style)\
• distributed wallet locking\
• transactional outbox\
• ledger reconciliation\
• event‑driven processing

------------------------------------------------------------------------

# 2. Architecture Highlights

Problem                         Solution
  ------------------------------- --------------------------------------------
Double spending                 Distributed wallet locks + DB transactions
Duplicate API requests          Idempotency keys
Lost async events               Outbox pattern
Financial consistency           Double‑entry ledger
Ledger corruption               Reconciliation checks
Expensive balance calculation   Ledger snapshots

------------------------------------------------------------------------

# 3. Архитектура системы

В проекте используется **layered architecture**:

Layer            Назначение
  ---------------- -------------------------------------
HTTP             API controllers, request validation
Application      Use cases, orchestration
Domain           бизнес‑правила и инварианты
Infrastructure   БД, Redis, очереди

## Архитектурный поток

``` mermaid
flowchart TD

API[Client API Request]

API --> Controller
Controller --> UseCase[TransferFundsService]

UseCase --> Velocity[Velocity Limit Check]
Velocity --> Idempotency[Idempotency Validation]

Idempotency --> Lock[Distributed Wallet Lock]
Lock --> Transaction[Database Transaction]

Transaction --> Ledger[Ledger Service<br>Double Entry]
Ledger --> Wallet[Wallet Balance Update]

Wallet --> Outbox[Outbox Event Write]
Outbox --> DB[(Database)]

DB --> Worker[Outbox Worker]
Worker --> EventBus[Event Bus]

EventBus --> Async[Async Jobs<br>Notifications / Analytics]
```

------------------------------------------------------------------------

# 4. Domain Model

Основные доменные сущности:

Entity           Description
  ---------------- -----------------------------------
Wallet           баланс пользователя
Transfer         перевод между кошельками
LedgerEntry      финансовая проводка
IdempotencyKey   защита от повторных операций
OutboxEvent      событие для асинхронной обработки

Value Objects:

-   Money
-   TransferId
-   WalletId

------------------------------------------------------------------------

# 5. Основные инженерные решения

## 5.1 Double‑entry ledger

Каждая финансовая операция записывается двумя проводками:

    wallet_A  -100  debit
    wallet_B  +100  credit

Инвариант:

    SUM(debit) == SUM(credit)

Почему это важно:

-   предотвращает «создание» или «потерю» денег
-   упрощает аудит
-   делает систему проверяемой

------------------------------------------------------------------------

## 5.2 Idempotent API

Используется Stripe‑style идемпотентность.

    same key + same request → возвращается сохранённый ответ
    same key + different request → ошибка

Это защищает систему от:

-   повторных запросов клиента
-   сетевых ретраев
-   двойных списаний

------------------------------------------------------------------------

## 5.3 Distributed wallet locking

Перед переводом система берёт Redis‑lock на кошельки.

Пример ключа:

    wallet_lock:{wallet_id}

Это предотвращает race conditions при конкурентных переводах.

------------------------------------------------------------------------

## 5.4 Outbox Pattern

События пишутся в таблицу `outbox_events` в рамках той же транзакции.

Flow:

    write business data
    write outbox event
    commit
    worker publishes event

Это гарантирует, что событие не потеряется.

------------------------------------------------------------------------

## 5.5 Velocity limits (Risk layer)

Добавлены антифрод‑ограничения:

-   лимит количества переводов в минуту
-   лимит суммарного объёма переводов в час

При превышении выбрасывается доменная ошибка.

------------------------------------------------------------------------

## 5.6 Ledger reconciliation

Периодическая проверка:

    wallet.balance == SUM(ledger entries)

Это позволяет обнаружить рассинхронизацию состояния.

------------------------------------------------------------------------

## 5.7 Ledger snapshotting

Добавлены снапшоты кошельков (`wallet_snapshots`).

Баланс может вычисляться так:

    snapshot_balance + SUM(new ledger entries)

Это снижает стоимость пересчёта.

------------------------------------------------------------------------

## 5.8 Event replay

Система может переигрывать события ledger:

-   для аудита
-   для восстановления состояния
-   для пересборки аналитики

------------------------------------------------------------------------

# 6. Flow перевода средств

``` mermaid
sequenceDiagram

participant Client
participant API
participant UseCase
participant Lock
participant DB
participant Ledger
participant Outbox
participant Worker

Client->>API: POST /transfer
API->>UseCase: TransferFundsService

UseCase->>UseCase: Velocity check
UseCase->>UseCase: Idempotency validation

UseCase->>Lock: acquire wallet locks

UseCase->>DB: begin transaction
UseCase->>Ledger: append debit + credit
UseCase->>DB: update wallet balances
UseCase->>Outbox: write event

UseCase->>DB: commit

Worker->>Outbox: publish events
```

------------------------------------------------------------------------

# 7. CLI команды

Доступные утилиты:

    php artisan wallet:reconcile
    php artisan wallet:snapshot
    php artisan ledger:replay

------------------------------------------------------------------------

# 8. Технологический стек

-   Laravel
-   PHP 8.1
-   PostgreSQL
-   Redis
-   Queue workers

------------------------------------------------------------------------

# 9. Тестирование

В проекте реализованы:

-   unit‑тесты доменных сервисов
-   feature‑тесты transfer flow
-   тесты инвариантов ledger

------------------------------------------------------------------------

# 10. Почему такие архитектурные решения

Проект вдохновлён практиками финтех‑систем (Stripe, Coinbase):

-   явные инварианты на уровне домена
-   безопасные ретраи
-   гарантированная доставка событий
-   воспроизводимость состояния

------------------------------------------------------------------------

# 11. Why this project exists

Большинство pet‑проектов backend разработчиков --- это CRUD API.

Этот проект создан как упражнение в проектировании финансовых
backend‑систем.

Основная цель --- реализовать архитектурные паттерны, используемые в
production fintech сервисах.
