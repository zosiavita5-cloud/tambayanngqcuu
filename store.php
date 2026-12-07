
<?php
require_once 'db.php';
require_once 'auth.php';

if (empty($_SESSION['store_cart']) || !is_array($_SESSION['store_cart'])) {
    $_SESSION['store_cart'] = [];
}

// ADD TO CART
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    tb_verify_csrf();

    $productId = (int)($_POST['product_id'] ?? 0);
    $qty = max(1, min(20, (int)($_POST['quantity'] ?? 1)));

    $stmt = $conn->prepare(
        'SELECT id FROM store_products
         WHERE id = ? AND is_available = 1
         LIMIT 1'
    );

    $stmt->bind_param('i', $productId);
    $stmt->execute();

    $valid = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($valid) {
        $_SESSION['store_cart'][$productId] = min(
            99,
            (int)($_SESSION['store_cart'][$productId] ?? 0) + $qty
        );
    }

    header('Location: store.php?added=1');
    exit;
}

// GET PRODUCTS
$products = $conn->query(
    'SELECT id, name, description, price, image
     FROM store_products
     WHERE is_available = 1
     ORDER BY name'
);

$cartCount = array_sum(array_map('intval', $_SESSION['store_cart']));


// CUSTOMER ORDER STATUS
$myOrders = [];

