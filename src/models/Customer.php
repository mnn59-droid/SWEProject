<?php
function getCustomerByEmail(string $email): ?array
{
    $stmt = db()->prepare('SELECT id, firstname, lastname, email, password_hash FROM customers WHERE email = :email');
    $stmt->execute(['email' => $email]);
    $customer = $stmt->fetch();
    return $customer ?: null;                     
}

function createCustomer(string $firstname, string $lastname, string $email, string $password): int
{
    $stmt = db()->prepare(
        'INSERT INTO customers (firstname, lastname, email, password_hash)
         VALUES (:firstname, :lastname, :email, :hash) RETURNING id'
    );
    $stmt->execute([
        'firstname' => $firstname,
        'lastname'  => $lastname,
        'email'     => $email,
        'hash'      => password_hash($password, PASSWORD_DEFAULT),   
    ]);
    return (int) $stmt->fetchColumn();                      
}
function getCustomerById(int $id): ?array
{
    $stmt = db()->prepare('SELECT id, firstname, lastname, email FROM customers WHERE id = :id');
    $stmt->execute(['id' => $id]);
    return $stmt->fetch() ?: null;
}
?>