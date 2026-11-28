<?php
require_once __DIR__ . '/../src/bootstrap.php';

$errors = [];
$firstname = trim($_POST['firstname'] ?? '');
$lastname  = trim($_POST['lastname'] ?? '');
$email     = trim($_POST['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();                                          
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if (mb_strlen($firstname) < 2 || mb_strlen($firstname) > 50) $errors['firstname'] = 'First name must be 2–50 characters.';
    if (mb_strlen($lastname)  < 2 || mb_strlen($lastname)  > 70) $errors['lastname']  = 'Last name must be 2–70 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))              $errors['email']     = 'Enter a valid email address.';
    if (mb_strlen($password) < 8)                                $errors['password']  = 'Password must be at least 8 characters.';
    if ($password !== $confirm)                                 $errors['confirm']   = 'Passwords do not match.';   

    if (empty($errors) && getCustomerByEmail($email) !== null) {
        $errors['email'] = 'An account with this email already exists.';
    }

    if (empty($errors)) {
        try {
            $customerId = createCustomer($firstname, $lastname, $email, $password);
            session_regenerate_id(true);
            $_SESSION['customer_id'] = $customerId;
            header('Location: /');                   
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23505') {        
                $errors['email'] = 'An account with this email already exists.';
            } else {
                $errors['form'] = 'Something went wrong. Please try again.';
            }
        }
    }
}

$pageTitle = 'Create account';
require __DIR__ . '/../templates/header.php';
?>
<div class="page admin-form">
  <h1>Create your account</h1>
  <p>Already have one? <a href="/login.php">Sign in</a></p>

  <?php if (isset($errors['form'])) { ?><p class="error"><?= e($errors['form']) ?></p><?php } ?>

  <form method="post" novalidate>
    <?= csrfField() ?>
    <?php
    $fields = [
        'firstname' => ['First name', 'text', $firstname],
        'lastname'  => ['Last name', 'text', $lastname],
        'email'     => ['Email', 'email', $email],
        'password'  => ['Password (8+ characters)', 'password', ''],
        'confirm'   => ['Confirm password', 'password', ''],
    ];
    foreach ($fields as $name => [$label, $type, $value]) { ?>
      <label><?= $label ?>
        <input type="<?= $type ?>" name="<?= $name ?>" value="<?= e($value) ?>">
      </label>
      <?php if (isset($errors[$name])) { ?><p class="error"><?= e($errors[$name]) ?></p><?php } ?>
    <?php } ?>
    <button type="submit">Create account</button>
  </form>
</div>
<?php require __DIR__ . '/../templates/footer.php'; ?>