# Order Module Completion: Contract

Stock moves with payment and cancellation, a coupon can be applied to an existing order, and orders get a View page plus status and date filters. This file is the contract the three agents build against. Nothing here is implemented yet. It replaces the status-history contract, which is implemented (commit `4df83ca`, see git history).

## What already exists (do not rebuild)

- `orders.coupon_id`, `orders.discount`, `Order::coupon()`, and `Order::recalculateTotals()`, which already subtracts the coupon (capped at the subtotal).
- `PlaceOrder` already validates and applies a coupon at placement.
- `Order::moveTo()` already runs the status update plus the history row in one `DB::transaction`, then dispatches `OrderStatusChanged`.
- `StatusHistoriesRelationManager` (read-only), a status `SelectFilter`, and `OrderTransitionActions`.
- Today `PlaceOrder` decrements `products.stock` at placement. **That changes** (see below).

## Decisions

- **Stock is deducted on `Pending -> Paid` and restored on `Paid -> Cancelled`.** Both happen inside the same transaction as the status update and history row in `moveTo()`. They are not done in the queued listener, so a failed deduction rolls the status change back.
- **`orders.stock_deducted_at` is the source of truth** for "this order's stock is currently taken". It makes both operations idempotent: deduct only if null, restore only if not null, and clear it on restore. Pending orders therefore restore nothing on cancel, while legacy pending orders (already decremented at placement) restore correctly.
- `PlaceOrder` keeps its availability and stock checks but **stops decrementing** stock. Stock is no longer reserved at placement.
- Paying with insufficient stock throws `App\Exceptions\InsufficientStockException` (extends `DomainException`). The status stays `Pending`, no history row is written, and no stock moves.
- **A coupon can only be applied or removed while the order is `Pending`**, so totals never change after payment. Both go through `recalculateTotals()`.
- The admin form blocks item edits unless the order is `Pending`. Otherwise `restoreStock()` could restore a different quantity than `deductStock()` took.
- Money stays `decimal(10,2)` with `bc*` math, and admin prices use `->money('PHP')`.
- No new events (see the question below). `OrderStatusChanged` is unchanged and still fires after the transaction commits.
- A new migration is added. Existing migrations are not edited.

## New column

| Table | Column | Type | Notes |
|---|---|---|---|
| `orders` | `stock_deducted_at` | timestamp nullable | null = stock not taken |

Migration: `database/migrations/<timestamp>_add_stock_deducted_at_to_orders_table.php`.
Backfill in `up()`: set `stock_deducted_at = placed_at` for every order whose status is not `cancelled`, because those orders were decremented at placement. Legacy cancelled orders are left null, and their stock is not retroactively restored.

## Method names

| Where | Signature | Purpose |
|---|---|---|
| `Order` | `moveTo(OrderStatus $next): void` | **changed**: inside the existing transaction, call `deductStock()` when `$next === Paid` and `restoreStock()` when `$next === Cancelled` |
| `Order` | `deductStock(): void` | no-op if `stock_deducted_at` is set. Locks the products with `lockForUpdate()` ordered by id, throws `InsufficientStockException` if any `stock < quantity`, decrements, and sets `stock_deducted_at = now()` |
| `Order` | `restoreStock(): void` | no-op if `stock_deducted_at` is null. Increments each item's product by `quantity` and sets `stock_deducted_at = null` |
| `Order` | `applyCoupon(Coupon $coupon): void` | throws `DomainException` unless the order is `Pending` and `$coupon->isRedeemable()`. Sets `coupon_id` and calls `recalculateTotals()` in a transaction |
| `Order` | `removeCoupon(): void` | throws `DomainException` unless `Pending`. Nulls `coupon_id` and calls `recalculateTotals()` |
| `Order` | `#[Fillable]` and casts | add `stock_deducted_at` (datetime) |
| `InsufficientStockException` | `__construct(public Product $product)` | message names the product and the available quantity |
| `PlaceOrder` | `handle(...)` | **changed**: remove `$product->decrement('stock', ...)` |
| `OrderFactory` | `stockDeducted(): static` | state: `stock_deducted_at => now()` |
| `OrderInfolist` | `configure(Schema $schema): Schema` | View page layout (admin) |
| `OrderCouponActions` | `make(): array<int, Action>` | `applyCoupon` and `removeCoupon` actions, visible only when `Pending` |
| `ViewOrder` | page | route `view` => `/{record}` |

## Events

None added. Stock and coupon changes are plain model operations inside `moveTo()`, `applyCoupon()` and `removeCoupon()`. `OrderStatusChanged` already carries the order and the previous status for listeners.

## Ownership

Each agent edits only its own paths and does not touch the others'.

