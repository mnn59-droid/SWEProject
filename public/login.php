<?php
require_once __DIR__ . '/../src/bootstrap.php';

$error = '';
$email = trim($_POST['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $password = $_POST['password'] ?? '';

    // 1) Admin?
    $stmt = db()->prepare('SELECT id, password_hash FROM admins WHERE email = :email');
    $stmt->execute(['email' => $email]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password_hash'])) {      
        session_regenerate_id(true);
        unset($_SESSION['customer_id'], $_SESSION['admin_id']);
        $_SESSION['admin_id'] = $admin['id'];
        header('Location: /admin/orders.php');
        exit;
    }

    // 2) Customer?
    $customer = getCustomerByEmail($email);                                      
    if ($customer && password_verify($password, $customer['password_hash'])) {
        session_regenerate_id(true);
        unset($_SESSION['customer_id'], $_SESSION['admin_id']);
        $_SESSION['customer_id'] = $customer['id'];                       
        header('Location: /');                                     
        exit;
    }

    $error = 'Invalid email or password.';
}

$pageTitle = 'Sign in';
require __DIR__ . '/../templates/header.php';
?>
<div class="page admin-form">
  <h1>Sign in</h1>
  <p>New here? <a href="/signup.php">Create an account</a></p>

  <?php if ($error) { ?><p class="error"><?= e($error) ?></p><?php } ?>

  <form method="post" novalidate>
    <?= csrfField() ?>
    <label>Email
      <input type="email" name="email" value="<?= e($email) ?>">
    </label>
    <label>Password
      <input type="password" name="password">
    </label>
    <button type="submit">Sign in</button>
  </form>
</div>
<?php require __DIR__ . '/../templates/footer.php'; ?>