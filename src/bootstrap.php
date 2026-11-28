<?php 

if(session_status() === PHP_SESSION_NONE){
    session_start();
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/models/Product.php';
require_once __DIR__ . '/services/Cart.php';
require_once __DIR__ . '/services/Pricing.php';
require_once __DIR__ . '/models/Order.php';
require_once __DIR__ . '/services/Mailer.php';
require_once __DIR__ . '/models/Customer.php';

?>