### Backend (`claude-dream-team:fullstack-developer`)
- `database/migrations/` (the new migration only)
- `app/Models/Order.php`
- `app/Exceptions/InsufficientStockException.php` (new folder: this is the one place the agent may create a folder)
- `app/Actions/PlaceOrder.php`
- `database/factories/OrderFactory.php` (the `stockDeducted()` state)
- `database/seeders/` (seeded paid, shipped and delivered orders get `stock_deducted_at`)
- Does not touch `app/Filament/`, `tests/`, or Fortify and auth files.

### Admin (a second `fullstack-developer`, scoped to Filament)
- `app/Filament/Resources/Orders/OrderResource.php`: add `infolist()` and the `view` page.
- `app/Filament/Resources/Orders/Pages/ViewOrder.php` (new). Header actions are the transition actions, the coupon actions and `EditAction`. The status history relation manager already renders on View pages.
- `app/Filament/Resources/Orders/Schemas/OrderInfolist.php` (new), with sections:
  - Customer: `user.name`, `user.email`, `shipping_name`, `shipping_address`.
  - Items: a `RepeatableEntry` over `items` with `product_name`, `quantity`, `unit_price` and `line_total` as `money('PHP')`.
  - Coupon: `coupon.code` (placeholder "None") and `discount`.
  - Totals: `subtotal`, `discount` and `total` as `money('PHP')`, plus the `status` badge and `placed_at`.
- `app/Filament/Resources/Orders/Actions/OrderCouponActions.php` (new). A `Select` of `Coupon::redeemable()` codes. A caught `DomainException` shows a danger notification.
- `app/Filament/Resources/Orders/Actions/OrderTransitionActions.php`: catch `DomainException` (including `InsufficientStockException`), show a danger notification, and halt the action.
- `app/Filament/Resources/Orders/Tables/OrdersTable.php`:
  - Row click goes to the View page and a `ViewAction` is added.
  - The status filter becomes `->multiple()`.
  - A new `Filter::make('placed_at')` with `DatePicker` `from` and `until`, filtering on `placed_at` by date.
- `app/Filament/Resources/Orders/Schemas/OrderForm.php`: the items `Repeater` is disabled unless the record is `Pending`.
- Filament 5 APIs only (Schemas, `Filament\Actions`). Does not touch migrations, models, or `tests/`.
- Depends on the backend's `applyCoupon()`, `removeCoupon()` and `InsufficientStockException`.
- The agent verifies that Shield has `view` and `view_any` permissions for Order and reports back instead of editing auth or policy files.

### Test (`test-writer`)
- `tests/Feature/OrderStockTest.php`:
  - Paying deducts stock and sets `stock_deducted_at`.
  - Cancelling a paid order restores stock and clears the timestamp.
  - Cancelling a pending order leaves stock untouched.
  - Paying with insufficient stock throws, leaves the status `Pending`, writes no history row, and moves no stock.
  - Deduct and restore are idempotent.
  - A legacy pending order (timestamp set) restores on cancel.
  - Two items are rolled back together when the second is short.
- `tests/Feature/OrderCouponTest.php`:
  - `applyCoupon` recalculates the discount and total.
  - A discount larger than the subtotal is capped.
  - An expired or inactive coupon is refused.
  - A non-pending order is refused.
  - `removeCoupon` resets the totals.
- `tests/Feature/OrderResourceTest.php` (append only):
  - The View page shows the customer, items, coupon, totals and status history.
  - The status filter and the date range filter narrow the list.
  - Apply and remove coupon actions work and are hidden when not pending.
  - A paid-with-no-stock action shows a notification.
  - Items are read-only on edit when not pending.
- `tests/Feature/PlaceOrderTest.php`: update the existing assertions so that placing an order no longer changes stock.
- Pest, factories, in-memory SQLite, no database refresh. Reports application bugs and does not fix them.

## Order of work
1. Backend first (the migration, model methods, exception, `PlaceOrder`, factory, seeder).
2. Admin second.
3. Tests last, then `vendor/bin/pint --dirty --format agent` and `php artisan test --compact`.

## Open questions (need your answer)
1. **No stock reservation at placement.** Two pending orders can now claim the same last unit, and the second one fails at "Mark as paid" with an insufficient-stock message. This follows your rule. Is that acceptable?
2. **Lock item edits unless `Pending`.** I recommend it, for the reason in Decisions. The alternative is recomputing stock on every item edit, which is much more code.
3. **Events.** I added none. If you want one, `CouponApplied` and `StockAdjusted` are the obvious candidates, but nothing would listen to them yet.
4. **Legacy backfill.** Existing non-cancelled orders are marked "stock already deducted". Existing cancelled orders keep their lost stock, and I would not correct that automatically. Agreed?
