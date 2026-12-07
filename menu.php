<?php
session_start();
require_once "db.php";

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

$placeId = filter_input(INPUT_GET, "place_id", FILTER_VALIDATE_INT);
if (!$placeId || $placeId < 1) {
    http_response_code(400);
    exit("Invalid café.");
}

$placeStmt = $conn->prepare("SELECT id, name, address, image FROM places WHERE id = ? AND category = 'food' LIMIT 1");
$placeStmt->bind_param("i", $placeId);
$placeStmt->execute();
$place = $placeStmt->get_result()->fetch_assoc();
$placeStmt->close();

if (!$place) {
    http_response_code(404);
    exit("Café not found.");
}

$menuStmt = $conn->prepare(
    "SELECT id, name, description, price, image
     FROM cafe_menu_items
     WHERE place_id = ? AND is_available = 1
     ORDER BY name ASC"
);
$menuStmt->bind_param("i", $placeId);
$menuStmt->execute();
$menuItems = $menuStmt->get_result();
$cartCount = 0;
foreach (($_SESSION["cart"][$placeId] ?? []) as $qty) {
    $cartCount += (int)$qty;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($place["name"]) ?> Menu | Tam-Bayan ng QCU</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .order-page{max-width:1100px;margin:55px auto;padding:0 22px}
        .order-head{margin-bottom:28px}
        .order-head h1{font-family:'Playfair Display',serif;margin:8px 0}
        .menu-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:22px}
        .menu-card{background:#fff;border:1px solid #eee5ef;border-radius:18px;overflow:hidden;box-shadow:0 8px 24px rgba(50,30,60,.06)}
        .menu-card img,.menu-placeholder{width:100%;height:175px;object-fit:cover;display:grid;place-items:center;background:#f5eef7}
        .menu-info{padding:17px}
        .menu-info h3{margin:0 0 7px}
        .menu-desc{color:#777;min-height:40px}
        .menu-price{display:block;margin:12px 0;color:#76558e;font-weight:700;font-size:1.1rem}
        .menu-info form{display:flex;gap:9px;align-items:center;flex-wrap:wrap}
        .menu-info input{width:68px;padding:10px;border:1px solid #ddd;border-radius:10px}
        .order-btn{border:0;border-radius:20px;padding:11px 16px;background:#8064a2;color:#fff;font-weight:700;cursor:pointer}
        .top-actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:18px}
        .top-actions a{color:#76558e;font-weight:700;text-decoration:none}
        .empty-menu{padding:30px;background:#faf7fb;border-radius:16px}
    </style>
</head>
<body>
<header class="navbar">
    <a href="index.php" class="brand"><span class="brand-icon">✦</span> Tam-Bayan <span class="brand-qcu">ng QCU</span></a>
    <nav class="nav-links"><a href="index.php#tambayan">Explore</a><a href="cart.php?place_id=<?= (int)$placeId ?>">Cart (<?= $cartCount ?>)</a></nav>
</header>

<main class="order-page">
    <div class="order-head">
        <span class="eyebrow">CAFÉ MENU</span>
        <h1><?= e($place["name"]) ?></h1>
        <p><?= e($place["address"]) ?></p>
        <div class="top-actions">
            <a href="index.php#tambayan">← Back to cafés</a>
            <a href="cart.php?place_id=<?= (int)$placeId ?>">View Cart (<?= $cartCount ?>) →</a>
        </div>
    </div>

    <?php if ($menuItems->num_rows > 0): ?>
        <div class="menu-grid">
            <?php while ($item = $menuItems->fetch_assoc()): ?>
                <article class="menu-card">
                    <?php if (!empty($item["image"])): ?>
                        <img src="menu-images/<?= e(basename($item["image"])) ?>" alt="<?= e($item["name"]) ?>" loading="lazy">
                    <?php else: ?>
                        <div class="menu-placeholder">✧<br><small>MENU ITEM</small></div>
                    <?php endif; ?>
                    <div class="menu-info">
                        <h3><?= e($item["name"]) ?></h3>
                        <p class="menu-desc"><?= e($item["description"] ?: "A delicious pick from this café.") ?></p>
                        <span class="menu-price">₱<?= number_format((float)$item["price"], 2) ?></span>
                        <form method="POST" action="cart.php">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="place_id" value="<?= (int)$placeId ?>">
                            <input type="hidden" name="item_id" value="<?= (int)$item["id"] ?>">
                            <label>
                                <span class="sr-only">Quantity</span>
                                <input type="number" name="quantity" value="1" min="1" max="20" required>
                            </label>
                            <button class="order-btn" type="submit">Add to Cart +</button>
                        </form>
                    </div>
                </article>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="empty-menu">
            <h2>Menu coming soon!</h2>
            <p>This café's menu has not been added yet. Please check back later.</p>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
<?php
$menuStmt->close();
$conn->close();
?>
