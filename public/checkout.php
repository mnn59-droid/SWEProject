<?php 
require_once __DIR__ . '/../src/bootstrap.php';

$summary = cartSummary();
if (empty($summary['items'])){
    header('Location: /cart.php');
    exit;
}
$customer = !empty($_SESSION['customer_id'])
    ? getCustomerById($_SESSION['customer_id'])
    : null;                                   

    $lastShip = $customer ? getLastShippingAddress($_SESSION['customer_id']) : null;

$errors = [];
$firstname = trim($_POST['firstname'] ?? ($customer ? $customer['firstname'] : ''));
$lastname  = trim($_POST['lastname']  ?? ($customer ? $customer['lastname']  : ''));
$email     = trim($_POST['email']     ?? ($customer ? $customer['email'] : ''));  
$ship = [
    'line1' => trim($_POST['ship_line1'] ?? ($lastShip['line1'] ?? '')),
    'line2' => trim($_POST['ship_line2'] ?? ($lastShip['line2'] ?? '')),
    'city'  => trim($_POST['ship_city']  ?? ($lastShip['city']  ?? '')),
    'state' => strtoupper(trim($_POST['ship_state'] ?? ($lastShip['state'] ?? ''))),
    'zip'   => trim($_POST['ship_zip']   ?? ($lastShip['zip']   ?? '')),
];
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    verifyCsrf();
    if($firstname === ''){
        $errors['firstname'] = 'First name is required';
    } elseif (mb_strlen($firstname) < 2){
        $errors['firstname'] = 'First name must be at least 2 characters';
    }elseif (mb_strlen($firstname) > 50){
        $errors['firstname'] = 'First name must be less than 50 characters';
    }
    if($lastname === ''){
        $errors['lastname'] = 'Last name is required';
    }elseif (mb_strlen($lastname) < 2){
        $errors['lastname'] = 'Last name must be at least 2 characters';
    }elseif (mb_strlen($lastname) > 50){
        $errors['lastname'] = 'Last name must be less than 50 characters';
    }
    if($email === ''){
        $errors['email'] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $errors['email'] = 'Email is invalid';
    }elseif(mb_strlen($email) > 100){
        $errors['email'] = 'Email must be less than 100 characters';
    }
    if(mb_strlen($ship['line1']) < 3 || mb_strlen($ship['line1']) > 100){
        $errors['ship_line1'] = 'Enter your street address';
    }
    if(mb_strlen($ship['line2']) > 100){
        $errors['ship_line2'] = 'Apartment/suite must be less than 100 characters';
    }
    if(mb_strlen($ship['city'])<2 || mb_strlen($ship['city']) > 50){
        $errors['ship_city'] = 'Enter your city';
    }
    if(!array_key_exists($ship['state'], US_STATES)){
        $errors['ship_state'] = 'choose a valid state';
    }
    if(!preg_match('/^\d{5}$/', $ship['zip'])){
        $errors['ship_zip'] = 'Enter a valid 5-digit zip code';
    }
    if(empty($errors)){
        try{
            $orderId = placeOrder($firstname, $lastname, $email, $ship, $_SESSION['customer_id'] ?? null);
            clearCart();
            $_SESSION['last_order_id'] = $orderId;
            sendOrderEmail($orderId);
            header('Location: /order-success.php');
            exit;
        }catch(PDOException $e){
            $errors['order'] = 'Sorry, something went wrong placing order. Please try again';
        }catch(RuntimeException $e){
            $errors['order'] = $e ->getMessage();
        }catch (Throwable $e){
            $errors['order'] = 'Sorry, something went wrong placing order. Please try again';
        }
    }
}

