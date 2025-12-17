<?php
$page_title = "Manage Feedback | Admin - ZeroWaste";
require_once 'config/database.php';
include_once 'includes/header.php';

// Statistics queries
$total_feedback = $con->query("SELECT COUNT(*) as total FROM feedback")->fetch_assoc()['total'];
$high_ratings = $con->query("SELECT COUNT(*) as total FROM feedback WHERE Rating >= 4")->fetch_assoc()['total'];
$low_ratings = $con->query("SELECT COUNT(*) as total FROM feedback WHERE Rating <= 3")->fetch_assoc()['total'];
$average_rating = $con->query("SELECT AVG(Rating) as avg FROM feedback")->fetch_assoc()['avg'];

// Fetch feedback
$feedback_all = $con->query("
    SELECT f.FeedbackId, f.UserId, f.Rating, f.Comments, u.Fname, u.Lname, u.Email
    FROM feedback f
    LEFT JOIN user u ON f.UserId = u.UserId
    ORDER BY f.FeedbackId DESC
");

$feedback_high = $con->query("
    SELECT f.FeedbackId, f.UserId, f.Rating, f.Comments, u.Fname, u.Lname, u.Email
    FROM feedback f
    LEFT JOIN user u ON f.UserId = u.UserId
    WHERE f.Rating >= 4
    ORDER BY f.FeedbackId DESC
");

$feedback_low = $con->query("
    SELECT f.FeedbackId, f.UserId, f.Rating, f.Comments, u.Fname, u.Lname, u.Email
    FROM feedback f
    LEFT JOIN user u ON f.UserId = u.UserId
    WHERE f.Rating <= 3
    ORDER BY f.FeedbackId DESC
");
?>

<div class="app-wrapper">
    <div class="app-content pt-3 p-md-3 p-lg-4">
        <div class="container-xl">

            <!-- Page Header -->
            <div class="row g-3 mb-4 align-items-center justify-content-center">
                <div class="col-auto text-center">
                    <h1 class="app-page-title mb-2">
                        <i class="bi bi-chat-left-text-fill me-2"></i>Feedback Management
                    </h1>
                    <p class="text-muted mb-0">Monitor and analyze user feedback</p>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="d-flex flex-wrap gap-3 mb-4">
                <!-- Total Feedback -->
                <div class="card border-0 shadow-sm stat-card stat-card-primary flex-fill"
                    style="min-width: 250px; max-width: 300px;">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted mb-2 small">Total Feedback</p>
                                <h2 class="mb-0 fw-bold"><?= $total_feedback ?></h2>
                            </div>
                            <div class="stat-icon stat-icon-primary">
                                <i class="bi bi-chat-dots"></i>
                            </div>
                        </div>
                        <div class="mt-3">
                            <span class="badge bg-primary bg-opacity-10 text-primary">
                                <i class="bi bi-graph-up"></i> All responses
                            </span>
                        </div>
                    </div>
                </div>

                <!-- High Ratings -->
                <div class="card border-0 shadow-sm stat-card stat-card-success flex-fill"
                    style="min-width: 250px; max-width: 300px;">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted mb-2 small">High Ratings</p>
                                <h2 class="mb-0 fw-bold"><?= $high_ratings ?></h2>
                            </div>
                            <div class="stat-icon stat-icon-success">
                                <i class="bi bi-star-fill"></i>
                            </div>
                        </div>
                        <div class="mt-3">
                            <span class="badge bg-success bg-opacity-10 text-success">
                                <i class="bi bi-trophy"></i> 4–5 stars
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Low Ratings -->
                <div class="card border-0 shadow-sm stat-card stat-card-warning flex-fill"
                    style="min-width: 250px; max-width: 300px;">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted mb-2 small">Low Ratings</p>
                                <h2 class="mb-0 fw-bold"><?= $low_ratings ?></h2>
                            </div>
                            <div class="stat-icon stat-icon-warning">
                                <i class="bi bi-star"></i>
                            </div>
                        </div>
                        <div class="mt-3">
                            <span class="badge bg-warning bg-opacity-10 text-warning">
                                <i class="bi bi-exclamation-triangle"></i> 1–3 stars
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Average Rating -->
                <div class="card border-0 shadow-sm stat-card stat-card-info flex-fill"
                    style="min-width: 250px; max-width: 300px;">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="text-muted mb-2 small">Average Rating</p>
                                <h2 class="mb-0 fw-bold"><?= number_format($average_rating, 1) ?></h2>
                            </div>
                            <div class="stat-icon stat-icon-accent">
                                <i class="bi bi-star-half"></i>
                            </div>
                        </div>
                        <div class="mt-3">
                            <span class="badge bg-info bg-opacity-10 text-info">
                                <i class="bi bi-graph-up"></i> Out of 5.0
                            </span>
                        </div>
                    </div>
                </div>
            </div>


            <!-- Tabs Navigation -->
            <div class="mb-4">
                <ul class="nav nav-pills justify-content-center gap-3 mb-0 user-tabs-navigation" id="feedbackTabs"
                    role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active px-4 py-2 rounded-pill fw-semibold user-tab-btn" id="all-tab"
                            data-bs-toggle="tab" data-bs-target="#feedback-all" type="button" role="tab">
                            <i class="bi bi-list-ul me-2"></i>All Feedback
                            <span class="badge rounded-pill ms-2 user-tab-badge"><?= $total_feedback ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link px-4 py-2 rounded-pill fw-semibold user-tab-btn" id="high-tab"
                            data-bs-toggle="tab" data-bs-target="#feedback-high" type="button" role="tab">
                            <i class="bi bi-star-fill me-2"></i>High Ratings (4-5)
                            <span class="badge rounded-pill ms-2 user-tab-badge"><?= $high_ratings ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link px-4 py-2 rounded-pill fw-semibold user-tab-btn" id="low-tab"
                            data-bs-toggle="tab" data-bs-target="#feedback-low" type="button" role="tab">
                            <i class="bi bi-star me-2"></i>Low Ratings (1-3)
                            <span class="badge rounded-pill ms-2 user-tab-badge"><?= $low_ratings ?></span>
                        </button>
                    </li>
                </ul>
            </div>

            <div class="tab-content" id="feedbackTabsContent">

                <!-- All Feedback -->
                <div class="tab-pane fade show active" id="feedback-all" role="tabpanel">
                    <div class="app-card app-card-orders-table shadow-sm mb-4">
                        <div class="app-card-body">
                            <div class="table-scroll-container">
                                <table class="table app-table-hover mb-0 text-left modern-user-table">
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Rating</th>
                                            <th>Comments</th>
                                            <th>Submitted At</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($feedback_all->num_rows > 0): ?>
                                            <?php while ($row = $feedback_all->fetch_assoc()): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="user-avatar me-3">
                                                                <i class="bi bi-person-fill"></i>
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
                                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                                            <span
                                                                style="color: <?php echo ($i <= $row['Rating']) ? '#f5b301' : '#ccc'; ?>;">&#9733;</span>
                                                        <?php endfor; ?>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($row['Comments']); ?></td>

                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="4" class="text-center text-muted">No feedback found</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- High Ratings -->
                <div class="tab-pane fade" id="feedback-high" role="tabpanel">
                    <div class="app-card app-card-orders-table shadow-sm mb-4">
                        <div class="app-card-body">
                            <div class="table-scroll-container">
                                <table class="table app-table-hover mb-0 text-left modern-user-table">
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Rating</th>
                                            <th>Comments</th>
                                            <th>Submitted At</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($feedback_high->num_rows > 0): ?>
                                            <?php while ($row = $feedback_high->fetch_assoc()): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="user-avatar me-3">
                                                                <i class="bi bi-person-fill"></i>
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
                                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                                            <span
                                                                style="color: <?php echo ($i <= $row['Rating']) ? '#f5b301' : '#ccc'; ?>;">&#9733;</span>
                                                        <?php endfor; ?>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($row['Comments']); ?></td>

                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="4" class="text-center text-muted">No high ratings</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Low Ratings -->
                <div class="tab-pane fade" id="feedback-low" role="tabpanel">
                    <div class="app-card app-card-orders-table shadow-sm mb-4">
                        <div class="app-card-body">
                            <div class="table-scroll-container">
                                <table class="table app-table-hover mb-0 text-left modern-user-table">
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Rating</th>
                                            <th>Comments</th>
                                            <th>Submitted At</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($feedback_low->num_rows > 0): ?>
                                            <?php while ($row = $feedback_low->fetch_assoc()): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="user-avatar me-3">
                                                                <i class="bi bi-person-fill"></i>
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
                                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                                            <span
                                                                style="color: <?php echo ($i <= $row['Rating']) ? '#f5b301' : '#ccc'; ?>;">&#9733;</span>
                                                        <?php endfor; ?>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($row['Comments']); ?></td>

                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="4" class="text-center text-muted">No low ratings</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>