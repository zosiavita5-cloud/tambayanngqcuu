<?php
require_once 'db.php';
require_once 'auth.php';
tb_require_login();
$orderId=(int)($_SESSION['store_last_order']??0);
unset($_SESSION['store_last_order']);
if($orderId<1){header('Location: store.php');exit;}
$userId=(int)$_SESSION['tb_user_id'];
$stmt=$conn->prepare('SELECT id,status,fulfillment_method FROM store_orders WHERE id=? AND customer_user_id=? LIMIT 1');$stmt->bind_param('ii',$orderId,$userId);$stmt->execute();$order=$stmt->get_result()->fetch_assoc();$stmt->close();
if(!$order){http_response_code(404);exit('Order not found.');}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Order Received</title><link rel="stylesheet" href="style.css"></head><body><main style="max-width:650px;margin:90px auto;padding:28px;text-align:center;background:#fff;border:1px solid #f0dce8;border-radius:20px"><div style="font-size:3rem;color:#85264d">✓</div><h1>Thank you for your order!</h1><p>Your Shop order has been saved successfully.</p><h2 style="color:#85264d">Order #<?= (int)$order['id'] ?></h2><p>Method: <?= tb_e($order['fulfillment_method']) ?></p><p>Current status: <b><?= tb_e($order['status']) ?></b></p><a class="btn btn-primary" href="store.php">Back to Our Shop</a></main></body></html>
