<?php
include_once './config/database.php';
session_start();

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require './PHPMailer/src/Exception.php';
require './PHPMailer/src/PHPMailer.php';
require './PHPMailer/src/SMTP.php';

if (!isset($_SESSION['pending_user'])) {
    echo "<p>⚠️ No registration data found. Please register again.</p>";
    exit;
}

$message = "";
$successMessage = "";
$showOtpForm = true; // Flag to show OTP form

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // ---- RESEND OTP ----
    if (isset($_POST['resend_otp'])) {
        $otp = rand(100000, 999999);
        $_SESSION['otp'] = $otp;
        $_SESSION['otp_expiry'] = time() + 300;

        $email = $_SESSION['pending_user']['email'];
        $fname = $_SESSION['pending_user']['fname'];

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'zerowasteproject2025@gmail.com';
            $mail->Password = 'fpkf kelv ebsh btep';
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            $mail->setFrom('zerowasteproject2025@gmail.com', 'ZeroWaste');
            $mail->addAddress($email);
            $mail->isHTML(true);
            $mail->Subject = 'ZeroWaste - New OTP';
            $mail->Body = "
                
        <html>
            <body style='margin:0; padding:0; background-color:#f8f9fa; font-family:Segoe UI, Roboto, Helvetica, Arial, sans-serif;'>
    <div style='max-width:600px; margin:30px auto; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 4px 15px rgba(0,0,0,0.1);'>
      
      <!-- Header -->
      <div style='background:linear-gradient(135deg,#00796B,#26A69A); color:white; text-align:center; padding:25px 10px;'>
        <h1 style='margin:0; font-size:26px;'>🌱 Zero Waste</h1>
        <p style='margin:5px 0 0; font-size:14px;'>Leftover Food Management System</p>
      </div>

      <!-- Content -->
      <div style='padding:30px; text-align:center; color:#333;'>
        <h2 style='color:#004D40; margin-bottom:10px;'>Email Verification</h2>
        <p style='font-size:15px; margin-bottom:25px;'>Hello,</p>
        <p style='font-size:15px; line-height:1.5;'>Dear $fname,
        Your new OTP is:
        </p>

        <div style='margin:25px 0;'>
          <span style='display:inline-block; background:#E0F2F1; color:#00695C; font-size:36px; font-weight:bold; letter-spacing:5px; padding:15px 30px; border-radius:10px; border:2px solid #00796B;'>
            $otp
          </span>
        </div>

        <p style='color:#b71c1c; font-weight:bold;'>
          ⚠️ This OTP will expire in <span style='color:#000;'>5 minutes</span>.
        </p>

        <p style='font-size:14px; margin-top:25px; color:#555;'>
          If you did not make this request, you can safely ignore this email.
        </p>

        <p style='font-size:14px; margin-top:25px; color:#555; text-align:center;'>
            🌍 Together, we can reduce food waste and help those in need.
        </p>
      </div>

        <!-- Footer -->
        <div style='background:#f1f8e9; text-align:center; padding:15px; font-size:13px; color:#33691E; border-top:1px solid #c5e1a5;'>
            — The Zero Waste Support Team
        </div>

    </div>
  </body>
  </html>";
            $mail->send();
            $successMessage = "🔄 New OTP sent to your email successfully!";
        } catch (Exception $e) {
            $message = "❌ Error sending new OTP: {$mail->ErrorInfo}";
        }
    }

    // ---- VERIFY OTP ----
    elseif (isset($_POST['otp_submit'])) {
        $enteredOtp = trim($_POST['otp']);
        if (!isset($_SESSION['otp']) || time() > $_SESSION['otp_expiry']) {
            $message = "⏰ OTP expired. Please request a new one.";
        } elseif ($enteredOtp != $_SESSION['otp']) {
            $message = "❌ Incorrect OTP. Please try again.";
        } else {
            // ---- OTP VERIFIED ----
            $user = $_SESSION['pending_user'];
            $stmt = $conn->prepare("INSERT INTO User (Fname, Lname, Phone, Email, Role, Password) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssss", $user['fname'], $user['lname'], $user['contact'], $user['email'], $user['role'], $user['password']);

            if ($stmt->execute()) {
                // Get the newly created user's ID
                $userId = $stmt->insert_id;

                // Fetch complete user details
                $userQuery = $conn->prepare("SELECT UserId, Fname, Lname, Email, Role FROM User WHERE UserId = ?");
                $userQuery->bind_param("i", $userId);
                $userQuery->execute();
                $result = $userQuery->get_result();
                $userData = $result->fetch_assoc();

                // Clear OTP session data
                unset($_SESSION['otp'], $_SESSION['otp_expiry'], $_SESSION['pending_user']);

                // Set user session - automatically log them in
                $_SESSION['user_id'] = $userData['UserId'];
                $_SESSION['user_name'] = $userData['Fname'];
                $_SESSION['user_email'] = $userData['Email'];
                $_SESSION['role'] = $userData['Role'];

                // Set success message and hide form
                $successMessage = "✅ Email verified successfully! Welcome to Zero Waste, " . $userData['Fname'] . "!";
                $showOtpForm = false;

                // Set a session flag for successful verification
                $_SESSION['verification_success'] = true;
            } else {
                $message = "❌ Database error: " . $stmt->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="./css/style.css" />
    <script src="https://kit.fontawesome.com/eeef8106cf.js" crossorigin="anonymous"></script>
    <title>Email Verification</title>
    <link rel="icon" type="image/png" href="./img/logo.png">
</head>

<body>
    <div style="margin-top: 50px; text-align:center;">

        <!-- Success Message from Registration -->
        <script>
            const registrationMsg = sessionStorage.getItem('registrationMessage');
            if (registrationMsg) {
                const msgDiv = document.createElement('div');
                msgDiv.id = 'registrationMessageDiv';
                msgDiv.style.cssText = 'background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin: 20px auto; max-width: 500px; border: 1px solid #c3e6cb; font-size: 16px; transition: opacity 0.5s;';
                msgDiv.innerHTML = '<strong>✅ ' + registrationMsg + '</strong><br><small>Please verify your email with the OTP sent to your email address.</small>';
                document.body.insertBefore(msgDiv, document.body.firstChild);
                sessionStorage.removeItem('registrationMessage');

                // Auto-hide registration message after 3 seconds
                setTimeout(function () {
                    msgDiv.style.opacity = '0';
                    setTimeout(function () {
                        msgDiv.style.display = 'none';
                    }, 500); // Wait for fade out animation
                }, 3000);
            }
        </script>

        <!-- Success Message -->
        <?php if (!empty($successMessage)): ?>
            <div id="successMessageDiv"
                style="background: #d4edda; color: #155724; padding: 20px; border-radius: 8px; margin: 20px auto; max-width: 500px; border: 1px solid #c3e6cb; font-size: 18px;">
                <strong><?php echo $successMessage; ?></strong>
                <?php if (!$showOtpForm): ?>
                    <p style="margin-top: 10px; font-size: 14px;">Redirecting to homepage in <span id="countdown">3</span>
                        seconds...</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Auto-redirect script for successful verification -->
        <?php if (isset($_SESSION['verification_success']) && $_SESSION['verification_success']): ?>
            <script>
                // Auto-hide message and redirect after 3 seconds
                let countdown = 3;
                const countdownEl = document.getElementById('countdown');
                const messageDiv = document.getElementById('successMessageDiv');

                const timer = setInterval(function () {
                    countdown--;
                    if (countdownEl) countdownEl.textContent = countdown;

                    if (countdown <= 0) {
                        clearInterval(timer);
                        if (messageDiv) messageDiv.style.display = 'none';
                        window.location.href = 'index.php';
                    }
                }, 1000);
            </script>
            <?php
            // Clear the flag after using it
            unset($_SESSION['verification_success']);
            ?>
        <?php endif; ?>

        <!-- Error Message -->
        <?php if (!empty($message)): ?>
            <div
                style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin: 20px auto; max-width: 500px; border: 1px solid #f5c6cb; font-size: 16px;">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if ($showOtpForm): ?>
            <form class="sign-in-form" method="POST" action="" style="justify-content: center; margin-top: 30px;">
                <h2 class="title">Verify OTP</h2>
                <div class="input-field">
                    <i class="fas fa-key"></i>
                    <input type="text" placeholder="Enter OTP" name="otp" maxlength="6" required />
                </div>
                <p id="otp-timer" style="color:red; font-weight:bold;">OTP expires in: 05:00</p>
                <input type="submit" value="Verify OTP" class="btn solid" name="otp_submit" />
            </form>
            <form method="POST" action="">
                <button type="submit" name="resend_otp" class="btn solid">Resend OTP</button>
            </form>
            <script>
                var otpExpiry = <?php echo $_SESSION['otp_expiry']; ?> * 1000; // convert to ms
                var timerElement = document.getElementById("otp-timer");

                function updateTimer() {
                    var now = new
                        Date().getTime();
                    var distance = otpExpiry - now;
                    if (distance < 0) {
                        clearInterval(timerInterval);
                        timerElement.innerHTML = "⏰ OTP expired. Please generate again.";
                        document.querySelector('input[name="otp" ]').disabled = true;
                        document.querySelector('input[name="otp_submit" ]').disabled = true;
                        return;
                    }
                    var
                        minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                    var seconds = Math.floor((distance %
                        (1000 * 60)) / 1000);
                    minutes = minutes < 10 ? "0" + minutes : minutes;
                    seconds = seconds < 10 ? "0" +
                        seconds : seconds;
                    timerElement.innerHTML = "OTP expires in: " + minutes + ":" + seconds;
                }
                var
                    timerInterval = setInterval(updateTimer, 1000);
            </script>
        <?php endif; ?>
    </div>
</body>

</html>