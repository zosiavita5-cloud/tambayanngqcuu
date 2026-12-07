<?php
session_start();
$orderId = (int)($_SESSION["store_last_order"] ?? 0);
unset($_SESSION["store_last_order"]);
if ($orderId < 1) {
    header("Location: store.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Order Received</title><link rel="stylesheet" href="style.css"></head>
<body>
<main style="max-width:650px;margin:90px auto;padding:25px;text-align:center;background:#fff;border:1px solid #f0dce8;border-radius:20px">
    <div style="font-size:3rem;color:#85264d">✓</div>
    <h1>Thank you for your order!</h1>
    <p>Your store order has been recorded.</p>
    <h2 style="color:#85264d">Order #<?= $orderId ?></h2>
    <p>We'll confirm the pickup and payment details with you.</p>
    <a class="btn btn-primary" href="index.php">Back to Tam-Bayan</a>
</main>
</body>
</html>
