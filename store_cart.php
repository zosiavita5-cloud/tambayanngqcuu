
<?php
require_once 'db.php';
require_once 'auth.php';
tb_require_login();

if (empty($_SESSION['store_cart']) || !is_array($_SESSION['store_cart'])) {
    $_SESSION['store_cart'] = [];
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    tb_verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update') {
        foreach (($_POST['quantities'] ?? []) as $id => $qty) {
            $id = (int)$id;
            $qty = (int)$qty;

            if ($qty <= 0) {
                unset($_SESSION['store_cart'][$id]);
            } else {
                $_SESSION['store_cart'][$id] = min(99, $qty);
            }
        }

        header('Location: store_cart.php');
        exit;
    }

    if ($action === 'checkout') {
        $name = trim($_POST['customer_name'] ?? '');
        $contact = trim($_POST['contact_number'] ?? '');
        $method = $_POST['fulfillment_method'] ?? 'Pickup';
        $address = trim($_POST['delivery_address'] ?? '');
        $note = trim($_POST['order_note'] ?? '');
        $cart = $_SESSION['store_cart'];

        if (
            $name === '' ||
            $contact === '' ||
            !$cart ||
            !in_array($method, ['Pickup', 'Delivery'], true) ||
            ($method === 'Delivery' && $address === '')
        ) {
            $error = 'Please complete your name, contact number, cart, delivery method, and delivery address when choosing Delivery.';
        } else {
            $conn->begin_transaction();

            try {
                $ids = array_values(array_filter(
                    array_map('intval', array_keys($cart)),
                    fn($v) => $v > 0
                ));

                if (!$ids) {
                    throw new Exception('Your cart is empty.');
                }

                $marks = implode(',', array_fill(0, count($ids), '?'));
                $types = str_repeat('i', count($ids));

                $stmt = $conn->prepare("SELECT id,name,price FROM store_products WHERE is_available=1 AND id IN ($marks)");
                $stmt->bind_param($types, ...$ids);
                $stmt->execute();
                $res = $stmt->get_result();

                $items = [];
                $total = 0.0;

                while ($row = $res->fetch_assoc()) {
                    $qty = max(1, min(99, (int)$cart[$row['id']]));
                    $sub = (float)$row['price'] * $qty;
                    $total += $sub;

                    $items[] = [
                        'id' => (int)$row['id'],
                        'name' => $row['name'],
                        'price' => (float)$row['price'],
                        'qty' => $qty,
                        'subtotal' => $sub
                    ];
                }

                $stmt->close();

                if (count($items) !== count($ids)) {
                    throw new Exception('One or more products are no longer available. Please review your cart.');
                }

                $userId = (int)$_SESSION['tb_user_id'];
                $addressToSave = $method === 'Delivery' ? $address : null;

                $order = $conn->prepare("
                    INSERT INTO store_orders
                    (customer_user_id,customer_name,contact_number,fulfillment_method,delivery_address,order_note,total_amount,status)
                    VALUES (?,?,?,?,?,?,?,'Pending')
                ");

                $order->bind_param(
                    'isssssd',
                    $userId,
                    $name,
                    $contact,
                    $method,
                    $addressToSave,
                    $note,
                    $total
                );

                $order->execute();
                $orderId = $conn->insert_id;
                $order->close();

                $line = $conn->prepare('
                    INSERT INTO store_order_items
                    (order_id,product_id,product_name,unit_price,quantity,subtotal)
                    VALUES (?,?,?,?,?,?)
                ');

                foreach ($items as $it) {
                    $line->bind_param(
                        'iisdid',
                        $orderId,
                        $it['id'],
                        $it['name'],
                        $it['price'],
                        $it['qty'],
                        $it['subtotal']
                    );

                    $line->execute();
                }

                $line->close();
                $conn->commit();

                $_SESSION['store_cart'] = [];
                $_SESSION['store_last_order'] = $orderId;

                header('Location: store_success.php');
                exit;

            } catch (Throwable $ex) {
                $conn->rollback();
                $error = 'Unable to place your order: ' . $ex->getMessage();
            }
        }
    }
}

$items = [];
$total = 0.0;

if ($_SESSION['store_cart']) {
    $ids = array_values(array_filter(
        array_map('intval', array_keys($_SESSION['store_cart'])),
        fn($v) => $v > 0
    ));

    if ($ids) {
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $types = str_repeat('i', count($ids));

        // Added image column so cart can display product images.
        $stmt = $conn->prepare("SELECT id,name,price,image FROM store_products WHERE id IN ($marks)");
        $stmt->bind_param($types, ...$ids);
        $stmt->execute();
        $res = $stmt->get_result();

        while ($p = $res->fetch_assoc()) {
            $p['quantity'] = (int)$_SESSION['store_cart'][$p['id']];
            $p['subtotal'] = (float)$p['price'] * $p['quantity'];
            $total += $p['subtotal'];
            $items[] = $p;
        }

        $stmt->close();
    }
}

$prefillName = $_SESSION['tb_user_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>My Shop Cart | Tam-Bayan ng QCU</title>
<link rel="stylesheet" href="style.css">

<style>
.cart-page{max-width:900px;margin:45px auto;padding:0 22px}
.cart-panel{background:#fff;border:1px solid #eee5ef;border-radius:18px;padding:24px;box-shadow:0 8px 24px rgba(50,30,60,.06)}
.cart-row{display:grid;grid-template-columns:1fr auto auto;gap:16px;align-items:center;padding:15px 0;border-bottom:1px solid #eee}
.cart-row input{width:75px;padding:9px;border:1px solid #ddd;border-radius:9px}
.cart-total{font-size:1.25rem;font-weight:700;text-align:right;margin:22px 0}
.checkout-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.checkout-grid input,.checkout-grid textarea,.checkout-grid select{width:100%;padding:12px;border:1px solid #ddd;border-radius:10px;font:inherit}
.checkout-grid textarea,.wide{grid-column:1/-1}
.checkout-grid textarea{min-height:85px}
.cart-error{background:#fff0f0;color:#9b3030;padding:12px;border-radius:10px;margin-bottom:16px}
.cart-actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:18px}
.cart-product-info{display:flex;align-items:center;gap:12px;min-width:0}
.cart-product-image{width:85px;height:85px;object-fit:cover;border-radius:12px;background:#f4effa;flex-shrink:0}
.cart-image-placeholder{width:85px;height:85px;display:grid;place-items:center;background:#f4effa;border-radius:12px;font-size:2rem;flex-shrink:0}
@media(max-width:600px){
    .cart-row{grid-template-columns:1fr auto}
    .cart-row .line-total{grid-column:1/-1}
    .checkout-grid{grid-template-columns:1fr}
    .cart-product-image,.cart-image-placeholder{width:68px;height:68px}
}
</style>
</head>

<body>

<header class="navbar">
    <a href="index.php" class="brand">Tam-Bayan <span class="brand-qcu">ng QCU</span></a>
    <nav class="nav-links">
        <a href="store.php">Our Shop</a>
        <a href="tambayan.php">Tambayan</a>
    </nav>
</header>

<main class="cart-page">
    <span class="eyebrow">YOUR SHOP ORDER</span>
    <h1>My Cart</h1>

    <div class="cart-panel">

        <?php if ($error): ?>
            <div class="cart-error"><?= tb_e($error) ?></div>
        <?php endif; ?>

        <?php if ($items): ?>

            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= tb_e(tb_csrf_token()) ?>">
                <input type="hidden" name="action" value="update">

                <?php foreach ($items as $it): ?>

                    <?php
                    $cartImage = trim($it['image'] ?? '');

                    if (
                        $cartImage !== '' &&
                        !preg_match('~^(https?://|/)~i', $cartImage) &&
                        strpos($cartImage, '/') === false
                    ) {
                        $cartImage = 'store-images/' . $cartImage;
                    }
                    ?>

                    <div class="cart-row">

                        <div class="cart-product-info">

                            <?php if ($cartImage !== ''): ?>
                                <img
                                    class="cart-product-image"
                                    src="<?= tb_e($cartImage) ?>"
                                    alt="<?= tb_e($it['name']) ?>"
                                    onerror="this.style.display='none';this.nextElementSibling.style.display='grid'"
                                >
                                <div class="cart-image-placeholder" style="display:none">☕</div>
                            <?php else: ?>
                                <div class="cart-image-placeholder">☕</div>
                            <?php endif; ?>

                            <div>
                                <strong><?= tb_e($it['name']) ?></strong>
                                <br>
                                <small>₱<?= number_format((float)$it['price'],2) ?> each</small>
                            </div>

                        </div>

                        <label>
                            Qty
                            <input
                                type="number"
                                name="quantities[<?= (int)$it['id'] ?>]"
                                min="0"
                                max="99"
                                value="<?= (int)$it['quantity'] ?>"
                            >
                        </label>

                        <div class="line-total">
                            ₱<?= number_format($it['subtotal'],2) ?>
                        </div>

                    </div>

                <?php endforeach; ?>

                <div class="cart-total">
                    Total: ₱<?= number_format($total,2) ?>
                </div>

                <button class="btn btn-primary" type="submit">Update Cart</button>
                <a class="btn btn-primary" href="store.php">Add More Items</a>
            </form>

            <hr style="margin:28px 0;border:0;border-top:1px solid #eee">

            <h2>Checkout Details</h2>

            <form method="post" class="checkout-grid">

                <input type="hidden" name="csrf_token" value="<?= tb_e(tb_csrf_token()) ?>">
                <input type="hidden" name="action" value="checkout">

                <input
                    name="customer_name"
                    maxlength="120"
                    placeholder="Full name"
                    value="<?= tb_e($prefillName) ?>"
                    required
                >

                <input
                    type="tel"
                    name="contact_number"
                    maxlength="40"
                    placeholder="Contact number"
                    required
                >

                <label class="wide">
                    Fulfillment method
                    <select name="fulfillment_method" id="fulfillment" required>
                        <option value="Pickup">Pickup</option>
                        <option value="Delivery">Delivery</option>
                    </select>
                </label>

                <div class="wide" id="addressWrap" hidden>
                    <label for="delivery_address">Complete delivery address</label>
                    <textarea
                        id="delivery_address"
                        name="delivery_address"
                        maxlength="1000"
                        placeholder="House/Unit, Street, Barangay, City, Province"
                    ></textarea>
                </div>

                <textarea
                    name="order_note"
                    placeholder="Order note / instructions (optional)"
                    maxlength="500"
                ></textarea>

                <button class="btn btn-primary wide" type="submit">
                    Place Shop Order · ₱<?= number_format($total,2) ?>
                </button>

            </form>

            <p style="margin-top:12px">
                <small>Your order will be saved and start with Pending status. The shop admin will process it.</small>
            </p>

        <?php else: ?>

            <h2>Your cart is empty.</h2>
            <p>Add products from Our Shop to start your order.</p>
            <a class="btn btn-primary" href="store.php">Browse Our Shop</a>

        <?php endif; ?>

    </div>
</main>

<script>
const method = document.getElementById('fulfillment');
const wrap = document.getElementById('addressWrap');
const address = document.getElementById('delivery_address');

function syncAddress() {
    if (!method) return;

    const delivery = method.value === 'Delivery';
    wrap.hidden = !delivery;
    address.required = delivery;
}

if (method) {
    method.addEventListener('change', syncAddress);
    syncAddress();
}
</script>

</body>
</html>
