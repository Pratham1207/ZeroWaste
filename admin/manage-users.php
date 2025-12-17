<?php
$page_title = "Manage Users | Admin - ZeroWaste";
require_once 'config/database.php';

// Handle Activate / Deactivate / Delete logic
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);

    if ($_GET['action'] === 'activate') {
        $con->query("UPDATE user SET IsActive = 1 WHERE UserId = $id");
        $_SESSION['success'] = "User activated successfully!";
    } elseif ($_GET['action'] === 'deactivate') {
        $con->query("UPDATE user SET IsActive = 0 WHERE UserId = $id");
        $_SESSION['success'] = "User deactivated successfully!";
    } elseif ($_GET['action'] === 'delete') {
        // Prevent deleting yourself
        if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $id) {
            $_SESSION['error'] = "You cannot delete your own account!";
        } else {
            $stmt = $con->prepare("DELETE FROM user WHERE UserId = ?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                $_SESSION['success'] = "User deleted successfully!";
            } else {
                $_SESSION['error'] = "Failed to delete user!";
            }
            $stmt->close();
        }
    }

    header("Location: manage-users.php");
    exit();
}

include_once 'includes/header.php';

// Fetch statistics (excluding admins)
$total_users = $con->query("SELECT COUNT(*) as total FROM user WHERE Role != 'admin'")->fetch_assoc()['total'];
$active_users = $con->query("SELECT COUNT(*) as total FROM user WHERE IsActive = 1 AND Role != 'admin'")->fetch_assoc()['total'];
$inactive_users = $con->query("SELECT COUNT(*) as total FROM user WHERE IsActive = 0 AND Role != 'admin'")->fetch_assoc()['total'];
$total_admins = $con->query("SELECT COUNT(*) as total FROM user WHERE Role = 'admin'")->fetch_assoc()['total'];
$total_volunteers = $con->query("SELECT COUNT(*) as total FROM user WHERE Role = 'volunteer'")->fetch_assoc()['total'];
$total_donors = $con->query("SELECT COUNT(*) as total FROM user WHERE Role = 'donor'")->fetch_assoc()['total'];
$users_this_month = $con->query("SELECT COUNT(*) as total FROM user WHERE MONTH(CreatedAt) = MONTH(CURDATE()) AND YEAR(CreatedAt) = YEAR(CURDATE()) AND Role != 'admin'")->fetch_assoc()['total'];

// Fetch users grouped by status (excluding admins)
$users_all = $con->query("SELECT * FROM user WHERE Role != 'admin' ORDER BY CreatedAt DESC");
$users_active = $con->query("SELECT * FROM user WHERE IsActive = 1 AND Role != 'admin' ORDER BY CreatedAt DESC");
$users_inactive = $con->query("SELECT * FROM user WHERE IsActive = 0 AND Role != 'admin' ORDER BY CreatedAt DESC");

// Fetch data for charts
// Users registered per month (last 6 months) - excluding admins
$monthly_users = [];
$monthly_query = "
    SELECT 
        DATE_FORMAT(CreatedAt, '%b %Y') as month,
        COUNT(*) as total
    FROM user
    WHERE CreatedAt >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    AND Role != 'admin'
    GROUP BY YEAR(CreatedAt), MONTH(CreatedAt)
    ORDER BY YEAR(CreatedAt), MONTH(CreatedAt)
";
$monthly_result = $con->query($monthly_query);
if ($monthly_result) {
    while ($row = $monthly_result->fetch_assoc()) {
        $monthly_users[] = $row;
    }
}

// Role distribution - excluding admins
$role_distribution = [];
$role_query = "
    SELECT Role, COUNT(*) as count
    FROM user
    WHERE Role != 'admin'
    GROUP BY Role
    ORDER BY count DESC
";
$role_result = $con->query($role_query);
if ($role_result) {
    while ($row = $role_result->fetch_assoc()) {
        $role_distribution[] = $row;
    }
}

// Active vs Inactive
$status_data = [
    ['status' => 'Active', 'count' => $active_users],
    ['status' => 'Inactive', 'count' => $inactive_users]
];
?>

