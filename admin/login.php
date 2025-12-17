<?php
session_start();
$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <title>Admin Login | ZeroWaste</title>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link id="theme-style" rel="stylesheet" href="includes/styles.css">
    <link rel="shortcut icon" href="./assets/images/logo.png">

    <script>
        // Check if user is logged in (PHP session)
        var isLoggedIn = <?php echo isset($_SESSION['admin_user_id']) ? 'true' : 'false'; ?>;

        if (isLoggedIn) {
            // Replace current page in history and redirect
            window.location.replace("index.php");
        }
    </script>

</head>

<body class="login-page-body">
    <div class="login-wrapper">
        <div class="login-container">
            <div class="login-left">
                <div class="login-left-content">
                    <div class="login-logo">
                        <img src="assets/images/zfooter.png" alt="ZeroWaste Logo">
                    </div>
                    <h1>ZeroWaste</h1>
                    <p class="subtitle">Plate to People</p>
                </div>
            </div>

            <div class="login-right">
                <div class="login-header">
                    <h2>Admin Login</h2>
                    <p>Welcome back! Please login to your account</p>
                </div>

                <!-- ✅ Error message -->
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger text-center p-2 mb-3" style="font-size: 0.9rem;">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form class="auth-form login-form" action="login-process.php" method="POST">
                    <div class="form-group">
                        <label for="signin-email">Email Address</label>
                        <div class="input-group-custom">
                            <i class="bi bi-envelope-fill"></i>
                            <input id="signin-email" name="email" type="email" class="form-control-custom"
                                placeholder="Enter your email" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="signin-password">Password</label>
                        <div class="input-group-custom">
                            <i class="bi bi-lock-fill"></i>
                            <input id="signin-password" name="password" type="password" class="form-control-custom"
                                placeholder="Enter your password" required>
                        </div>
                    </div>

                    <button type="submit" class="btn-login">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Login to Dashboard
                    </button>
                </form>

                <div class="login-footer">
                    <p>
                        <i class="bi bi-recycle"></i>
                        Reducing Food Waste, One Meal at a Time
                        <i class="bi bi-heart-fill"></i>
                    </p>
                </div>
            </div>
        </div>
    </div>
</body>

</html>