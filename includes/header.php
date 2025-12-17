<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$user_name = $_SESSION['user_name'] ?? '';
$user_role = isset($_SESSION['role']) ? $_SESSION['role'] : '';
$current_page = basename($_SERVER['PHP_SELF']);
?>
<script>
// prevent back button navigation after login/logout
history.pushState(null, null, location.href);
window.onpopstate = function() {
    history.go(1);
};
</script>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'Home | ZeroWaste'; ?></title>

    <!-- css and icons -->
    <link rel="icon" type="image/png" href="./img/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="./css/bootstrap.min.css" rel="stylesheet">
    <link href="./css/bootstrap-icons.css" rel="stylesheet">
    <link href="./css/zeroWaste.css" rel="stylesheet">
</head>

<body id="section_1">

    <!-- header marquee -->
    <header class="site-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12 p-0">
                    <marquee direction="left" style="width:100%;">
                        ♻️ Reduce Food Waste, Feed More Lives | 🍲 Your leftover food can be someone’s meal | 🤝 Join us
                        to fight hunger | 🌍 Save Food, Save Planet | ❤️ Share food, spread happiness.
                    </marquee>
                </div>
            </div>
        </div>
    </header>

    <!-- navigation bar -->
    <nav class="navbar navbar-expand-lg bg-light shadow-lg">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <img src="https://i.postimg.cc/T1qBnyBR/Chat-GPT-Image-Jul-11-2025-11-57-04-PM-bria.png"
                    class="logo img-fluid" alt="Zerowaste">
                <span>
                    ZeroWaste
                    <small>Plate to People</small>
                </span>
            </a>

            <!-- mobile toggle -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <!-- main nav links -->
                    <li class="nav-item">
                        <a class="nav-link <?php if ($current_page == 'index.php')
                            echo 'active'; ?>" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php if ($current_page == 'about.php')
                            echo 'active'; ?>" href="about.php">Who we are</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php if ($current_page == 'services.php')
                            echo 'active'; ?>" href="services.php">What We Do</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php if ($current_page == 'contact.php')
                            echo 'active'; ?>" href="contact.php">Contact</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php if ($current_page == 'leaderboard.php')
                                    echo 'active'; ?>" href="leaderboard.php">Leaderboard</a>
                    </li>
                    <?php if (isset($_SESSION['user_id']) && isset($_SESSION['user_name'])): ?>
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] !== 'Volunteer'): ?>

                    <li class="nav-item">
                        <a class="nav-link <?php if ($current_page == 'donate.php')
                                    echo 'active'; ?>" href="donate.php">Donate</a>
                    </li>
                    <?php endif; ?>


                    <!-- user dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center 
                            <?php if ($current_page == 'profile.php')
                                echo 'active'; ?>" href="#" id="navbarUserDropdown" role="button"
                            data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user-circle" style="font-size:28px;"></i>
                            <span class="ms-2" style="font-size: 23px;"><?= htmlspecialchars($user_name) ?></span>
                        </a>

                        <ul class="dropdown-menu dropdown-menu-end dropdown-menu-light shadow-sm border-0 rounded-3 py-2"
                            aria-labelledby="navbarUserDropdown" style="min-width: 220px;">

                            <li>
                                <a class="dropdown-item d-flex align-items-center py-2 px-3 gap-2" href="profile.php">
                                    <i class="bi bi-person-circle text-primary"></i>
                                    <span>Profile</span>
                                </a>
                            </li>

                            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'Volunteer'): ?>
                            <!-- Volunteer Dashboard for volunteers -->
                            <li>
                                <a class="dropdown-item d-flex align-items-center py-2 px-3 gap-2" href="volunteer.php">
                                    <i class="bi bi-person-badge text-warning"></i>
                                    <span>Volunteer Dashboard</span>
                                </a>
                            </li>
                            <?php else: ?>
                            <!-- Donation History for non-volunteers -->
                            <li>
                                <a class="dropdown-item d-flex align-items-center py-2 px-3 gap-2"
                                    href="donation-history.php">
                                    <i class="bi bi-clock-history text-info"></i>
                                    <span>Donation History</span>
                                </a>
                            </li>
                            <?php endif; ?>

                            <li>
                                <a class="dropdown-item d-flex align-items-center py-2 px-3 gap-2" href="feedback.php">
                                    <i class="bi bi-chat-dots text-success"></i>
                                    <span>Feedback</span>
                                </a>
                            </li>
                            <li>
                                <hr class="dropdown-divider my-2">
                            </li>
                            <li>
                                <a class="dropdown-item text-danger d-flex align-items-center py-2 px-3 gap-2"
                                    href="./includes/logout.php">
                                    <i class="bi bi-box-arrow-right"></i>
                                    <strong>Logout</strong>
                                </a>
                            </li>
                        </ul>
                    </li>

                    <?php else: ?>
                    <!-- login link when user not logged in -->
                    <li class="nav-item">
                        <a class="nav-link <?php if ($current_page == 'login.php')
                                echo 'active'; ?>" href="login.php">
                            <i class="fas fa-sign-in-alt"></i> Login
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>