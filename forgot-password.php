<?php
include_once './config/database.php';
session_start();

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require './PHPMailer/src/Exception.php';
require './PHPMailer/src/PHPMailer.php';
require './PHPMailer/src/SMTP.php';


$message = "";
$showOtpForm = false; // Flag to show OTP form

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Case 1: Email submitted (generate OTP)
    if (isset($_POST["email"]) && !isset($_POST["otp_submit"])) {
        $email = trim($_POST["email"]);

        if (empty($email)) {
            $message = "⚠️ Email is required.";
        } else {
            // Generate random OTP (6 digits)
            $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);

            // Save OTP in session
            $_SESSION['otp'] = $otp;
            $_SESSION['otp_email'] = $email;
            $_SESSION['otp_expiry'] = time() + 300; // OTP valid for 5 min

            // ---- Send OTP via PHPMailer ----
            $mail = new PHPMailer(true);

            try {
                // Server settings
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'noreply.zerowaste10@gmail.com'; // your Gmail
                $mail->Password = 'fpkf kelv ebsh btep
';       // your app password
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;

                // Recipients
                $mail->setFrom('noreply.zerowaste10@gmail.com', 'Zero Waste');
                $mail->addAddress($email); // the user's email

                // Content
                $mail->isHTML(true);
                $mail->Subject = 'Your OTP for Password Reset';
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
        <h2 style='color:#004D40; margin-bottom:10px;'>Password Reset Request</h2>
        <p style='font-size:15px; margin-bottom:25px;'>Hello,</p>
        <p style='font-size:15px; line-height:1.5;'>
          We received a request to reset your <strong>Zero Waste</strong> account password.<br>
          Please use the following One-Time Password (OTP) to continue:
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
</html>
";

                $mail->send();
                $message = "✅ OTP has been sent to your email.";
            } catch (Exception $e) {
                $message = "⚠️ Failed to send OTP email. Mailer Error: {$mail->ErrorInfo}";
            }
            // -----------------------------

            $showOtpForm = true; // Show OTP form after generating OTP
        }
    }

    // Case 2: OTP submitted (verify OTP)
    if (isset($_POST["otp"]) && isset($_POST["otp_submit"])) {
        $enteredOtp = trim($_POST["otp"]);
        $showOtpForm = true; // Keep OTP form visible while verifying

        if (!isset($_SESSION['otp'])) {
            $message = "❌ No OTP found. Please generate again.";
            $showOtpForm = false;
        } elseif (time() > $_SESSION['otp_expiry']) {
            $message = "⚠️ OTP expired. Request a new one.";
            unset($_SESSION['otp']);
            $showOtpForm = false;
        } elseif ($enteredOtp == $_SESSION['otp']) {
            $message = "✅ OTP verified successfully!";
            $_SESSION['otp_verified_email'] = $_SESSION['otp_email'];
            unset($_SESSION['otp']); // Clear OTP after success
            $showOtpForm = false;
            // Redirect to reset password page
            header("Location: reset-password.php");
            exit();
        } else {
            $message = "❌ Invalid OTP. Please try again.";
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
    <title>Forgot Password</title>
    <link rel="icon" type="image/png" href="./img/logo.png">
</head>

<body>
    <div style="margin-top: 50px; text-align:center;">

        <!-- Step 1: Email Form -->
        <form class="sign-in-form" method="POST" action="" style="justify-content: center; margin-top: 50px;">
            <h2 class="title">Forgot Password</h2>
            <p style="font-size: 14px; color: #555;">
                Enter your registered email to get an OTP.
            </p>
            <div class="input-field">
                <i class="fas fa-envelope"></i>
                <input type="email" placeholder="Email" name="email" required />
            </div>
            <input type="submit" value="Generate OTP" class="btn solid" />
        </form>

        <!-- Step 2: OTP Verification Form -->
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
            <script>
                var otpExpiry = <?php echo $_SESSION['otp_expiry']; ?> * 1000; // convert to ms
                var timerElement = document.getElementById("otp-timer");

                function updateTimer() {
                    var now = new Date().getTime();
                    var distance = otpExpiry - now;

                    if (distance < 0) {
                        clearInterval(timerInterval);
                        timerElement.innerHTML = "⏰ OTP expired. Please generate again.";
                        document.querySelector('input[name="otp"]').disabled = true;
                        document.querySelector('input[name="otp_submit"]').disabled = true;
                        return;
                    }

                    var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                    var seconds = Math.floor((distance % (1000 * 60)) / 1000);
                    minutes = minutes < 10 ? "0" + minutes : minutes;
                    seconds = seconds < 10 ? "0" + seconds : seconds;
                    timerElement.innerHTML = "OTP expires in: " + minutes + ":" + seconds;
                }

                var timerInterval = setInterval(updateTimer, 1000);
            </script>
        <?php endif; ?>

        <!-- Message -->
        <?php if (!empty($message)): ?>
            <p style="margin-top:20px; color:#333;"><?php echo $message; ?></p>
        <?php endif; ?>

        <div style="margin-top: 20px;">
            <a href="login.php" style="color: #4CAF50; font-size: 14px; text-decoration: none;">
                Back to Login
            </a>
        </div>
    </div>
</body>

</html>