
<?php
session_start();
require_once "db.php";

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

// PRODUCT IMAGE MAPPING
function getProductImage($product) {

    $imageName = trim($product["image"] ?? "");

    $imageMap = [
        "chocolate frappe" => "chocolate_frappe.jpg",
        "iced caramel latte" => "iced_caramel_latte.jpg",
        "iced matcha latte" => "iced_matcha_latte.jpg",
        "strawberry milk" => "strawberry_milk.jpg",
        "classic milk tea" => "milktea.jpg",
        "iced coffee" => "iced-coffee.jpg",
        "burger" => "burger.jpg",
        "french fries" => "fries.jpg"
    ];

    // Use database image filename first
    if (!empty($imageName)) {
        $imageName = basename($imageName);
    } else {
        $productName = strtolower(trim($product["name"] ?? ""));
        $imageName = $imageMap[$productName] ?? "";
    }

    if (empty($imageName)) {
        return "";
    }

    // Check store-images folder first
    $folders = ["store-images", "images"];

    foreach ($folders as $folder) {

        $filePath = __DIR__ . "/" . $folder . "/" . $imageName;

        if (is_file($filePath)) {
            return $folder . "/" . rawurlencode($imageName);
        }
    }

    // Try mapped filename if database filename does not exist
    $productName = strtolower(trim($product["name"] ?? ""));
    $mappedImage = $imageMap[$productName] ?? "";

    if (!empty($mappedImage) && $mappedImage !== $imageName) {

        foreach ($folders as $folder) {

            $filePath = __DIR__ . "/" . $folder . "/" . $mappedImage;

            if (is_file($filePath)) {
                return $folder . "/" . rawurlencode($mappedImage);
            }
        }
    }

    return "";
}

// GET AVAILABLE PRODUCTS
$sql = "SELECT id, name, description, price, image
        FROM store_products
        WHERE is_available = 1
        ORDER BY name ASC";

$products = $conn->query($sql);

// COUNT CART ITEMS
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

<style>

* {
    box-sizing: border-box;
}

body {
    font-family: 'DM Sans', sans-serif;
    background: #faf8fc;
    margin: 0;
    color: #4e3868;
}

.store-page {
    max-width: 1250px;
    margin: 48px auto;
    padding: 0 22px;
}

.store-heading {
    margin-bottom: 28px;
}

.store-heading h1 {
    font-family: 'Playfair Display', serif;
    color: #4e3868;
    font-size: 36px;
    margin: 8px 0;
}

.store-heading p {
    color: #777;
}

.store-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 25px;
}

.store-top a {
    color: #4e3868;
    text-decoration: none;
    font-weight: 700;
}

.store-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
    gap: 22px;
}

.product-card {
    background: white;
    border: 1px solid #f0dce8;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 8px 24px rgba(90,35,65,.07);
    transition: transform .2s ease;
}

.product-card:hover {
    transform: translateY(-5px);
}

/* PRODUCT IMAGE */

.product-image-container {
    width: 100%;
    height: 220px;
    overflow: hidden;
    background: #f2eaf5;
}

.product-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.no-image {
    width: 100%;
    height: 100%;
    display: flex;
    justify-content: center;
    align-items: center;
    color: #999;
    font-size: 14px;
    background: #f2eaf5;
}

/* PRODUCT DETAILS */

.product-info {
    padding: 17px;
}

.product-info h3 {
    color: #4e3868;
    margin: 0 0 7px;
    font-family: 'Playfair Display', serif;
    font-size: 19px;
}

.product-info p {
    color: #777;
    font-size: 14px;
    line-height: 1.6;
    min-height: 42px;
}

.product-price {
    display: block;
    color: #4e3868;
    font-weight: 700;
    font-size: 1.12rem;
    margin: 12px 0;
}

/* ADD TO CART */

.product-form {
    display: flex;
    gap: 9px;
    align-items: center;
}

.product-form input {
    width: 64px;
    padding: 10px;
    border: 1px solid #ead6e2;
    border-radius: 10px;
}

.store-add {
    flex: 1;
    border: 0;
    border-radius: 22px;
    padding: 11px 15px;
    background: #4e3868;
    color: white;
    font-weight: 700;
    cursor: pointer;
    transition: .2s;
}

.store-add:hover {
    background: #362449;
}

.store-note {
    background: #fff4f8;
    border: 1px solid #f1d8e4;
    border-radius: 14px;
    padding: 14px 16px;
    margin-bottom: 22px;
    color: #704d68;
}

.empty-store {
    text-align: center;
    padding: 45px 20px;
    background: white;
    border-radius: 18px;
    color: #777;
}

/* MOBILE */

@media (max-width: 600px) {

    .store-heading h1 {
        font-size: 29px;
    }

    .store-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .product-image-container {
        height: 145px;
    }

    .product-info {
        padding: 12px;
    }

    .product-form {
        flex-wrap: wrap;
    }

    .store-add {
        width: 100%;
    }
}

</style>

</head>

<body>

<main class="store-page">

    <div class="store-top">

        <div class="store-heading">

            <h1>Our Store</h1>

            <p>
                Grab your favorite snacks and drinks while enjoying your vacant time!
            </p>

        </div>

        <a href="store_cart.php">
            View My Cart (<?= $cartCount ?>) →
        </a>

    </div>

    <div class="store-note">
        Find your favorite drinks and snacks here.
        Choose your items and add them to your cart!
    </div>

    <?php if ($products && $products->num_rows > 0): ?>

        <div class="store-grid">

            <?php while ($product = $products->fetch_assoc()): ?>

                <?php
                    $imagePath = getProductImage($product);
                ?>

                <article class="product-card">

                    <div class="product-image-container">

                        <?php if (!empty($imagePath)): ?>

                            <img
                                src="<?= e($imagePath) ?>"
                                alt="<?= e($product["name"]) ?>"
                                class="product-image"
                                loading="lazy"
                                onerror="this.parentElement.innerHTML='<div class=\'no-image\'>Image not available</div>';"
                            >

                        <?php else: ?>

                            <div class="no-image">
                                Image not available
                            </div>

                        <?php endif; ?>

                    </div>

                    <div class="product-info">

                        <h3>
                            <?= e($product["name"]) ?>
                        </h3>

                        <p>
                            <?= e($product["description"]) ?>
                        </p>

                        <span class="product-price">
                            ₱<?= number_format((float)$product["price"], 2) ?>
                        </span>

                        <form
                            class="product-form"
                            method="POST"
                            action="store_cart.php"
                        >

                            <input
                                type="hidden"
                                name="action"
                                value="add"
                            >

                            <input
                                type="hidden"
                                name="product_id"
                                value="<?= (int)$product["id"] ?>"
                            >

                            <input
                                type="number"
                                name="quantity"
                                value="1"
                                min="1"
                                max="20"
                                required
                                aria-label="Quantity"
                            >

                            <button
                                class="store-add"
                                type="submit"
                            >
                                Add to Cart +
                            </button>

                        </form>

                    </div>

                </article>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="empty-store">

            <h2>Our Store is Preparing!</h2>

            <p>
                Please check back soon for our available drinks and snacks.
            </p>

        </div>

    <?php endif; ?>

</main>

</body>
</html>

<?php
$conn->close();
?>