$pageTitle = 'Checkout';
include __DIR__ . '/../templates/header.php';
?>
<div class="page">
    <h1 class="page-title">Checkout</h1>

    <div class="checkout-container">
        <form method="post" action="/checkout.php" class="checkout-form">
            <?= csrfField() ?>
            <h2>Your details</h2>
            <?php if (isset($errors['order'])) { ?>
                <p class="error"><?php echo e($errors['order']); ?></p>
            <?php } ?>

            <div class="form-row">
                <div class="form-group">
                    <label for="firstname">First name</label>
                    <input type="text" id="firstname" name="firstname" 
                    value= "<?php echo  e($firstname); ?>" required>
                    <?php if (isset($errors['firstname'])) { ?>
                        <p class="error"><?php echo e($errors['firstname']); ?></p>
                        <?php } ?>
                </div>
                <div class="form-group">
                    <label for="lastname">Last name</label>
                    <input type="text" id="lastname" name="lastname" 
                    value = "<?php echo e($lastname); ?>" required>
                    <?php if (isset($errors['lastname'])) { ?>
                        <p class="error"><?php echo e($errors['lastname']); ?></p>
                    <?php } ?>
                </div>
                </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" 
                value="<?php echo e($email); ?>" required>
                <?php if (isset($errors['email'])) { ?>
                    <p class="error"><?php echo e($errors['email']); ?></p>
                <?php } ?>
            </div>
            <h2>Shipping address</h2>
            <div class="form-group">
                <label for="ship_line1">Street address</label>
                <input type="text" id="ship_line1" name="ship_line1" autocomplete="address-line1"
                       value="<?= e($ship['line1']) ?>" required>
                <?php if (isset($errors['ship_line1'])) { ?><p class="error"><?= e($errors['ship_line1']) ?></p><?php } ?>
            </div>
            <div class="form-group">
                <label for="ship_line2">Apartment, suite (optional)</label>
                <input type="text" id="ship_line2" name="ship_line2" autocomplete="address-line2"
                       value="<?= e($ship['line2']) ?>">
                <?php if (isset($errors['ship_line2'])) { ?><p class="error"><?= e($errors['ship_line2']) ?></p><?php } ?>
            </div>
            <div class="form-row form-row-3">
                <div class="form-group">
                    <label for="ship_city">City</label>
                    <input type="text" id="ship_city" name="ship_city" autocomplete="address-level2"
                           value="<?= e($ship['city']) ?>" required>
                    <?php if (isset($errors['ship_city'])) { ?><p class="error"><?= e($errors['ship_city']) ?></p><?php } ?>
                </div>
                <div class="form-group">
                    <label for="ship_state">State</label>
                    <select id="ship_state" name="ship_state" autocomplete="address-level1" required>
                        <option value="">Choose…</option>
                        <?php foreach (US_STATES as $code => $name) { ?>
                            <option value="<?= $code ?>" <?= $ship['state'] === $code ? 'selected' : '' ?>><?= e($name) ?></option>
                        <?php } ?>
                    </select>
                    <?php if (isset($errors['ship_state'])) { ?><p class="error"><?= e($errors['ship_state']) ?></p><?php } ?>
                </div>
                <div class="form-group">
                    <label for="ship_zip">ZIP</label>
                    <input type="text" id="ship_zip" name="ship_zip" autocomplete="postal-code" inputmode="numeric"
                           value="<?= e($ship['zip']) ?>" required>
                    <?php if (isset($errors['ship_zip'])) { ?><p class="error"><?= e($errors['ship_zip']) ?></p><?php } ?>
                </div>
            </div>
            <button type="submit" class="btn btn-primary checkout-btn">Place order</button>
        </form>
 
        
        <aside class="cart-summary">
    <h2>Order summary</h2>

    <?php foreach ($summary['items'] as $item) { ?>
        <div class="summary-item">
            <span><?php echo e($item['quantity']); ?> × <?php echo e($item['product']['product_name']); ?></span>
            <span><?php echo money($item['line_total']); ?></span>
        </div>
    <?php } ?>
    
        <div class="summary-item">
            <span>Subtotal</span>
            <span><?php echo money($summary['subtotal']); ?></span>
        </div>
        <div class="summary-item">
            <span>Tax (6.625%)</span>
            <span><?php echo money($summary['tax']); ?></span>
        </div>

    <div class="summary-total">
        <span>Total</span>
        <span><?php echo money($summary['total']); ?></span>
    </div>
</aside>    </div>
</div>
<?php include __DIR__ . '/../templates/footer.php'; ?>