<?php

function e($value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function money($amount): string
{
    return '$' . number_format($amount, 2);
}

function requireAdmin(): void {
    if(empty($_SESSION['admin_id'])){
        header('Location: /login.php');
        exit;
    }
}

function requireCustomer(): void {
    if(empty($_SESSION['customer_id'])){
        header('Location: /login.php');
        exit;
    }
}
function roastLabel(int $level): string{
    $labels = [1 => 'Light',2 => 'Light-medium',3 => 'Medium', 4=> 'Medium-dark', 5 =>'Dark'];
    return $labels[$level] ?? '';
}
function csrfToken(): string{
    if(empty($_SESSION['csrf'])){
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
function csrfField(): string{
    return '<input type="hidden" name="csrf" value="'.e(csrfToken()).'">';
}
function verifyCsrf(): void{
    $sent = $_POST['csrf'] ?? '';
    if(!hash_equals(csrfToken(), $sent)){
        http_response_code(403);
        exit('Invalid form submission. Please go back and try again.');
    }
}
const US_STATES = [
    'AL'=>'Alabama','AK'=>'Alaska','AZ'=>'Arizona','AR'=>'Arkansas','CA'=>'California',
    'CO'=>'Colorado','CT'=>'Connecticut','DE'=>'Delaware','DC'=>'District of Columbia','FL'=>'Florida',
    'GA'=>'Georgia','HI'=>'Hawaii','ID'=>'Idaho','IL'=>'Illinois','IN'=>'Indiana',
    'IA'=>'Iowa','KS'=>'Kansas','KY'=>'Kentucky','LA'=>'Louisiana','ME'=>'Maine',
    'MD'=>'Maryland','MA'=>'Massachusetts','MI'=>'Michigan','MN'=>'Minnesota','MS'=>'Mississippi',
    'MO'=>'Missouri','MT'=>'Montana','NE'=>'Nebraska','NV'=>'Nevada','NH'=>'New Hampshire',
    'NJ'=>'New Jersey','NM'=>'New Mexico','NY'=>'New York','NC'=>'North Carolina','ND'=>'North Dakota',
    'OH'=>'Ohio','OK'=>'Oklahoma','OR'=>'Oregon','PA'=>'Pennsylvania','RI'=>'Rhode Island',
    'SC'=>'South Carolina','SD'=>'South Dakota','TN'=>'Tennessee','TX'=>'Texas','UT'=>'Utah',
    'VT'=>'Vermont','VA'=>'Virginia','WA'=>'Washington','WV'=>'West Virginia','WI'=>'Wisconsin',
    'WY'=>'Wyoming',
];
function shippingLines(array $order): array{
    if(empty($order['ship_line1'])){
        return [];
    }
    $lines = [$order['ship_line1']];
    if(!empty($order['ship_line2'])){
        $lines[] = $order['ship_line2'];
    }
    $lines[] = $order['ship_city'].', '.$order['ship_state'].' '.$order['ship_zip'];
    return $lines;
}
?>