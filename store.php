<?php
session_start();
require_once "db.php";

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

$sql = "SELECT id, name, description, price, image FROM store_products WHERE is_available = 1 ORDER BY name ASC";
$products = $conn->query($sql);
$cartCount = 0;
foreach (($_SESSION["store_cart"] ?? []) as $qty) {
    $cartCount += (int)$qty;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Store | Tam-Bayan ng QCU</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .store-page{max-width:1120px;margin:48px auto;padding:0 22px}
        .store-heading{margin-bottom:28px}
        .store-heading h1{font-family:'Playfair Display',serif;margin:8px 0}
        .store-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:22px}
        .product-card{background:#fff;border:1px solid #f0dce8;border-radius:18px;overflow:hidden;box-shadow:0 8px 24px rgba(90,35,65,.07)}
        .product-card img{width:100%;height:220px;object-fit:cover;display:block}
        .product-info{padding:17px}
        .product-info h3{margin:0 0 7px}
        .product-info p{color:#777;min-height:42px}
        .product-price{display:block;color: #4e3868;font-weight:700;font-size:1.12rem;margin:12px 0}
        .product-form{display:flex;gap:9px;align-items:center}
        .product-form input{width:64px;padding:10px;border:1px solid #ead6e2;border-radius:10px}
        .store-add{border:0;border-radius:22px;padding:11px 15px; background: #4e3868;color:white;font-weight:700;cursor:pointer}
        .store-top{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;margin-bottom:22px}
        .store-top a{color: #4e3868;text-decoration:none;font-weight:700}
        .store-note{background:#fff4f8;border:1px solid #f1d8e4;border-radius:14px;padding:14px 16px;margin-bottom:22px}
    </style>
</head>
<body>
<header class="navbar">
    <a href="index.php" class="brand">Tam-Bayan <span class="brand-qcu">ng QCU</span></a>
    <nav class="nav-links">
        <a href="index.php">Home</a>
        <a href="store.php">Our Store</a>
        <a href="index.php#tambayan">Tambayan</a>
        <a href="store_cart.php">My Cart (<?= $cartCount ?>)</a>
    </nav>
</header>
<main class="store-page">
    <div class="store-top">
        <div class="store-heading">
            <h1>Our Store</h1>
        </div>
        <a href="store_cart.php">View My Cart (<?= $cartCount ?>) →</a>
    </div>
    <?php if ($products && $products->num_rows > 0): ?>
        <div class="store-grid">
            <?php while ($product = $products->fetch_assoc()): ?>
                <article class="product-card">
                    <?php if (!empty($product["image"])): ?>
                        <img src="store-images/<?= e(basename($product["image"])) ?>" alt="<?= e($product["name"]) ?>" loading="lazy">
                    <?php endif; ?>
                    <div class="product-info">
                        <h3><?= e($product["name"]) ?></h3>
                        <span class="product-price">₱<?= number_format((float)$product["price"], 2) ?></span>
                        <form class="product-form" method="POST" action="store_cart.php">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="product_id" value="<?= (int)$product["id"] ?>">
                            <input type="number" name="quantity" value="1" min="1" max="20" required aria-label="Quantity">
                            <button class="store-add" type="submit">Add to Cart +</button>
                        </form>
                    </div>
                </article>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <p>Our store is preparing its menu. Please check back soon.</p>
    <?php endif; ?>
</main>
</body>
</html>
<?php $conn->close(); ?>
