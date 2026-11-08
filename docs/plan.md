# Order Status History: Contract

Records who changed an order's status, from what, to what, and when. This file is the contract the three agents build against. Nothing here is implemented yet.

## Decisions

- Single write point: `Order::moveTo()` (`app/Models/Order.php`). It already validates the transition and dispatches `OrderStatusChanged`. The history row is written there, in the same DB transaction as the status update, so history and status can never diverge.
- Not written from the event listener. `SendOrderStatusNotification` is queued, so the actor would be lost.
- "Who" is `Auth::id()` at call time. It is nullable for system or console changes. Customers are `User` records, so there is no new actors table.
- Append-only: no update or delete UI, no `updated_at`.
- A new migration is added. Existing migrations are not edited.

## Table: `order_status_histories`

| Column | Type | Notes |
|---|---|---|
| `id` | bigint PK | |
| `order_id` | foreignId -> `orders` | `cascadeOnDelete`, indexed |
| `user_id` | foreignId nullable -> `users` | the actor; `nullOnDelete`; null = system |
| `from_status` | string nullable | `OrderStatus` value; null for the initial row |
| `to_status` | string | `OrderStatus` value |
| `created_at` | timestamp | the "when"; no `updated_at` (`const UPDATED_AT = null`) |

Index: `(order_id, created_at)`.

Migration file: `database/migrations/<timestamp>_create_order_status_histories_table.php`

## Model: `App\Models\OrderStatusHistory`

- `#[Fillable(['order_id', 'user_id', 'from_status', 'to_status'])]`
- Casts: `from_status` and `to_status` -> `OrderStatus`.
- Relations: `order(): BelongsTo`, `user(): BelongsTo`.
- Factory: `Database\Factories\OrderStatusHistoryFactory` with the states `from(OrderStatus)`, `to(OrderStatus)` and `by(User)`.

## Method names

| Where | Signature | Purpose |
|---|---|---|
| `Order` | `statusHistories(): HasMany` | newest first via `latest('created_at')` |
| `Order` | `moveTo(OrderStatus $next): void` | **changed**: wraps the update and the history insert in `DB::transaction` |
| `Order` | `recordStatusChange(?OrderStatus $from, OrderStatus $to): OrderStatusHistory` | creates the row with `user_id => Auth::id()` |
| `PlaceOrder` | initial row | after creating the order, call `recordStatusChange(null, OrderStatus::Pending)` |
| `User` | `orderStatusChanges(): HasMany` | optional, for the actor side |
| `OrderStatusHistory` | `order()`, `user()` | relations |

## Ownership

Each agent edits only its own folders and does not touch the others'.

### Backend (`claude-dream-team:fullstack-developer`)
- `database/migrations/` (the new migration only)
- `app/Models/` (`OrderStatusHistory`, plus the `Order` and `User` changes above)
- `database/factories/OrderStatusHistoryFactory.php`
- `database/seeders/` (history rows for seeded orders, if the seeder creates orders)
- `app/Actions/PlaceOrder.php` (initial row)
- Does not touch `app/Filament/`, `tests/`, or Fortify and auth files.

### Admin (a second `fullstack-developer`, scoped to Filament)
- `app/Filament/Resources/Orders/`: a `RelationManagers/StatusHistoriesRelationManager.php` (read-only table: When, From, To, Changed by) registered in `OrderResource::getRelations()`.
- Uses Filament 5 APIs only (Schemas, `Filament\Actions`) and the existing `OrderStatus` badge and colour.
- Does not touch migrations, models, or `tests/`.
- Depends on the backend's `Order::statusHistories()` relation.

### Test (`test-writer`)
- `tests/Feature/OrderStatusHistoryTest.php`: `moveTo` writes a row with the correct from, to and actor; a null actor from console; an invalid transition writes nothing; `PlaceOrder` writes the initial `null -> pending` row.
- `tests/Feature/OrderResourceTest.php` (append only): the relation manager renders the rows.
- Pest, factories, in-memory SQLite, no database refresh.
- Reports application bugs; does not fix them.

## Order of work
1. Backend first, because the admin work depends on the relation.
2. Admin second.
3. Tests last, then `vendor/bin/pint --dirty --format agent` and `php artisan test --compact`.

## Open questions (need your answer)
1. **The status `Select` in `OrderForm` bypasses `moveTo()`.** Editing status through the form would skip history, and it also skips transition validation and the email. Options: make the field read-only so the transition actions are the only way, or route form saves through `moveTo()`. I recommend read-only.
2. **Backfill.** Should existing orders get a synthetic `null -> <current status>` row, or start with no history?
3. **Optional `note` column** (a reason for cancelling, say). I left it out as YAGNI.
