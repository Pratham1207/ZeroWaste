<?php
session_start();
include_once './config/database.php';
$page_title = "Volunteer Assignments";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require './PHPMailer/src/Exception.php';
require './PHPMailer/src/PHPMailer.php';
require './PHPMailer/src/SMTP.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$volunteerId = intval($_SESSION['user_id']);

// Fetch all statuses
$statusRes = $conn->query("SELECT * FROM status");
$status = [];
while ($row = $statusRes->fetch_assoc()) {
    $status[$row['StatusName']] = intval($row['SId']);
}

// Auto-decline assignments not responded within 20 minutes
$conn->query("
    UPDATE volunteerassignment va
    JOIN fooddonation fd ON va.DonationId = fd.DonationId
    SET va.StatusId = {$status['Declined']}, 
        va.Responded_at = NOW(),
        fd.StatusId = {$status['Declined']}
    WHERE va.StatusId = {$status['Pending']} 
    AND TIMESTAMPDIFF(MINUTE, va.AssignedAt, NOW()) >= 2
");

// Handle volunteer response (accept/decline)
if (isset($_GET['action'], $_GET['assignment_id'], $_GET['response']) && $_GET['action'] === 'respond') {
    $assignmentId = intval($_GET['assignment_id']);
    $response = $_GET['response'];

    $stmt = $conn->prepare("SELECT * FROM volunteerassignment WHERE AssignmentId=? AND UserId=? LIMIT 1");
    $stmt->bind_param("ii", $assignmentId, $volunteerId);
    $stmt->execute();
    $getAssign = $stmt->get_result();

    if ($getAssign->num_rows > 0) {
        if ($response === 'accept') {
            $stmt2 = $conn->prepare("UPDATE volunteerassignment SET StatusId=?, Responded_at=NOW() WHERE AssignmentId=?");
            $stmt2->bind_param("ii", $status['Assigned'], $assignmentId);
            $stmt2->execute();
            // Add reward points for accepting assignment
            $pointsEarned = 2; // Points for accepting
            $conn->query("UPDATE user SET RewardPoints = IFNULL(RewardPoints,0) + $pointsEarned WHERE UserId = $volunteerId");

            $_SESSION['flash_success'] = "Assignment accepted successfully. 🎉 You earned $pointsEarned points!";
        } elseif ($response === 'decline') {
            // Update volunteerassignment status
            $stmt2 = $conn->prepare("UPDATE volunteerassignment SET StatusId=?, Responded_at=NOW() WHERE AssignmentId=? AND UserId=?");
            $stmt2->bind_param("iii", $status['Declined'], $assignmentId, $volunteerId);
            $stmt2->execute();

            // Update fooddonation status to Declined (StatusId = 5)
            $stmt3 = $conn->prepare("
                UPDATE fooddonation fd
                JOIN volunteerassignment va ON fd.DonationId = va.DonationId
                SET fd.StatusId = ?
                WHERE va.AssignmentId = ?
            ");
            $stmt3->bind_param("ii", $status['Declined'], $assignmentId);
            $stmt3->execute();

            $_SESSION['flash_success'] = "Assignment declined successfully.";
        }
    } else {
        $_SESSION['flash_error'] = "Assignment not found.";
    }
    header("Location: volunteer.php");
    exit;
}

// Update assignment status (Picked Up / Delivered)
if (isset($_POST['update_assignment'])) {
    $assignmentId = intval($_POST['assignment_id']);
    $newStatusId = intval($_POST['status']);

    // Picked Up
    if ($newStatusId === $status['Pickup']) {
        $stmt = $conn->prepare("UPDATE volunteerassignment SET StatusId=? WHERE AssignmentId=? AND UserId=?");
        $stmt->bind_param("iii", $status['Pickup'], $assignmentId, $volunteerId);
        $stmt->execute();

        // Update fooddonation status
        $stmt2 = $conn->prepare("
            UPDATE fooddonation fd
            JOIN volunteerassignment va ON fd.DonationId = va.DonationId
            SET fd.StatusId = ?
            WHERE va.AssignmentId = ?
        ");
        $stmt2->bind_param("ii", $status['Pickup'], $assignmentId);
        $stmt2->execute();
        // Add reward points for Picked Up
        $pointsEarned = 3;
        $conn->query("UPDATE user SET RewardPoints = IFNULL(RewardPoints,0) + $pointsEarned WHERE UserId = $volunteerId");

        $_SESSION['flash_success'] = "Assignment marked as Picked Up. 🎉 You earned $pointsEarned points!";
        header("Location: volunteer.php");
        exit;
    }

    // Delivered
    if ($newStatusId === $status['Delivered']) {
        $address = trim($_POST['delivered_address']);
        if (empty($address)) {
            $_SESSION['flash_error'] = "Delivery address is required.";
            header("Location: volunteer.php");
            exit;
        }

        if (!isset($_FILES['proof_photo']) || $_FILES['proof_photo']['error'] !== 0) {
            $_SESSION['flash_error'] = "Proof photo is required.";
            header("Location: volunteer.php");
            exit;
        }

        $file = $_FILES['proof_photo'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];

        if (!in_array($ext, ['jpg', 'jpeg', 'png']) || !in_array($file['type'], $allowedTypes)) {
            $_SESSION['flash_error'] = "Invalid file type. Only JPG, JPEG, PNG allowed.";
            header("Location: volunteer.php");
            exit;
        }

        // Create upload directory if it doesn't exist
        $uploadDir = "uploads/volunteer_proofs/";
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        // Generate unique filename
        $photoPath = $uploadDir . "volunteer_" . $volunteerId . "_" . $assignmentId . "_" . time() . "." . $ext;

        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $photoPath)) {
            $_SESSION['flash_error'] = "Failed to upload proof photo.";
            header("Location: volunteer.php");
            exit;
        }

        // Update volunteerassignment
        $stmt = $conn->prepare("
            UPDATE volunteerassignment 
            SET StatusId=?, CompletionTime=NOW(), DeliveryAddress=?, ProofPhoto=? 
            WHERE AssignmentId=? AND UserId=?
        ");
        $stmt->bind_param("issii", $status['Delivered'], $address, $photoPath, $assignmentId, $volunteerId);
        $stmt->execute();

        // Update fooddonation status
        $stmt2 = $conn->prepare("
            UPDATE fooddonation fd
            JOIN volunteerassignment va ON fd.DonationId = va.DonationId
            SET fd.StatusId = ?
            WHERE va.AssignmentId = ?
        ");
        $stmt2->bind_param("ii", $status['Delivered'], $assignmentId);
        $stmt2->execute();

        //  Add reward points for Delivered
        $pointsEarned = 5;
        $conn->query("UPDATE user SET RewardPoints = IFNULL(RewardPoints,0) + $pointsEarned WHERE UserId = $volunteerId");


        // ---- Fetch donation and donor details for email ----
        $detailsQuery = $conn->prepare("
            SELECT fd.FoodName, fd.FoodType, fd.Quantity, fd.ExpiryDate, fd.PickupAddress, fd.PickupDateTime, fd.SpecialNotes,
                   u.Email, u.Fname,
                   v.Fname AS VolunteerFname, v.Lname AS VolunteerLname
            FROM volunteerassignment va
            JOIN fooddonation fd ON va.DonationId = fd.DonationId
            JOIN user u ON fd.UserId = u.UserId
            JOIN user v ON va.UserId = v.UserId
            WHERE va.AssignmentId = ?
        ");
        $detailsQuery->bind_param("i", $assignmentId);
        $detailsQuery->execute();
        $detailsResult = $detailsQuery->get_result();
        $donationData = $detailsResult->fetch_assoc();
        $detailsQuery->close();

        $donorEmail = $donationData['Email'];
        $donorName = $donationData['Fname'];
        $volunteerFullName = $donationData['VolunteerFname'] . ' ' . $donationData['VolunteerLname'];
        $foodName = $donationData['FoodName'];
        $foodType = ucfirst($donationData['FoodType']);
        $quantity = $donationData['Quantity'];
        $expiryDate = date("M d, Y", strtotime($donationData['ExpiryDate']));
        $pickupAddress = $donationData['PickupAddress'];
        $pickupDateTime = date("M d, Y h:i A", strtotime($donationData['PickupDateTime']));
        $specialNotes = $donationData['SpecialNotes'] ?? '';

        // ---- Send Email to Donor via PHPMailer ----
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'noreply.zerowaste10@gmail.com';
            $mail->Password = 'fpkf kelv ebsh btep'; // Gmail App Password
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            $mail->setFrom('noreply.zerowaste10@gmail.com', 'Zero Waste');
            $mail->addAddress($donorEmail, $donorName);

            $mail->isHTML(true);
            $mail->Subject = 'Your Food Donation Has Been Successfully Delivered!';

            $mail->Body = "
            <html>
            <body style='margin:0; padding:0; background-color:#f8f9fa; font-family:Segoe UI, Roboto, Helvetica, Arial, sans-serif;'>
            <div style='max-width:600px; margin:30px auto; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 4px 15px rgba(0,0,0,0.1);'>
              
              <!-- Header -->
              <div style='background:linear-gradient(135deg,#00796B,#26A69A); color:white; text-align:center; padding:25px 10px;'>
                <h1 style='margin:0; font-size:26px;'>🌱 Zero Waste</h1>
                <p style='margin:5px 0 0; font-size:14px;'>Leftover Food Management System</p>
              </div>

              <!-- Content -->
              <div style='padding:30px; color:#333;'>
                <h2 style='color:#004D40; text-align:center;'>Donation Successfully Delivered!</h2>
                <p style='font-size:15px; line-height:1.6;'>
                  Dear $donorName,
                </p>
                <p style='font-size:15px; line-height:1.6;'>
                  Great news! Your food donation has been successfully picked up and delivered to those in need. Thank you for your generous contribution!
                </p>

                <table style='width:100%; border-collapse:collapse; margin-top:20px;'>
                  <tr><td style='padding:8px; border:1px solid #ddd;'><strong>Volunteer:</strong></td><td style='padding:8px; border:1px solid #ddd;'>$volunteerFullName</td></tr>
                  <tr><td style='padding:8px; border:1px solid #ddd;'><strong>Delivered To:</strong></td><td style='padding:8px; border:1px solid #ddd;'>$address</td></tr>
                </table>

                <p style='margin-top:25px; font-size:15px;'>
                  Your donation has made a real difference in someone's life. We appreciate your commitment to reducing food waste and helping the community!
                </p>

                <p style='font-size:14px; margin-top:25px; color:#555; text-align:center;'>
                  🌍 Together, we can reduce food waste and help those in need.
                </p>
              </div>

              <!-- Footer -->
              <div style='background:#f1f8e9; text-align:center; padding:15px; font-size:13px; color:#33691E; border-top:1px solid #c5e1a5;'>
                — The Zero Waste Support Team
              </div>
              
            </div>
            </body>
            </html>";

            $mail->send();
        } catch (Exception $e) {
            // Email failed but delivery was successful - don't show error to volunteer
        }
        // ----------------------------------

        $_SESSION['flash_success'] = "Assignment marked as Delivered successfully. 🎉 You earned $pointsEarned points!";
        header("Location: volunteer.php");
        exit;
    }
}

// Fetch volunteer assignments
$assignments = $conn->query("
    SELECT va.*, fd.FoodName, fd.FoodType, fd.Quantity, fd.PickupAddress, fd.PickupDateTime, 
           s.StatusName, u.Fname, u.Lname
    FROM volunteerassignment va
    LEFT JOIN fooddonation fd ON va.DonationId = fd.DonationId
    LEFT JOIN status s ON va.StatusId = s.SId
    LEFT JOIN user u ON fd.UserId = u.UserId
    WHERE va.UserId = $volunteerId
    ORDER BY va.AssignedAt DESC
");

include_once './includes/header.php';
?>

<section class="donate-section">
    <div class="container">
        <h3 class="section-title text-center mb-4">My Assigned Donations</h3>

        <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success text-center shadow-sm" id="successAlert">
            <?php echo ($_SESSION['flash_success']);
                unset($_SESSION['flash_success']); ?>
        </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-danger text-center shadow-sm" id="errorAlert">
            <?php echo $_SESSION['flash_error'];
                unset($_SESSION['flash_error']); ?>
        </div>
        <?php endif; ?>

        <?php if ($assignments->num_rows == 0): ?>
        <div class="volunteer-card p-5 text-center shadow-sm">
            <p class="mb-0 text-muted">No assignments yet.</p>
        </div>
        <?php else: ?>
        <!-- Ongoing Assignments (Pending, Assigned, Pickup) -->
        <h4 class="text-white mb-3">Ongoing Assignments</h4>
        <?php
            $assignments->data_seek(0); // Reset pointer
            $hasOngoing = false;
            while ($a = $assignments->fetch_assoc()):
                if (in_array($a['StatusId'], [$status['Pending'], $status['Assigned'], $status['Pickup']])):
                    $hasOngoing = true;
                    ?>
        <div class="volunteer-card mb-4 shadow-sm">
            <div class="card-body p-4 d-flex justify-content-between flex-wrap">
                <div style="max-width:70%;">
                    <h5 class="card-title mb-2">
                        Food Donation Assignment
                        <span class="badge badge-status 
                            <?php
                            switch ($a['StatusId']) {
                                case $status['Pending']:
                                    echo 'bg-warning text-dark';
                                    break;
                                case $status['Assigned']:
                                    echo 'bg-primary';
                                    break;
                                case $status['Pickup']:
                                    echo 'bg-info text-dark';
                                    break;
                            }
                            ?>">
                            <?php echo htmlspecialchars($a['StatusName']); ?>
                        </span>
                    </h5>
                    <p><b>Donor:</b> <?php echo htmlspecialchars($a['Fname'] . ' ' . $a['Lname']); ?></p>
                    <p><b>Food:</b> <?php echo htmlspecialchars($a['FoodName']); ?>
                        (<?php echo htmlspecialchars($a['FoodType']); ?>)</p>
                    <p><b>Quantity:</b> <?php echo htmlspecialchars($a['Quantity']); ?></p>
                    <p><b>Pickup Address:</b> <?php echo htmlspecialchars($a['PickupAddress']); ?></p>
                    <p><b>Pickup Time:</b> <?php echo htmlspecialchars($a['PickupDateTime']); ?></p>
                </div>

                <div class="text-end">
                    <?php if ($a['StatusId'] == $status['Pending']): ?>
                    <div class="accept-decline-buttons" data-assigned="<?php echo $a['AssignedAt']; ?>">
                        <div class="accept-decline-timer mb-2 badge bg-warning text-dark p-2 fw-bold rounded"></div>
                        <a href="volunteer.php?action=respond&assignment_id=<?php echo $a['AssignmentId']; ?>&response=accept"
                            class="btn btn-success btn-sm me-2">Accept</a>
                        <a href="volunteer.php?action=respond&assignment_id=<?php echo $a['AssignmentId']; ?>&response=decline"
                            class="btn btn-danger btn-sm decline-btn">Decline</a>
                    </div>
                    <?php elseif (in_array($a['StatusId'], [$status['Assigned'], $status['Pickup']])): ?>
                    <form method="post" enctype="multipart/form-data" class="mt-2 text-end">
                        <input type="hidden" name="assignment_id" value="<?php echo $a['AssignmentId']; ?>">
                        <input type="hidden" name="update_assignment" value="1">
                        <select name="status" class="form-select form-select-sm mb-2" required
                            onchange="document.getElementById('delivery-<?php echo $a['AssignmentId']; ?>').style.display=this.value=='<?php echo $status['Delivered']; ?>'?'block':'none';">
                            <option value="">-- Update Status --</option>
                            <option value="<?php echo $status['Pickup']; ?>">Picked Up</option>
                            <option value="<?php echo $status['Delivered']; ?>">Delivered</option>
                        </select>
                        <div id="delivery-<?php echo $a['AssignmentId']; ?>" style="display:none;">
                            <textarea name="delivered_address" class="form-control mb-2"
                                placeholder="Enter delivery address"></textarea>
                            <input type="file" name="proof_photo" class="form-control mb-2">
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm px-3">Update</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif;
            endwhile;
            if (!$hasOngoing): ?>
        <div class="volunteer-card p-4 text-center shadow-sm mb-4">
            <p class="mb-0 text-muted">No ongoing assignments.</p>
        </div>
        <?php endif; ?>

        <!-- Delivered & Declined Assignments (3 column grid) -->
        <h4 class="text-white mb-3 mt-5">Completed Assignments</h4>
        <div class="row">
            <?php
                $assignments->data_seek(0); // Reset pointer again
                $hasCompleted = false;
                while ($a = $assignments->fetch_assoc()):
                    if (in_array($a['StatusId'], [$status['Delivered'], $status['Declined']])):
                        $hasCompleted = true;
                        ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="volunteer-card shadow-sm border-0 h-100">
                    <div class="card-body">
                        <h5 class="card-title mb-2">
                            <span class="badge badge-status 
                                <?php
                                echo $a['StatusId'] == $status['Delivered'] ? 'bg-success' : 'bg-danger';
                                ?>">
                                <?php echo htmlspecialchars($a['StatusName']); ?>
                            </span>
                        </h5>
                        <p class="mb-1"><b>Donor:</b> <?php echo htmlspecialchars($a['Fname'] . ' ' . $a['Lname']); ?>
                        </p>
                        <p class="mb-1"><b>Food:</b> <?php echo htmlspecialchars($a['FoodName']); ?></p>
                        <p class="mb-1"><b>Type:</b> <?php echo htmlspecialchars($a['FoodType']); ?></p>
                        <p class="mb-1"><b>Quantity:</b> <?php echo htmlspecialchars($a['Quantity']); ?></p>
                        <p class="mb-1"><b>Pickup:</b> <?php echo htmlspecialchars($a['PickupAddress']); ?></p>
                        <p class="mb-3"><b>Pickup Time:</b> <?php echo htmlspecialchars($a['PickupDateTime']); ?></p>

                        <?php if ($a['StatusId'] == $status['Delivered']): ?>
                        <p class="mb-1"><b>Delivered To:</b>
                            <?php echo htmlspecialchars($a['DeliveryAddress']); ?></p>
                        <?php if (!empty($a['ProofPhoto'])): ?>
                        <p class="mb-1"><b>Proof:</b> <a href="<?php echo htmlspecialchars($a['ProofPhoto']); ?>"
                                target="_blank" class="text-primary">View Photo</a></p>
                        <?php endif; ?>
                        <p class="text-success fw-bold mt-2"><i class="bi bi-check-circle-fill"></i> Successfully
                            Delivered</p>
                        <?php else: ?>
                        <p class="text-danger fw-bold mt-2"><i class="bi bi-x-circle-fill"></i> Declined</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif;
                endwhile;
                if (!$hasCompleted): ?>
            <div class="col-12">
                <div class="volunteer-card p-4 text-center shadow-sm">
                    <p class="mb-0 text-muted">No completed assignments yet.</p>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<script>
// Fade alerts
setTimeout(() => {
    document.getElementById('successAlert')?.remove();
    document.getElementById('errorAlert')?.remove();
}, 4000);

// Timer for pending assignments
document.querySelectorAll('.accept-decline-buttons').forEach(box => {
    const assignedAt = new Date(box.getAttribute('data-assigned')).getTime();
    const expire = assignedAt + 2 * 60 * 1000;
    const timerEl = box.querySelector('.accept-decline-timer');

    function updateTimer() {
        const now = new Date().getTime();
        const left = expire - now;
        if (left <= 0) {
            timerEl.innerText = "⌛ Time expired";
            box.querySelectorAll('a').forEach(a => a.style.display = 'none');
            const msg = document.createElement('p');
            msg.className = 'text-muted fw-bold mt-2';
            msg.innerText = "Auto-declined due to timeout";
            box.appendChild(msg);
            clearInterval(t);
            return;
        }
        const m = Math.floor(left / 60000);
        const s = Math.floor((left % 60000) / 1000);
        timerEl.innerText = `⏳ ${m}m ${s < 10 ? '0' + s : s}s left`;
    }
    updateTimer();
    const t = setInterval(updateTimer, 1000);
});

// Confirm decline
document.querySelectorAll('.decline-btn').forEach(btn => {
    btn.addEventListener('click', e => {
        if (!confirm("Are you sure you want to decline this assignment?")) e.preventDefault();
    });
});
</script>

<?php include_once './includes/footer.php'; ?>