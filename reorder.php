<?php
/**
 * reorder.php
 * Reads reorder_items from POST (sent by the JS sessionStorage redirect)
 * and pushes them back into $_SESSION['cart'], then redirects to cart.
 *
 * Called via a tiny JS form submit from my_orders.php
 */
error_reporting(0);
session_start();

if(isset($_POST['items'])){
  $items = json_decode($_POST['items'], true);
  if(is_array($items)){
    if(!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
    foreach($items as $item){
      $_SESSION['cart'][] = [
        'id'       => $item['id']       ?? 0,
        'name'     => $item['name']     ?? '',
        'price'    => $item['price']    ?? 0,
        'quantity' => $item['quantity'] ?? 1,
        'total'    => $item['total']    ?? 0,
      ];
    }
  }
  header("Location: cart.php");
  exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<title>Reordering…</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@600&display=swap" rel="stylesheet">
<style>
body{ font-family:'Inter',sans-serif; display:flex; align-items:center; justify-content:center;
      min-height:100vh; background:#f7f7fa; flex-direction:column; gap:16px; color:#374151; }
.spinner{
  width:44px; height:44px; border:4px solid #e5e7eb;
  border-top-color:#ff5200; border-radius:50%;
  animation:spin 0.8s linear infinite;
}
@keyframes spin{ to{transform:rotate(360deg)} }
p{ font-size:15px; font-weight:600; }
</style>
</head>
<body>
<div class="spinner"></div>
<p>Adding items to your cart…</p>
<form id="f" method="POST" action="reorder.php" style="display:none">
  <input type="hidden" name="items" id="items_field">
</form>
<script>
  const d = sessionStorage.getItem('reorder_items');
  if(d){
    sessionStorage.removeItem('reorder_items');
    document.getElementById('items_field').value = d;
    document.getElementById('f').submit();
  } else {
    window.location = 'my_orders.php';
  }
</script>
</body>
</html>
