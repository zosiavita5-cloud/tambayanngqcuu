<?php
session_start();
require_once "db.php";
require_once "auth.php";

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    if ($action === "add") {
        $productId = (int)($_POST["product_id"] ?? 0);
        $quantity = max(1, min(20, (int)($_POST["quantity"] ?? 1)));
        $check = $conn->prepare("SELECT id FROM store_products WHERE id = ? AND is_available = 1");
        $check->bind_param("i", $productId);
        $check->execute();
        $valid = $check->get_result()->fetch_assoc();
        $check->close();
        if ($valid) {
            $_SESSION["store_cart"][$productId] = min(99, (int)($_SESSION["store_cart"][$productId] ?? 0) + $quantity);
        }
        header("Location: store_cart.php");
        exit;
    }

    if ($action === "update") {
        foreach (($_POST["quantities"] ?? []) as $id => $qty) {
            $id = (int)$id;
            $qty = (int)$qty;
            if ($qty <= 0) {
                unset($_SESSION["store_cart"][$id]);
            } else {
                $_SESSION["store_cart"][$id] = min(99, $qty);
            }
        }
        header("Location: store_cart.php");
        exit;
    }

    if ($action === "checkout") {
        tb_require_login();
        $name = trim($_POST["customer_name"] ?? "");
        $contact = trim($_POST["contact_number"] ?? "");
        $note = trim($_POST["order_note"] ?? "");
        $cart = $_SESSION["store_cart"] ?? [];
        if ($name === "" || $contact === "" || !$cart) {
            $_SESSION["store_error"] = "Please complete your name and contact number and add at least one product.";
            header("Location: store_cart.php");
            exit;
        }

        $conn->begin_transaction();
        try {
            $ids = array_map("intval", array_keys($cart));
            $marks = implode(",", array_fill(0, count($ids), "?"));
            $types = str_repeat("i", count($ids));
            $stmt = $conn->prepare("SELECT id, name, price FROM store_products WHERE is_available = 1 AND id IN ($marks)");
            $stmt->bind_param($types, ...$ids);
            $stmt->execute();
            $result = $stmt->get_result();
            $validProducts = [];
            $total = 0;
            while ($row = $result->fetch_assoc()) {
                $qty = (int)$cart[$row["id"]];
                $subtotal = (float)$row["price"] * $qty;
                $total += $subtotal;
                $validProducts[] = [
                    "id" => (int)$row["id"],
                    "name" => $row["name"],
                    "price" => (float)$row["price"],
                    "qty" => $qty,
                    "subtotal" => $subtotal
                ];
            }
            $stmt->close();
            if (count($validProducts) !== count($cart)) {
                throw new Exception("One or more products are unavailable. Please review your cart.");
            }

            $orderStmt = $conn->prepare("INSERT INTO store_orders (customer_name, contact_number, order_note, total_amount, status) VALUES (?, ?, ?, ?, 'Pending')");
            $orderStmt->bind_param("sssd", $name, $contact, $note, $total);
            $orderStmt->execute();
            $orderId = $conn->insert_id;
            $orderStmt->close();

            $lineStmt = $conn->prepare("INSERT INTO store_order_items (order_id, product_id, product_name, unit_price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($validProducts as $item) {
                $lineStmt->bind_param("iisdid", $orderId, $item["id"], $item["name"], $item["price"], $item["qty"], $item["subtotal"]);
                $lineStmt->execute();
            }
            $lineStmt->close();
            $conn->commit();
            unset($_SESSION["store_cart"]);
            $_SESSION["store_last_order"] = $orderId;
            header("Location: store_success.php");
            exit;
        } catch (Throwable $err) {
            $conn->rollback();
            $_SESSION["store_error"] = $err->getMessage();
            header("Location: store_cart.php");
            exit;
        }
    }
}