if (tb_is_logged_in()) {
    $userId = (int)$_SESSION['tb_user_id'];

    $stmt = $conn->prepare("
        SELECT id, customer_name, fulfillment_method,
               delivery_address, total_amount, status, created_at
        FROM store_orders
        WHERE customer_user_id = ?
        ORDER BY created_at DESC
    ");

    $stmt->bind_param('i', $userId);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($order = $result->fetch_assoc()) {
        $myOrders[] = $order;
    }

    $stmt->close();
}


// IMAGE PATH HANDLER
function tb_store_get_image($storedImage, $productName)
{
    $storedImage = trim((string)$storedImage);

    $slug = strtolower(trim((string)$productName));
    $slug = preg_replace('/[^a-z0-9]+/', '_', $slug);
    $slug = trim($slug, '_');

    $fallback = 'store-images/' . $slug . '.webp';

    if (
        $storedImage !== '' &&
        preg_match('~^https?://~i', $storedImage)
    ) {
        return $storedImage;
    }

    $storedImage = str_replace('\\', '/', $storedImage);

    if ($storedImage !== '') {
        $relative = ltrim($storedImage, '/');

        if (strpos($relative, 'store-images/') !== 0) {
            $relative = 'store-images/' . basename($relative);
        }

        if (is_file(__DIR__ . '/' . $relative)) {
            return $relative;
        }
    }

    if (is_file(__DIR__ . '/' . $fallback)) {
        return $fallback;
    }

    if ($storedImage !== '') {
        return $relative;
    }

    return $fallback;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Our Shop | Tam-Bayan ng QCU</title>

<link rel="stylesheet" href="style.css">

<style>

/* MAIN SHOP */
.shop-wrap {
    max-width: 1150px;
    margin: 45px auto;
    padding: 0 22px;
    box-sizing: border-box;
}

/* HERO */
.shop-hero {
    padding: 42px;
    border-radius: 24px;
    background: linear-gradient(120deg, #f4effa, #f9edf5);
    margin-bottom: 30px;
}

.shop-hero h1 {
    font-size: clamp(2rem, 5vw, 3.2rem);
}

/* SHOP HEADER */
.shop-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

/* PRODUCT GRID */
.shop-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 20px;
    align-items: stretch;
}

/* PRODUCT CARD */
.shop-card {
    box-sizing: border-box;
    min-width: 0;
    height: 100%;
    display: flex;
    flex-direction: column;
    background: #fff;
    border: 1px solid #eee5f6;
    border-radius: 18px;
    padding: 14px;
    box-shadow: 0 8px 24px rgba(50, 30, 60, .05);
}

/* PRODUCT IMAGE */
.product-image {
    width: 100%;
    height: 190px;
    flex: 0 0 190px;
    overflow: hidden;
    border-radius: 12px;
    background: #f4effa;
}

.product-image img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
    border: none;
    border-radius: 12px;
}

/* PRODUCT NAME */
.shop-card h3 {
    margin: 14px 0 5px;
    line-height: 1.35;
    min-height: 2.7em;
}

/* DESCRIPTION */
.shop-card .product-description {
    margin: 0;
    min-height: 4.5em;
    line-height: 1.5;
    color: #77717e;
    display: -webkit-box;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 3;
    line-clamp: 3;
    overflow: hidden;
}

/* PRICE */
.shop-price {
    font-size: 1.15rem;
    font-weight: 800;
    color: #4e3868;
    margin: 12px 0;
}

/* ADD TO CART */
.shop-card form {
    display: flex;
    align-items: stretch;
    gap: 9px;
    width: 100%;
    margin-top: auto;
    padding-top: 12px;
}

.shop-card input[type="number"] {
    box-sizing: border-box;
    width: 65px;
    min-width: 65px;
    height: 42px;
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 9px;
}

.shop-card form button {
    flex: 1;
    min-width: 0;
    min-height: 42px;
    height: 42px;
    display: flex;
    align-items: center;
    justify-content: center;
    white-space: nowrap;
}

/* SUCCESS NOTICE */
.notice {
    padding: 12px 16px;
    background: #eef8ef;
    border-radius: 10px;
    margin-bottom: 18px;
}

/* CUSTOMER ORDER STATUS */
.customer-orders {
    margin-top: 55px;
    padding: 28px;
    background: #f9f6fc;
    border: 1px solid #eee5f6;
    border-radius: 22px;
}

.order-empty {
    background: #fff;
    border: 1px dashed #d9c9e8;
    border-radius: 15px;
    padding: 28px;
    text-align: center;
}

.customer-order-list {
    display: grid;
    gap: 15px;
}

.customer-order-card {
    background: #fff;
    border: 1px solid #eee5f6;
    border-radius: 16px;
    padding: 20px;
}

.customer-order-top,
.customer-order-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

.order-number {
    font-size: .8rem;
    font-weight: 700;
    color: #8064a2;
    letter-spacing: 1px;
}

.customer-order-card h3 {
    margin: 6px 0;
}

.customer-order-card small {
    color: #82758d;
}

.customer-order-card p {
    margin: 16px 0;
    color: #62576d;
}

.customer-order-bottom {
    border-top: 1px solid #eee5f6;
    padding-top: 15px;
    margin-top: 15px;
}

.customer-order-bottom a {
    color: #8064a2;
    font-weight: 700;
    text-decoration: none;
}

.order-status {
    display: inline-block;
    padding: 7px 13px;
    border-radius: 30px;
    background: #f4effa;
    color: #4e3868;
    font-size: .82rem;
    font-weight: 700;
}

.order-status.completed {
    background: #e8f5e9;
    color: #347044;
}

.order-status.cancelled {
    background: #fff0f0;
    color: #a33d3d;
}

/* TABLET */
@media (max-width: 950px) {
    .shop-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

/* MOBILE */
@media (max-width: 680px) {
    .shop-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .shop-card {
        padding: 10px;
    }

    .product-image {
        height: 155px;
        flex-basis: 155px;
    }

    .shop-card input[type="number"] {
        width: 55px;
        min-width: 55px;
    }

    .shop-card form {
        gap: 6px;
    }

    .shop-card form button {
        font-size: 12px;
    }

    .customer-orders {
        padding: 18px;
    }

    .customer-order-card {
        padding: 16px;
    }
}

/* SMALL MOBILE */
@media (max-width: 390px) {
    .shop-grid {
        grid-template-columns: 1fr;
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
        <a href="store.php" class="active">Our Shop</a>
        <a href="tambayan.php">Tambayan</a>
        <a href="my_orders.php">My Orders</a>
        <a href="store_cart.php">
            My Cart (<?= (int)$cartCount ?>)
        </a>
    </nav>

</header>


<main class="shop-wrap">

    <!-- SHOP HERO -->
    <section class="shop-hero">

        <span class="eyebrow">TAM-BAYAN SHOP</span>

        <h1>Order your favorites.</h1>

        <p>
            Browse our shop, add items to your cart,
            then choose delivery or pickup at checkout.
        </p>

        <p style="margin-top:18px">
            <a class="btn btn-primary" href="store_cart.php">
                View Cart · <?= (int)$cartCount ?> item(s)
            </a>
        </p>

    </section>


    <!-- ADDED NOTICE -->
    <?php if (isset($_GET['added'])): ?>

        <div class="notice">
            Added to your cart!
        </div>

    <?php endif; ?>


    <!-- SHOP TITLE -->
    <div class="shop-top">

        <h2>Shop Products</h2>

        <a href="store_cart.php">
            Go to checkout →
        </a>

    </div>


    <!-- PRODUCT GRID -->
    <div class="shop-grid">

        <?php if ($products && $products->num_rows > 0): ?>

            <?php while ($p = $products->fetch_assoc()): ?>

                <?php
                $imagePath = tb_store_get_image(
                    $p['image'] ?? '',
                    $p['name'] ?? ''
                );
                ?>

                <article class="shop-card">

                    <?php if ($imagePath !== ''): ?>

                        <div class="product-image">
                            <img
                                src="<?= tb_e($imagePath) ?>"
                                alt="<?= tb_e($p['name']) ?>"
                                loading="lazy"
                                onerror="this.parentElement.remove()"
                            >
                        </div>

                    <?php endif; ?>

                    <h3>
                        <?= tb_e($p['name']) ?>
                    </h3>

                    <p class="product-description">
                        <?= tb_e($p['description']) ?>
                    </p>

                    <p class="shop-price">
                        ₱<?= number_format((float)$p['price'], 2) ?>
                    </p>

                    <!-- ADD TO CART -->
                    <form method="post">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= tb_e(tb_csrf_token()) ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="add"
                        >

                        <input
                            type="hidden"
                            name="product_id"
                            value="<?= (int)$p['id'] ?>"
                        >

                        <label
                            class="sr-only"
                            for="qty-<?= (int)$p['id'] ?>"
                        >
                            Quantity
                        </label>

                        <input
                            id="qty-<?= (int)$p['id'] ?>"
                            type="number"
                            name="quantity"
                            min="1"
                            max="20"
                            value="1"
                        >

                        <button
                            class="btn btn-primary"
                            type="submit"
                        >
                            Add to Cart
                        </button>

                    </form>

                </article>

            <?php endwhile; ?>

        <?php else: ?>

            <p>
                No products are available yet.
                Please check back soon.
            </p>

        <?php endif; ?>

    </div>


    <!-- CUSTOMER ORDER STATUS -->
    <section class="customer-orders">

        <div class="shop-top">
            <div>
                <span class="eyebrow">YOUR PURCHASES</span>
                <h2>My Order Status</h2>
                <p>Track the progress of your shop orders.</p>
            </div>

            <a href="my_orders.php">View All Orders →</a>
        </div>

        <?php if (!tb_is_logged_in()): ?>

            <div class="order-empty">
                <h3>Log in to view your orders</h3>
                <p>Your order updates will appear here after you log in.</p>
                <a href="login.php" class="btn btn-primary">Log In</a>
            </div>

        <?php elseif (empty($myOrders)): ?>

            <div class="order-empty">
                <h3>No orders yet.</h3>
                <p>Your placed orders and their status will appear here.</p>
            </div>

        <?php else: ?>

            <div class="customer-order-list">

                <?php foreach ($myOrders as $order): ?>

                    <?php
                    $statusClass = strtolower(
                        str_replace(' ', '-', $order['status'])
                    );
                    ?>

                    <article class="customer-order-card">

                        <div class="customer-order-top">

                            <div>
                                <span class="order-number">
                                    ORDER #<?= (int)$order['id'] ?>
                                </span>

                                <h3>
                                    <?= tb_e($order['fulfillment_method']) ?>
                                </h3>

                                <small>
                                    <?= date(
                                        'M d, Y · h:i A',
                                        strtotime($order['created_at'])
                                    ) ?>
                                </small>
                            </div>

                            <span class="order-status <?= tb_e($statusClass) ?>">
                                <?= tb_e($order['status']) ?>
                            </span>

                        </div>

                        <?php if ($order['fulfillment_method'] === 'Delivery'): ?>

                            <p>
                                <strong>Delivery address:</strong>
                                <?= tb_e($order['delivery_address'] ?? '') ?>
                            </p>

                        <?php endif; ?>

                        <div class="customer-order-bottom">

                            <strong>
                                Total: ₱<?= number_format(
                                    (float)$order['total_amount'],
                                    2
                                ) ?>
                            </strong>

                            <a href="my_orders.php">
                                View Details →
                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

</main>

</body>
</html>
