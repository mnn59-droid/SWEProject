<?php
const ORDER_STATUSES = ['pending','shipped','completed','cancelled'];
function placeOrder(string $firstname, string $lastname, string $email, array $ship, ?int $customerId = null): int
{
    $pdo  = db();
    $cart = getCart();

    if (empty($cart)) {
        throw new RuntimeException('Your cart is empty.');
    }

    try {
        $pdo->beginTransaction();

        // 1. Lock each product row and check stock
        $lines    = [];
        $subtotal = 0;

        $lock = $pdo->prepare(
            'SELECT id, product_name, price, stock FROM products WHERE id = :id FOR UPDATE'
        );

        foreach ($cart as $productId => $quantity) {
            $lock->execute(['id' => $productId]);
            $product = $lock->fetch();

            if($product === false) {
                throw new RuntimeException("The Coffee in your cart is no longer available.");
            }
            if($product['stock'] < $quantity) {
                throw new RuntimeException("Not enough stock for product {$product['product_name']}. Only {$product['stock']} left.");
            }
            $subtotal += $product['price'] * $quantity;
            $lines[] = ['product' => $product, 'quantity' => $quantity];
        }
        
        // 3. Calculate tax and total
        $tax   = round($subtotal * TAX_RATE, 2);
        $total = round($subtotal + $tax, 2);    
        // 4. Save the order (yours)
        $insertOrder = $pdo->prepare(
            'INSERT INTO orders (firstname, lastname, customer_email, subtotal, tax, total, customer_id, ship_line1, ship_line2, ship_city, ship_state, ship_zip)
            VALUES (:firstname, :lastname, :email, :subtotal, :tax, :total, :customer_id, :ship_line1, :ship_line2, :ship_city, :ship_state, :ship_zip)
             RETURNING id'
        );
        $insertOrder->execute([
            'firstname' => $firstname,
            'lastname'  => $lastname,
            'email'     => $email,
            'subtotal'  => round($subtotal, 2),
            'tax'       => $tax,
            'total'     => $total,
            'customer_id' => $customerId,
            'ship_line1'  => $ship['line1'],
            'ship_line2'  => $ship['line2'] ?: null,
            'ship_city'   => $ship['city'],
            'ship_state'  => $ship['state'],
            'ship_zip'    => $ship['zip'],
        ]);
        $orderId = $insertOrder->fetchColumn();

        //   INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price)
        //   UPDATE products SET stock = stock - :qty WHERE id = :id
        //   foreach ($lines as $line) { execute both }
        $insertItem = $pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price)
             VALUES (:order_id, :product_id, :product_name, :quantity, :unit_price)'
        );
        $updateStock = $pdo->prepare(
            'UPDATE products SET stock = stock - :quantity WHERE id = :id'
        );
        foreach ($lines as $line) {
            $insertItem->execute([
                'order_id'     => $orderId,
                'product_id'   => $line['product']['id'],
                'product_name' => $line['product']['product_name'],
                'quantity'     => $line['quantity'],
                'unit_price'   => $line['product']['price'],
            ]);
            $updateStock->execute([
                'quantity' => $line['quantity'],
                'id'       => $line['product']['id'],
            ]);
        }

        $pdo->commit();
        return (int) $orderId;

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
function getAllOrders(): array{
    $stmt = db()-> query('SELECT id, firstname, lastname, customer_email, total, status, created_at,
    ship_line1, ship_line2, ship_city, ship_state, ship_zip
    FROM orders ORDER BY created_at DESC');

    return $stmt->fetchAll();
}

function getItemsByOrder(): array{
    $stmt = db()->query('SELECT order_id, product_name, quantity, unit_price
    FROM order_items ORDER BY order_id, id');

    $grouped = [];
    foreach($stmt->fetchAll() as $row){
        $grouped[$row['order_id']][] = $row;
    }
    return $grouped;
}
function updateOrderStatus(int $orderId, string $status): void{
    $stmt = db()->prepare('UPDATE orders SET status = :status WHERE id = :id');
    $stmt->execute(['status' => $status, 'id' => $orderId]);
}

function getOrdersByCustomer(int $customerId): array
{
    $stmt = db()->prepare('SELECT id, total, status, created_at FROM orders
                           WHERE customer_id = :cid ORDER BY created_at DESC');
    $stmt->execute(['cid' => $customerId]);
    return $stmt->fetchAll();
}

function getItemsByCustomer(int $customerId): array
{
    $stmt = db()->prepare('SELECT oi.order_id, oi.product_name, oi.quantity
                           FROM order_items oi
                           JOIN orders o ON o.id = oi.order_id
                           WHERE o.customer_id = :cid');
    $stmt->execute(['cid' => $customerId]);
    $grouped = [];
    foreach ($stmt->fetchAll() as $row) {
        $grouped[$row['order_id']][] = $row;                 
    }
    return $grouped;
}
function getLastShippingAddress(int $customerId): ?array
{
    $stmt = db()->prepare(
        'SELECT ship_line1 as line1, ship_line2 as line2, ship_city as city, ship_state as state, ship_zip as zip
         FROM orders WHERE customer_id = :cid AND ship_line1 IS NOT NULL
         ORDER BY created_at DESC LIMIT 1'
    );
    $stmt->execute(['cid' => $customerId]);
    return $stmt->fetch() ?: null;
}
?>