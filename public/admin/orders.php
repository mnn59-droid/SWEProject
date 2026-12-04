<?php
require_once __DIR__ . '/../../src/bootstrap.php';
requireAdmin();
if ($_SERVER['REQUEST_METHOD'] === 'POST'){
    verifyCsrf();
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $status = $_POST['status'] ?? '';

    if ($orderId > 0 && in_array($status, ORDER_STATUSES, true)){
        updateOrderStatus($orderId, $status);
    }
    header('Location: /admin/orders.php');
    exit;
}

$orders = getAllOrders();
$itemsByOrder = getItemsByOrder();
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>
<div class="page admin-orders">
<div class="admin-bar">
    <h1>Orders</h1>
    <nav>
        <a href="/admin/orders.php">Orders</a> ·
        <a href="/admin/products.php">Products</a> ·
        <a href="/admin/product-form.php">+ Add product</a> ·
        <a href="/admin/logout.php">Logout</a>
    </nav>
</div>

    <?php if (empty($orders)) { ?>
        <p>No orders found.</p>
    <?php } else { ?>
        <table>
            <thead>
                <tr><th>#</th><th>Date</th><th>Customer</th><th>Items</th><th>Total</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order) { ?>
                <tr>
                    <td><?= $order['id'] ?></td>
                <td><?= date('M j, Y g:i a', strtotime($order['created_at'])) ?></td>
                <td>
                    <?= e($order['firstname']) ?> <?= e($order['lastname']) ?><br>
                    <small><?= e($order['customer_email']) ?></small>
                    <?php $lines = shippingLines($order); ?>
                    <br><small><?= $lines ? implode('<br>', array_map('e', $lines)) : '—' ?></small>
                </td>
                <td>
                    <?php foreach ($itemsByOrder[$order['id']] ?? [] as $item){ ?>
                    <?= e($item['product_name']) ?> x <?= $item['quantity'] ?><br>
                    <?php } ?>
                </td>
                <td><?= money($order['total']) ?></td>
                <td>
                        <form method="post" class="status-form">
                            <?= csrfField() ?>
                            <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                            <select name="status">
                            <?php foreach (ORDER_STATUSES as $s) { ?>
                                <option value="<?= $s ?>" <?= $s === $order['status'] ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                            <?php } ?>
                            </select>
                            <button type="submit">Save</button>
                        </form>
                </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    <?php } ?>
                            </div>
<?php require __DIR__ . '/../../templates/footer.php'; ?>

