<?php
/**
 * HTML pieces for showing an order (confirmation, tracking and My Orders pages).
 * Elements carry data-* attributes so assets/js/order_live.js can update them live.
 */
require_once __DIR__ . '/orders.php';
require_once __DIR__ . '/functions.php';

/** Five-step progress tracker: Placed → Accepted → Preparing → Ready → Completed */
function render_progress(array $order): void
{
    $step = status_step($order['status']);
    $labels = ['Placed', 'Accepted', 'Preparing', 'Ready', 'Picked up'];
    ?>
    <ol class="progress<?= $order['status'] === 'Cancelled' ? ' is-cancelled' : '' ?>" data-progress style="--step: <?= max(0, $step) ?>">
        <?php foreach ($labels as $i => $label): ?>
            <li class="<?= $i < $step ? 'done' : ($i === $step ? 'current' : '') ?>">
                <span class="progress-dot"><svg class="icon"><use href="#i-check"/></svg></span>
                <span class="progress-label"><?= $label ?></span>
            </li>
        <?php endforeach; ?>
    </ol>
<?php }

/** Coloured status badge. */
function render_status_badge(string $status): void
{ ?>
    <span class="status-badge status--<?= e(status_class($status)) ?>" data-status-badge><?= e($status) ?></span>
<?php }

/** Friendly sentence about what's happening now. */
function status_message(array $order): string
{
    switch ($order['status']) {
        case 'Placed':           return 'Order sent — waiting for the canteen to accept it.';
        case 'Accepted':         return 'The canteen has accepted your order.';
        case 'Preparing':        return 'Your food is being prepared.';
        case 'Ready for Pickup': return 'Your order is ready! Show your token at the counter.';
        case 'Completed':        return 'Picked up. Enjoy your meal!';
        case 'Cancelled':        return 'This order was cancelled.';
    }
    return '';
}

/** The whole order card: token stub, status, tracker, items and bill. */
function render_order_ticket(array $order, bool $big = false): void
{
    $cancelLeft = cancel_seconds_left($order);
    ?>
    <article class="ticket<?= $big ? ' ticket--big' : '' ?> state--<?= e(status_class($order['status'])) ?>"
             data-order="<?= (int) $order['id'] ?>"
             data-status="<?= e($order['status']) ?>"
             data-cancel-left="<?= $cancelLeft ?>">

        <div class="ticket-stub">
            <span class="ticket-label">Token</span>
            <strong class="ticket-token"><?= e($order['token_id']) ?></strong>
            <span class="ticket-canteen"><?= e($order['canteen_name']) ?></span>
        </div>

        <div class="ticket-body">
            <div class="ticket-head">
                <?php render_status_badge($order['status']); ?>
                <span class="ticket-time"><?= e(date('d M Y, g:i A', strtotime($order['created_at']))) ?></span>
            </div>

            <p class="ticket-msg" data-status-msg><?= e(status_message($order)) ?></p>
            <?php render_progress($order); ?>

            <div class="ready-banner" data-ready-banner <?= $order['status'] === 'Ready for Pickup' ? '' : 'hidden' ?>>
                <svg class="icon"><use href="#i-bell"/></svg>
                <span><strong>Ready for pickup!</strong> Go to the <?= e($order['canteen_name']) ?> counter and show token <b><?= e($order['token_id']) ?></b>.</span>
            </div>

            <table class="ticket-items">
                <thead><tr><th>Item</th><th>Qty</th><th>Price</th><th>Amount</th></tr></thead>
                <tbody>
                <?php foreach ($order['items'] as $item): ?>
                    <tr>
                        <td><span class="veg-mark<?= ($item['is_veg'] ?? 1) ? '' : ' veg-mark--non' ?>"></span> <?= e($item['item_name']) ?></td>
                        <td><?= (int) $item['quantity'] ?></td>
                        <td><?= inr($item['price']) ?></td>
                        <td><?= inr($item['subtotal']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr><td colspan="3">Total · <?= e($order['payment_method']) ?></td><td><?= inr($order['total_amount']) ?></td></tr>
                </tfoot>
            </table>

            <?php if (!empty($order['notes'])): ?>
                <p class="ticket-note"><b>Note for kitchen:</b> <?= e($order['notes']) ?></p>
            <?php endif; ?>

            <div class="ticket-actions">
                <button type="button" class="btn btn-ghost btn-sm btn-cancel" data-cancel <?= $cancelLeft > 0 ? '' : 'hidden' ?>>
                    Cancel order <span data-cancel-timer></span>
                </button>
                <?php if (in_array($order['status'], ['Completed', 'Cancelled'], true)): ?>
                    <button type="button" class="btn btn-ghost btn-sm" data-reorder
                            data-canteen-id="<?= (int) $order['canteen_id'] ?>"
                            data-canteen-name="<?= e($order['canteen_name']) ?>"
                            data-lines='<?= e(json_encode(array_map(fn($i) => ['id' => (int) $i['menu_item_id'], 'qty' => (int) $i['quantity']], array_filter($order['items'], fn($i) => $i['menu_item_id'] !== null)))) ?>'>
                        Reorder
                    </button>
                <?php endif; ?>
                <?php if (!$big): ?>
                    <a class="link-arrow" href="<?= url('track_order.php?token=' . urlencode($order['token_id'])) ?>">Track <svg class="icon"><use href="#i-arrow"/></svg></a>
                <?php endif; ?>
            </div>
        </div>
    </article>
<?php }
