<?php
session_start();
require_once "db.php";

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

$placeId = (int)($_POST["place_id"] ?? $_GET["place_id"] ?? 0);
if ($placeId < 1) {
    http_response_code(400);
    exit("Invalid café.");
}

$placeStmt = $conn->prepare("SELECT id, name FROM places WHERE id = ? AND category = 'food' LIMIT 1");
$placeStmt->bind_param("i", $placeId);
$placeStmt->execute();
$place = $placeStmt->get_result()->fetch_assoc();
$placeStmt->close();
if (!$place) {
    http_response_code(404);
    exit("Café not found.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    if ($action === "add") {
        $itemId = (int)($_POST["item_id"] ?? 0);
        $quantity = max(1, min(20, (int)($_POST["quantity"] ?? 1)));
        $check = $conn->prepare("SELECT id FROM cafe_menu_items WHERE id = ? AND place_id = ? AND is_available = 1");
        $check->bind_param("ii", $itemId, $placeId);
        $check->execute();
        $validItem = $check->get_result()->fetch_assoc();
        $check->close();
        if ($validItem) {
            $_SESSION["cart"][$placeId][$itemId] = min(99, (int)($_SESSION["cart"][$placeId][$itemId] ?? 0) + $quantity);
        }
        header("Location: cart.php?place_id=" . $placeId);
        exit;
    }

    if ($action === "update") {
        foreach (($_POST["quantities"] ?? []) as $itemId => $qty) {
            $itemId = (int)$itemId;
            $qty = (int)$qty;
            if ($qty <= 0) {
                unset($_SESSION["cart"][$placeId][$itemId]);
            } else {
                $_SESSION["cart"][$placeId][$itemId] = min(99, $qty);
            }
        }
        header("Location: cart.php?place_id=" . $placeId);
        exit;
    }

    if ($action === "remove") {
        $itemId = (int)($_POST["item_id"] ?? 0);
        unset($_SESSION["cart"][$placeId][$itemId]);
        header("Location: cart.php?place_id=" . $placeId);
        exit;
    }

    if ($action === "checkout") {
        $customerName = trim($_POST["customer_name"] ?? "");
        $contactNumber = trim($_POST["contact_number"] ?? "");
        $pickupNote = trim($_POST["pickup_note"] ?? "");
        $cart = $_SESSION["cart"][$placeId] ?? [];

        if ($customerName === "" || $contactNumber === "" || empty($cart)) {
            $_SESSION["checkout_error"] = "Please enter your name and contact number, and make sure your cart has items.";
            header("Location: cart.php?place_id=" . $placeId);
            exit;
        }

        $conn->begin_transaction();
        try {
            $itemIds = array_map("intval", array_keys($cart));
            $placeholders = implode(",", array_fill(0, count($itemIds), "?"));
            $types = str_repeat("i", count($itemIds) + 1);
            $params = array_merge([$placeId], $itemIds);
            $sql = "SELECT id, name, price FROM cafe_menu_items WHERE place_id = ? AND is_available = 1 AND id IN ($placeholders)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();

            $validItems = [];
            $total = 0;
            while ($row = $result->fetch_assoc()) {
                $qty = (int)$cart[$row["id"]];
                $subtotal = (float)$row["price"] * $qty;
                $total += $subtotal;
                $validItems[] = [
                    "id" => (int)$row["id"],
                    "name" => $row["name"],
                    "price" => (float)$row["price"],
                    "quantity" => $qty,
                    "subtotal" => $subtotal
                ];
            }
            $stmt->close();

            if (count($validItems) !== count($cart)) {
                throw new Exception("Some menu items are no longer available. Please review your cart.");
            }

            $orderStmt = $conn->prepare(
                "INSERT INTO cafe_orders (place_id, customer_name, contact_number, pickup_note, total_amount, status)
                 VALUES (?, ?, ?, ?, ?, 'Pending')"
            );
            $orderStmt->bind_param("isssd", $placeId, $customerName, $contactNumber, $pickupNote, $total);
            $orderStmt->execute();
            $orderId = $conn->insert_id;
            $orderStmt->close();

            $lineStmt = $conn->prepare(
                "INSERT INTO cafe_order_items (order_id, menu_item_id, item_name, unit_price, quantity, subtotal)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            foreach ($validItems as $item) {
                $lineStmt->bind_param(
                    "iisdid",
                    $orderId,
                    $item["id"],
                    $item["name"],
                    $item["price"],
                    $item["quantity"],
                    $item["subtotal"]
                );
                $lineStmt->execute();
            }
            $lineStmt->close();

            $conn->commit();
            unset($_SESSION["cart"][$placeId]);
            $_SESSION["last_order_id"] = $orderId;
            header("Location: order_success.php");
            exit;
        } catch (Throwable $error) {
            $conn->rollback();
            $_SESSION["checkout_error"] = $error->getMessage();
            header("Location: cart.php?place_id=" . $placeId);
            exit;
        }
    }
}

