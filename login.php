<?php
session_start();
?>
<script>
    // Check if user is logged in (PHP session)
    var isLoggedIn = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;

    if (isLoggedIn) {
        // Replace current page in history and redirect
        window.location.replace("index.php");
    }
</script>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="css/style.css" />
    <script src="https://kit.fontawesome.com/eeef8106cf.js" crossorigin="anonymous"></script>
    <title>Login</title>
    <link rel="icon" type="image/png" href="./img/logo.png">


    <style>
        .error {
            color: red;
            font-size: 13px;
        }

        .success {
            color: green;
            font-size: 13px;
        }
    </style>
</head>


<body>
    <div class="textFlow">
        <marquee behavior="" direction="left">
            ♻️ Reduce Food Waste, Feed More Lives | 🍲 Your leftover food can be someone's meal | 🤝 Join us to fight
            hunger |
            🌍 Save Food, Save Planet | ❤️ Share food, spread happiness.
        </marquee>
    </div>

    <?php if (isset($_GET['msg']) && $_GET['msg'] == 'account_deleted'): ?>
        <div class="alert alert-success position-fixed top-0 start-50 translate-middle-x mt-3"
            style="z-index: 9999; max-width: 500px;">
            ✅ Your account has been deleted successfully.
        </div>
        <script>
            setTimeout(function () {
                const alert = document.querySelector('.alert');
                if (alert) {
                    alert.style.transition = 'opacity 0.5s ease-out';
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 500);
                }
            }, 3000);
        </script>
    <?php endif; ?>

    <div class="container">
        <div class="forms-container">
            <div class="signin-signup">

                <!-- login form -->
                <form action="login-process.php" method="POST" class="sign-in-form" id="loginForm">
                    <h2 class="title">Sign in</h2>

                    <div class="input-field">
                        <i class="fas fa-envelope"></i>
                        <input type="email" placeholder="Email" name="email" id="email" />
                    </div>
                    <span class="error" id="emailError"></span>

                    <div class="input-field">
                        <i class="fas fa-lock"></i>
                        <input type="password" placeholder="Password" name="password" id="password" minlength="8" />
                    </div>
                    <span class="error" id="passwordError"></span>

                    <br>
                    <!-- Forgot Password Link -->
                    <div style="text-align: right; margin-top: 2px;">
                        <a href="forgot-password.php" class="forget-password">
                            Forgot Password?
                        </a>
                    </div>
                    <input type="submit" value="Login" name="login" class="btn solid" />
                </form>


                <!-- Sign Up Form -->
                <form id="registerForm" action="register-process.php" method="POST" class="sign-up-form">
                    <h2 class="title">Sign up</h2>

                    <div class="input-field">
                        <i class="fas fa-user"></i>
                        <input type="text" placeholder="First Name" name="firstName" required />
                    </div>
                    <small class="error" id="fnameError"></small>

                    <div class="input-field">
                        <i class="fas fa-user"></i>
                        <input type="text" placeholder="Last Name" name="lastName" required />
                    </div>
                    <small class="error" id="lnameError"></small>

                    <div class="input-field">
                        <i class="fas fa-phone-volume"></i>
                        <input type="tel" placeholder="Contact" name="contactNo" maxlength="10" pattern="[0-9]{10}"
                            required />
                    </div>
                    <small class="error" id="contactError"></small>

                    <div class="input-field">
                        <i class="fas fa-envelope"></i>
                        <input type="email" placeholder="Email" name="email" required />
                    </div>
                    <small class="error" id="emailError"></small>

                    <div class="input-field">
                        <i class="fas fa-user-tag"></i>
                        <select name="role" required>
                            <option value="" disabled selected hidden>Select Role</option>
                            <option value="Donor">Donor</option>
                            <option value="Volunteer">Volunteer</option>
                        </select>
                    </div>
                    <small class="error" id="roleError"></small>

                    <div class="input-field">
                        <i class="fas fa-lock"></i>
                        <input type="password" placeholder="Password" name="password" minlength="8" maxlength="12"
                            required />
                    </div>
                    <small class="error" id="passwordError"></small>

                    <div class="input-field">
                        <i class="fas fa-lock"></i>
                        <input type="password" placeholder="Confirm Password" name="confirmpassword" minlength="8"
                            maxlength="12" required />
                    </div>
                    <small class="error" id="cpasswordError"></small>
                    <input type="submit" class="btn" name="register" value="Sign up" />
                </form>
            </div>
        </div>

        <div class="panels-container">
            <div class="panel left-panel">
                <div class="content">
                    <h3>New here ?</h3>
                    <p>
                        BE THE HOPE, Your donation can make a difference in someone's life.
                        Join us in our mission.
                    </p>
                    <button class="btn transparent" id="sign-up-btn">
                        Sign up
                    </button>
                </div>
                <div class="leftImg">
                    <img src="https://i.postimg.cc/T1qBnyBR/Chat-GPT-Image-Jul-11-2025-11-57-04-PM-bria.png"
                        class="image">
                </div>
            </div>

            <div class="panel right-panel">
                <div class="content">
                    <h3>One of us ?</h3>
                    <p>
                        Welcome back! Log in to continue donating food,
                        and helping us reduce hunger together.
                    </p>
                    <button class="btn transparent" id="sign-in-btn"> Sign in </button>
                </div>
                <img src="https://i.postimg.cc/T1qBnyBR/Chat-GPT-Image-Jul-11-2025-11-57-04-PM-bria.png"
                    class="image" />
            </div>
        </div>
    </div>

    <script src="./js/validation.js"></script>
    <script src="./js/app.js"></script>
</body>

</html>