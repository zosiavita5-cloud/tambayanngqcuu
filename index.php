
<?php
// Start session if not yet active
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// User information
$name = $_SESSION['tb_user_name'] ?? '';
$loggedIn = !empty($_SESSION['tb_user_id']);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Home | Tam-Bayan ng QCU</title>

    <!-- Main Stylesheet -->
    <link rel="stylesheet" href="style.css">

    <style>
        /* =========================
           HOME PAGE LAYOUT
        ========================= */

        .home-wrap {
            max-width: 1180px;
            margin: 0 auto;
            padding: 35px 22px 70px;
        }

        .welcome-strip {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 18px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }

        /* =========================
           FEATURED SHOP SECTION
        ========================= */

        .shop-feature {
            position: relative;
            overflow: hidden;
            border-radius: 28px;
            padding: clamp(30px, 6vw, 68px);
            background: linear-gradient(
                120deg,
                #4e3868 0%,
                #8064a2 58%,
                #b18bb0 100%
            );
            color: #fff;
            box-shadow: 0 18px 45px rgba(78, 56, 104, .2);
        }

        .shop-feature::after {
            content: '✦';
            position: absolute;
            right: 7%;
            top: 4%;
            font-size: clamp(100px, 18vw, 220px);
            opacity: .12;
        }

        .shop-feature h1 {
            color: #fff;
            max-width: 720px;
            font-size: clamp(2.5rem, 6vw, 4.5rem);
        }

        .shop-feature p {
            color: #f6effb;
            max-width: 590px;
            font-size: 1.08rem;
            margin: 14px 0 24px;
        }

        .shop-feature .btn {
            background: #fff;
            color: #4e3868;
            padding: 14px 24px;
            border-radius: 28px;
            font-weight: 800;
            display: inline-block;
        }

        /* =========================
           SECONDARY SECTION
        ========================= */

        .home-secondary {
            margin-top: 32px;
            padding: 25px;
            border-radius: 22px;
            background: #fff;
            border: 1px solid #eee5f6;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 18px;
            flex-wrap: wrap;
        }

        .home-secondary h2 {
            font-size: 1.7rem;
        }

        .home-secondary p {
            max-width: 700px;
        }

        .home-secondary .btn {
            display: inline-block;
            padding: 11px 18px;
            border-radius: 24px;
            background: #f4effa;
            color: #4e3868;
            font-weight: 700;
        }

        /* =========================
           QUICK LINKS
        ========================= */

        .quick-links {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 18px;
        }

        .quick-links a {
            padding: 8px 13px;
            border-radius: 20px;
            background: #fff;
            color: #4e3868;
            border: 1px solid #eee5f6;
            font-weight: 600;
        }
    </style>
</head>

<body>

    <!-- =========================
         HEADER / NAVIGATION
    ========================= -->

    <header class="navbar">

        <a href="index.php" class="brand">
            Tam-Bayan
            <span class="brand-qcu">ng QCU</span>
        </a>

        <nav class="nav-links">

            <a href="store.php">
                Our Shop
            </a>

            <a href="tambayan.php">
                Tambayan
            </a>

            <?php if ($loggedIn): ?>

                <a href="store_cart.php">
                    My Cart
                </a>

            <?php else: ?>

                <a href="login.php">
                    Login
                </a>

            <?php endif; ?>

        </nav>

    </header>


    <!-- =========================
         MAIN HOME CONTENT
    ========================= -->

    <main class="home-wrap">

        <!-- Welcome Section -->
        <div class="welcome-strip">

            <span class="eyebrow">
                WELCOME TO GROUP 1 SHOP
            </span>

            <span>
                <?= $loggedIn
                    ? 'Hi, ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '!'
                    : 'Your QCU community hub'
                ?>
            </span>

        </div>


        <!-- Featured Shop -->
        <section class="shop-feature">

            <span style="letter-spacing:2px;font-size:.75rem;font-weight:800">
                FEATURED · OUR SHOP
            </span>

            <h1>
                Order from our shop, made easy.
            </h1>

            <p>
                Browse our products, add to cart your favorites and order now! We offer delivery and pick ups.
            </p>

            <a class="btn" href="store.php">
                Order Now
                <span aria-hidden="true">→</span>
            </a>

        </section>


        <!-- Explore Tambayan -->
        <section class="home-secondary">

            <div>

                <span class="eyebrow">
                    EXPLORE AROUND QCU
                </span>

                <h2>
                    Looking for a nearby tambayan?
                </h2>

                <p>
                    Discover spots to spend time with your friends near QCU
                </p>

            </div>

            <a class="btn" href="tambayan.php">
                Explore Tambayan →
            </a>

        </section>


        <!-- Quick Navigation Links -->
        <div class="quick-links">

            <a href="store.php">
                Browse Shop
            </a>

            <a href="store_cart.php">
                My Cart
            </a>

            <a href="tambayan.php">
                View Tambayan near QCU
            </a>

        </div>

    </main>

</body>
</html>
