<?php
include 'db.php';

function markReferralSuccessful($invitee_email) {
    global $conn;
    $stmt = $conn->prepare("UPDATE referrals SET status = 'successful' WHERE invitee_email = ? AND status = 'pending'");
    $stmt->bind_param("s", $invitee_email);
    $stmt->execute();
}
?>
