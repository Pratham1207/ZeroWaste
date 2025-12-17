<?php
$page_title = "Contact Queries | Admin - ZeroWaste";
require_once 'config/database.php';
include_once 'includes/header.php';

// Statistics queries
$total_contacts = $con->query("SELECT COUNT(*) as total FROM contact")->fetch_assoc()['total'];

// Fetch all contact messages
$contacts_all = $con->query("
    SELECT ContactID, FirstName, LastName, Email, Message 
    FROM contact
    ORDER BY ContactID DESC
");
?>

<div class="app-wrapper">
    <div class="app-content pt-3 p-md-3 p-lg-4">
        <div class="container-xl">

            <!-- Page Header -->
            <div class="row g-3 mb-4 align-items-center justify-content-center">
                <div class="col-auto text-center">
                    <h1 class="app-page-title mb-2">
                        <i class="bi bi-envelope-fill me-2"></i>Contact Messages
                    </h1>
                    <p class="text-muted mb-0">Messages from visitors and users</p>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="row g-3 mb-4">
                <div class="col-12">
                    <div class="card border-0 shadow-sm h-100 stat-card stat-card-primary">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="text-muted mb-2 small">Total Contact Messages</p>
                                    <h2 class="mb-0 fw-bold"><?= $total_contacts ?></h2>
                                </div>
                                <div class="stat-icon stat-icon-primary">
                                    <i class="bi bi-envelope-fill"></i>
                                </div>
                            </div>
                            <div class="mt-3">
                                <span class="badge bg-primary bg-opacity-10 text-primary">
                                    <i class="bi bi-people"></i> From visitors
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Contact Messages Table -->
            <div class="app-card app-card-orders-table shadow-sm mb-4">
                <div class="app-card-body">
                    <div class="table-scroll-container">
                        <table class="table app-table-hover mb-0 text-left modern-user-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Message</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($contacts_all->num_rows > 0): ?>
                                    <?php while ($row = $contacts_all->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="user-avatar me-3">
                                                        <i class="bi bi-person-fill"></i>
                                                    </div>
                                                    <div>
                                                        <div class="user-name">
                                                            <?php echo htmlspecialchars($row['FirstName'] . ' ' . $row['LastName']); ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <a href="mailto:<?php echo htmlspecialchars($row['Email']); ?>"
                                                    class="text-decoration-none">
                                                    <i
                                                        class="bi bi-envelope me-1"></i><?php echo htmlspecialchars($row['Email']); ?>
                                                </a>
                                            </td>
                                            <td><?php echo htmlspecialchars($row['Message']); ?></td>

                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted">No contact messages found</td>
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

<?php include_once 'includes/footer.php'; ?>