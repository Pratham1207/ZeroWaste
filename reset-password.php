<?php
session_start();
include_once './config/database.php';

$message = "";

if (!isset($_SESSION['otp_verified_email'])) {
    $message = "⚠️ OTP verification required before resetting password.";
} elseif ($_SERVER["REQUEST_METHOD"] === "POST") {
    $new_password = trim($_POST['new_password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    if (empty($new_password) || empty($confirm_password)) {
        $message = "⚠️ Both fields are required.";
    } elseif (
        strlen($new_password) < 8 ||
        !preg_match("/[A-Z]/", $new_password) ||
        !preg_match("/[a-z]/", $new_password) ||
        !preg_match("/[0-9]/", $new_password)
    ) {
        $message = "⚠️ Password must be at least 8 characters long and include uppercase, lowercase, and numeric characters.";
    } elseif ($new_password !== $confirm_password) {
        $message = "❌ Passwords do not match.";
    } else {
        $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("UPDATE User SET Password = ? WHERE Email = ?");
        $stmt->bind_param("ss", $hashedPassword, $_SESSION['otp_verified_email']);

        if ($stmt->execute()) {
            unset($_SESSION['otp_verified_email']);
            $message = "✅ Password reset successfully! <a href='login.php'>Login now</a>";
        } else {
            $message = "❌ Error updating password: " . $stmt->error;
        }

        $stmt->close();
        $conn->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="css/style.css" />
    <script src="https://kit.fontawesome.com/eeef8106cf.js" crossorigin="anonymous"></script>
    <title>Reset Password</title>
    <link rel="icon" type="image/png" href="./img/logo.png">
</head>

<body>
    <div>
        <form class="sign-in-form" method="POST"
            style="justify-content: center; margin-top: 100px; max-width:400px; margin-left:auto; margin-right:auto;">
            <h2 class="title">Reset Password</h2>

            <?php if (!empty($message)): ?>
            <div style="
                    text-align:center; 
                    margin: 10px 0; 
                    padding: 10px; 
                    border-radius: 8px;
                    background-color: <?php echo (strpos($message, '✅') !== false) ? '#d4edda' : '#f8d7da'; ?>;
                    color: <?php echo (strpos($message, '✅') !== false) ? '#155724' : '#721c24'; ?>;
                    border: 1px solid <?php echo (strpos($message, '✅') !== false) ? '#c3e6cb' : '#f5c6cb'; ?>;
                ">
                <?= $message ?>
            </div>
            <?php endif; ?>

            <p style="text-align:center; font-size: 14px; color: #555;">
                Enter your new password and confirm it below.
            </p>

            <div class="input-field">
                <i class="fas fa-lock"></i>
                <input type="password" placeholder="New Password" name="new_password" required />
            </div>

            <div class="input-field">
                <i class="fas fa-lock"></i>
                <input type="password" placeholder="Confirm Password" name="confirm_password" required />
            </div>

            <input type="submit" value="Reset Password" class="btn solid" />

            <div style="text-align:center; margin-top: 15px;">
                <a href="login.php" style="color: #4CAF50; font-size: 14px; text-decoration: none;">
                    Back to Login
                </a>
            </div>
        </form>
    </div>
</body>

</html>