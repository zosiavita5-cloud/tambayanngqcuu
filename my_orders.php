
<?php
require_once 'db.php';
require_once 'auth.php';

tb_require_login();

$userId = (int) $_SESSION['tb_user_id'];

$stmt = $conn->prepare("
    SELECT *
    FROM store_orders
    WHERE customer_user_id = ?
    ORDER BY created_at DESC
");

$stmt->bind_param("i", $userId);
$stmt->execute();
$orders = $stmt->get_result();

function order_status_class($status) {
    $status = strtolower(str_replace(' ', '-', $status));

    $allowed = [
        'pending', 'accepted', 'preparing',
        'ready-for-pickup', 'shipped',
        'out-for-delivery', 'delivered',
        'completed', 'cancelled'
    ];

    return in_array($status, $allowed, true)
        ? $status
        : 'pending';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Orders | Tam-Bayan ng QCU</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="navbar">
    <a href="app.php" class="brand">
        Tam-Bayan <span class="brand-qcu">ng QCU</span>
    </a>

    <nav class="nav-links">
        <a href="app.php">Home</a>
        <a href="store.php">Shop</a>
        <a href="store_cart.php">Cart</a>
        <a href="my_orders.php" class="active">My Orders</a>
    </nav>
</header>

<main class="my-orders-main">

    <div class="orders-heading">
        <span class="eyebrow">YOUR SHOP ACTIVITY</span>
        <h1>My <span>Orders</span></h1>
        <p>Keep track of your purchases and check the latest status of your orders.</p>
    </div>

    <?php if ($orders->num_rows > 0): ?>

        <div class="orders-list">

            <?php while ($order = $orders->fetch_assoc()): ?>

                <article class="order-card">

                    <div class="order-card-header">
                        <div>
                            <span class="order-label">ORDER NUMBER</span>
                            <h2>#<?= (int)$order['id'] ?></h2>
                            <p class="order-date">
                                <?= htmlspecialchars($order['created_at'] ?? '') ?>
                            </p>
                        </div>

                        <span class="status-badge status-<?= htmlspecialchars(order_status_class($order['status'])) ?>">
                            <?= htmlspecialchars($order['status']) ?>
                        </span>
                    </div>

                    <div class="order-divider"></div>

                    <div class="order-details-grid">
                        <div>
                            <span class="order-label">FULFILLMENT</span>
                            <strong><?= htmlspecialchars($order['fulfillment_method']) ?></strong>
                        </div>

                        <div>
                            <span class="order-label">TOTAL AMOUNT</span>
                            <strong class="order-total">
                                ₱<?= number_format((float)$order['total_amount'], 2) ?>
                            </strong>
                        </div>
                    </div>

                    <?php if (($order['fulfillment_method'] ?? '') === 'Delivery' && !empty($order['delivery_address'])): ?>
                        <div class="order-extra">
                            <span class="order-label">DELIVERY ADDRESS</span>
                            <p><?= nl2br(htmlspecialchars($order['delivery_address'])) ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($order['order_note'])): ?>
                        <div class="order-extra">
                            <span class="order-label">YOUR NOTE</span>
                            <p><?= nl2br(htmlspecialchars($order['order_note'])) ?></p>
                        </div>
                    <?php endif; ?>

                    <div class="order-items-section">
                        <h3>Items Ordered</h3>

                        <ul class="my-order-items">
                            <?php
                            $orderId = (int)$order['id'];

                            $itemStmt = $conn->prepare("
                                SELECT product_name, quantity, unit_price, subtotal
                                FROM store_order_items
                                WHERE order_id = ?
                                ORDER BY id ASC
                            ");

                            $itemStmt->bind_param("i", $orderId);
                            $itemStmt->execute();
                            $items = $itemStmt->get_result();

                            while ($item = $items->fetch_assoc()):
                            ?>
                                <li>
                                    <div>
                                        <strong><?= htmlspecialchars($item['product_name']) ?></strong>
                                        <span>Quantity: <?= (int)$item['quantity'] ?></span>
                                    </div>

                                    <strong>
                                        ₱<?= number_format((float)$item['subtotal'], 2) ?>
                                    </strong>
                                </li>
                            <?php endwhile; ?>

                            <?php $itemStmt->close(); ?>
                        </ul>
                    </div>

                    <div class="order-status-note">
                        <span class="status-dot"></span>
                        <p>
                            <?php if ($order['status'] === 'Pending'): ?>
                                Your order has been received and is waiting for confirmation.
                            <?php elseif ($order['status'] === 'Accepted'): ?>
                                Your order has been accepted by the shop.
                            <?php elseif ($order['status'] === 'Preparing'): ?>
                                Your order is currently being prepared.
                            <?php elseif ($order['status'] === 'Ready for Pickup'): ?>
                                Your order is ready for pickup.
                            <?php elseif ($order['status'] === 'Shipped'): ?>
                                Your order has been shipped.
                            <?php elseif ($order['status'] === 'Out for Delivery'): ?>
                                Your order is on its way.
                            <?php elseif ($order['status'] === 'Delivered' || $order['status'] === 'Completed'): ?>
                                Your order has been completed. Thank you for ordering!
                            <?php elseif ($order['status'] === 'Cancelled'): ?>
                                This order has been cancelled.
                            <?php else: ?>
                                Your order status has been updated.
                            <?php endif; ?>
                        </p>
                    </div>

                </article>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <section class="orders-empty">
            <div class="empty-icon"></div>
            <h2>No orders yet</h2>
            <p>Your Shop orders will appear here once you place an order.</p>
            <a href="store.php" class="btn btn-primary">Explore the Shop</a>
        </section>

    <?php endif; ?>

</main>

<footer class="footer">
    <a href="app.php" class="footer-brand">Tam-Bayan ng QCU</a>
    <p>Your little space between classes.</p>
    <small>© <?= date('Y') ?> Tam-Bayan ng QCU</small>
</footer>

</body>
</html>
<?php
$stmt->close();
?>
