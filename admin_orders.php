<?php
require_once 'db.php';
require_once 'auth.php';
tb_require_admin($conn);
$allowedStatuses=['Pending','Accepted','Preparing','Ready for Pickup','Shipped','Out for Delivery','Delivered','Completed','Cancelled'];
$message='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 tb_verify_csrf(); $orderId=(int)($_POST['order_id']??0); $status=$_POST['status']??'';
 if($orderId>0 && in_array($status,$allowedStatuses,true)){
  $stmt=$conn->prepare('UPDATE store_orders SET status=? WHERE id=?');$stmt->bind_param('si',$status,$orderId);$stmt->execute();$changed=$stmt->affected_rows;$stmt->close();$message=$changed>=0?'Order #'.$orderId.' status saved.':'Unable to update order.';
 } else {$message='Invalid order or status.';}
}
$filter=$_GET['status']??'All';
if($filter!=='All' && in_array($filter,$allowedStatuses,true)){$stmt=$conn->prepare('SELECT * FROM store_orders WHERE status=? ORDER BY created_at DESC');$stmt->bind_param('s',$filter);$stmt->execute();$orders=$stmt->get_result();}
else {$orders=$conn->query('SELECT * FROM store_orders ORDER BY created_at DESC');$filter='All';}
$counts=[];foreach($allowedStatuses as $s){$counts[$s]=0;}
$countResult=$conn->query('SELECT status,COUNT(*) AS total FROM store_orders GROUP BY status');while($r=$countResult->fetch_assoc())$counts[$r['status']]=(int)$r['total'];
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Shop Order Admin</title><link rel="stylesheet" href="style.css"><style>
.admin-wrap{max-width:1250px;margin:35px auto;padding:0 20px}.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:12px;margin:20px 0}.stat,.order-card{background:#fff;border:1px solid #eee5f6;border-radius:14px;padding:16px}.stat strong{display:block;font-size:1.6rem;color:#4e3868}.filters{display:flex;gap:8px;flex-wrap:wrap;margin:18px 0}.filters a{padding:8px 12px;border-radius:20px;background:#f4effa}.filters a.active{background:#4e3868;color:#fff}.order-card{margin:14px 0}.order-head{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}.order-meta{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin:12px 0}.order-items{padding-left:20px}.status-form{display:flex;gap:10px;flex-wrap:wrap;align-items:center}.status-form select{padding:10px;border:1px solid #ddd;border-radius:9px}.admin-note{background:#f4effa;padding:12px;border-radius:10px;margin:12px 0}.success{background:#eef8ef;padding:12px;border-radius:10px}
</style></head><body><header class="navbar"><a href="app.php" class="brand">Tam-Bayan <span class="brand-qcu">ng QCU</span> · Admin</a><nav class="nav-links"><a href="store.php">View Shop</a><a href="app.php">Home</a></nav></header>
<main class="admin-wrap"><span class="eyebrow">SHOP MANAGEMENT</span><h1>Orders Dashboard</h1><p>Manage Shop orders only. Café/Tambayan listings are not included here.</p>
<?php if($message): ?><div class="success"><?= tb_e($message) ?></div><?php endif; ?>
<section class="stats"><div class="stat"><span>Total Orders</span><strong><?php $t=$conn->query('SELECT COUNT(*) AS n FROM store_orders')->fetch_assoc();echo (int)$t['n']; ?></strong></div><?php foreach(['Pending','Accepted','Preparing','Ready for Pickup','Shipped','Out for Delivery','Delivered','Completed','Cancelled'] as $s): ?><div class="stat"><span><?= tb_e($s) ?></span><strong><?= (int)($counts[$s]??0) ?></strong></div><?php endforeach; ?></section>
<nav class="filters"><a class="<?= $filter==='All'?'active':'' ?>" href="admin_orders.php">All orders</a><?php foreach($allowedStatuses as $s): ?><a class="<?= $filter===$s?'active':'' ?>" href="?status=<?= urlencode($s) ?>"><?= tb_e($s) ?></a><?php endforeach; ?></nav>
<?php if($orders && $orders->num_rows): while($o=$orders->fetch_assoc()): ?><article class="order-card"><div class="order-head"><h2 style="font-size:1.45rem">Order #<?= (int)$o['id'] ?></h2><strong>₱<?= number_format((float)$o['total_amount'],2) ?></strong></div><div class="order-meta"><div><b>Customer</b><br><?= tb_e($o['customer_name']) ?></div><div><b>Contact</b><br><?= tb_e($o['contact_number']) ?></div><div><b>Method</b><br><?= tb_e($o['fulfillment_method']??'Pickup') ?></div><div><b>Placed</b><br><?= tb_e($o['created_at']) ?></div></div>
<?php if(($o['fulfillment_method']??'Pickup')==='Delivery'): ?><div class="admin-note"><b>Delivery address</b><br><?= nl2br(tb_e($o['delivery_address']??'')) ?></div><?php endif; ?>
<?php if(!empty($o['order_note'])): ?><p><b>Customer note:</b> <?= tb_e($o['order_note']) ?></p><?php endif; ?>
<h3>Items</h3><ul class="order-items"><?php $oid=(int)$o['id'];$it=$conn->prepare('SELECT product_name,quantity,unit_price,subtotal FROM store_order_items WHERE order_id=? ORDER BY id');$it->bind_param('i',$oid);$it->execute();$ir=$it->get_result();while($line=$ir->fetch_assoc()): ?><li><?= tb_e($line['product_name']) ?> × <?= (int)$line['quantity'] ?> — ₱<?= number_format((float)$line['subtotal'],2) ?></li><?php endwhile;$it->close(); ?></ul>
<form method="post" class="status-form" style="margin-top:16px"><input type="hidden" name="csrf_token" value="<?= tb_e(tb_csrf_token()) ?>"><input type="hidden" name="order_id" value="<?= $oid ?>"><label for="status-<?= $oid ?>">Update status</label><select id="status-<?= $oid ?>" name="status"><?php foreach($allowedStatuses as $s): ?><option value="<?= tb_e($s) ?>" <?= $o['status']===$s?'selected':'' ?>><?= tb_e($s) ?></option><?php endforeach; ?></select><button class="btn btn-primary" type="submit">Save Status</button></form>
</article><?php endwhile; else: ?><div class="order-card"><h2>No orders found.</h2><p>New Shop orders will appear here after checkout.</p></div><?php endif; ?>
</main></body></html>
