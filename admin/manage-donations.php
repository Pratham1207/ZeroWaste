<?php
$page_title = "Manage Donations | Admin - ZeroWaste";
include_once 'config/database.php';

/* 
-------------------------------------
AUTO RESET DECLINED TO PENDING
-------------------------------------
If a volunteer declines, the donation (StatusId = 5) 
will automatically become Pending (StatusId = 1) 
so that it appears again for assignment.
*/
$con->query("UPDATE fooddonation SET StatusId = 1 WHERE StatusId = 5");

// Statistics queries
$total_donations = $con->query("SELECT COUNT(*) as total FROM fooddonation")->fetch_assoc()['total'];
$pending_donations = $con->query("SELECT COUNT(*) as total FROM fooddonation WHERE StatusId = 1")->fetch_assoc()['total'];
$assigned_donations = $con->query("SELECT COUNT(*) as total FROM fooddonation WHERE StatusId = 2")->fetch_assoc()['total'];
$delivered_donations = $con->query("SELECT COUNT(*) as total FROM fooddonation WHERE StatusId = 4")->fetch_assoc()['total'];

// Monthly donations data for chart (last 6 months)
$monthly_donations = [];
$monthly_query = "
    SELECT DATE_FORMAT(CreatedAt, '%Y-%m') as month, COUNT(*) as count
    FROM fooddonation
    WHERE CreatedAt >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(CreatedAt, '%Y-%m')
    ORDER BY month ASC
";
$monthly_result = $con->query($monthly_query);
if ($monthly_result) {
    while ($row = $monthly_result->fetch_assoc()) {
        $monthly_donations[] = $row;
    }
}

// Status distribution
$status_distribution = [];
$status_query = "
    SELECT s.StatusName, COUNT(*) as count
    FROM fooddonation f
    JOIN status s ON f.StatusId = s.SId
    GROUP BY f.StatusId, s.StatusName
    ORDER BY count DESC
";
$status_result = $con->query($status_query);
if ($status_result) {
    while ($row = $status_result->fetch_assoc()) {
        $status_distribution[] = $row;
    }
}

// Food type distribution
$food_type_distribution = [];
$food_type_query = "
    SELECT FoodType, COUNT(*) as count
    FROM fooddonation
    GROUP BY FoodType
    ORDER BY count DESC
";
$food_type_result = $con->query($food_type_query);
if ($food_type_result) {
    while ($row = $food_type_result->fetch_assoc()) {
        $food_type_distribution[] = $row;
    }
}

// Handle Assign / Complete / Delete logic
if (isset($_GET['action']) && isset($_GET['id'])) {
    $donationId = intval($_GET['id']);

    if ($_GET['action'] === 'complete') {
        $con->query("UPDATE fooddonation SET StatusId = 3 WHERE DonationId = $donationId");
        $_SESSION['success'] = "Donation marked as completed!";
    } elseif ($_GET['action'] === 'delete') {
        $stmt = $con->prepare("DELETE FROM fooddonation WHERE DonationId = ?");
        $stmt->bind_param("i", $donationId);
        if ($stmt->execute()) {
            $_SESSION['success'] = "Donation deleted successfully!";
        } else {
            $_SESSION['error'] = "Failed to delete donation!";
        }
        $stmt->close();
    }

    header("Location: manage-donations.php");
    exit();
}

