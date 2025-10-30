<?php
include $_SERVER['DOCUMENT_ROOT'].'/database/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}
$user_id = $_SESSION['user_id'];

// Get current user's email
$stmt_user_email = $conn->prepare("SELECT email FROM users WHERE id = ?");
$stmt_user_email->bind_param("i", $user_id);
$stmt_user_email->execute();
$stmt_user_email->bind_result($current_user_email);
$stmt_user_email->fetch();
$stmt_user_email->close();

$message = "";

// Verify user exists
$stmt_check = $conn->prepare("SELECT id FROM users WHERE id = ?");
$stmt_check->bind_param("i", $user_id);
$stmt_check->execute();
$stmt_check->store_result();
if ($stmt_check->num_rows === 0) {
    die("User not found.");
}
$stmt_check->close();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $invitee_email = trim($_POST['invitee_email']);
    if (filter_var($invitee_email, FILTER_VALIDATE_EMAIL)) {
        if (strcasecmp($invitee_email, $current_user_email) == 0) {
            $message = "You cannot invite yourself.";
        } else {
            $stmt_registered = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt_registered->bind_param("s", $invitee_email);
            $stmt_registered->execute();
            $stmt_registered->store_result();
            if ($stmt_registered->num_rows > 0) {
                $message = "This email is already registered.";
                $stmt_registered->close();
            } else {
                $stmt_registered->close();
                $stmt_duplicate = $conn->prepare("SELECT id FROM referrals WHERE inviter_user_id = ? AND invitee_email = ?");
                $stmt_duplicate->bind_param("is", $user_id, $invitee_email);
                $stmt_duplicate->execute();
                $stmt_duplicate->store_result();
                if ($stmt_duplicate->num_rows > 0) {
                    $message = "You have already invited this email.";
                    $stmt_duplicate->close();
                } else {
                    $stmt_duplicate->close();
                    $stmt_insert = $conn->prepare("INSERT INTO referrals (inviter_user_id, invitee_email, status, created_at) VALUES (?, ?, 'pending', NOW())");
                    $stmt_insert->bind_param("is", $user_id, $invitee_email);
                    if ($stmt_insert->execute()) {
                        $message = "Invite sent successfully.";
                    } else {
                        $message = "Error sending invite: " . htmlspecialchars($conn->error);
                    }
                    $stmt_insert->close();
                }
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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body>
<div class="container py-5">
    <h2>Send a Referral Invitation</h2>
    <?php if ($message): ?>
      <div id="alertMessage" class="alert alert-info"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <form method="POST" class="mt-3" novalidate>
        <div class="mb-3">
            <label for="invitee_email" class="form-label">Invitee Email</label>
            <input type="email" class="form-control" id="invitee_email" name="invitee_email" required placeholder="friend@example.com" />
        </div>
        <button type="submit" class="btn btn-primary">Send Invite</button>
    </form>
</div>

<script>
  // Hide alert message after 1 second (1000 milliseconds)
  window.onload = function() {
    var alert = document.getElementById('alertMessage');
    if(alert) {
      setTimeout(function() {
        alert.style.display = 'none';
      }, 1000);
    }
  };
</script>
</body>
</html>






