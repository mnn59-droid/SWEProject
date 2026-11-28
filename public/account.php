<?php
require_once __DIR__ . '/../src/bootstrap.php';
requireCustomer();

$customer = getCustomerById($_SESSION['customer_id']);
$orders   = getOrdersByCustomer($_SESSION['customer_id']);
$items    = getItemsByCustomer($_SESSION['customer_id']);

$pageTitle = 'My account';
require __DIR__ . '/../templates/header.php';
?>
<div class="page admin-orders">
  <div class="admin-bar">
    <h1>Hi, <?= e($customer['firstname']) ?></h1>
    <nav><a href="/">Keep shopping</a> · <a href="/logout.php">Log out</a></nav>
  </div>

  <h2>My orders</h2>
  <?php if (empty($orders)) { ?>                              
    <p>No orders yet. <a href="/">Find your next coffee</a>.</p>
  <?php } else { ?>
    <table>
      <thead><tr><th>#</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($orders as $order) { ?>
        <tr>
          <td><?= $order['id'] ?></td>
          <td><?= date('M j, Y g:i a', strtotime($order['created_at'])) ?></td>
          <td>
            <?php foreach ($items[$order['id']] ?? [] as $item) { ?>
              <?= e($item['product_name']) ?> x <?= $item['quantity'] ?><br>
            <?php } ?>
          </td>
          <td><?= money($order['total']) ?></td>
          <td><?= e(ucfirst($order['status'])) ?></td>
        </tr>
      <?php } ?>
      </tbody>
    </table>
  <?php } ?>
</div>
<?php require __DIR__ . '/../templates/footer.php'; ?>