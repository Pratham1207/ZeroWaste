<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if logged in with admin session variables
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true || !isset($_SESSION['admin_user_id'])) {
    header("Location: login.php");
    exit();
}

// Additional check: Verify user has Admin role
if (!isset($_SESSION['admin_role']) || $_SESSION['admin_role'] !== 'Admin') {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['admin_user_id'];
$userName = $_SESSION['admin_user_name'] ?? 'Admin';
$userRole = $_SESSION['admin_role'] ?? 'Admin';
$current_page = basename($_SERVER['PHP_SELF']);
?>
<script>
    // Prevent back button navigation
    history.pushState(null, null, location.href);
    window.onpopstate = function () {
        history.go(1);
    };
</script>

<!DOCTYPE html>
<html lang="en">

<head>
    <title><?php echo isset($page_title) ? $page_title : 'Admin Dashboard | ZeroWaste'; ?></title>

    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= htmlspecialchars($userName) ?> - Admin Dashboard | ZeroWaste">
    <meta name="author" content="group 4">
    <link rel="shortcut icon" href="./assets/images/logo.png">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Custom Styles -->
    <link id="theme-style" rel="stylesheet" href="./includes/styles.css">
</head>

<body class="app">
    <?php $currentPage = basename($_SERVER['PHP_SELF']); ?>

    <header class="app-header fixed-top">
        <div class="app-header-inner">
            <div class="container-fluid py-2">
                <div class="app-header-content">
                    <div class="row justify-content-between align-items-center">

                        <!-- Sidepanel Toggler -->
                        <div class="col-auto">
                            <a id="sidepanel-toggler" class="sidepanel-toggler d-inline-block" href="#">
                                <i class="bi bi-list fs-3"></i>
                            </a>
                        </div>

                        <!-- Utilities -->
                        <div class="app-utilities col-auto d-flex align-items-center gap-3 pe-3">

                            <!-- Notifications -->
                            <div class="app-utility-item app-notifications-dropdown dropdown">
                                <a class="dropdown-toggle no-toggle-arrow" id="notifications-dropdown-toggle"
                                    data-bs-toggle="dropdown" href="#" role="button" aria-expanded="false"
                                    title="Notifications">
                                    <i class="bi bi-bell fs-4"></i>

                                    <?php
                                    include_once './config/database.php';

                                    $donationQuery = "
                                    SELECT d.DonationId, d.FoodName, d.FoodType, d.CreatedAt, u.Fname, u.Lname
                                    FROM fooddonation d
                                    LEFT JOIN User u ON d.UserId = u.UserId
                                    ORDER BY d.CreatedAt DESC
                                    LIMIT 5
                                ";

                                    $donationResult = $con->query($donationQuery);
                                    $donationCount = $donationResult ? $donationResult->num_rows : 0;
                                    ?>

                                    <?php if ($donationCount > 0): ?>
                                        <span class="icon-badge"><?= $donationCount ?></span>
                                    <?php endif; ?>
                                </a>

                                <div class="dropdown-menu p-0" aria-labelledby="notifications-dropdown-toggle">
                                    <div class="dropdown-header fw-bold px-3 py-2">
                                        <i class="bi bi-bell-fill me-2"></i>Latest Donations
                                    </div>
                                    <div class="list-group list-group-flush">
                                        <?php
                                        if ($donationResult && $donationResult->num_rows > 0) {
                                            while ($donation = $donationResult->fetch_assoc()) {
                                                $donorName = trim(($donation['Fname'] ?? '') . " " . ($donation['Lname'] ?? ''));
                                                $donorName = $donorName !== "" ? $donorName : "Anonymous";

                                                echo "<div class='list-group-item small py-3'>";
                                                echo "<div class='d-flex justify-content-between align-items-start'>";
                                                echo "<div class='flex-grow-1'>";
                                                echo "<div class='d-flex align-items-center mb-1'>";
                                                echo "<i class='bi bi-box-seam text-success me-2'></i>";
                                                echo "<strong class='text-dark'>{$donation['FoodName']}</strong>";
                                                echo "<span class='badge bg-gradient ms-2'>{$donation['FoodType']}</span>";
                                                echo "</div>";
                                                echo "<small class='text-muted ms-4'><i class='bi bi-person me-1'></i>{$donorName}</small>";
                                                echo "</div>";
                                                echo "<small class='text-muted text-nowrap ms-2'>" . date("M d, H:i", strtotime($donation['CreatedAt'])) . "</small>";
                                                echo "</div>";
                                                echo "</div>";
                                            }
                                        } else {
                                            echo "<div class='list-group-item text-center text-muted py-4'>";
                                            echo "<i class='bi bi-inbox fs-1 d-block mb-2 opacity-50'></i>";
                                            echo "<small>No new donations</small>";
                                            echo "</div>";
                                        }
                                        ?>
                                    </div>
                                    <div class="dropdown-footer text-center py-3">
                                        <a href="manage-donations.php" class="text-decoration-none small fw-semibold">
                                            View All Donations <i class="bi bi-arrow-right ms-1"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <!-- User Dropdown -->
                            <div class="app-utility-item app-user-dropdown dropdown">
                                <a class="nav-link dropdown-toggle d-flex align-items-center" id="user-dropdown-toggle"
                                    data-bs-toggle="dropdown" href="#" role="button" aria-expanded="false">
                                    <i class="bi bi-person-circle" style="font-size:28px;"></i>
                                    <span class="ms-2"
                                        style="font-size: 18px;"><?= htmlspecialchars($userName) ?></span>
                                </a>

                                <ul class="dropdown-menu dropdown-menu-end dropdown-menu-light shadow-sm border-0 rounded-3 py-2"
                                    aria-labelledby="user-dropdown-toggle" style="min-width: 220px;">

                                    <li>
                                        <a class="dropdown-item d-flex align-items-center py-2 px-3 gap-2"
                                            href="profile.php">
                                            <i class="bi bi-person-circle text-primary"></i>
                                            <span>Profile</span>
                                        </a>
                                    </li>

                                    <li>
                                        <hr class="dropdown-divider my-2">
                                    </li>

                                    <li>
                                        <a class="dropdown-item text-danger d-flex align-items-center py-2 px-3 gap-2"
                                            href="includes/logout.php">
                                            <i class="bi bi-box-arrow-right"></i>
                                            <strong>Logout</strong>
                                        </a>
                                    </li>
                                </ul>
                            </div>

                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidepanel -->
            <div id="app-sidepanel" class="app-sidepanel">
                <div id="sidepanel-drop" class="sidepanel-drop"></div>
                <div class="sidepanel-inner d-flex flex-column">
                    <a href="#" id="sidepanel-close" class="sidepanel-close">&times;</a>

                    <!-- Branding -->
                    <div class="app-branding">
                        <a class="app-logo" href="index.php">
                            <img class="logo-icon me-2" src="assets/images/zfooter.png" alt="logo">
                            <span>
                                <span class="logo-text">ZeroWaste</span>
                                <small class="logo-subtitle">Admin Dashboard</small>
                            </span>
                        </a>
                    </div>

                    <nav id="app-nav-main" class="app-nav app-nav-main flex-grow-1">
                        <ul class="app-menu list-unstyled accordion" id="menu-accordion">

                            <li class="nav-item">
                                <a class="nav-link text-decoration-none <?= ($currentPage == 'index.php') ? 'active' : '' ?>"
                                    href="index.php">
                                    <span class="nav-icon"><i class="bi bi-house-door-fill"></i></span>
                                    <span class="nav-link-text">Overview</span>
                                </a>
                            </li>

                            <li
                                class="nav-item has-submenu <?= in_array($currentPage, ['manage-users.php', 'manage-donations.php', 'manage-volunteers.php']) ? 'active' : '' ?>">
                                <a class="nav-link submenu-toggle text-decoration-none" href="#submenu-manage"
                                    data-bs-toggle="collapse" aria-expanded="false">
                                    <span class="nav-icon"><i class="bi bi-gear-fill"></i></span>
                                    <span class="nav-link-text">Management</span>
                                    <span class="submenu-arrow"><i class="bi bi-chevron-down"></i></span>
                                </a>
                                <div id="submenu-manage"
                                    class="collapse submenu submenu-2 <?= in_array($currentPage, ['manage-users.php', 'manage-donations.php', 'manage-volunteers.php']) ? 'show' : '' ?>"
                                    data-bs-parent="#menu-accordion">
                                    <ul class="submenu-list list-unstyled">
                                        <li class="submenu-item"><a
                                                class="submenu-link text-decoration-none <?= ($currentPage == 'manage-users.php') ? 'active' : '' ?>"
                                                href="manage-users.php">Manage Users</a></li>
                                        <li class="submenu-item"><a
                                                class="submenu-link text-decoration-none <?= ($currentPage == 'manage-donations.php') ? 'active' : '' ?>"
                                                href="manage-donations.php">Manage Donations</a></li>
                                        <li class="submenu-item"><a
                                                class="submenu-link text-decoration-none <?= ($currentPage == 'manage-volunteers.php') ? 'active' : '' ?>"
                                                href="manage-volunteers.php">Manage Volunteers</a></li>
                                    </ul>
                                </div>
                            </li>

                            <li
                                class="nav-item has-submenu <?= in_array($currentPage, ['feedback.php', 'chart.php']) ? 'active' : '' ?>">
                                <a class="nav-link submenu-toggle text-decoration-none" href="#submenu-reports"
                                    data-bs-toggle="collapse" aria-expanded="false">
                                    <span class="nav-icon"><i class="bi bi-bar-chart-fill"></i></span>
                                    <span class="nav-link-text">Reports</span>
                                    <span class="submenu-arrow"><i class="bi bi-chevron-down"></i></span>
                                </a>
                                <div id="submenu-reports"
                                    class="collapse submenu submenu-2 <?= in_array($currentPage, ['feedback.php', 'chart.php']) ? 'show' : '' ?>"
                                    data-bs-parent="#menu-accordion">
                                    <ul class="submenu-list list-unstyled">
                                        <li class="submenu-item"><a
                                                class="submenu-link text-decoration-none <?= ($currentPage == 'feedback.php') ? 'active' : '' ?>"
                                                href="feedback.php">Feedbacks</a></li>
                                        <li class="submenu-item"><a
                                                class="submenu-link text-decoration-none <?= ($currentPage == 'contact.php') ? 'active' : '' ?>"
                                                href="contact.php">Contact Queries</a></li>
                                    </ul>
                                </div>
                            </li>

                        </ul>
                    </nav>
                </div>
            </div>
    </header>