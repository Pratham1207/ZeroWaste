<?php
session_start();
header('Content-Type: application/json');
include_once './config/database.php';

// If already logged in
if (isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "success", "message" => "Already logged in"]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // 🔹 Validation
    if (empty($email) || empty($password)) {
        echo json_encode(["status" => "error", "message" => "⚠️ Email and password are required!"]);
        exit();
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(["status" => "error", "message" => "⚠️ Invalid email format!"]);
        exit();
    }

    //  Fetch user from DB
    $stmt = $conn->prepare("SELECT * FROM User WHERE Email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows === 1) {
        $row = $result->fetch_assoc();

        //  Verify password
        if (password_verify($password, $row['Password'])) {
            session_regenerate_id(true); // Prevent session fixation

            $_SESSION['user_id'] = $row['UserId'];
            $_SESSION['user_email'] = $row['Email'];
            $_SESSION['user_name'] = $row['Fname'];
            $_SESSION['role'] = $row['Role'];

            // Optional cookies
            setcookie("user_email", $row['Email'], time() + (86400 * 30), "/", "", false, true);
            setcookie("user_name", $row['Fname'], time() + (86400 * 30), "/", "", false, true);

            echo json_encode([
                "status" => "success",
                "message" => "👋 Welcome back, " . $row['Fname'] . "!"
            ]);
        } else {
            echo json_encode(["status" => "error", "message" => "❌ Incorrect password!"]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "⚠️ No account found with this email!"]);
    }

    $stmt->close();
    $conn->close();
}