// Fetch donations grouped by status
$donations_all = $con->query("
    SELECT fd.DonationId, fd.FoodName, fd.Quantity, fd.FoodType, fd.PickupAddress, fd.PickupDateTime,
           fd.StatusId, u.Fname AS DonorFname, u.Lname AS DonorLname, s.StatusName,
           v.Fname AS VolunteerFname, v.Lname AS VolunteerLname,
           va.StatusId as AssignmentStatusId, va.ProofPhoto,
           (SELECT COUNT(*) FROM volunteerassignment WHERE DonationId = fd.DonationId AND StatusId = 5) as HasDeclined
    FROM fooddonation fd
    JOIN user u ON fd.UserId = u.UserId
    JOIN status s ON fd.StatusId = s.SId
    LEFT JOIN (
        SELECT DonationId, UserId, StatusId, ProofPhoto, MIN(AssignmentId) as AssignmentId
        FROM volunteerassignment
        WHERE StatusId != 5
        GROUP BY DonationId
    ) va ON fd.DonationId = va.DonationId
    LEFT JOIN user v ON va.UserId = v.UserId
    ORDER BY fd.DonationId DESC
");

$donations_pending = $con->query("
    SELECT fd.DonationId, fd.FoodName, fd.Quantity, fd.FoodType, fd.PickupAddress, fd.PickupDateTime,
           u.Fname AS DonorFname, u.Lname AS DonorLname,
           v.Fname AS VolunteerFname, v.Lname AS VolunteerLname,
           va.StatusId as AssignmentStatusId,
           (SELECT COUNT(*) FROM volunteerassignment WHERE DonationId = fd.DonationId AND StatusId = 5) as HasDeclined
    FROM fooddonation fd
    JOIN user u ON fd.UserId = u.UserId
    LEFT JOIN (
        SELECT DonationId, UserId, StatusId, MIN(AssignmentId) as AssignmentId
        FROM volunteerassignment
        WHERE StatusId != 5
        GROUP BY DonationId
    ) va ON fd.DonationId = va.DonationId
    LEFT JOIN user v ON va.UserId = v.UserId
    WHERE fd.StatusId = 1
    ORDER BY fd.DonationId DESC
");

$donations_assigned = $con->query("
    SELECT fd.DonationId, fd.FoodName, fd.Quantity, fd.FoodType, fd.PickupAddress, fd.PickupDateTime,
           u.Fname AS DonorFname, u.Lname AS DonorLname,
           v.Fname AS VolunteerFname, v.Lname AS VolunteerLname
    FROM fooddonation fd
    JOIN user u ON fd.UserId = u.UserId
    LEFT JOIN (
        SELECT DonationId, UserId, MIN(AssignmentId) as AssignmentId
        FROM volunteerassignment
        GROUP BY DonationId
    ) va ON fd.DonationId = va.DonationId
    LEFT JOIN user v ON va.UserId = v.UserId
    WHERE fd.StatusId = 2
    ORDER BY fd.DonationId DESC
");

$donations_delivered = $con->query("
    SELECT fd.DonationId, fd.FoodName, fd.Quantity, fd.FoodType, fd.PickupAddress, fd.PickupDateTime,
           u.Fname AS DonorFname, u.Lname AS DonorLname,
           v.Fname AS VolunteerFname, v.Lname AS VolunteerLname, va.ProofPhoto
    FROM fooddonation fd
    JOIN user u ON fd.UserId = u.UserId
    LEFT JOIN (
        SELECT DonationId, UserId, ProofPhoto, MIN(AssignmentId) as AssignmentId
        FROM volunteerassignment
        GROUP BY DonationId
    ) va ON fd.DonationId = va.DonationId
    LEFT JOIN user v ON va.UserId = v.UserId
    WHERE fd.StatusId = 4
    ORDER BY fd.DonationId DESC
");

include_once 'includes/header.php';
?>

<div class="app-wrapper">
    <div class="app-content pt-3 p-md-3 p-lg-4">
        <div class="container-xl">

            <!-- Page Header -->
            <div class="row g-3 mb-4 align-items-center justify-content-center">
                <div class="col-auto text-center">
                    <h1 class="app-page-title mb-2">
                        <i class="bi bi-box-seam-fill me-2"></i>Donation Management
                    </h1>
                    <p class="text-muted mb-0">Manage and monitor all food donations</p>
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
            <div class="d-flex flex-nowrap gap-3 mb-4">
                <!-- Total Donations -->
                <div class="card flex-fill border-0 shadow-sm h-100 stat-card stat-card-primary"
                    style="min-width: 250px;">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted mb-2 small">Total Donations</p>
                                <h2 class="mb-0 fw-bold"><?= $total_donations ?></h2>
                            </div>
                            <div class="stat-icon stat-icon-primary">
                                <i class="bi bi-box-seam"></i>
                            </div>
                        </div>
                        <div class="mt-3">
                            <span class="badge bg-primary bg-opacity-10 text-primary">
                                <i class="bi bi-graph-up"></i> All time
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Pending -->
                <div class="card flex-fill border-0 shadow-sm h-100 stat-card stat-card-warning"
                    style="min-width: 250px;">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted mb-2 small">Pending</p>
                                <h2 class="mb-0 fw-bold"><?= $pending_donations ?></h2>
                            </div>
                            <div class="stat-icon stat-icon-warning">
                                <i class="bi bi-clock-history"></i>
                            </div>
                        </div>
                        <div class="mt-3">
                            <span class="badge bg-warning bg-opacity-10 text-warning">
                                <i class="bi bi-hourglass-split"></i> Awaiting assignment
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Assigned -->
                <div class="card flex-fill border-0 shadow-sm h-100 stat-card stat-card-info" style="min-width: 250px;">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted mb-2 small">Assigned</p>
                                <h2 class="mb-0 fw-bold"><?= $assigned_donations ?></h2>
                            </div>
                            <div class="stat-icon stat-icon-brown">
                                <i class="bi bi-person-check"></i>
                            </div>
                        </div>
                        <div class="mt-3">
                            <span class="badge bg-info bg-opacity-10 text-info">
                                <i class="bi bi-truck"></i> In progress
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Delivered -->
                <div class="card flex-fill border-0 shadow-sm h-100 stat-card stat-card-success"
                    style="min-width: 250px;">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted mb-2 small">Delivered</p>
                                <h2 class="mb-0 fw-bold"><?= $delivered_donations ?></h2>
                            </div>
                            <div class="stat-icon stat-icon-accent">
                                <i class="bi bi-check-circle"></i>
                            </div>
                        </div>
                        <div class="mt-3">
                            <span class="badge bg-success bg-opacity-10 text-success">
                                <i class="bi bi-check2"></i> Delivered
                            </span>
                        </div>
                    </div>
                </div>
            </div>


            <!-- Tabs -->
            <div class="mb-4">
                <ul class="nav nav-pills justify-content-center gap-3 mb-0 user-tabs-navigation"
                    id="donations-table-tab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active px-4 py-2 rounded-pill fw-semibold user-tab-btn" id="all-tab"
                            data-bs-toggle="tab" data-bs-target="#donations-all" type="button" role="tab">
                            <i class="bi bi-box-seam-fill me-2"></i>All
                            <span class="badge rounded-pill ms-2 user-tab-badge"><?= $total_donations ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link px-4 py-2 rounded-pill fw-semibold user-tab-btn" id="pending-tab"
                            data-bs-toggle="tab" data-bs-target="#donations-pending" type="button" role="tab">
                            <i class="bi bi-clock-history me-2"></i>Pending
                            <span
                                class="badge rounded-pill ms-2 user-tab-badge badge-active"><?= $pending_donations ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link px-4 py-2 rounded-pill fw-semibold user-tab-btn" id="assigned-tab"
                            data-bs-toggle="tab" data-bs-target="#donations-assigned" type="button" role="tab">
                            <i class="bi bi-person-check-fill me-2"></i>Assigned
                            <span
                                class="badge rounded-pill ms-2 user-tab-badge badge-inactive"><?= $assigned_donations ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link px-4 py-2 rounded-pill fw-semibold user-tab-btn" id="delivered-tab"
                            data-bs-toggle="tab" data-bs-target="#donations-delivered" type="button" role="tab">
                            <i class="bi bi-check-circle-fill me-2"></i>Delivered
                            <span
                                class="badge rounded-pill ms-2 user-tab-badge badge-inactive"><?= $delivered_donations ?></span>
                        </button>
                    </li>
                </ul>
            </div>

            <div class="tab-content user-table-content">

                <!-- All Donations -->
                <div class="tab-pane fade show active" id="donations-all">
                    <div class="app-card app-card-orders-table shadow-sm mb-5">
                        <div class="app-card-body">
                            <div class="table-scroll-container">
                                <table class="table app-table-hover mb-0 text-left modern-user-table">
                                    <thead>
                                        <tr>
                                            <th>Donor</th>
                                            <th>Food Details</th>
                                            <th>Pickup Location</th>
                                            <th>Pickup Time</th>
                                            <th>Status</th>
                                            <th class="text-center">Volunteer</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($donations_all->num_rows > 0): ?>
                                            <?php while ($row = $donations_all->fetch_assoc()): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="user-avatar me-3">
                                                                <i class="bi bi-person-fill"></i>
                                                            </div>
                                                            <div>
                                                                <div class="user-name">
                                                                    <?php echo htmlspecialchars($row['DonorFname'] . ' ' . $row['DonorLname']); ?>
                                                                </div>
                                                                <div class="user-email">
                                                                    <?php echo htmlspecialchars($row['FoodName']); ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="user-name"><?php echo ucfirst($row['FoodType']); ?></div>
                                                        <div class="user-email">Qty:
                                                            <?php echo htmlspecialchars($row['Quantity']); ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <i class="bi bi-geo-alt-fill me-2 text-muted"></i>
                                                        <span
                                                            class="small"><?php echo htmlspecialchars($row['PickupAddress']); ?></span>
                                                    </td>
                                                    <td>
                                                        <i class="bi bi-calendar-event-fill me-2 text-muted"></i>
                                                        <span
                                                            class="small"><?php echo date("M d, Y H:i", strtotime($row['PickupDateTime'])); ?></span>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $status = strtolower($row['StatusName']);
                                                        if ($status === 'pending') {
                                                            echo '<span class="status-badge status-pending"><i class="bi bi-clock-fill me-1"></i>Pending</span>';
                                                        } elseif ($status === 'assigned') {
                                                            echo '<span class="status-badge status-assigned"><i class="bi bi-person-check-fill me-1"></i>Assigned</span>';
                                                        } elseif ($status === 'pickup') {
                                                            echo '<span class="status-badge status-pickup"><i class="bi bi-truck me-1"></i>Pickup</span>';
                                                        } elseif ($status === 'delivered' || $status === 'completed') {
                                                            echo '<span class="status-badge status-active"><i class="bi bi-check-circle-fill me-1"></i>Delivered</span>';
                                                        } elseif ($status === 'declined') {
                                                            echo '<span class="status-badge status-inactive"><i class="bi bi-x-circle-fill me-1"></i>Declined</span>';
                                                        } else {
                                                            echo '<span class="status-badge status-inactive">' . ucfirst($row['StatusName']) . '</span>';
                                                        }
                                                        ?>
                                                    </td>
                                                    <td class="text-center">
                                                        <?php if ($row['StatusId'] == 1): ?>
                                                            <?php if (!empty($row['AssignmentStatusId']) && $row['AssignmentStatusId'] == 1): ?>
                                                                <!-- Assignment pending volunteer response -->
                                                                <div class="text-warning small">
                                                                    <i class="bi bi-clock-history me-1"></i>
                                                                    <?php echo htmlspecialchars($row['VolunteerFname'] . ' ' . $row['VolunteerLname']); ?><br>
                                                                    <span class="text-muted"
                                                                        style="font-size: 0.85em;">Waiting...</span>
                                                                </div>
                                                            <?php elseif (!empty($row['HasDeclined']) && $row['HasDeclined'] > 0): ?>
                                                                <!-- Has been declined, needs reassignment -->
                                                                <a href="assign-volunteer.php?donation_id=<?php echo $row['DonationId']; ?>"
                                                                    class="btn btn-sm btn-warning">
                                                                    <i class="bi bi-arrow-repeat me-1"></i>Reassign
                                                                </a>
                                                            <?php else: ?>
                                                                <!-- New assignment -->
                                                                <a href="assign-volunteer.php?donation_id=<?php echo $row['DonationId']; ?>"
                                                                    class="btn btn-sm btn-primary">
                                                                    <i class="bi bi-person-plus me-1"></i>Assign
                                                                </a>
                                                            <?php endif; ?>
                                                        <?php elseif (!empty($row['VolunteerFname'])): ?>
                                                            <div class="text-success small">
                                                                <i class="bi bi-person-check-fill me-1"></i>
                                                                <?php echo htmlspecialchars($row['VolunteerFname'] . ' ' . $row['VolunteerLname']); ?>
                                                            </div>
                                                            <?php if (!empty($row['ProofPhoto']) && file_exists('../' . $row['ProofPhoto'])): ?>
                                                                <button type="button" class="btn btn-sm btn-outline-success mt-1"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#proofModalAll<?= $row['DonationId'] ?>">
                                                                    <i class="bi bi-image"></i> View Proof
                                                                </button>
                                                            <?php endif; ?>
                                                        <?php else: ?>
                                                            <span class="text-muted small">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="6" class="text-center text-muted py-4">No donations found</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pending Donations -->
                <div class="tab-pane fade" id="donations-pending">
                    <div class="app-card app-card-orders-table shadow-sm mb-5">
                        <div class="app-card-body">
                            <div class="table-scroll-container">
                                <table class="table app-table-hover mb-0 text-left modern-user-table">
                                    <thead>
                                        <tr>
                                            <th>Donor</th>
                                            <th>Food Details</th>
                                            <th>Pickup Location</th>
                                            <th>Pickup Time</th>
                                            <th class="text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($donations_pending->num_rows > 0): ?>
                                            <?php while ($row = $donations_pending->fetch_assoc()): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="user-avatar me-3">
                                                                <i class="bi bi-person-fill"></i>
                                                            </div>
                                                            <div>
                                                                <div class="user-name">
                                                                    <?php echo htmlspecialchars($row['DonorFname'] . ' ' . $row['DonorLname']); ?>
                                                                </div>
                                                                <div class="user-email">
                                                                    <?php echo htmlspecialchars($row['FoodName']); ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="user-name"><?php echo ucfirst($row['FoodType']); ?></div>
                                                        <div class="user-email">Qty:
                                                            <?php echo htmlspecialchars($row['Quantity']); ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <i class="bi bi-geo-alt-fill me-2 text-muted"></i>
                                                        <span
                                                            class="small"><?php echo htmlspecialchars($row['PickupAddress']); ?></span>
                                                    </td>
                                                    <td>
                                                        <i class="bi bi-calendar-event-fill me-2 text-muted"></i>
                                                        <span
                                                            class="small"><?php echo date("M d, Y H:i", strtotime($row['PickupDateTime'])); ?></span>
                                                    </td>
                                                    <td class="text-center">
                                                        <a href="assign-volunteer.php?donation_id=<?php echo $row['DonationId']; ?>"
                                                            class="btn btn-sm btn-primary">
                                                            <i class="bi bi-person-plus me-1"></i>Assign Volunteer
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center text-muted py-4">No pending donations
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Assigned Donations -->
                <div class="tab-pane fade" id="donations-assigned">
                    <div class="app-card app-card-orders-table shadow-sm mb-5">
                        <div class="app-card-body">
                            <div class="table-scroll-container">
                                <table class="table app-table-hover mb-0 text-left modern-user-table">
                                    <thead>
                                        <tr>
                                            <th>Donor</th>
                                            <th>Food Details</th>
                                            <th>Pickup Location</th>
                                            <th>Pickup Time</th>
                                            <th class="text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($donations_assigned->num_rows > 0): ?>
                                            <?php while ($row = $donations_assigned->fetch_assoc()): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="user-avatar me-3">
                                                                <i class="bi bi-person-fill"></i>
                                                            </div>
                                                            <div>
                                                                <div class="user-name">
                                                                    <?php echo htmlspecialchars($row['DonorFname'] . ' ' . $row['DonorLname']); ?>
                                                                </div>
                                                                <div class="user-email">
                                                                    <?php echo htmlspecialchars($row['FoodName']); ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="user-name"><?php echo ucfirst($row['FoodType']); ?></div>
                                                        <div class="user-email">Qty:
                                                            <?php echo htmlspecialchars($row['Quantity']); ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <i class="bi bi-geo-alt-fill me-2 text-muted"></i>
                                                        <span
                                                            class="small"><?php echo htmlspecialchars($row['PickupAddress']); ?></span>
                                                    </td>
                                                    <td>
                                                        <i class="bi bi-calendar-event-fill me-2 text-muted"></i>
                                                        <span
                                                            class="small"><?php echo date("M d, Y H:i", strtotime($row['PickupDateTime'])); ?></span>
                                                    </td>
                                                    <td class="text-center">
                                                        <?php if (!empty($row['VolunteerFname'])): ?>
                                                            <div class="text-success">
                                                                <i class="bi bi-check-circle-fill me-1"></i>
                                                                <small class="fw-semibold">
                                                                    Assigned to:<br>
                                                                    <?php echo htmlspecialchars($row['VolunteerFname'] . ' ' . $row['VolunteerLname']); ?>
                                                                </small>
                                                            </div>
                                                        <?php else: ?>
                                                            <span class="text-muted small">Not assigned</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center text-muted py-4">No assigned donations
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Delivered Donations -->
                <div class="tab-pane fade" id="donations-delivered">
                    <div class="app-card app-card-orders-table shadow-sm mb-5">
                        <div class="app-card-body">
                            <div class="table-scroll-container">
                                <table class="table app-table-hover mb-0 text-left modern-user-table">
                                    <thead>
                                        <tr>
                                            <th>Donor</th>
                                            <th>Food Details</th>
                                            <th>Pickup Location</th>
                                            <th>Pickup Time</th>
                                            <th>Status</th>
                                            <th class="text-center">Volunteer / Proof</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($donations_delivered->num_rows > 0): ?>
                                            <?php while ($row = $donations_delivered->fetch_assoc()): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="user-avatar me-3">
                                                                <i class="bi bi-person-fill"></i>
                                                            </div>
                                                            <div>
                                                                <div class="user-name">
                                                                    <?php echo htmlspecialchars($row['DonorFname'] . ' ' . $row['DonorLname']); ?>
                                                                </div>
                                                                <div class="user-email">
                                                                    <?php echo htmlspecialchars($row['FoodName']); ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="user-name"><?php echo ucfirst($row['FoodType']); ?></div>
                                                        <div class="user-email">Qty:
                                                            <?php echo htmlspecialchars($row['Quantity']); ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <i class="bi bi-geo-alt-fill me-2 text-muted"></i>
                                                        <span
                                                            class="small"><?php echo htmlspecialchars($row['PickupAddress']); ?></span>
                                                    </td>
                                                    <td>
                                                        <i class="bi bi-calendar-event-fill me-2 text-muted"></i>
                                                        <span
                                                            class="small"><?php echo date("M d, Y H:i", strtotime($row['PickupDateTime'])); ?></span>
                                                    </td>
                                                    <td>
                                                        <span class="status-badge status-active">
                                                            <i class="bi bi-check-circle-fill me-1"></i>Delivered
                                                        </span>
                                                    </td>
                                                    <td class="text-center">
                                                        <?php if (!empty($row['VolunteerFname'])): ?>
                                                            <div class="text-success small">
                                                                <i class="bi bi-person-check-fill me-1"></i>
                                                                <?php echo htmlspecialchars($row['VolunteerFname'] . ' ' . $row['VolunteerLname']); ?>
                                                            </div>
                                                            <?php if (!empty($row['ProofPhoto']) && file_exists('../' . $row['ProofPhoto'])): ?>
                                                                <button type="button" class="btn btn-sm btn-outline-success mt-1"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#proofModalDelivered<?= $row['DonationId'] ?>">
                                                                    <i class="bi bi-image"></i> View Proof
                                                                </button>
                                                            <?php endif; ?>
                                                        <?php else: ?>
                                                            <span class="text-muted small">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="6" class="text-center text-muted py-4">No delivered donations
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

            <!-- Modals for Proof Photos -->
            <?php
            if ($donations_all->num_rows > 0) {
                $donations_all->data_seek(0);
                while ($row = $donations_all->fetch_assoc()):
                    if (!empty($row['ProofPhoto']) && file_exists('../' . $row['ProofPhoto'])):
                        ?>
                        <div class="modal fade" id="proofModalAll<?= $row['DonationId'] ?>" tabindex="-1"
                            aria-labelledby="proofModalLabel<?= $row['DonationId'] ?>" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="proofModalLabel<?= $row['DonationId'] ?>">
                                            Delivery Proof - <?= htmlspecialchars($row['FoodName']) ?>
                                        </h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body text-center">
                                        <img src="../<?= htmlspecialchars($row['ProofPhoto']) ?>" alt="Delivery Proof"
                                            class="img-fluid rounded" style="max-height: 70vh; object-fit: contain;">
                                        <div class="mt-3">
                                            <p class="mb-1"><strong>Donor:</strong>
                                                <?= htmlspecialchars($row['DonorFname'] . ' ' . $row['DonorLname']) ?></p>
                                            <p class="mb-1"><strong>Volunteer:</strong>
                                                <?= htmlspecialchars($row['VolunteerFname'] . ' ' . $row['VolunteerLname']) ?></p>
                                            <p class="mb-0"><strong>Food:</strong> <?= htmlspecialchars($row['FoodName']) ?>
                                                (<?= htmlspecialchars($row['Quantity']) ?>)</p>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                        <a href="../<?= htmlspecialchars($row['ProofPhoto']) ?>" class="btn btn-primary" download
                                            target="_blank">
                                            <i class="bi bi-download"></i> Download
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php
                    endif;
                endwhile;
            }
            ?>

            <?php
            if ($donations_delivered->num_rows > 0) {
                $donations_delivered->data_seek(0);
                while ($row = $donations_delivered->fetch_assoc()):
                    if (!empty($row['ProofPhoto']) && file_exists('../' . $row['ProofPhoto'])):
                        ?>
                        <div class="modal fade" id="proofModalDelivered<?= $row['DonationId'] ?>" tabindex="-1"
                            aria-labelledby="proofModalLabelDelivered<?= $row['DonationId'] ?>" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="proofModalLabelDelivered<?= $row['DonationId'] ?>">
                                            Delivery Proof - <?= htmlspecialchars($row['FoodName']) ?>
                                        </h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body text-center">
                                        <img src="../<?= htmlspecialchars($row['ProofPhoto']) ?>" alt="Delivery Proof"
                                            class="img-fluid rounded" style="max-height: 70vh; object-fit: contain;">
                                        <div class="mt-3">
                                            <p class="mb-1"><strong>Donor:</strong>
                                                <?= htmlspecialchars($row['DonorFname'] . ' ' . $row['DonorLname']) ?></p>
                                            <p class="mb-1"><strong>Volunteer:</strong>
                                                <?= htmlspecialchars($row['VolunteerFname'] . ' ' . $row['VolunteerLname']) ?></p>
                                            <p class="mb-0"><strong>Food:</strong> <?= htmlspecialchars($row['FoodName']) ?>
                                                (<?= htmlspecialchars($row['Quantity']) ?>)</p>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                        <a href="../<?= htmlspecialchars($row['ProofPhoto']) ?>" class="btn btn-primary" download
                                            target="_blank">
                                            <i class="bi bi-download"></i> Download
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php
                    endif;
                endwhile;
            }
            ?>

            <!-- Analytics & Insights Section Header -->
            <div class="text-center mt-4 mb-4">
                <h3 class="fw-bold" style="font-size: 1.5rem;">
                    <i class="bi bi-bar-chart-line me-2"></i>Donation Analytics & Insights
                </h3>
            </div>

            <!-- Charts Section -->
            <div class="d-flex flex-wrap justify-content-center gap-4 mb-4" style="gap: 2rem; justify-content: center;">

                <!-- Donation Trend -->
                <div class="card border-0 shadow-sm text-center"
                    style="flex: 1 1 48%; max-width: 48%; min-width: 500px; height: 420px;">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0 fw-bold">
                            <i class="bi bi-graph-up me-2 text-primary"></i>Donation Trend
                        </h5>
                        <small class="text-muted">Last 6 months</small>
                    </div>
                    <div class="card-body d-flex align-items-center justify-content-center">
                        <div class="chart-container w-100" style="height: 300px;">
                            <canvas id="donationTrendChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Status Distribution -->
                <div class="card border-0 shadow-sm text-center"
                    style="flex: 1 1 48%; max-width: 48%; min-width: 500px; height: 420px;">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0 fw-bold">
                            <i class="bi bi-pie-chart me-2 text-success"></i>Status Distribution
                        </h5>
                    </div>
                    <div class="card-body d-flex align-items-center justify-content-center">
                        <div class="chart-container w-100" style="height: 300px;">
                            <canvas id="statusDistributionChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Food Type Distribution -->
                <div class="card border-0 shadow-sm text-center"
                    style="flex: 1 1 48%; max-width: 48%; min-width: 500px; height: 420px;">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0 fw-bold">
                            <i class="bi bi-basket me-2 text-warning"></i>Food Type Distribution
                        </h5>
                    </div>
                    <div class="card-body d-flex align-items-center justify-content-center">
                        <div class="chart-container w-100" style="height: 300px;">
                            <canvas id="foodTypeChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Quick Statistics -->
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
                                        <i class="bi bi-box-seam-fill text-primary me-2"></i>
                                        <strong>Total Donations</strong>
                                    </div>
                                    <span class="badge bg-primary rounded-pill"><?= $total_donations ?></span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <i class="bi bi-clock-fill text-warning me-2"></i>
                                        <strong>Pending</strong>
                                    </div>
                                    <span class="badge bg-warning text-dark rounded-pill">
                                        <?= $pending_donations ?>
                                        (<?= $total_donations > 0 ? round(($pending_donations / $total_donations) * 100) : 0 ?>%)
                                    </span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <i class="bi bi-person-check-fill text-info me-2"></i>
                                        <strong>Assigned</strong>
                                    </div>
                                    <span class="badge bg-info text-dark rounded-pill">
                                        <?= $assigned_donations ?>
                                        (<?= $total_donations > 0 ? round(($assigned_donations / $total_donations) * 100) : 0 ?>%)
                                    </span>
                                </div>
                                <div
                                    class="list-group-item d-flex justify-content-between align-items-center px-0 border-0">
                                    <div>
                                        <i class="bi bi-check-circle-fill text-success me-2"></i>
                                        <strong>Delivered</strong>
                                    </div>
                                    <span class="badge bg-success rounded-pill">
                                        <?= $delivered_donations ?>
                                        (<?= $total_donations > 0 ? round(($delivered_donations / $total_donations) * 100) : 0 ?>%)
                                    </span>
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
    // Donation Trend Chart
    const monthlyData = <?= json_encode($monthly_donations) ?>;
    const trendCtx = document.getElementById('donationTrendChart');

    if (trendCtx) {
        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: monthlyData.map(d => {
                    const date = new Date(d.month + '-01');
                    return date.toLocaleDateString('en-US', {
                        month: 'short',
                        year: 'numeric'
                    });
                }),
                datasets: [{
                    label: 'Donations',
                    data: monthlyData.map(d => parseInt(d.count)),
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
                        borderWidth: 1,
                        displayColors: true,
                        callbacks: {
                            label: function (context) {
                                return ' Donations: ' + context.parsed.y;
                            }
                        }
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
                            color: 'rgba(63, 94, 69, 0.1)',
                            drawBorder: false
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

    // Status Distribution Chart
    const statusData = <?= json_encode($status_distribution) ?>;
    const statusCtx = document.getElementById('statusDistributionChart');

    if (statusCtx) {
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: statusData.map(d => d.StatusName),
                datasets: [{
                    data: statusData.map(d => parseInt(d.count)),
                    backgroundColor: [
                        '#3F5E45', // Dark green
                        '#97b07a', // Light green
                        '#8B7355', // Brown
                        '#6c757d' // Muted gray
                    ],
                    borderWidth: 2,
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
                        borderWidth: 1,
                        displayColors: true
                    }
                }
            }
        });
    }

    // Food Type Distribution Chart
    const foodTypeData = <?= json_encode($food_type_distribution) ?>;
    const foodTypeCtx = document.getElementById('foodTypeChart');

    if (foodTypeCtx) {
        new Chart(foodTypeCtx, {
            type: 'bar',
            data: {
                labels: foodTypeData.map(d => d.FoodType.charAt(0).toUpperCase() + d.FoodType.slice(1)),
                datasets: [{
                    label: 'Count',
                    data: foodTypeData.map(d => parseInt(d.count)),
                    backgroundColor: foodTypeData.map(d => {
                        const type = d.FoodType.toLowerCase();
                        if (type === 'veg' || type === 'vegetarian') {
                            return 'rgba(151, 176, 122, 0.85)'; // Light green for veg
                        } else if (type === 'non-veg' || type === 'non-vegetarian' || type ===
                            'nonveg') {
                            return 'rgba(139, 115, 85, 0.85)'; // Brown for non-veg
                        } else {
                            return 'rgba(151, 176, 122, 0.85)'; // Default to green
                        }
                    }),
                    borderColor: foodTypeData.map(d => {
                        const type = d.FoodType.toLowerCase();
                        if (type === 'veg' || type === 'vegetarian') {
                            return '#3F5E45'; // Dark green border for veg
                        } else if (type === 'non-veg' || type === 'non-vegetarian' || type ===
                            'nonveg') {
                            return '#8B7355'; // Brown border for non-veg
                        } else {
                            return '#3F5E45'; // Default to dark green
                        }
                    }),
                    borderWidth: 1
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
                        borderColor: '#8f7652',
                        borderWidth: 1,
                        displayColors: true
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
                            color: 'rgba(63, 94, 69, 0.1)',
                            drawBorder: false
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

    // Auto-hide alerts after 4 seconds
    setTimeout(function () {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.classList.remove('show');
            setTimeout(() => alert.remove(), 150); // Remove after fade out
        });
    }, 4000);
</script>

<?php include_once 'includes/footer.php'; ?>