$cart = $_SESSION["cart"][$placeId] ?? [];
$items = [];
$total = 0.0;
if ($cart) {
    $ids = array_map("intval", array_keys($cart));
    $marks = implode(",", array_fill(0, count($ids), "?"));
    $types = str_repeat("i", count($ids) + 1);
    $params = array_merge([$placeId], $ids);
    $stmt = $conn->prepare("SELECT id, name, price FROM cafe_menu_items WHERE place_id = ? AND id IN ($marks)");
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $row["quantity"] = (int)$cart[$row["id"]];
        $row["subtotal"] = (float)$row["price"] * $row["quantity"];
        $total += $row["subtotal"];
        $items[] = $row;
    }
    $stmt->close();
}
$error = $_SESSION["checkout_error"] ?? "";
unset($_SESSION["checkout_error"]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart | Tam-Bayan ng QCU</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .cart-page{max-width:850px;margin:55px auto;padding:0 22px}
        .cart-panel{background:#fff;border:1px solid #eee5ef;border-radius:18px;padding:24px;box-shadow:0 8px 24px rgba(50,30,60,.06)}
        .cart-row{display:grid;grid-template-columns:1fr auto auto;gap:16px;align-items:center;padding:15px 0;border-bottom:1px solid #eee}
        .cart-row input{width:75px;padding:9px;border:1px solid #ddd;border-radius:9px}
        .cart-total{font-size:1.25rem;font-weight:700;text-align:right;margin:22px 0}
        .checkout-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
        .checkout-grid input,.checkout-grid textarea{width:100%;padding:12px;border:1px solid #ddd;border-radius:10px;font:inherit;box-sizing:border-box}
        .checkout-grid textarea{grid-column:1/-1;min-height:80px}
        .wide{grid-column:1/-1}
        .cart-error{background:#fff0f0;color:#9b3030;padding:12px;border-radius:10px;margin-bottom:16px}
        .cart-actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:18px}
        @media(max-width:600px){.cart-row{grid-template-columns:1fr auto}.cart-row .line-total{grid-column:1/-1}.checkout-grid{grid-template-columns:1fr}}
    </style>
</head>
<body>
<header class="navbar">
    <a href="index.php" class="brand"><span class="brand-icon">✦</span> Tam-Bayan <span class="brand-qcu">ng QCU</span></a>
    <nav class="nav-links"><a href="menu.php?place_id=<?= $placeId ?>">Menu</a><a href="index.php#tambayan">Explore</a></nav>
</header>
<main class="cart-page">
    <span class="eyebrow">YOUR ORDER</span>
    <h1><?= e($place["name"]) ?> — Cart</h1>
    <div class="cart-panel">
        <?php if ($error): ?><div class="cart-error"><?= e($error) ?></div><?php endif; ?>

        <?php if ($items): ?>
            <form method="POST" action="cart.php">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="place_id" value="<?= $placeId ?>">
                <?php foreach ($items as $item): ?>
                    <div class="cart-row">
                        <div><strong><?= e($item["name"]) ?></strong><br><small>₱<?= number_format((float)$item["price"], 2) ?> each</small></div>
                        <label>Qty <input type="number" min="0" max="99" name="quantities[<?= (int)$item["id"] ?>]" value="<?= (int)$item["quantity"] ?>"></label>
                        <div class="line-total">₱<?= number_format($item["subtotal"], 2) ?></div>
                    </div>
                <?php endforeach; ?>
                <div class="cart-total">Total: ₱<?= number_format($total, 2) ?></div>
                <div class="cart-actions">
                    <button class="btn btn-primary" type="submit">Update Cart</button>
                    <a class="btn btn-primary" href="menu.php?place_id=<?= $placeId ?>">Add More Items</a>
                </div>
            </form>

            <hr style="margin:28px 0;border:0;border-top:1px solid #eee">
            <h2>Customer Details</h2>
            <form method="POST" action="cart.php" class="checkout-grid">
                <input type="hidden" name="action" value="checkout">
                <input type="hidden" name="place_id" value="<?= $placeId ?>">
                <input type="text" name="customer_name" placeholder="Your name" maxlength="120" required>
                <input type="tel" name="contact_number" placeholder="Contact number" maxlength="40" required>
                <textarea name="pickup_note" placeholder="Pickup note or special instructions (optional)" maxlength="500"></textarea>
                <button class="btn btn-primary wide" type="submit">Place Order · ₱<?= number_format($total, 2) ?></button>
            </form>
            <p><small>Submitting this form records your order as Pending. Confirm pickup and payment arrangements with the café.</small></p>
        <?php else: ?>
            <h2>Your cart is empty.</h2>
            <p>Add food or drinks from this café's menu to start an order.</p>
            <a class="btn btn-primary" href="menu.php?place_id=<?= $placeId ?>">Browse Menu</a>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
<?php $conn->close(); ?>
