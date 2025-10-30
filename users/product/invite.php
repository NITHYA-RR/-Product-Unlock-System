<?php
include $_SERVER['DOCUMENT_ROOT'].'/database/db.php';
session_start();

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$message = "";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $invitee_email = trim($_POST['invitee_email']);

    // Basic email validation
    if (filter_var($invitee_email, FILTER_VALIDATE_EMAIL)) {
        // Check if invite already exists (optional)
        $stmt = $conn->prepare("SELECT id FROM referrals WHERE inviter_user_id = ? AND invitee_email = ?");
        $stmt->bind_param("is", $user_id, $invitee_email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $message = "You have already invited this email.";
        } else {
            // Insert referral invite with status 'pending'
            $stmt = $conn->prepare("INSERT INTO referrals (inviter_user_id, invitee_email, status, invite_date) VALUES (?, ?, 'pending', NOW())");
            $stmt->bind_param("is", $user_id, $invitee_email);
            if ($stmt->execute()) {
                $message = "Invite sent successfully.";
            } else {
                $message = "Error sending invite. Please try again.";
            }
        }
    } else {
        $message = "Please enter a valid email address.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Send Referral Invite</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css">
</head>
<body>
<div class="container py-5">
    <h2>Send a Referral Invitation</h2>
    <?php if ($message): ?>
      <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <form method="POST" class="mt-3">
        <div class="mb-3">
            <label for="invitee_email" class="form-label">Invitee Email</label>
            <input type="email" class="form-control" id="invitee_email" name="invitee_email" required placeholder="friend@example.com">
        </div>
        <button type="submit" class="btn btn-primary">Send Invite</button>
    </form>
</div>
</body>
</html>

