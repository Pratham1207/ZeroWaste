<?php
$page_title = 'Dashboard | Admin - ZeroWaste';
include_once 'includes/header.php';
include_once 'config/database.php';

// Stats Queries
$totalDonations = $con->query("SELECT COUNT(*) as total FROM fooddonation")->fetch_assoc()['total'];
$totalUsersCount = $con->query("SELECT COUNT(*) as total FROM user WHERE Role IN ('donor', 'volunteer')")->fetch_assoc()['total'];
$totalVolunteers = $con->query("SELECT COUNT(*) as total FROM user WHERE Role='volunteer'")->fetch_assoc()['total'];
$pendingDonations = $con->query("SELECT COUNT(*) as total FROM fooddonation WHERE StatusId=1")->fetch_assoc()['total'];
$assignedDonations = $con->query("SELECT COUNT(*) as total FROM fooddonation WHERE StatusId=2")->fetch_assoc()['total'];
$deliveredDonations = $con->query("SELECT COUNT(*) as total FROM fooddonation WHERE StatusId=4")->fetch_assoc()['total'];
$totalFeedbacks = $con->query("SELECT COUNT(*) as total FROM feedback")->fetch_assoc()['total'];
$averageRating = $con->query("SELECT AVG(Rating) as avg_rating FROM feedback")->fetch_assoc()['avg_rating'];
$averageRating = $averageRating ? round($averageRating, 1) : 0;

