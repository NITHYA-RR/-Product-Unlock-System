<?php
include 'db.php';
session_start();
$user_id = $_SESSION['user_id'];

// Count successful referrals for the user
$stmt = $conn->prepare("SELECT COUNT(*) FROM referrals WHERE user_id = ? AND status = 'successful'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($count);
$stmt->fetch();

$product_ids_to_unlock = [];
if ($count >= 5) {
    $product_ids_to_unlock[] = 2; // Unlock second product
}
if ($count >= 10) {
    $product_ids_to_unlock[] = 3; // Unlock third product
}

// Unlock products for this user if not already unlocked
foreach ($product_ids_to_unlock as $pid) {
    // Check if already unlocked
    $res = $conn->query("SELECT * FROM user_unlocked_products WHERE user_id=$user_id AND product_id=$pid");
    if ($res->num_rows == 0) {
        $conn->query("INSERT INTO user_unlocked_products (user_id, product_id) VALUES ($user_id, $pid)");
    }
}
?>
