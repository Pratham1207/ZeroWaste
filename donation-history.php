<?php
$page_title = "Donation History | ZeroWaste";
session_start();
include_once './config/database.php';
include_once './includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_id'];

//  Donation History 
$query = "
    SELECT 
        f.DonationId,
        f.FoodName,
        f.FoodType,
        f.Quantity,
        f.ExpiryDate,
        f.PickupAddress,
        f.PickupDateTime,
        s.StatusName AS DonationStatus,
        CONCAT(v.Fname, ' ', v.Lname) AS VolunteerName,
        v.Phone AS VolunteerPhone,
        va.DeliveryAddress,
        va.CompletionTime,
        va.ProofPhoto,
        f.CreatedAt
    FROM fooddonation f
    LEFT JOIN status s ON f.StatusId = s.SId
    LEFT JOIN volunteerassignment va ON f.DonationId = va.DonationId
    LEFT JOIN user v ON va.UserId = v.UserId
    WHERE f.UserId = ?
    ORDER BY f.CreatedAt DESC
";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
?>

<!-- Donation History Section  -->
<section class="section-padding section-bg mb-0">
    <div class="container">
        <div class="col-lg-12 col-12">
            <h2 class="mb-4 text-center">Donation History</h2>
            <div class="mb-4 text-center">
                <span class="badge bg-warning text-dark me-1">Pending</span>
                <span class="badge bg-info me-1">Assigned</span>
                <span class="badge bg-primary me-1">Pickup</span>
                <span class="badge bg-success">Delivered</span>
            </div>

            <?php if ($result->num_rows > 0): ?>
                <div class="row">
                    <?php while ($row = $result->fetch_assoc()):
                        $status = $row['DonationStatus'] ?? 'Pending';
                        $progress = ($status == 'Pending' ? 25 : ($status == 'Assigned' ? 50 : ($status == 'Pickup' ? 75 : 100)));
                        ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card shadow-sm border-0 h-100 hover-card">
                                <div class="card-body">
                                    <h5 class="card-title mb-2"><?= $row['FoodName'] ?></h5>
                                    <p class="mb-1"><strong>Type:</strong> <?= $row['FoodType'] ?></p>
                                    <p class="mb-1"><strong>Quantity:</strong> <?= $row['Quantity'] ?></p>
                                    <p class="mb-1"><strong>Expiry:</strong>
                                        <?= date("d M Y", strtotime($row['ExpiryDate'])) ?></p>
                                    <p class="mb-1"><strong>Pickup:</strong> <?= $row['PickupAddress'] ?></p>
                                    <p class="mb-3"><strong>Pickup Time:</strong>
                                        <?= date("d M Y, h:i A", strtotime($row['PickupDateTime'])) ?></p>

                                    <div class="mb-3">
                                        <p class="mb-1"><strong>Status:</strong>
                                            <span
                                                class="badge <?= $status == 'Pending' ? 'bg-warning text-dark' : ($status == 'Assigned' ? 'bg-info' : ($status == 'Pickup' ? 'bg-primary' : 'bg-success')) ?>">
                                                <?= $status ?>
                                            </span>
                                        </p>
                                        <div class="progress" style="height: 10px;">
                                            <div class="progress-bar <?= $progress < 50 ? 'bg-warning' : ($progress < 100 ? 'bg-info' : 'bg-success') ?>"
                                                role="progressbar" style="width: <?= $progress ?>%;"></div>
                                        </div>
                                    </div>

                                    <?php if (!empty($row['VolunteerName'])): ?>
                                        <p class="mb-1"><strong>Volunteer:</strong> <?= $row['VolunteerName'] ?></p>
                                        <p class="mb-1"><strong>Phone:</strong> <?= $row['VolunteerPhone'] ?></p>
                                    <?php else: ?>
                                        <p class="text-muted mb-1"><em>Volunteer not assigned yet</em></p>
                                    <?php endif; ?>

                                    <?php if (!empty($row['CompletionTime'])): ?>
                                        <p class="text-success mb-1"><strong>Delivered on:</strong>
                                            <?= date("d M Y, h:i A", strtotime($row['CompletionTime'])) ?></p>
                                    <?php endif; ?>

                                    <?php if (!empty($row['ProofPhoto'])): ?>
                                        <div class="mt-2">
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                                                data-bs-target="#proofModal<?= $row['DonationId'] ?>">
                                                <i class="bi bi-image"></i> View Delivery Proof
                                            </button>
                                        </div>
                                    <?php endif; ?>

                                    <hr>
                                    <p class="text-muted mb-0"><small>Donated on:
                                            <?= date("d M Y, h:i A", strtotime($row['CreatedAt'])) ?></small></p>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>

                <!-- Modals for Proof Photos -->
                <?php
                $result->data_seek(0); // Reset result pointer to loop again
                while ($row = $result->fetch_assoc()):
                    if (!empty($row['ProofPhoto'])):
                        ?>
                        <div class="modal fade" id="proofModal<?= $row['DonationId'] ?>" tabindex="-1"
                            aria-labelledby="proofModalLabel<?= $row['DonationId'] ?>" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="proofModalLabel<?= $row['DonationId'] ?>">
                                            Delivery Proof - <?= $row['FoodName'] ?>
                                        </h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body text-center">
                                        <img src="<?= htmlspecialchars($row['ProofPhoto']) ?>" alt="Delivery Proof"
                                            class="img-fluid rounded" style="max-height: 70vh; object-fit: contain;">
                                        <div class="mt-3">
                                            <p class="mb-1"><strong>Volunteer:</strong> <?= $row['VolunteerName'] ?></p>
                                            <p class="mb-1"><strong>Delivered to:</strong> <?= $row['DeliveryAddress'] ?></p>
                                            <p class="mb-0"><strong>Delivery Time:</strong>
                                                <?= date("d M Y, h:i A", strtotime($row['CompletionTime'])) ?></p>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                        <a href="<?= htmlspecialchars($row['ProofPhoto']) ?>" class="btn btn-primary" download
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
                ?>

            <?php else: ?>
                <div class="alert alert-info text-center">You haven't made any donations yet.</div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include_once './includes/footer.php'; ?>