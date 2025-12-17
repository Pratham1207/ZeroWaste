<?php
$page_title = "Manage Volunteers | Admin - ZeroWaste";
require_once 'config/database.php';

// Statistics queries
$total_assignments = $con->query("SELECT COUNT(*) as total FROM volunteerassignment")->fetch_assoc()['total'];
$total_volunteers = $con->query("SELECT COUNT(DISTINCT UserId) as total FROM volunteerassignment")->fetch_assoc()['total'];
$active_assignments = $con->query("SELECT COUNT(*) as total FROM volunteerassignment WHERE StatusId = 2")->fetch_assoc()['total'];
$delivered_assignments = $con->query("SELECT COUNT(*) as total FROM volunteerassignment va LEFT JOIN fooddonation fd ON va.DonationId = fd.DonationId WHERE fd.StatusId = 4 AND va.CompletionTime IS NOT NULL")->fetch_assoc()['total'];

// Fetch volunteer assignments with proper status grouping
$assignments_all = $con->query("
    SELECT va.AssignmentId, va.AssignedAt, va.DeliveryAddress, va.CompletionTime, va.StatusId, va.ProofPhoto,
           fd.FoodType, fd.FoodName, fd.Quantity, fd.PickupAddress,
           u.Fname AS VolunteerFname, u.Lname AS VolunteerLname, u.Email AS VolunteerEmail,
           donor.Fname AS DonorFname, donor.Lname AS DonorLname,
           s.StatusName
    FROM volunteerassignment va
    LEFT JOIN fooddonation fd ON va.DonationId = fd.DonationId
    LEFT JOIN user u ON va.UserId = u.UserId
    LEFT JOIN user donor ON fd.UserId = donor.UserId
    LEFT JOIN status s ON va.StatusId = s.SId
    ORDER BY va.AssignedAt DESC
");

$assignments_pending = $con->query("
    SELECT va.AssignmentId, va.AssignedAt, va.DeliveryAddress,
           fd.FoodType, fd.FoodName, fd.Quantity, fd.PickupAddress,
           u.Fname AS VolunteerFname, u.Lname AS VolunteerLname, u.Email AS VolunteerEmail,
           donor.Fname AS DonorFname, donor.Lname AS DonorLname
    FROM volunteerassignment va
    LEFT JOIN fooddonation fd ON va.DonationId = fd.DonationId
    LEFT JOIN user u ON va.UserId = u.UserId
    LEFT JOIN user donor ON fd.UserId = donor.UserId
    WHERE va.StatusId = 1
    ORDER BY va.AssignedAt DESC
");

$assignments_active = $con->query("
    SELECT va.AssignmentId, va.AssignedAt, va.DeliveryAddress,
           fd.FoodType, fd.FoodName, fd.Quantity, fd.PickupAddress,
           u.Fname AS VolunteerFname, u.Lname AS VolunteerLname, u.Email AS VolunteerEmail,
           donor.Fname AS DonorFname, donor.Lname AS DonorLname
    FROM volunteerassignment va
    LEFT JOIN fooddonation fd ON va.DonationId = fd.DonationId
    LEFT JOIN user u ON va.UserId = u.UserId
    LEFT JOIN user donor ON fd.UserId = donor.UserId
    WHERE va.StatusId = 2
    ORDER BY va.AssignedAt DESC
");

$assignments_delivered = $con->query("
    SELECT va.AssignmentId, va.AssignedAt, va.DeliveryAddress, va.CompletionTime, va.ProofPhoto,
           fd.FoodType, fd.FoodName, fd.Quantity, fd.PickupAddress, fd.StatusId,
           u.Fname AS VolunteerFname, u.Lname AS VolunteerLname, u.Email AS VolunteerEmail,
           donor.Fname AS DonorFname, donor.Lname AS DonorLname
    FROM volunteerassignment va
    LEFT JOIN fooddonation fd ON va.DonationId = fd.DonationId
    LEFT JOIN user u ON va.UserId = u.UserId
    LEFT JOIN user donor ON fd.UserId = donor.UserId
    WHERE fd.StatusId = 4 AND va.CompletionTime IS NOT NULL
    ORDER BY va.CompletionTime DESC
");

$assignments_declined = $con->query("
    SELECT va.AssignmentId, va.AssignedAt, va.DeliveryAddress, va.Responded_at,
           fd.FoodType, fd.FoodName, fd.Quantity, fd.PickupAddress,
           u.Fname AS VolunteerFname, u.Lname AS VolunteerLname, u.Email AS VolunteerEmail,
           donor.Fname AS DonorFname, donor.Lname AS DonorLname
    FROM volunteerassignment va
    LEFT JOIN fooddonation fd ON va.DonationId = fd.DonationId
    LEFT JOIN user u ON va.UserId = u.UserId
    LEFT JOIN user donor ON fd.UserId = donor.UserId
    WHERE va.StatusId = 5
    ORDER BY va.Responded_at DESC
");

// Monthly volunteer assignments data for chart (last 6 months)
$monthly_assignments = [];
$monthly_query = "
    SELECT DATE_FORMAT(AssignedAt, '%Y-%m') as month, COUNT(*) as count
    FROM volunteerassignment
    WHERE AssignedAt >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(AssignedAt, '%Y-%m')
    ORDER BY month ASC
";
$monthly_result = $con->query($monthly_query);
if ($monthly_result) {
    while ($row = $monthly_result->fetch_assoc()) {
        $monthly_assignments[] = $row;
    }
}

// Status distribution
$status_distribution = [];
$status_query = "
    SELECT 
        CASE 
            WHEN fd.StatusId = 4 AND va.CompletionTime IS NOT NULL THEN 'Delivered'
            WHEN va.StatusId = 1 THEN 'Pending'
            WHEN va.StatusId = 2 THEN 'Assigned'
            WHEN va.StatusId = 3 THEN 'Pickup'
            WHEN va.StatusId = 5 THEN 'Declined'
            ELSE 'Other'
        END as StatusName,
        COUNT(*) as count
    FROM volunteerassignment va
    LEFT JOIN fooddonation fd ON va.DonationId = fd.DonationId
    GROUP BY 
        CASE 
            WHEN fd.StatusId = 4 AND va.CompletionTime IS NOT NULL THEN 'Delivered'
            WHEN va.StatusId = 1 THEN 'Pending'
            WHEN va.StatusId = 2 THEN 'Assigned'
            WHEN va.StatusId = 3 THEN 'Pickup'
            WHEN va.StatusId = 5 THEN 'Declined'
            ELSE 'Other'
        END
    ORDER BY count DESC
";
$status_result = $con->query($status_query);
if ($status_result) {
    while ($row = $status_result->fetch_assoc()) {
        $status_distribution[] = $row;
    }
}

// Top volunteers by delivered assignments
$top_volunteers = [];
$top_volunteers_query = "
    SELECT u.Fname, u.Lname, COUNT(*) as delivered_count
    FROM volunteerassignment va
    JOIN user u ON va.UserId = u.UserId
    GROUP BY va.UserId, u.Fname, u.Lname
    ORDER BY delivered_count DESC
    LIMIT 5
";
$top_volunteers_result = $con->query($top_volunteers_query);
if ($top_volunteers_result) {
    while ($row = $top_volunteers_result->fetch_assoc()) {
        $top_volunteers[] = $row;
    }
}

include_once 'includes/header.php';
?>

<div class="app-wrapper">
    <div class="app-content pt-3 p-md-3 p-lg-4">
        <div class="container-xl">

            <!-- Page Header -->
            <div class="row g-3 mb-4 align-items-center justify-content-center">
                <div class="col-auto text-center">
                    <h1 class="app-page-title mb-2">
                        <i class="bi bi-people-fill me-2"></i>Volunteer Management
                    </h1>
                    <p class="text-muted mb-0">Manage and monitor volunteer assignments</p>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="d-flex flex-nowrap justify-content-center gap-5 mb-4 overflow-auto">
                <!-- Total Volunteers Card -->
                <div class="card flex-shrink-0 border-0 shadow-sm h-100 stat-card stat-card-primary"
                    style="min-width: 250px;">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted mb-2 small">Total Volunteers</p>
                                <h2 class="mb-0 fw-bold"><?= $total_volunteers ?></h2>
                            </div>
                            <div class="stat-icon stat-icon-primary">
                                <i class="bi bi-people"></i>
                            </div>
                        </div>
                        <div class="mt-3">
                            <span class="badge bg-primary bg-opacity-10 text-primary">
                                <i class="bi bi-graph-up"></i> Active volunteers
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Active Assignments Card -->
                <div class="card flex-shrink-0 border-0 shadow-sm h-100 stat-card stat-card-warning"
                    style="min-width: 250px;">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted mb-2 small">Active Assignments</p>
                                <h2 class="mb-0 fw-bold"><?= $active_assignments ?></h2>
                            </div>
                            <div class="stat-icon stat-icon-warning">
                                <i class="bi bi-clock-history"></i>
                            </div>
                        </div>
                        <div class="mt-3">
                            <span class="badge bg-warning bg-opacity-10 text-warning">
                                <i class="bi bi-hourglass-split"></i> In progress
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Delivered Card -->
                <div class="card flex-shrink-0 border-0 shadow-sm h-100 stat-card stat-card-success"
                    style="min-width: 250px;">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted mb-2 small">Delivered</p>
                                <h2 class="mb-0 fw-bold"><?= $delivered_assignments ?></h2>
                            </div>
                            <div class="stat-icon stat-icon-success">
                                <i class="bi bi-check-circle"></i>
                            </div>
                        </div>
                        <div class="mt-3">
                            <span class="badge bg-success bg-opacity-10 text-success">
                                <i class="bi bi-trophy"></i> All time
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabs Navigation -->
            <div class="mb-4">
                <ul class="nav nav-pills justify-content-center gap-3 mb-0 user-tabs-navigation" id="assignmentTabs"
                    role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active px-4 py-2 rounded-pill fw-semibold user-tab-btn" id="all-tab"
                            data-bs-toggle="tab" data-bs-target="#all" type="button" role="tab">
                            <i class="bi bi-list-ul me-2"></i>All
                            <span
                                class="badge rounded-pill ms-2 user-tab-badge"><?= $assignments_all->num_rows ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link px-4 py-2 rounded-pill fw-semibold user-tab-btn" id="active-tab"
                            data-bs-toggle="tab" data-bs-target="#active" type="button" role="tab">
                            <i class="bi bi-person-check me-2"></i>Active
                            <span
                                class="badge rounded-pill ms-2 user-tab-badge"><?= $assignments_active->num_rows ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link px-4 py-2 rounded-pill fw-semibold user-tab-btn" id="completed-tab"
                            data-bs-toggle="tab" data-bs-target="#completed" type="button" role="tab">
                            <i class="bi bi-check-circle me-2"></i>Delivered
                            <span
                                class="badge rounded-pill ms-2 user-tab-badge"><?= $assignments_delivered->num_rows ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link px-4 py-2 rounded-pill fw-semibold user-tab-btn" id="declined-tab"
                            data-bs-toggle="tab" data-bs-target="#declined" type="button" role="tab">
                            <i class="bi bi-x-circle me-2"></i>Declined
                            <span
                                class="badge rounded-pill ms-2 user-tab-badge"><?= $assignments_declined->num_rows ?></span>
                        </button>
                    </li>
                </ul>
            </div>

            <!-- Tab Content -->
            <div class="tab-content" id="assignmentTabsContent">
                <!-- All Assignments Tab -->
                <div class="tab-pane fade show active" id="all" role="tabpanel">
                    <div class="app-card app-card-orders-table shadow-sm mb-4">
                        <div class="app-card-body">
                            <div class="table-scroll-container">
                                <table class="table app-table-hover mb-0 text-left modern-user-table">
                                    <thead>
                                        <tr>
                                            <th>Volunteer</th>
                                            <th>Food Donation</th>
                                            <th>Location</th>
                                            <th>Assigned At</th>
                                            <th>Status</th>
                                            <th class="text-center">Delivery</th>
                                            <th class="text-center">Proof</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($assignments_all->num_rows > 0): ?>
                                            <?php while ($row = $assignments_all->fetch_assoc()): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="user-avatar me-3">
                                                                <i class="bi bi-person-fill"></i>
                                                            </div>
                                                            <div>
                                                                <div class="user-name">
                                                                    <?php echo htmlspecialchars($row['VolunteerFname'] . ' ' . $row['VolunteerLname']); ?>
                                                                </div>
                                                                <div class="user-email">
                                                                    <?php echo htmlspecialchars($row['VolunteerEmail']); ?>
                                                                </div>
                                                                <div class="text-muted small mt-1">
                                                                    <i class="bi bi-person-fill me-1"></i>Donor:
                                                                    <?php echo htmlspecialchars($row['DonorFname'] . ' ' . $row['DonorLname']); ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="user-name mb-1">
                                                            <i class="bi bi-basket-fill me-2 text-muted"></i>
                                                            <?php echo htmlspecialchars($row['FoodName']); ?>
                                                        </div>
                                                        <div class="user-email">
                                                            <i class="bi bi-box-seam me-1"></i>
                                                            <?php echo htmlspecialchars($row['FoodType']); ?>
                                                            • Qty: <?php echo htmlspecialchars($row['Quantity']); ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="mb-2">
                                                            <i class="bi bi-house-fill me-2 text-success"></i>
                                                            <span class="small fw-semibold">Delivery:</span>
                                                            <div class="ms-4 small text-muted">
                                                                <?php echo htmlspecialchars($row['DeliveryAddress'] ?? 'N/A'); ?>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <i class="bi bi-geo-alt-fill me-2 text-primary"></i>
                                                            <span class="small fw-semibold">Pickup:</span>
                                                            <div class="ms-4 small text-muted">
                                                                <?php echo htmlspecialchars($row['PickupAddress'] ?? 'N/A'); ?>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <i class="bi bi-calendar-event-fill me-2 text-muted"></i>
                                                        <span
                                                            class="small"><?php echo date("M d, Y H:i", strtotime($row['AssignedAt'])); ?></span>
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
                                                        } elseif ($status === 'delivered') {
                                                            echo '<span class="status-badge status-active"><i class="bi bi-check-circle-fill me-1"></i>Delivered</span>';
                                                        } elseif ($status === 'declined') {
                                                            echo '<span class="status-badge status-inactive"><i class="bi bi-x-circle-fill me-1"></i>Declined</span>';
                                                        } else {
                                                            echo '<span class="status-badge status-inactive">' . ucfirst($row['StatusName']) . '</span>';
                                                        }
                                                        ?>
                                                    </td>
                                                    <td class="text-center">
                                                        <?php if (!empty($row['CompletionTime'])): ?>
                                                            <span class="text-success small">
                                                                <i class="bi bi-check-circle-fill me-1"></i>
                                                                <?php echo date("M d, Y", strtotime($row['CompletionTime'])); ?>
                                                            </span>
                                                            <?php if (!empty($row['ProofPhoto']) && file_exists('../' . $row['ProofPhoto'])): ?>
                                                                <div class="mt-2">
                                                                    <button type="button" class="btn btn-sm btn-outline-success"
                                                                        data-bs-toggle="modal"
                                                                        data-bs-target="#proofModalAll<?= $row['AssignmentId'] ?>">
                                                                        <i class="bi bi-image"></i> View Proof
                                                                    </button>
                                                                </div>
                                                            <?php endif; ?>
                                                        <?php else: ?>
                                                            <span class="text-muted small">In Progress</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-center">
                                                        <?php if (!empty($row['ProofPhoto']) && file_exists('../' . $row['ProofPhoto'])): ?>
                                                            <button type="button" class="btn btn-sm btn-outline-primary"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#proofModalAll<?= $row['AssignmentId'] ?>">
                                                                <i class="bi bi-image"></i> View Proof
                                                            </button>
                                                        <?php else: ?>
                                                            <span class="text-muted small">No Proof</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="7" class="text-center text-muted py-4">No assignments found
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Active Assignments Tab -->
                <div class="tab-pane fade" id="active" role="tabpanel">
                    <div class="app-card app-card-orders-table shadow-sm mb-4">
                        <div class="app-card-body">
                            <div class="table-scroll-container">
                                <table class="table app-table-hover mb-0 text-left modern-user-table">
                                    <thead>
                                        <tr>
                                            <th>Volunteer</th>
                                            <th>Food Donation</th>
                                            <th>Location</th>
                                            <th>Assigned At</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($assignments_active->num_rows > 0): ?>
                                            <?php $assignments_active->data_seek(0); ?>
                                            <?php while ($row = $assignments_active->fetch_assoc()): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="user-avatar me-3">
                                                                <i class="bi bi-person-fill"></i>
                                                            </div>
                                                            <div>
                                                                <div class="user-name">
                                                                    <?php echo htmlspecialchars($row['VolunteerFname'] . ' ' . $row['VolunteerLname']); ?>
                                                                </div>
                                                                <div class="user-email">
                                                                    <?php echo htmlspecialchars($row['VolunteerEmail']); ?>
                                                                </div>
                                                                <div class="text-muted small mt-1">
                                                                    <i class="bi bi-person-fill me-1"></i>Donor:
                                                                    <?php echo htmlspecialchars($row['DonorFname'] . ' ' . $row['DonorLname']); ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="user-name mb-1">
                                                            <i class="bi bi-basket-fill me-2 text-muted"></i>
                                                            <?php echo htmlspecialchars($row['FoodName']); ?>
                                                        </div>
                                                        <div class="user-email">
                                                            <i class="bi bi-box-seam me-1"></i>
                                                            <?php echo htmlspecialchars($row['FoodType']); ?>
                                                            • Qty: <?php echo htmlspecialchars($row['Quantity']); ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="mb-2">
                                                            <i class="bi bi-house-fill me-2 text-success"></i>
                                                            <span class="small fw-semibold">Delivery:</span>
                                                            <div class="ms-4 small text-muted">
                                                                <?php echo htmlspecialchars($row['DeliveryAddress'] ?? 'N/A'); ?>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <i class="bi bi-geo-alt-fill me-2 text-primary"></i>
                                                            <span class="small fw-semibold">Pickup:</span>
                                                            <div class="ms-4 small text-muted">
                                                                <?php echo htmlspecialchars($row['PickupAddress'] ?? 'N/A'); ?>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <i class="bi bi-calendar-event-fill me-2 text-muted"></i>
                                                        <span
                                                            class="small"><?php echo date("M d, Y H:i", strtotime($row['AssignedAt'])); ?></span>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="4" class="text-center text-muted py-4">No active assignments
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Delivered Assignments Tab -->
                <div class="tab-pane fade" id="completed" role="tabpanel">
                    <div class="app-card app-card-orders-table shadow-sm mb-4">
                        <div class="app-card-body">
                            <div class="table-scroll-container">
                                <table class="table app-table-hover mb-0 text-left modern-user-table">
                                    <thead>
                                        <tr>
                                            <th>Volunteer</th>
                                            <th>Food Donation</th>
                                            <th>Location</th>
                                            <th>Assigned At</th>
                                            <th class="text-center">Delivered At</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($assignments_delivered->num_rows > 0): ?>
                                            <?php $assignments_delivered->data_seek(0); ?>
                                            <?php while ($row = $assignments_delivered->fetch_assoc()): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="user-avatar me-3">
                                                                <i class="bi bi-person-fill"></i>
                                                            </div>
                                                            <div>
                                                                <div class="user-name">
                                                                    <?php echo htmlspecialchars($row['VolunteerFname'] . ' ' . $row['VolunteerLname']); ?>
                                                                </div>
                                                                <div class="user-email">
                                                                    <?php echo htmlspecialchars($row['VolunteerEmail']); ?>
                                                                </div>
                                                                <div class="text-muted small mt-1">
                                                                    <i class="bi bi-person-fill me-1"></i>Donor:
                                                                    <?php echo htmlspecialchars($row['DonorFname'] . ' ' . $row['DonorLname']); ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="user-name mb-1">
                                                            <i class="bi bi-basket-fill me-2 text-muted"></i>
                                                            <?php echo htmlspecialchars($row['FoodName']); ?>
                                                        </div>
                                                        <div class="user-email">
                                                            <i class="bi bi-box-seam me-1"></i>
                                                            <?php echo htmlspecialchars($row['FoodType']); ?>
                                                            • Qty: <?php echo htmlspecialchars($row['Quantity']); ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="mb-2">
                                                            <i class="bi bi-house-fill me-2 text-success"></i>
                                                            <span class="small fw-semibold">Delivery:</span>
                                                            <div class="ms-4 small text-muted">
                                                                <?php echo htmlspecialchars($row['DeliveryAddress'] ?? 'N/A'); ?>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <i class="bi bi-geo-alt-fill me-2 text-primary"></i>
                                                            <span class="small fw-semibold">Pickup:</span>
                                                            <div class="ms-4 small text-muted">
                                                                <?php echo htmlspecialchars($row['PickupAddress'] ?? 'N/A'); ?>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <i class="bi bi-calendar-event-fill me-2 text-muted"></i>
                                                        <span
                                                            class="small"><?php echo date("M d, Y H:i", strtotime($row['AssignedAt'])); ?></span>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="text-success small">
                                                            <i class="bi bi-check-circle-fill me-1"></i>
                                                            <?php echo date("M d, Y H:i", strtotime($row['CompletionTime'])); ?>
                                                        </span>
                                                        <?php if (!empty($row['ProofPhoto']) && file_exists('../' . $row['ProofPhoto'])): ?>
                                                            <div class="mt-2">
                                                                <button type="button" class="btn btn-sm btn-outline-success"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#proofModalDelivered<?= $row['AssignmentId'] ?>">
                                                                    <i class="bi bi-image"></i> View Proof
                                                                </button>
                                                            </div>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center text-muted py-4">No delivered assignments
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Declined Assignments Tab -->
                <div class="tab-pane fade" id="declined" role="tabpanel" aria-labelledby="declined-tab">
                    <div class="card border-0 rounded-4 shadow-sm overflow-hidden">
                        <div class="card-body p-0">
                            <div class="table-scroll-container">
                                <table class="table table-hover align-middle modern-user-table">
                                    <thead>
                                        <tr>
                                            <th>Volunteer</th>
                                            <th>Food Donation</th>
                                            <th>Location</th>
                                            <th>Assigned At</th>
                                            <th class="text-center">Declined At</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($assignments_declined->num_rows > 0): ?>
                                            <?php while ($row = $assignments_declined->fetch_assoc()): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="user-avatar me-3">
                                                                <i class="bi bi-person-fill"></i>
                                                            </div>
                                                            <div>
                                                                <div class="user-name">
                                                                    <?php echo htmlspecialchars($row['VolunteerFname'] . ' ' . $row['VolunteerLname']); ?>
                                                                </div>
                                                                <div class="user-email">
                                                                    <?php echo htmlspecialchars($row['VolunteerEmail']); ?>
                                                                </div>
                                                                <div class="text-muted small mt-1">
                                                                    <i class="bi bi-person-fill me-1"></i>Donor:
                                                                    <?php echo htmlspecialchars($row['DonorFname'] . ' ' . $row['DonorLname']); ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="user-name mb-1">
                                                            <i class="bi bi-basket-fill me-2 text-muted"></i>
                                                            <?php echo htmlspecialchars($row['FoodName']); ?>
                                                        </div>
                                                        <div class="user-email">
                                                            <i class="bi bi-box-seam me-1"></i>
                                                            <?php echo htmlspecialchars($row['FoodType']); ?>
                                                            • Qty: <?php echo htmlspecialchars($row['Quantity']); ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="mb-2">
                                                            <i class="bi bi-house-fill me-2 text-success"></i>
                                                            <span class="small fw-semibold">Delivery:</span>
                                                            <div class="ms-4 small text-muted">
                                                                <?php echo htmlspecialchars($row['DeliveryAddress'] ?? 'N/A'); ?>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <i class="bi bi-geo-alt-fill me-2 text-primary"></i>
                                                            <span class="small fw-semibold">Pickup:</span>
                                                            <div class="ms-4 small text-muted">
                                                                <?php echo htmlspecialchars($row['PickupAddress'] ?? 'N/A'); ?>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <i class="bi bi-calendar-event-fill me-2 text-muted"></i>
                                                        <span
                                                            class="small"><?php echo date("M d, Y H:i", strtotime($row['AssignedAt'])); ?></span>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="text-danger small">
                                                            <i class="bi bi-x-circle-fill me-1"></i>
                                                            <?php echo $row['Responded_at'] ? date("M d, Y H:i", strtotime($row['Responded_at'])) : 'N/A'; ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center text-muted py-4">No declined assignments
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
            if ($assignments_all->num_rows > 0) {
                $assignments_all->data_seek(0);
                while ($row = $assignments_all->fetch_assoc()):
                    if (!empty($row['ProofPhoto']) && file_exists('../' . $row['ProofPhoto'])):
                        ?>
                        <div class="modal fade" id="proofModalAll<?= $row['AssignmentId'] ?>" tabindex="-1"
                            aria-labelledby="proofModalLabel<?= $row['AssignmentId'] ?>" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="proofModalLabel<?= $row['AssignmentId'] ?>">
                                            Delivery Proof - <?= htmlspecialchars($row['FoodName']) ?>
                                        </h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body text-center">
                                        <img src="../<?= htmlspecialchars($row['ProofPhoto']) ?>" alt="Delivery Proof"
                                            class="img-fluid rounded" style="max-height: 70vh; object-fit: contain;">
                                        <div class="mt-3">
                                            <p class="mb-1"><strong>Volunteer:</strong>
                                                <?= htmlspecialchars($row['VolunteerFname'] . ' ' . $row['VolunteerLname']) ?></p>
                                            <p class="mb-1"><strong>Donor:</strong>
                                                <?= htmlspecialchars($row['DonorFname'] . ' ' . $row['DonorLname']) ?></p>
                                            <p class="mb-1"><strong>Delivered to:</strong>
                                                <?= htmlspecialchars($row['DeliveryAddress']) ?></p>
                                            <?php if (!empty($row['CompletionTime'])): ?>
                                                <p class="mb-0"><strong>Delivery Time:</strong>
                                                    <?= date("d M Y, h:i A", strtotime($row['CompletionTime'])) ?></p>
                                            <?php endif; ?>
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
            if ($assignments_delivered->num_rows > 0) {
                $assignments_delivered->data_seek(0);
                while ($row = $assignments_delivered->fetch_assoc()):
                    if (!empty($row['ProofPhoto']) && file_exists('../' . $row['ProofPhoto'])):
                        ?>
                        <div class="modal fade" id="proofModalDelivered<?= $row['AssignmentId'] ?>" tabindex="-1"
                            aria-labelledby="proofModalLabelDelivered<?= $row['AssignmentId'] ?>" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="proofModalLabelDelivered<?= $row['AssignmentId'] ?>">
                                            Delivery Proof - <?= htmlspecialchars($row['FoodName']) ?>
                                        </h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body text-center">
                                        <img src="../<?= htmlspecialchars($row['ProofPhoto']) ?>" alt="Delivery Proof"
                                            class="img-fluid rounded" style="max-height: 70vh; object-fit: contain;">
                                        <div class="mt-3">
                                            <p class="mb-1"><strong>Volunteer:</strong>
                                                <?= htmlspecialchars($row['VolunteerFname'] . ' ' . $row['VolunteerLname']) ?></p>
                                            <p class="mb-1"><strong>Donor:</strong>
                                                <?= htmlspecialchars($row['DonorFname'] . ' ' . $row['DonorLname']) ?></p>
                                            <p class="mb-1"><strong>Delivered to:</strong>
                                                <?= htmlspecialchars($row['DeliveryAddress']) ?></p>
                                            <p class="mb-0"><strong>Delivery Time:</strong>
                                                <?= date("d M Y, h:i A", strtotime($row['CompletionTime'])) ?></p>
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

            <!-- Analytics & Insights Section -->
            <div class="text-center mt-4 mb-4">
                <h3 class="fw-bold" style="font-size: 1.5rem;">
                    <i class="bi bi-bar-chart-line me-2"></i>Assignment Analytics & Insights
                </h3>
            </div>

            <!-- Charts Container -->
            <div class="d-flex flex-wrap justify-content-center gap-4 mb-4" style="gap: 2rem; justify-content: center;">

                <!-- Each Card -->
                <div class="card border-0 shadow-sm text-center"
                    style="flex: 1 1 48%; max-width: 48%; min-width: 500px; height: 420px;">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0 fw-bold">
                            <i class="bi bi-graph-up me-2 text-primary"></i>Assignment Trend
                        </h5>
                        <small class="text-muted">Last 6 months</small>
                    </div>
                    <div class="card-body d-flex align-items-center justify-content-center">
                        <div class="chart-container w-100" style="height: 300px;">
                            <canvas id="assignmentTrendChart"></canvas>
                        </div>
                    </div>
                </div>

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

                <div class="card border-0 shadow-sm text-center"
                    style="flex: 1 1 48%; max-width: 48%; min-width: 500px; height: 420px;">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0 fw-bold">
                            <i class="bi bi-trophy me-2 text-warning"></i>Top Volunteers
                        </h5>
                    </div>
                    <div class="card-body d-flex align-items-center justify-content-center">
                        <div class="chart-container w-100" style="height: 300px;">
                            <canvas id="topVolunteersChart"></canvas>
                        </div>
                    </div>
                </div>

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
                                        <strong>Total Assignments</strong>
                                    </div>
                                    <span class="badge bg-primary rounded-pill"><?= $total_assignments ?></span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <i class="bi bi-clock-fill text-warning me-2"></i>
                                        <strong>Active Assignments</strong>
                                    </div>
                                    <span class="badge bg-warning text-dark rounded-pill">
                                        <?= $active_assignments ?>
                                        (<?= $total_volunteers > 0 ? round(($active_assignments / $total_volunteers) * 100) : 0 ?>%)
                                    </span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <i class="bi bi-check-circle-fill text-success me-2"></i>
                                        <strong>Delivered</strong>
                                    </div>
                                    <span class="badge bg-success rounded-pill">
                                        <?= $delivered_assignments ?>
                                        (<?= ($active_assignments + $delivered_assignments) > 0 ? round(($delivered_assignments / ($active_assignments + $delivered_assignments)) * 100) : 0 ?>%)
                                    </span>
                                </div>
                                <div
                                    class="list-group-item d-flex justify-content-between align-items-center px-0 border-0">
                                    <div>
                                        <i class="bi bi-x-circle-fill text-danger me-2"></i>
                                        <strong>Declined</strong>
                                    </div>
                                    <span
                                        class="badge bg-danger rounded-pill"><?= $assignments_declined->num_rows ?></span>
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
        // Assignment Trend Chart
        const monthlyData = <?= json_encode($monthly_assignments) ?>;
        const trendCtx = document.getElementById('assignmentTrendChart');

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
                        label: 'Assignments',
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
                                    return ' Assignments: ' + context.parsed.y;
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

        // Top Volunteers Chart
        const topVolunteersData = <?= json_encode($top_volunteers) ?>;
        const topVolunteersCtx = document.getElementById('topVolunteersChart');

        if (topVolunteersCtx) {
            new Chart(topVolunteersCtx, {
                type: 'bar',
                data: {
                    labels: topVolunteersData.map(d => d.Fname + ' ' + d.Lname),
                    datasets: [{
                        label: 'Total Assignments',
                        data: topVolunteersData.map(d => parseInt(d.delivered_count)),
                        backgroundColor: 'rgba(151, 176, 122, 0.85)',
                        borderColor: '#3F5E45',
                        borderWidth: 1
                    }]
                },
                options: {
                    indexAxis: 'y',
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
                            displayColors: true
                        }
                    },
                    scales: {
                        x: {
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
                        y: {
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

</div>
<?php include_once 'includes/footer.php'; ?>