<div class="app-wrapper">
    <div class="app-content pt-3 p-md-3 p-lg-4">
        <div class="container-xl">

            <!-- Page Header -->
            <div class="row g-3 mb-4 align-items-center justify-content-center">
                <div class="col-auto text-center">
                    <h1 class="app-page-title mb-2">
                        <i class="bi bi-people-fill me-2"></i>User Management
                    </h1>
                    <p class="text-muted mb-0">Manage and monitor all platform users</p>
                </div>
            </div>

            <!-- Success / Error messages -->
            <?php
            if (isset($_SESSION['success'])) {
                echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>' . $_SESSION['success'] . '
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>';
                unset($_SESSION['success']);
            }
            if (isset($_SESSION['error'])) {
                echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>' . $_SESSION['error'] . '
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>';
                unset($_SESSION['error']);
            }
            ?>

            <!-- Statistics Cards -->
            <div class="d-flex flex-wrap gap-3 mb-4">
                <!-- Total Users -->
                <div class="card border-0 shadow-sm stat-card stat-card-primary flex-fill"
                    style="min-width: 250px; max-width: 300px;">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted mb-2 small">Total Users</p>
                                <h2 class="mb-0 fw-bold"><?= $total_users ?></h2>
                            </div>
                            <div class="stat-icon stat-icon-primary">
                                <i class="bi bi-people"></i>
                            </div>
                        </div>
                        <div class="mt-3">
                            <span class="badge bg-primary bg-opacity-10 text-primary">
                                <i class="bi bi-graph-up"></i> All time
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Active Users -->
                <div class="card border-0 shadow-sm stat-card stat-card-success flex-fill"
                    style="min-width: 250px; max-width: 300px;">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted mb-2 small">Active Users</p>
                                <h2 class="mb-0 fw-bold"><?= $active_users ?></h2>
                            </div>
                            <div class="stat-icon stat-icon-accent">
                                <i class="bi bi-person-check"></i>
                            </div>
                        </div>
                        <div class="mt-3">
                            <span class="badge bg-success bg-opacity-10 text-success">
                                <?= $total_users > 0 ? round(($active_users / $total_users) * 100) : 0 ?>% of total
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Inactive Users -->
                <div class="card border-0 shadow-sm stat-card stat-card-warning flex-fill"
                    style="min-width: 250px; max-width: 300px;">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted mb-2 small">Inactive Users</p>
                                <h2 class="mb-0 fw-bold"><?= $inactive_users ?></h2>
                            </div>
                            <div class="stat-icon stat-icon-secondary">
                                <i class="bi bi-person-dash"></i>
                            </div>
                        </div>
                        <div class="mt-3">
                            <span class="badge bg-warning bg-opacity-10 text-warning">
                                <?= $total_users > 0 ? round(($inactive_users / $total_users) * 100) : 0 ?>% of total
                            </span>
                        </div>
                    </div>
                </div>

                <!-- New This Month -->
                <div class="card border-0 shadow-sm stat-card stat-card-info flex-fill"
                    style="min-width: 250px; max-width: 300px;">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted mb-2 small">New This Month</p>
                                <h2 class="mb-0 fw-bold"><?= $users_this_month ?></h2>
                            </div>
                            <div class="stat-icon stat-icon-brown">
                                <i class="bi bi-person-plus"></i>
                            </div>
                        </div>
                        <div class="mt-3">
                            <span class="badge bg-info bg-opacity-10 text-info">
                                <i class="bi bi-calendar"></i> <?= date('F Y') ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>



            <!-- Search and Filter Section -->
            <div class="row g-3 mb-4">
                <div class="col-12">
                    <div class="user-search-filter-card">
                        <div class="p-4">
                            <div class="row mb-3">
                                <div class="col-12 text-center">
                                    <h5 class="mb-1" style="font-weight: 700; font-size: 1.15rem;">
                                        <i class="bi bi-filter-circle me-2"></i>Search & Filter Users
                                    </h5>
                                    <p class="mb-0 small" style="color: #6c757d;">Use the search and filters below to
                                        find
                                        specific users</p>
                                </div>
                            </div>
                            <div class="row g-3 align-items-end">
                                <div class="col-lg-5 col-md-12">
                                    <label class="small mb-2" style="color: var(--zw-primary); font-weight: 500;">
                                        <i class="bi bi-search me-1"></i>Search Users
                                    </label>
                                    <div class="input-group">
                                        <span class="user-search-icon-wrapper">
                                            <i class="bi bi-search user-search-filter-icon"></i>
                                        </span>
                                        <input type="text" id="searchUsers" class="user-search-input"
                                            placeholder="Search by name, email, or phone...">
                                    </div>
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="small mb-2" style="color: var(--zw-primary); font-weight: 500;">
                                        <i class="bi bi-person-badge-fill me-1"></i>Role
                                    </label>
                                    <select id="filterRole" class="user-filter-select">
                                        <option value="">All Roles</option>
                                        <option value="volunteer">Volunteer</option>
                                        <option value="donor">Donor</option>
                                    </select>
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="small mb-2" style="color: var(--zw-primary); font-weight: 500;">
                                        <i class="bi bi-toggle2-on me-1"></i>Status
                                    </label>
                                    <select id="filterStatus" class="user-filter-select">
                                        <option value="">All Status</option>
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                </div>
                                <div class="col-lg-1 col-md-12">
                                    <button type="button" class="user-filter-reset-btn"
                                        onclick="document.getElementById('searchUsers').value=''; document.getElementById('filterRole').value=''; document.getElementById('filterStatus').value=''; filterTable();"
                                        title="Clear all filters">
                                        <i class="bi bi-arrow-clockwise"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="mb-4">
                <ul class="nav nav-pills justify-content-center gap-3 mb-0 user-tabs-navigation" id="users-table-tab"
                    role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active px-4 py-2 rounded-pill fw-semibold user-tab-btn" id="all-tab"
                            data-bs-toggle="tab" data-bs-target="#users-all" type="button" role="tab">
                            <i class="bi bi-people-fill me-2"></i>All Users
                            <span class="badge rounded-pill ms-2 user-tab-badge"><?= $total_users ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link px-4 py-2 rounded-pill fw-semibold user-tab-btn" id="active-tab"
                            data-bs-toggle="tab" data-bs-target="#users-active" type="button" role="tab">
                            <i class="bi bi-person-check-fill me-2"></i>Active
                            <span
                                class="badge rounded-pill ms-2 user-tab-badge badge-active"><?= $active_users ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link px-4 py-2 rounded-pill fw-semibold user-tab-btn" id="inactive-tab"
                            data-bs-toggle="tab" data-bs-target="#users-inactive" type="button" role="tab">
                            <i class="bi bi-person-dash-fill me-2"></i>Inactive
                            <span
                                class="badge rounded-pill ms-2 user-tab-badge badge-inactive"><?= $inactive_users ?></span>
                        </button>
                    </li>
                </ul>
            </div>

            <div class="tab-content user-table-content">

                <!-- All Users -->
                <div class="tab-pane fade show active" id="users-all">
                    <div class="app-card app-card-orders-table shadow-sm mb-5">
                        <div class="app-card-body">
                            <div class="table-scroll-container">
                                <table class="table app-table-hover mb-0 text-left modern-user-table"
                                    id="usersTableAll">
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Contact</th>
                                            <th>Role</th>
                                            <th>Status</th>
                                            <th>Joined</th>
                                            <th class="text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($users_all->num_rows > 0): ?>
                                            <?php while ($row = $users_all->fetch_assoc()): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="user-avatar me-3"><i class="bi bi-person-fill"></i>
                                                            </div>
                                                            <div>
                                                                <div class="user-name">
                                                                    <?php echo htmlspecialchars($row['Fname'] . ' ' . $row['Lname']); ?>
                                                                </div>
                                                                <div class="user-email">
                                                                    <?php echo htmlspecialchars($row['Email']); ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <i
                                                            class="bi bi-telephone-fill me-2 text-muted"></i><?php echo htmlspecialchars($row['Phone']); ?>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $role = strtolower($row['Role']);
                                                        if ($role === 'admin')
                                                            echo '<span class="role-badge role-admin"><i class="bi bi-shield-fill-check me-1"></i>Admin</span>';
                                                        elseif ($role === 'volunteer')
                                                            echo '<span class="role-badge role-volunteer"><i class="bi bi-hand-thumbs-up-fill me-1"></i>Volunteer</span>';
                                                        elseif ($role === 'donor')
                                                            echo '<span class="role-badge role-donor"><i class="bi bi-heart-fill me-1"></i>Donor</span>';
                                                        else
                                                            echo '<span class="role-badge role-other">' . ucfirst($row['Role']) . '</span>';
                                                        ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($row['IsActive'])
                                                            echo '<span class="status-badge status-active"><i class="bi bi-check-circle-fill me-1"></i>Active</span>';
                                                        else
                                                            echo '<span class="status-badge status-inactive"><i class="bi bi-x-circle-fill me-1"></i>Inactive</span>'; ?>
                                                    </td>
                                                    <td>
                                                        <i class="bi bi-calendar-event-fill me-2 text-muted"></i>
                                                        <?php echo date("M d, Y", strtotime($row['CreatedAt'])); ?>
                                                    </td>
                                                    <td class="text-center">
                                                        <div class="btn-group btn-group-sm action-buttons" role="group">
                                                            <?php if ($row['IsActive']): ?>
                                                                <a href="manage-users.php?action=deactivate&id=<?php echo $row['UserId']; ?>"
                                                                    class="btn btn-warning btn-action"
                                                                    onclick="return confirm('Deactivate this user?')"
                                                                    title="Deactivate">
                                                                    <i class="bi bi-person-dash"></i>
                                                                </a>
                                                            <?php else: ?>
                                                                <a href="manage-users.php?action=activate&id=<?php echo $row['UserId']; ?>"
                                                                    class="btn btn-success btn-action"
                                                                    onclick="return confirm('Activate this user?')"
                                                                    title="Activate">
                                                                    <i class="bi bi-person-check"></i>
                                                                </a>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="7" class="text-center text-muted py-4">
                                                    <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                                                    <p class="mt-2">No users found</p>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Active Users -->
                <div class="tab-pane fade" id="users-active">
                    <div class="app-card app-card-orders-table shadow-sm mb-5">
                        <div class="app-card-body">
                            <div class="table-scroll-container">
                                <table class="table app-table-hover mb-0 text-left modern-user-table"
                                    id="usersTableActive">
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Contact</th>
                                            <th>Role</th>
                                            <th>Status</th>
                                            <th>Joined</th>
                                            <th class="text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($users_active->num_rows > 0): ?>
                                            <?php while ($row = $users_active->fetch_assoc()): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="user-avatar me-3"><i class="bi bi-person-fill"></i>
                                                            </div>
                                                            <div>
                                                                <div class="user-name">
                                                                    <?php echo htmlspecialchars($row['Fname'] . ' ' . $row['Lname']); ?>
                                                                </div>
                                                                <div class="user-email">
                                                                    <?php echo htmlspecialchars($row['Email']); ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <i
                                                            class="bi bi-telephone-fill me-2 text-muted"></i><?php echo htmlspecialchars($row['Phone']); ?>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $role = strtolower($row['Role']);
                                                        if ($role === 'admin')
                                                            echo '<span class="role-badge role-admin"><i class="bi bi-shield-fill-check me-1"></i>Admin</span>';
                                                        elseif ($role === 'volunteer')
                                                            echo '<span class="role-badge role-volunteer"><i class="bi bi-hand-thumbs-up-fill me-1"></i>Volunteer</span>';
                                                        elseif ($role === 'donor')
                                                            echo '<span class="role-badge role-donor"><i class="bi bi-heart-fill me-1"></i>Donor</span>';
                                                        else
                                                            echo '<span class="role-badge role-other">' . ucfirst($row['Role']) . '</span>';
                                                        ?>
                                                    </td>
                                                    <td><span class="status-badge status-active"><i
                                                                class="bi bi-check-circle-fill me-1"></i>Active</span>
                                                    </td>
                                                    <td>
                                                        <i class="bi bi-calendar-event-fill me-2 text-muted"></i>
                                                        <?php echo date("M d, Y", strtotime($row['CreatedAt'])); ?>
                                                    </td>
                                                    <td class="text-center">
                                                        <div class="btn-group btn-group-sm action-buttons" role="group">
                                                            <a href="manage-users.php?action=deactivate&id=<?php echo $row['UserId']; ?>"
                                                                class="btn btn-warning btn-action"
                                                                onclick="return confirm('Deactivate this user?')"
                                                                title="Deactivate">
                                                                <i class="bi bi-person-dash"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="6" class="text-center text-muted py-4">
                                                    <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                                                    <p class="mt-2">No active users</p>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Inactive Users -->
                <div class="tab-pane fade" id="users-inactive">
                    <div class="app-card app-card-orders-table shadow-sm mb-5">
                        <div class="app-card-body">
                            <div class="table-scroll-container">
                                <table class="table app-table-hover mb-0 text-left modern-user-table"
                                    id="usersTableInactive">
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Contact</th>
                                            <th>Role</th>
                                            <th>Status</th>
                                            <th>Joined</th>
                                            <th class="text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($users_inactive->num_rows > 0): ?>
                                            <?php while ($row = $users_inactive->fetch_assoc()): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="user-avatar me-3"><i class="bi bi-person-fill"></i>
                                                            </div>
                                                            <div>
                                                                <div class="user-name">
                                                                    <?php echo htmlspecialchars($row['Fname'] . ' ' . $row['Lname']); ?>
                                                                </div>
                                                                <div class="user-email">
                                                                    <?php echo htmlspecialchars($row['Email']); ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <i
                                                            class="bi bi-telephone-fill me-2 text-muted"></i><?php echo htmlspecialchars($row['Phone']); ?>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $role = strtolower($row['Role']);
                                                        if ($role === 'admin')
                                                            echo '<span class="role-badge role-admin"><i class="bi bi-shield-fill-check me-1"></i>Admin</span>';
                                                        elseif ($role === 'volunteer')
                                                            echo '<span class="role-badge role-volunteer"><i class="bi bi-hand-thumbs-up-fill me-1"></i>Volunteer</span>';
                                                        elseif ($role === 'donor')
                                                            echo '<span class="role-badge role-donor"><i class="bi bi-heart-fill me-1"></i>Donor</span>';
                                                        else
                                                            echo '<span class="role-badge role-other">' . ucfirst($row['Role']) . '</span>';
                                                        ?>
                                                    </td>
                                                    <td><span class="status-badge status-inactive"><i
                                                                class="bi bi-x-circle-fill me-1"></i>Inactive</span>
                                                    </td>
                                                    <td>
                                                        <i class="bi bi-calendar-event-fill me-2 text-muted"></i>
                                                        <?php echo date("M d, Y", strtotime($row['CreatedAt'])); ?>
                                                    </td>
                                                    <td class="text-center">
                                                        <div class="btn-group btn-group-sm action-buttons" role="group">
                                                            <a href="manage-users.php?action=activate&id=<?php echo $row['UserId']; ?>"
                                                                class="btn btn-success btn-action"
                                                                onclick="return confirm('Activate this user?')"
                                                                title="Activate">
                                                                <i class="bi bi-person-check"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="6" class="text-center text-muted py-4">
                                                    <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                                                    <p class="mt-2">No inactive users</p>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
            <!--//tab-content-->

            <!-- Analytics & Charts Section -->
            <div class="text-center mt-4 mb-4">
                <h3 class="fw-bold" style="font-size: 1.5rem;">
                    <i class="bi bi-bar-chart-line me-2"></i>User Analytics & Insights
                </h3>
            </div>

            <div class="d-flex flex-wrap justify-content-center gap-4 mb-4" style="gap: 2rem; justify-content: center;">

                <!-- User Registration Trend -->
                <div class="card border-0 shadow-sm text-center"
                    style="flex: 1 1 48%; max-width: 48%; min-width: 500px; height: 420px;">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0 fw-bold">
                            <i class="bi bi-graph-up me-2 text-primary"></i>User Registration Trend
                        </h5>
                        <small class="text-muted">Last 6 months</small>
                    </div>
                    <div class="card-body d-flex align-items-center justify-content-center">
                        <div class="chart-container w-100" style="height: 300px;">
                            <canvas id="userRegistrationChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Role Distribution -->
                <div class="card border-0 shadow-sm text-center"
                    style="flex: 1 1 48%; max-width: 48%; min-width: 500px; height: 420px;">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0 fw-bold">
                            <i class="bi bi-pie-chart me-2 text-success"></i>Role Distribution
                        </h5>
                    </div>
                    <div class="card-body d-flex align-items-center justify-content-center">
                        <div class="chart-container w-100" style="height: 300px;">
                            <canvas id="roleDistributionChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- User Status Distribution -->
                <div class="card border-0 shadow-sm text-center"
                    style="flex: 1 1 48%; max-width: 48%; min-width: 500px; height: 420px;">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0 fw-bold">
                            <i class="bi bi-diagram-3 me-2 text-warning"></i>User Status Distribution
                        </h5>
                    </div>
                    <div class="card-body d-flex align-items-center justify-content-center">
                        <div class="chart-container w-100" style="height: 300px;">
                            <canvas id="statusDistributionChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- User Statistics Summary -->
                <div class="card border-0 shadow-sm text-center"
                    style="flex: 1 1 48%; max-width: 48%; min-width: 500px; height: 420px;">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0 fw-bold">
                            <i class="bi bi-list-check me-2 text-info"></i>Quick Statistics
                        </h5>
                    </div>
                    <div class="card-body d-flex align-items-center justify-content-center">
                        <div class="w-100">
                            <div class="list-group list-group-flush">
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <i class="bi bi-people-fill text-primary me-2"></i>
                                        <strong>Total Users</strong>
                                    </div>
                                    <span class="badge bg-primary rounded-pill"><?= $total_users ?></span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <i class="bi bi-check-circle-fill text-success me-2"></i>
                                        <strong>Active Users</strong>
                                    </div>
                                    <span class="badge bg-success rounded-pill">
                                        <?= $active_users ?>
                                        (<?= $total_users > 0 ? round(($active_users / $total_users) * 100) : 0 ?>%)
                                    </span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <i class="bi bi-x-circle-fill text-secondary me-2"></i>
                                        <strong>Inactive Users</strong>
                                    </div>
                                    <span class="badge bg-secondary rounded-pill">
                                        <?= $inactive_users ?>
                                        (<?= $total_users > 0 ? round(($inactive_users / $total_users) * 100) : 0 ?>%)
                                    </span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <i class="bi bi-shield-fill-check text-primary me-2"></i>
                                        <strong>Administrators</strong>
                                    </div>
                                    <span class="badge bg-primary rounded-pill"><?= $total_admins ?></span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <i class="bi bi-hand-thumbs-up-fill text-warning me-2"></i>
                                        <strong>Volunteers</strong>
                                    </div>
                                    <span
                                        class="badge bg-warning text-dark rounded-pill"><?= $total_volunteers ?></span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <i class="bi bi-heart-fill text-info me-2"></i>
                                        <strong>Donors</strong>
                                    </div>
                                    <span class="badge bg-info text-dark rounded-pill"><?= $total_donors ?></span>
                                </div>
                                <div
                                    class="list-group-item d-flex justify-content-between align-items-center px-0 border-0">
                                    <div>
                                        <i class="bi bi-calendar-plus text-success me-2"></i>
                                        <strong>New This Month</strong>
                                    </div>
                                    <span class="badge bg-success rounded-pill"><?= $users_this_month ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>



        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Debug: Log the data
    console.log('Monthly Users Data:', <?= json_encode($monthly_users) ?>);
    console.log('Role Distribution:', <?= json_encode($role_distribution) ?>);
    console.log('Status Data:', <?= json_encode($status_data) ?>);

    // User Registration Trend Chart
    const monthlyUserData = <?= json_encode($monthly_users) ?>;
    const registrationCtx = document.getElementById('userRegistrationChart');

    if (registrationCtx) {
        new Chart(registrationCtx, {
            type: 'line',
            data: {
                labels: monthlyUserData && monthlyUserData.length > 0 ? monthlyUserData.map(d => d.month) : [],
                datasets: [{
                    label: 'New Users',
                    data: monthlyUserData && monthlyUserData.length > 0 ? monthlyUserData.map(d => parseInt(
                        d.total)) : [],
                    backgroundColor: 'rgba(63, 94, 69, 0.1)',
                    borderColor: 'rgba(63, 94, 69, 1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: 'rgba(63, 94, 69, 1)',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(63, 94, 69, 0.95)',
                        padding: 12,
                        titleFont: {
                            size: 14,
                            weight: '600'
                        },
                        bodyFont: {
                            size: 13,
                            weight: '500'
                        },
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        borderColor: '#8B7355',
                        borderWidth: 1
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            font: {
                                size: 12,
                                weight: '600'
                            },
                            color: '#3F5E45'
                        },
                        grid: {
                            color: 'rgba(63, 94, 69, 0.08)',
                            borderColor: '#3F5E45'
                        }
                    },
                    x: {
                        ticks: {
                            font: {
                                size: 12,
                                weight: '600'
                            },
                            color: '#3F5E45'
                        },
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }

    // Role Distribution Chart
    const roleData = <?= json_encode($role_distribution) ?>;
    const roleCtx = document.getElementById('roleDistributionChart');

    if (roleCtx) {
        new Chart(roleCtx, {
            type: 'doughnut',
            data: {
                labels: roleData && roleData.length > 0 ? roleData.map(r => r.Role.charAt(0).toUpperCase() + r.Role
                    .slice(1)) : [],
                datasets: [{
                    data: roleData && roleData.length > 0 ? roleData.map(r => parseInt(r.count)) : [],
                    backgroundColor: [
                        'rgba(63, 94, 69, 0.85)', // Admin - Dark Green
                        'rgba(151, 176, 122, 0.85)', // Volunteer - Light Green
                        'rgba(139, 115, 85, 0.85)', // Donor - Brown
                        'rgba(139, 115, 85, 0.85)' // Others - Brown
                    ],
                    borderWidth: 3,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 15,
                            font: {
                                size: 12,
                                weight: '600'
                            },
                            color: '#3F5E45'
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(63, 94, 69, 0.95)',
                        padding: 12,
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        borderColor: '#8B7355',
                        borderWidth: 1
                    }
                }
            }
        });
    }

    // Status Distribution Chart
    const statusData = <?= json_encode($status_data) ?>;
    const statusCtx = document.getElementById('statusDistributionChart');

    if (statusCtx) {
        new Chart(statusCtx, {
            type: 'bar',
            data: {
                labels: statusData && statusData.length > 0 ? statusData.map(s => s.status) : [],
                datasets: [{
                    label: 'Number of Users',
                    data: statusData && statusData.length > 0 ? statusData.map(s => parseInt(s.count)) : [],
                    backgroundColor: [
                        'rgba(151, 176, 122, 0.85)', // Active - Light Green
                        'rgba(139, 115, 85, 0.85)' // Inactive - Brown (matching opacity with active)
                    ],
                    borderWidth: 0,
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(63, 94, 69, 0.95)',
                        padding: 12,
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        borderColor: '#8B7355',
                        borderWidth: 1
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            font: {
                                size: 12,
                                weight: '600'
                            },
                            color: '#3F5E45'
                        },
                        grid: {
                            color: 'rgba(63, 94, 69, 0.08)',
                            borderColor: '#3F5E45'
                        }
                    },
                    x: {
                        ticks: {
                            font: {
                                size: 12,
                                weight: '600'
                            },
                            color: '#3F5E45'
                        },
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }
</script>

<script>
    // Search and Filter Functionality
    document.getElementById('searchUsers').addEventListener('keyup', filterTable);
    document.getElementById('filterRole').addEventListener('change', filterTable);
    document.getElementById('filterStatus').addEventListener('change', filterTable);

    function filterTable() {
        const searchValue = document.getElementById('searchUsers').value.toLowerCase();
        const roleValue = document.getElementById('filterRole').value.toLowerCase();
        const statusValue = document.getElementById('filterStatus').value.toLowerCase();

        // Get active tab
        const activeTab = document.querySelector('.tab-pane.active');
        const table = activeTab.querySelector('table tbody');
        const rows = table.getElementsByTagName('tr');

        for (let i = 0; i < rows.length; i++) {
            const row = rows[i];
            const cells = row.getElementsByTagName('td');

            if (cells.length > 0) {
                // Index 0: User (name + email)
                // Index 1: Contact (phone)
                // Index 2: Role
                // Index 3: Status
                const userInfo = cells[0].textContent.toLowerCase(); // Contains name and email
                const contact = cells[1].textContent.toLowerCase();
                const role = cells[2].textContent.toLowerCase();
                const status = cells[3].textContent.toLowerCase();

                const matchesSearch = userInfo.includes(searchValue) || contact.includes(searchValue);
                const matchesRole = roleValue === '' || role.includes(roleValue);
                const matchesStatus = statusValue === '' || status.includes(statusValue);

                if (matchesSearch && matchesRole && matchesStatus) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            }
        }
    }
</script>

<?php include_once 'includes/footer.php'; ?>