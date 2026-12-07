<?php
session_start();
$orderId = (int)($_SESSION["last_order_id"] ?? 0);
unset($_SESSION["last_order_id"]);
if ($orderId < 1) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Submitted | Tam-Bayan ng QCU</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .success-wrap{max-width:650px;margin:90px auto;padding:30px 22px;text-align:center}
        .success-card{background:#fff;border:1px solid #eee5ef;border-radius:20px;padding:35px;box-shadow:0 8px 24px rgba(50,30,60,.06)}
        .success-icon{font-size:3rem;color:#8064a2}
        .order-number{font-weight:700;color:#8064a2;font-size:1.25rem}
    </style>
</head>
<body>
<main class="success-wrap">
    <div class="success-card">
        <div class="success-icon">✓</div>
        <h1>Order submitted!</h1>
        <p>Your order has been saved. The café can review it from the database.</p>
        <p class="order-number">Order #<?= $orderId ?></p>
        <p>Please confirm pickup and payment arrangements with the café.</p>
        <a class="btn btn-primary" href="index.php#tambayan">Back to Tam-Bayan</a>
    </div>
</main>
</body>
</html>