// Recent donations
$recentDonations = $con->query("
    SELECT f.FoodName, f.FoodType, f.Quantity, f.CreatedAt, u.Fname, u.Lname, s.StatusName
    FROM fooddonation f
    LEFT JOIN user u ON f.UserId = u.UserId
    LEFT JOIN status s ON f.StatusId = s.SId
    ORDER BY f.CreatedAt DESC
    LIMIT 5
");

// Top donors
$topDonors = $con->query("
    SELECT u.Fname, u.Lname, COUNT(*) as donation_count
    FROM fooddonation f
    JOIN user u ON f.UserId = u.UserId
    GROUP BY f.UserId
    ORDER BY donation_count DESC
    LIMIT 5
");

// Top volunteers
$topVolunteers = $con->query("
    SELECT u.Fname, u.Lname, COUNT(*) as assignment_count
    FROM volunteerassignment va
    JOIN user u ON va.UserId = u.UserId
    JOIN status s ON va.StatusId = s.SId
    WHERE s.StatusName IN ('Delivered', 'Completed')
    GROUP BY va.UserId
    ORDER BY assignment_count DESC
    LIMIT 5
");

// Donations per day (last 7 days)
$donationsPerDay = [];
$donationsQuery = "
    SELECT DATE(CreatedAt) as day, COUNT(*) as total
    FROM fooddonation
    WHERE CreatedAt >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(CreatedAt)
    ORDER BY DATE(CreatedAt) ASC
";
$donationsResult = $con->query($donationsQuery);
if ($donationsResult) {
    while ($row = $donationsResult->fetch_assoc()) {
        $donationsPerDay[] = $row;
    }
}

// Status distribution
$statusDistribution = $con->query("
    SELECT s.StatusName, COUNT(*) as count
    FROM fooddonation f
    JOIN status s ON f.StatusId = s.SId
    GROUP BY f.StatusId
");
?>

<div class="app-wrapper">
    <div class="app-content pt-3 p-md-3 p-lg-4">
        <div class="container-xl">
            <!-- Page Header -->
            <div class="row g-3 mb-4 align-items-center justify-content-center">
                <div class="col-auto text-center">
                    <h1 class="app-page-title mb-2">
                        <i class="bi bi-speedometer2 me-2"></i>Dashboard Overview
                    </h1>
                    <p class="text-muted mb-0">Welcome back, <?= htmlspecialchars($userName) ?>! Here's what's happening
                        with
                        ZeroWaste today.</p>
                </div>
            </div>

            <style>
            .dashboard-grid {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                /* 3 cards per row */
                gap: 1.5rem;
            }

            .dashboard-grid .card {
                height: 100%;
            }
            </style>
            <!-- Quick Stats Cards -->
            <div class="container-fluid mt-4">
                <div class="dashboard-grid">
                    <!-- Total Users -->
                    <div class="card border-0 shadow-sm h-100 text-start">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="text-muted small mb-1">Total Users</p>
                                    <h2 class="fw-bold mb-0"><?= $totalUsersCount ?></h2>
                                </div>
                                <span class="rounded-circle bg-light p-3">
                                    <i class="bi bi-people fs-4 text-primary"></i>
                                </span>
                            </div>
                            <div class="mt-3">
                                <span class="badge bg-success-subtle text-success">
                                    <i class="bi bi-person-check"></i> Donors & Volunteers
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Total Food Donations -->
                    <div class="card border-0 shadow-sm h-100 text-start">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="text-muted small mb-1">Total Food Donations</p>
                                    <h2 class="fw-bold mb-0"><?= $totalDonations ?></h2>
                                </div>
                                <span class="rounded-circle bg-light p-3">
                                    <i class="bi bi-box-seam fs-4 text-success"></i>
                                </span>
                            </div>
                            <div class="mt-3">
                                <a href="manage-donations.php" class="text-decoration-none small">
                                    View all <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Pending Donations -->
                    <div class="card border-0 shadow-sm h-100 text-start">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="text-muted small mb-1">Pending Donations</p>
                                    <h2 class="fw-bold mb-0"><?= $pendingDonations ?></h2>
                                </div>
                                <span class="rounded-circle bg-light p-3">
                                    <i class="bi bi-hourglass-split fs-4 text-warning"></i>
                                </span>
                            </div>
                            <div class="mt-3">
                                <a href="manage-donations.php" class="text-decoration-none small">
                                    View all <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Delivered Donations -->
                    <div class="card border-0 shadow-sm h-100 text-start">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="text-muted small mb-1">Delivered Donations</p>
                                    <h2 class="fw-bold mb-0"><?= $deliveredDonations ?></h2>
                                </div>
                                <span class="rounded-circle bg-light p-3">
                                    <i class="bi bi-check-circle fs-4 text-success"></i>
                                </span>
                            </div>
                            <div class="mt-3">
                                <span class="badge bg-success-subtle text-success">
                                    <i class="bi bi-check2"></i> Completed
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Total Volunteers -->
                    <div class="card border-0 shadow-sm h-100 text-start">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="text-muted small mb-1">Total Volunteers</p>
                                    <h2 class="fw-bold mb-0"><?= $totalVolunteers ?></h2>
                                </div>
                                <span class="rounded-circle bg-light p-3">
                                    <i class="bi bi-person-badge fs-4 text-info"></i>
                                </span>
                            </div>
                            <div class="mt-3">
                                <a href="manage-volunteers.php" class="text-decoration-none small">
                                    Manage <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Total Feedback -->
                    <div class="card border-0 shadow-sm h-100 text-start">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="text-muted small mb-1">Total Feedback</p>
                                    <h2 class="fw-bold mb-0"><?= $totalFeedbacks ?></h2>
                                </div>
                                <span class="rounded-circle bg-light p-3">
                                    <i class="bi bi-star-fill fs-4 text-warning"></i>
                                </span>
                            </div>
                            <div class="mt-3">
                                <span class="badge bg-warning-subtle text-dark">
                                    <i class="bi bi-star-fill"></i> <?= $averageRating ?> / 5.0
                                </span>
                                <a href="feedback.php" class="text-decoration-none small ms-2">
                                    Read all <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


            <!-- Quick Access Section -->
            <div class="row g-3 mt-2">
                <div class="col-12">
                    <h3 class="mb-4 text-center" style="font-weight: 700; font-size: 1.5rem;">
                        <i class="bi bi-lightning-charge-fill me-2"></i>Quick Access
                    </h3>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-4">
                            <div class="row g-2">
                                <div class="col-6 col-md-4 col-lg-3">
                                    <a href="manage-donations.php"
                                        class="btn btn-outline-primary w-100 d-flex align-items-center justify-content-start">
                                        <i class="bi bi-box-seam me-2"></i> Donations
                                    </a>
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <a href="manage-users.php"
                                        class="btn btn-outline-success w-100 d-flex align-items-center justify-content-start">
                                        <i class="bi bi-people me-2"></i> Users
                                    </a>
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <a href="manage-volunteers.php"
                                        class="btn btn-outline-info w-100 d-flex align-items-center justify-content-start">
                                        <i class="bi bi-person-badge me-2"></i> Volunteers
                                    </a>
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <a href="feedback.php"
                                        class="btn btn-outline-warning w-100 d-flex align-items-center justify-content-start">
                                        <i class="bi bi-chat-square-dots me-2"></i> Feedbacks
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Analytics & Insights Section Header -->
            <div class="row g-3 mb-4">
                <div class="col-12">
                    <h3 class="mb-4 text-center" style="font-weight: 700; font-size: 1.5rem;">
                        <i class="bi bi-bar-chart-line me-2"></i>Analytics & Insights
                    </h3>
                </div>
            </div>

            <!-- Main Content Row -->
            <div class="row g-4 mb-4">
                <!-- Recent Donations -->
                <div class="col-12 col-xl-8">
                    <div class="card border-0 shadow-sm h-100">
                        <div
                            class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
                            <h5 class="mb-0" style="font-weight: 700;">
                                <i class="bi bi-clock-history me-2 text-primary"></i>Recent Donations
                            </h5>
                            <a href="manage-donations.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <div class="card-body p-0">
                            <div class="app-card app-card-orders-table">
                                <div class="app-card-body">
                                    <div class="table-scroll-container">
                                        <table class="table app-table-hover mb-0 text-left modern-user-table">
                                            <thead>
                                                <tr>
                                                    <th>Donor</th>
                                                    <th>Food Item</th>
                                                    <th>Status</th>
                                                    <th>Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                if ($recentDonations && $recentDonations->num_rows > 0) {
                                                    while ($row = $recentDonations->fetch_assoc()) {
                                                        $donor = trim(($row['Fname'] ?? '') . " " . ($row['Lname'] ?? ''));
                                                        $donor = $donor !== "" ? htmlspecialchars($donor) : "Anonymous";

                                                        $statusClass = '';
                                                        $statusIcon = '';
                                                        if ($row['StatusName'] == 'Pending') {
                                                            $statusClass = 'status-badge bg-warning text-dark';
                                                            $statusIcon = '<i class="bi bi-clock-fill me-1"></i>';
                                                        } elseif ($row['StatusName'] == 'Assigned') {
                                                            $statusClass = 'status-badge bg-info text-white';
                                                            $statusIcon = '<i class="bi bi-person-check-fill me-1"></i>';
                                                        } elseif ($row['StatusName'] == 'Completed' || $row['StatusName'] == 'Delivered') {
                                                            $statusClass = 'status-badge status-active';
                                                            $statusIcon = '<i class="bi bi-check-circle-fill me-1"></i>';
                                                        }

                                                        echo "<tr>";
                                                        echo "<td>";
                                                        echo "<div class='d-flex align-items-center'>";
                                                        echo "<div class='user-avatar me-3'><i class='bi bi-person-fill'></i></div>";
                                                        echo "<div class='user-name'>" . $donor . "</div>";
                                                        echo "</div>";
                                                        echo "</td>";
                                                        echo "<td>";
                                                        echo "<div class='user-name'>" . htmlspecialchars($row['FoodName']) . "</div>";
                                                        echo "<div class='user-email'>" . htmlspecialchars($row['FoodType']) . " • Qty: " . htmlspecialchars($row['Quantity']) . "</div>";
                                                        echo "</td>";
                                                        echo "<td><span class='$statusClass'>$statusIcon" . htmlspecialchars($row['StatusName']) . "</span></td>";
                                                        echo "<td><i class='bi bi-calendar-event-fill me-2 text-muted'></i>" . date('M d, Y', strtotime($row['CreatedAt'])) . "</td>";
                                                        echo "</tr>";
                                                    }
                                                } else {
                                                    echo "<tr><td colspan='4' class='text-center text-muted py-4'>No recent donations found.</td></tr>";
                                                }
                                                ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Donation Status -->
                <div class="col-12 col-xl-4">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-bottom text-center">
                            <h5 class="mb-0" style="font-weight: 700;">
                                <i class="bi bi-pie-chart me-2 text-success"></i>Donation Status
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php
                            if ($statusDistribution && $statusDistribution->num_rows > 0) {
                                while ($row = $statusDistribution->fetch_assoc()) {
                                    $percentage = ($row['count'] / $totalDonations) * 100;
                                    $statusClass = '';
                                    if ($row['StatusName'] == 'Pending')
                                        $statusClass = 'bg-warning';
                                    elseif ($row['StatusName'] == 'Assigned')
                                        $statusClass = 'bg-info';
                                    elseif ($row['StatusName'] == 'Completed')
                                        $statusClass = 'bg-success';
                                    elseif ($row['StatusName'] == 'Delivered')
                                        $statusClass = 'bg-success';

                                    echo "<div class='mb-3'>";
                                    echo "<div class='d-flex justify-content-between align-items-center mb-1'>";
                                    echo "<span class='small fw-semibold'>" . htmlspecialchars($row['StatusName']) . "</span>";
                                    echo "<span class='small text-muted'>" . $row['count'] . "</span>";
                                    echo "</div>";
                                    echo "<div class='progress' style='height: 8px;'>";
                                    echo "<div class='progress-bar $statusClass' role='progressbar' style='width: " . round($percentage) . "%'></div>";
                                    echo "</div>";
                                    echo "</div>";
                                }
                            }
                            ?>
                        </div>
                    </div>
                </div>
                <!-- Top Performers Section -->
                <div class="d-md-flex gap-4 align-items-stretch">
                    <!-- Top Donors -->
                    <div class="flex-fill">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-white border-bottom text-center">
                                <h5 class="mb-0 fw-semibold">
                                    <i class="bi bi-trophy me-2 text-warning"></i> Top Donors
                                </h5>
                            </div>

                            <div class="card-body">
                                <div class="list-group list-group-flush">
                                    <?php
                        if ($topDonors && $topDonors->num_rows > 0) {
                            $rank = 1;
                            while ($row = $topDonors->fetch_assoc()) {
                                $donor = htmlspecialchars(trim($row['Fname'] . " " . $row['Lname']));
                                if ($rank == 1) $medalIcon = '<i class="bi bi-award-fill text-warning me-2"></i>';
                                elseif ($rank == 2) $medalIcon = '<i class="bi bi-award-fill text-secondary me-2"></i>';
                                elseif ($rank == 3) $medalIcon = '<i class="bi bi-award-fill text-body" style="color:#cd7f32!important" class="me-2"></i>';
                                else $medalIcon = '<i class="bi bi-circle-fill text-muted me-2" style="font-size: 8px;"></i>';

                                echo '<div class="d-flex justify-content-between align-items-center mb-3">';
                                echo '<div class="d-flex align-items-center"><span class="me-2">' . $medalIcon . '</span><span class="fw-semibold">' . $donor . '</span></div>';
                                echo '<span class="badge bg-primary rounded-pill">' . intval($row['donation_count']) . ' donations</span>';
                                echo '</div>';
                                $rank++;
                            }
                        } else {
                            echo '<p class="text-muted text-center py-3 mb-0">No donors yet.</p>';
                        }
                        ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Top Volunteers -->
                    <div class="flex-fill">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-white border-bottom text-center">
                                <h5 class="mb-0 fw-semibold">
                                    <i class="bi bi-star me-2 text-info"></i> Top Volunteers
                                </h5>
                            </div>

                            <div class="card-body">
                                <div class="list-group list-group-flush">
                                    <?php
                        if ($topVolunteers && $topVolunteers->num_rows > 0) {
                            $rank = 1;
                            while ($row = $topVolunteers->fetch_assoc()) {
                                $volunteer = htmlspecialchars(trim($row['Fname'] . " " . $row['Lname']));
                                if ($rank == 1) $medalIcon = '<i class="bi bi-award-fill text-warning me-2"></i>';
                                elseif ($rank == 2) $medalIcon = '<i class="bi bi-award-fill text-secondary me-2"></i>';
                                elseif ($rank == 3) $medalIcon = '<i class="bi bi-award-fill text-body" style="color:#cd7f32!important" class="me-2"></i>';
                                else $medalIcon = '<i class="bi bi-circle-fill text-muted me-2" style="font-size: 8px;"></i>';

                                echo '<div class="d-flex justify-content-between align-items-center mb-3">';
                                echo '<div class="d-flex align-items-center"><span class="me-2">' . $medalIcon . '</span><span class="fw-semibold">' . $volunteer . '</span></div>';
                                echo '<span class="badge bg-info rounded-pill">' . intval($row['assignment_count']) . ' completed</span>';
                                echo '</div>';
                                $rank++;
                            }
                        } else {
                            echo '<p class="text-muted text-center py-3 mb-0">No volunteers yet.</p>';
                        }
                        ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Chart Section -->
            <div class="row mt-3 g-4 mb-4">
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-bottom text-center">
                            <h5 class="mb-0" style="font-weight: 700;">
                                <i class="bi bi-graph-up me-2 text-success"></i>Donations Trend (Last 7 Days)
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="donationChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <?php include_once 'includes/footer.php'; ?>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Donations Trend Chart
const donationData = <?= json_encode($donationsPerDay) ?>;
const ctx = document.getElementById('donationChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: donationData.map(d => {
            const date = new Date(d.day);
            return date.toLocaleDateString('en-US', {
                month: 'short',
                day: 'numeric'
            });
        }),
        datasets: [{
            label: 'Donations',
            data: donationData.map(d => parseInt(d.total)),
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
                    weight: 'bold'
                },
                bodyFont: {
                    size: 13
                },
                borderColor: '#8B7355',
                borderWidth: 2,
                displayColors: true,
                callbacks: {
                    label: function(context) {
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
</script>
</main>

<?php include_once 'includes/footer.php'; ?>