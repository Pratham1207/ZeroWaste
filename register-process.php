<?php
session_start();
include_once './config/database.php';
require './PHPMailer/src/PHPMailer.php';
require './PHPMailer/src/SMTP.php';
require './PHPMailer/src/Exception.php';


use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Always JSON
header('Content-Type: application/json');

// Prevent PHP errors from breaking JSON
ini_set('display_errors', 0);
error_reporting(E_ALL);

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["status" => "error", "message" => "Invalid request method"]);
    exit;
}

// Validate connection
if (!isset($conn) || $conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "Database connection failed"]);
    exit;
}

$fname = trim($_POST['firstName'] ?? '');
$lname = trim($_POST['lastName'] ?? '');
$contact = trim($_POST['contactNo'] ?? '');
$email = trim($_POST['email'] ?? '');
$role = trim($_POST['role'] ?? '');
$password = trim($_POST['password'] ?? '');
$confirm_password = trim($_POST['confirmpassword'] ?? '');

// ---- VALIDATIONS ----
if (empty($fname) || empty($lname) || empty($contact) || empty($email) || empty($password)) {
    echo json_encode(["status" => "error", "message" => "All fields required"]);
    exit;
}
if (!preg_match("/^[A-Za-z]+$/", $fname) || !preg_match("/^[A-Za-z]+$/", $lname)) {
    echo json_encode(["status" => "error", "message" => "Names must be alphabets"]);
    exit;
}
if (!preg_match("/^[6-9][0-9]{9}$/", $contact)) {
    echo json_encode(["status" => "error", "message" => "Invalid contact number"]);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(["status" => "error", "message" => "Invalid email"]);
    exit;
}
if (strlen($password) < 8 || !preg_match("/[A-Z]/", $password) || !preg_match("/[a-z]/", $password) || !preg_match("/[0-9]/", $password)) {
    echo json_encode(["status" => "error", "message" => "Password must include uppercase, lowercase, and number"]);
    exit;
}
if ($password !== $confirm_password) {
    echo json_encode(["status" => "error", "message" => "Passwords do not match"]);
    exit;
}

// ---- CHECK IF EMAIL EXISTS ----
$check = $conn->prepare("SELECT UserId FROM User WHERE Email = ?");
if (!$check) {
    echo json_encode(["status" => "error", "message" => "Database error"]);
    exit;
}
$check->bind_param("s", $email);
$check->execute();
$check->store_result();
if ($check->num_rows > 0) {
    echo json_encode(["status" => "error", "message" => "Email already exists"]);
    $check->close();
    exit;
}
$check->close();

// ---- SANITIZE ----
$fname = ucfirst(strtolower($fname));
$lname = ucfirst(strtolower($lname));

// ---- GENERATE OTP ----
$otp = rand(100000, 999999);
$_SESSION['pending_user'] = [
    'fname' => $fname,
    'lname' => $lname,
    'contact' => $contact,
    'email' => $email,
    'role' => $role,
    'password' => password_hash($password, PASSWORD_DEFAULT)
];
$_SESSION['otp'] = $otp;
$_SESSION['otp_expiry'] = time() + 300; // 5 minutes

// ---- SEND OTP EMAIL ----
$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'noreply.zerowaste10@gmail.com';
    $mail->Password = 'fpkf kelv ebsh btep'; // Gmail App Password
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    $mail->setFrom('noreply.zerowaste10@gmail.com', 'Zero Waste');
    $mail->addAddress($email);
    $mail->isHTML(true);
    $mail->Subject = 'ZeroWaste - Email Verification OTP';
    $mail->Body = "
        <html>
            <body style='margin:0; padding:0; background-color:#f8f9fa; font-family:Segoe UI, Roboto, Helvetica, Arial, sans-serif;'>
                <div style='max-width:600px; margin:30px auto; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 4px 15px rgba(0,0,0,0.1);'>
                    <div style='background:linear-gradient(135deg,#00796B,#26A69A); color:white; text-align:center; padding:25px 10px;'>
                        <h1 style='margin:0; font-size:26px;'>🌱 Zero Waste</h1>
                        <p style='margin:5px 0 0; font-size:14px;'>Leftover Food Management System</p>
                    </div>
                    <div style='padding:30px; text-align:center; color:#333;'>
                        <h2 style='color:#004D40; margin-bottom:10px;'>Email Verification</h2>
                        <p style='font-size:15px; line-height:1.5;'>Dear $fname,</p>
                        <p style='font-size:15px;'>Please use the following OTP to verify your email:</p>
                        <div style='margin:25px 0;'>
                            <span style='display:inline-block; background:#E0F2F1; color:#00695C; font-size:36px; font-weight:bold; letter-spacing:5px; padding:15px 30px; border-radius:10px; border:2px solid #00796B;'>$otp</span>
                        </div>
                        <p style='color:#b71c1c; font-weight:bold;'>⚠️ This OTP will expire in 5 minutes.</p>
                    </div>
                    <div style='background:#f1f8e9; text-align:center; padding:15px; font-size:13px; color:#33691E; border-top:1px solid #c5e1a5;'>— The Zero Waste Support Team</div>
                </div>
            </body>
        </html>";

    $mail->send();

    echo json_encode(["status" => "success", "message" => "OTP sent successfully"]);

} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => "Email could not be sent. {$mail->ErrorInfo}"]);
}
?>