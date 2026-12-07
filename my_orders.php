
<?php
require_once 'db.php';
require_once 'auth.php';

tb_require_login();

$userId = (int) $_SESSION['tb_user_id'];

// Generate CSRF token
if (empty($_SESSION['cancel_order_token'])) {
    $_SESSION['cancel_order_token'] = bin2hex(random_bytes(32));
}

// Handle order cancellation
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'cancel_order'
) {
    $token = $_POST['cancel_order_token'] ?? '';

    if (!hash_equals($_SESSION['cancel_order_token'], $token)) {
        die('Invalid request.');
    }

    $orderId = (int) ($_POST['order_id'] ?? 0);

    $cancelStmt = $conn->prepare("
        UPDATE store_orders
        SET status = 'Cancelled'
        WHERE id = ?
        AND customer_user_id = ?
        AND status = 'Pending'
    ");

    $cancelStmt->bind_param("ii", $orderId, $userId);
    $cancelStmt->execute();

    if ($cancelStmt->affected_rows > 0) {
        $_SESSION['order_message'] = 'Your order has been cancelled successfully.';
    } else {
        $_SESSION['order_message'] = 'This order can no longer be cancelled.';
    }

    $cancelStmt->close();

    header("Location: my_orders.php");
    exit;
}

// Get customer's orders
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
        'completed', 'cancelled', 'ready'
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

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #f8f5fc;
            color: #392d49;
            min-height: 100vh;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        /* NAVIGATION */
        .navbar {
            width: 100%;
            min-height: 75px;
            padding: 15px 7%;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 25px;
            box-shadow: 0 3px 18px rgba(78, 56, 104, 0.07);
        }

        .brand {
            font-family: 'Playfair Display', serif;
            font-size: 25px;
            font-weight: 700;
            color: #4e3868;
            white-space: nowrap;
        }

        .brand-qcu {
            color: #9278b2;
        }

        .nav-links {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 30px;
            flex-wrap: wrap;
        }

        .nav-links a {
            color: #74677f;
            font-size: 14px;
            font-weight: 600;
            transition: color 0.2s ease;
        }

        .nav-links a:hover,
        .nav-links a.active {
            color: #8064a2;
        }

        /* MAIN CONTENT */
        .my-orders-main {
            width: calc(100% - 40px);
            max-width: 1000px;
            margin: 55px auto 80px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .orders-heading {
            width: 100%;
            text-align: center;
            margin: 0 auto 40px;
        }

        .eyebrow {
            display: block;
            color: #9278b2;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 2px;
            margin-bottom: 12px;
        }

        .orders-heading h1 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(36px, 5vw, 48px);
            color: #4e3868;
            margin-bottom: 12px;
        }

        .orders-heading h1 span {
            color: #9278b2;
        }

        .orders-heading p {
            color: #8a8094;
            font-size: 14px;
            line-height: 1.7;
        }

        /* NOTIFICATION */
        .order-message {
            width: 100%;
            max-width: 850px;
            margin: 0 auto 22px;
            padding: 14px 18px;
            background: #f1eaf8;
            color: #4e3868;
            border: 1px solid #e4d8ef;
            border-radius: 10px;
            font-size: 13px;
            line-height: 1.6;
        }

        /* ORDER LIST */
        .orders-list {
            width: 100%;
            max-width: 850px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        .order-card {
            width: 100%;
            background: #ffffff;
            border: 1px solid #ece4f3;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 6px 20px rgba(78, 56, 104, 0.05);
        }

        .order-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
        }

        .order-label {
            display: block;
            color: #9b8eaa;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.3px;
            margin-bottom: 7px;
        }

        .order-card-header h2 {
            font-family: 'Playfair Display', serif;
            color: #4e3868;
            font-size: 25px;
            margin-bottom: 5px;
        }

        .order-date {
            color: #9b91a3;
            font-size: 12px;
        }

        /* ORDER STATUS */
        .status-badge {
            display: inline-block;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
            background: #f1eaf8;
            color: #76569b;
        }

        .status-pending {
            background: #fff4df;
            color: #a97521;
        }

        .status-accepted {
            background: #e9f2ff;
            color: #4778b5;
        }

        .status-preparing {
            background: #f1eaff;
            color: #8059b1;
        }

        .status-ready,
        .status-ready-for-pickup {
            background: #e7f6ee;
            color: #39845c;
        }

        .status-shipped,
        .status-out-for-delivery {
            background: #e8f3fb;
            color: #39799e;
        }

        .status-delivered,
        .status-completed {
            background: #e5f5eb;
            color: #388052;
        }

        .status-cancelled {
            background: #fdebed;
            color: #bd5260;
        }

        .order-divider {
            height: 1px;
            background: #eee8f3;
            margin: 23px 0;
        }

        /* ORDER DETAILS */
        .order-details-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .order-details-grid strong {
            display: block;
            color: #514361;
            font-size: 14px;
        }

        .order-total {
            color: #8064a2 !important;
            font-size: 18px !important;
        }

        .order-extra {
            margin-top: 22px;
            padding: 15px 17px;
            background: #faf8fc;
            border-radius: 10px;
        }

        .order-extra p {
            color: #665a72;
            font-size: 13px;
            line-height: 1.7;
            overflow-wrap: anywhere;
        }

        /* ORDERED ITEMS */
        .order-items-section {
            margin-top: 25px;
        }

        .order-items-section h3 {
            font-family: 'Playfair Display', serif;
            font-size: 19px;
            color: #4e3868;
            margin-bottom: 14px;
        }

        .my-order-items {
            list-style: none;
            border-top: 1px solid #eee8f3;
        }

        .my-order-items li {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #eee8f3;
        }

        .my-order-items li div {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .my-order-items li strong {
            color: #514361;
            font-size: 13px;
        }

        .my-order-items li span {
            color: #968b9e;
            font-size: 12px;
        }

        /* STATUS MESSAGE */
        .order-status-note {
            margin-top: 23px;
            padding: 15px;
            background: #f5f0fa;
            border-radius: 10px;
        }

        .order-status-note p {
            color: #69577d;
            font-size: 12px;
            line-height: 1.7;
        }

        /* CANCEL ORDER */
        .cancel-order-form {
            margin-top: 20px;
            display: flex;
            justify-content: flex-end;
        }

        .cancel-order-btn {
            padding: 11px 21px;
            border: 1px solid #d77b86;
            border-radius: 8px;
            background: #ffffff;
            color: #bd5260;
            font-family: 'DM Sans', sans-serif;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s ease;
        }

        .cancel-order-btn:hover {
            background: #bd5260;
            color: #ffffff;
        }

        /* EMPTY STATE */
        .orders-empty {
            width: 100%;
            max-width: 600px;
            margin: 0 auto;
            padding: 55px 25px;
            text-align: center;
            background: #ffffff;
            border: 1px solid #ece4f3;
            border-radius: 16px;
            box-shadow: 0 6px 20px rgba(78, 56, 104, 0.05);
        }

        .orders-empty h2 {
            font-family: 'Playfair Display', serif;
            color: #4e3868;
            font-size: 25px;
            margin-bottom: 10px;
        }

        .orders-empty p {
            color: #8a8094;
            font-size: 13px;
            line-height: 1.7;
            margin-bottom: 23px;
        }

        .btn-primary {
            display: inline-block;
            padding: 12px 25px;
            color: #ffffff;
            background: #8064a2;
            border-radius: 25px;
            font-size: 13px;
            font-weight: 700;
            transition: background 0.2s ease;
        }

        .btn-primary:hover {
            background: #4e3868;
        }

        /* FOOTER */
        .footer {
            width: 100%;
            padding: 30px 20px;
            text-align: center;
            background: #4e3868;
            color: #ffffff;
        }

        .footer-brand {
            display: block;
            font-family: 'Playfair Display', serif;
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .footer p {
            color: #e0d5eb;
            font-size: 12px;
            margin-bottom: 12px;
        }

        .footer small {
            color: #c9bbd8;
            font-size: 11px;
        }

        /* RESPONSIVE */
        @media (max-width: 650px) {
            .navbar {
                flex-direction: column;
                padding: 18px 15px;
                gap: 15px;
            }

            .nav-links {
                gap: 17px;
            }

            .my-orders-main {
                width: calc(100% - 28px);
                margin: 38px auto 55px;
            }

            .orders-heading {
                margin-bottom: 28px;
            }

            .order-card {
                padding: 20px;
            }

            .order-card-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .order-details-grid {
                grid-template-columns: 1fr;
                gap: 17px;
            }

            .my-order-items li {
                align-items: flex-start;
            }
        }
    </style>
</head>

<body>

<header class="navbar">
    <a href="index.php" class="brand">
        Tam-Bayan <span class="brand-qcu">ng QCU</span>
    </a>

    <nav class="nav-links">
        <a href="index.php">Home</a>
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

    <?php if (!empty($_SESSION['order_message'])): ?>
        <div class="order-message">
            <?= htmlspecialchars($_SESSION['order_message']) ?>
        </div>
        <?php unset($_SESSION['order_message']); ?>
    <?php endif; ?>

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
                            <strong><?= htmlspecialchars($order['fulfillment_method'] ?? 'Pickup') ?></strong>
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
                            $currentOrderId = (int)$order['id'];

                            $itemStmt = $conn->prepare("
                                SELECT product_name, quantity, unit_price, subtotal
                                FROM store_order_items
                                WHERE order_id = ?
                                ORDER BY id ASC
                            ");

                            $itemStmt->bind_param("i", $currentOrderId);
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
                        <p>
                            <?php if ($order['status'] === 'Pending'): ?>
                                Your order has been received and is waiting for confirmation.
                            <?php elseif ($order['status'] === 'Accepted'): ?>
                                Your order has been accepted by the shop.
                            <?php elseif ($order['status'] === 'Preparing'): ?>
                                Your order is currently being prepared.
                            <?php elseif ($order['status'] === 'Ready for Pickup' || $order['status'] === 'Ready'): ?>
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

                    <?php if ($order['status'] === 'Pending'): ?>
                        <form method="POST" class="cancel-order-form"
                              onsubmit="return confirm('Are you sure you want to cancel this order?');">

                            <input type="hidden" name="action" value="cancel_order">

                            <input type="hidden" name="order_id"
                                   value="<?= (int)$order['id'] ?>">

                            <input type="hidden" name="cancel_order_token"
                                   value="<?= htmlspecialchars($_SESSION['cancel_order_token']) ?>">

                            <button type="submit" class="cancel-order-btn">
                                Cancel Order
                            </button>
                        </form>
                    <?php endif; ?>

                </article>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <section class="orders-empty">
            <h2>No orders yet</h2>
            <p>Your Shop orders will appear here once you place an order.</p>
            <a href="store.php" class="btn-primary">Explore the Shop</a>
        </section>

    <?php endif; ?>

</main>

<footer class="footer">
    <a href="index.php" class="footer-brand">Tam-Bayan ng QCU</a>
    <p>Your little space between classes.</p>
    <small>© <?= date('Y') ?> Tam-Bayan ng QCU</small>
</footer>

</body>
</html>

<?php
$stmt->close();
?>
