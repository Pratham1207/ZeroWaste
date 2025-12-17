<?php
session_start();
include_once 'config/database.php';

// If already logged in as admin
if (isset($_SESSION['admin_user_id'])) {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Validation
    if (empty($email) || empty($password)) {
        $_SESSION['login_error'] = "⚠️ Email and password are required!";
        header("Location: login.php");
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['login_error'] = "⚠️ Invalid email format!";
        header("Location: login.php");
        exit();
    }

    // Fetch user from DB
    $stmt = $con->prepare("SELECT * FROM User WHERE Email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows === 1) {
        $row = $result->fetch_assoc();

        // Check if user has Admin role
        if ($row['Role'] !== 'Admin') {
            $_SESSION['login_error'] = "🚫 Access Denied! Only administrators can access this panel.";
            header("Location: login.php");
            exit();
        }

        // Verify password
        if (password_verify($password, $row['Password'])) {
            session_regenerate_id(true); // Prevent session fixation

            $_SESSION['admin_user_id'] = $row['UserId'];
            $_SESSION['admin_user_email'] = $row['Email'];
            $_SESSION['admin_user_name'] = $row['Fname'];
            $_SESSION['admin_role'] = $row['Role'];
            $_SESSION['admin_logged_in'] = true;

            header("Location: index.php");
            exit();
        } else {
            $_SESSION['login_error'] = "❌ Incorrect password!";
        }
    } else {
        $_SESSION['login_error'] = "⚠️ No account found with this email!";
    }

    $stmt->close();
    $con->close();
    header("Location: login.php");
    exit();
}