$cart = $_SESSION["store_cart"] ?? [];
$products = [];
$total = 0;
if ($cart) {
    $ids = array_map("intval", array_keys($cart));
    $marks = implode(",", array_fill(0, count($ids), "?"));
    $types = str_repeat("i", count($ids));
    $stmt = $conn->prepare("SELECT id, name, price FROM store_products WHERE id IN ($marks)");
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $row["quantity"] = (int)$cart[$row["id"]];
        $row["subtotal"] = (float)$row["price"] * $row["quantity"];
        $total += $row["subtotal"];
        $products[] = $row;
    }
    $stmt->close();
}
$error = $_SESSION["store_error"] ?? "";
unset($_SESSION["store_error"]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Store Cart | Tam-Bayan ng QCU</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .cart-page{max-width:850px;margin:50px auto;padding:0 22px}
        .cart-panel{background:#fff;border:1px solid #f0dce8;border-radius:18px;padding:24px}
        .cart-row{display:grid;grid-template-columns:1fr 120px 120px;gap:12px;align-items:center;padding:15px 0;border-bottom:1px solid #eee}
        .cart-row input{width:70px;padding:9px;border:1px solid #ead6e2;border-radius:9px}
        .cart-total{text-align:right;font-weight:700;font-size:1.2rem;margin:22px 0}
        .checkout-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
        .checkout-grid input,.checkout-grid textarea{width:100%;box-sizing:border-box;padding:12px;border:1px solid #ead6e2;border-radius:10px;font:inherit}
        .checkout-grid textarea{grid-column:1/-1;min-height:75px}
        .wide{grid-column:1/-1}
        .error{background:#fff0f0;color:#9b3030;padding:12px;border-radius:10px;margin-bottom:14px}
        @media(max-width:600px){.cart-row{grid-template-columns:1fr 1fr}.cart-row .subtotal{grid-column:1/-1}.checkout-grid{grid-template-columns:1fr}}
    </style>
</head>
<body>
<header class="navbar">
    <a href="index.php" class="brand">✦ Tam-Bayan <span class="brand-qcu">ng QCU</span></a>
    <nav class="nav-links"><a href="store.php">Our Store</a><a href="index.php#tambayan">Tambayan</a></nav>
</header>
<main class="cart-page">
    <span class="eyebrow">YOUR SHOPPING BAG</span>
    <h1>My Store Cart</h1>
    <div class="cart-panel">
        <?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
        <?php if ($products): ?>
            <form method="POST" action="store_cart.php">
                <input type="hidden" name="action" value="update">
                <?php foreach ($products as $product): ?>
                    <div class="cart-row">
                        <strong><?= e($product["name"]) ?><br><small>₱<?= number_format($product["price"], 2) ?> each</small></strong>
                        <label>Qty <input type="number" name="quantities[<?= (int)$product["id"] ?>]" value="<?= $product["quantity"] ?>" min="0" max="99"></label>
                        <strong class="subtotal">₱<?= number_format($product["subtotal"], 2) ?></strong>
                    </div>
                <?php endforeach; ?>
                <div class="cart-total">Total: ₱<?= number_format($total, 2) ?></div>
                <button class="btn btn-primary" type="submit">Update Cart</button>
                <a class="btn btn-primary" href="store.php">Add More Drinks</a>
            </form>
            <hr style="border:0;border-top:1px solid #eee;margin:26px 0">
            <h2>Checkout Details</h2>
            <?php if (tb_is_logged_in()): ?>
            <p>Logged in as <strong><?= tb_e($_SESSION["tb_user_name"] ?? "") ?></strong>.</p>
            <form class="checkout-grid" method="POST" action="store_cart.php">
                <input type="hidden" name="action" value="checkout">
                <input type="text" name="customer_name" placeholder="Your name" value="<?= tb_e($_SESSION["tb_user_name"] ?? "") ?>" maxlength="120" required>
                <input type="tel" name="contact_number" placeholder="Contact number" maxlength="40" required>
                <textarea name="order_note" placeholder="Pickup details or order notes (optional)" maxlength="500"></textarea>
                <button class="btn btn-primary wide" type="submit">Place Order · ₱<?= number_format($total, 2) ?></button>
            </form>
            <?php else: ?>
            <p>You need to log in before placing your order.</p>
            <a class="btn btn-primary" href="login.php">Log in to continue</a>
            <a class="btn btn-primary" href="register.php">Create an account</a>
            <?php endif; ?>
            <p><small>Orders are saved as Pending. This version does not process online payments.</small></p>
        <?php else: ?>
            <h2>Your cart is empty.</h2>
            <p>Choose a drink from our store to get started.</p>
            <a class="btn btn-primary" href="store.php">Browse Our Store</a>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
<?php $conn->close(); ?>
