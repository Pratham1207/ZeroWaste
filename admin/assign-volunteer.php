<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$page_title = "Assign Volunteer | Admin - ZeroWaste";
include_once 'config/database.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../PHPMailer/src/Exception.php';
require '../PHPMailer/src/PHPMailer.php';
require '../PHPMailer/src/SMTP.php';


// Check if donation_id is provided
if (!isset($_GET['donation_id']) || empty($_GET['donation_id'])) {
    $_SESSION['error'] = "Donation ID missing!";
    header("Location: manage-donations.php");
    exit();
}

$donationId = intval($_GET['donation_id']);

// Fetch donation details
$stmt = $con->prepare("SELECT * FROM fooddonation WHERE DonationId = ?");
$stmt->bind_param("i", $donationId);
$stmt->execute();
$donation = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$donation) {
    $_SESSION['error'] = "Donation not found!";
    header("Location: manage-donations.php");
    exit();
}

// Get donor name
$donor_name = "N/A";
if (!empty($donation['UserId'])) {
    $stmt = $con->prepare("SELECT Fname, Lname FROM user WHERE UserId = ?");
    $stmt->bind_param("i", $donation['UserId']);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user) {
        $donor_name = htmlspecialchars($user['Fname'] . ' ' . $user['Lname']);
    }
}

// Donation details (needed for both display and email)
$foodName = $donation['FoodName'] ?? 'N/A';
$quantity = $donation['Quantity'] ?? 'N/A';
$pickupAddress = $donation['PickupAddress'] ?? 'N/A';
$pickupDate = !empty($donation['PickupDateTime'])
    ? date("M d, Y h:i A", strtotime($donation['PickupDateTime']))
    : 'N/A';

// Handle volunteer assignment submission
if (isset($_POST['assign_volunteer'])) {
    $volunteerId = intval($_POST['volunteer_id']);

    if ($volunteerId > 0) {

        // Check if volunteer has an active assignment (Pending, Assigned, Pickup)
        $checkStmt = $con->prepare("
            SELECT COUNT(*) as active_count 
            FROM volunteerassignment 
            WHERE UserId = ? 
            AND StatusId IN (1,2,3)  -- Pending, Assigned, Pickup
        ");
        $checkStmt->bind_param("i", $volunteerId);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result()->fetch_assoc();
        $checkStmt->close();

        if ($checkResult['active_count'] > 0) {
            $_SESSION['error'] = "This volunteer already has an active assignment. Complete it before assigning a new donation.";
        } else {
            // Insert new assignment
            $stmt = $con->prepare("
                INSERT INTO volunteerassignment (DonationId, UserId)
                VALUES (?, ?)
            ");
            $stmt->bind_param("ii", $donationId, $volunteerId);

            if ($stmt->execute()) {
                // Update donation status to "Assigned"
                $update = $con->prepare("UPDATE fooddonation SET StatusId = 2 WHERE DonationId = ?");
                $update->bind_param("i", $donationId);
                $update->execute();
                $update->close();

                // ---- Fetch volunteer email and name ----
                $volunteerQuery = $con->prepare("SELECT Email, Fname FROM user WHERE UserId = ?");
                $volunteerQuery->bind_param("i", $volunteerId);
                $volunteerQuery->execute();
                $volunteerResult = $volunteerQuery->get_result();
                $volunteerData = $volunteerResult->fetch_assoc();
                $volunteerEmail = $volunteerData['Email'];
                $volunteerName = $volunteerData['Fname'];
                $volunteerQuery->close();

                // ---- Get donation details for email ----
                $foodType = ucfirst($donation['FoodType'] ?? 'N/A');
                $expiryDate = !empty($donation['ExpiryDate']) ? date("M d, Y", strtotime($donation['ExpiryDate'])) : 'N/A';
                $specialNotes = $donation['SpecialNotes'] ?? '';

                // ---- Send Email to Volunteer via PHPMailer ----
                $mail = new PHPMailer(true);
                try {
                    // Server settings
                    $mail->SMTPDebug = 0; // Disable verbose debug output
                    $mail->isSMTP();
                    $mail->Host = 'smtp.gmail.com';
                    $mail->SMTPAuth = true;
                    $mail->Username = 'noreply.zerowaste10@gmail.com';
                    $mail->Password = 'fpkf kelv ebsh btep'; // Gmail App Password
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port = 587;
                    $mail->Timeout = 10; // Set timeout to 10 seconds

                    // Recipients
                    $mail->setFrom('zerowasteproject2025@gmail.com', 'Zero Waste');
                    $mail->addAddress($volunteerEmail, $volunteerName);

                    $mail->isHTML(true);
                    $mail->Subject = 'New Donation Assignment - Zero Waste';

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
                        <h2 style='color:#004D40; text-align:center;'>New Donation Assignment</h2>
                        <p style='font-size:15px; line-height:1.6;'>
                          Dear $volunteerName,
                        </p>
                        <p style='font-size:15px; line-height:1.6;'>
                          You have been assigned a new food donation to pick up and deliver. Here are the details:
                        </p>

                        <table style='width:100%; border-collapse:collapse; margin-top:20px;'>
                          <tr><td style='padding:8px; border:1px solid #ddd;'><strong>Food Name:</strong></td><td style='padding:8px; border:1px solid #ddd;'>$foodName</td></tr>
                          <tr><td style='padding:8px; border:1px solid #ddd;'><strong>Food Type:</strong></td><td style='padding:8px; border:1px solid #ddd;'>$foodType</td></tr>
                          <tr><td style='padding:8px; border:1px solid #ddd;'><strong>Quantity:</strong></td><td style='padding:8px; border:1px solid #ddd;'>$quantity</td></tr>
                          <tr><td style='padding:8px; border:1px solid #ddd;'><strong>Expiry Date:</strong></td><td style='padding:8px; border:1px solid #ddd;'>$expiryDate</td></tr>
                          <tr><td style='padding:8px; border:1px solid #ddd;'><strong>Pickup Address:</strong></td><td style='padding:8px; border:1px solid #ddd;'>$pickupAddress</td></tr>
                          <tr><td style='padding:8px; border:1px solid #ddd;'><strong>Pickup Date & Time:</strong></td><td style='padding:8px; border:1px solid #ddd;'>$pickupDate</td></tr>";

                    if (!empty($specialNotes)) {
                        $mail->Body .= "<tr><td style='padding:8px; border:1px solid #ddd;'><strong>Special Notes:</strong></td><td style='padding:8px; border:1px solid #ddd;'>$specialNotes</td></tr>";
                    }

                    $mail->Body .= "
                        </table>

                        <p style='margin-top:25px; font-size:15px;'>
                          Please pick up the food from the donor at the scheduled time and deliver it to the specified address. Thank you for your service!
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
                    $_SESSION['success'] = "✅ Volunteer assigned successfully! Email notification sent to " . $volunteerName . ".";
                } catch (Exception $e) {
                    // Email sending failed but assignment was successful - show warning instead of error
                    $_SESSION['warning'] = "✅ Volunteer assigned successfully! However, email notification could not be sent. Please inform the volunteer manually.";
                }
                // ----------------------------------

                header("Location: manage-donations.php");
                exit();
            } else {
                $_SESSION['error'] = "Failed to assign volunteer. Please try again.";
            }
            $stmt->close();
        }

    } else {
        $_SESSION['error'] = "Please select a volunteer.";
    }
}

// Fetch volunteers and mark those with active assignments
$volunteers = [];
$res = $con->query("
    SELECT u.UserId, u.Fname, u.Lname,
    (SELECT COUNT(*) FROM volunteerassignment va WHERE va.UserId = u.UserId AND va.StatusId IN (1,2,3)) AS active_count
    FROM user u
    WHERE u.Role = 'Volunteer'
");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $volunteers[] = $row;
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
                        <i class="bi bi-person-plus-fill me-2"></i>Assign Volunteer
                    </h1>
                    <p class="text-muted mb-0">Assign a volunteer to deliver this donation</p>
                </div>
            </div>

            <!-- Donation Details Card -->
            <div class="app-card app-card-settings shadow-sm mb-4">
                <div class="app-card-body p-4">
                    <h5 class="mb-4" style="color: #5cb85c; font-weight: 600;">
                        <i class="bi bi-info-circle me-2"></i>Donation Details
                    </h5>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="border rounded p-3" style="background-color: #e8f5e9;">
                                <h6 class="text-muted mb-2 small">Food Name</h6>
                                <p class="mb-0 fw-semibold"><?= $foodName ?></p>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="border rounded p-3" style="background-color: #e8f5e9;">
                                <h6 class="text-muted mb-2 small">Quantity</h6>
                                <p class="mb-0 fw-semibold"><?= htmlspecialchars($quantity) ?></p>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="border rounded p-3" style="background-color: #e8f5e9;">
                                <h6 class="text-muted mb-2 small">Pickup Address</h6>
                                <p class="mb-0 fw-semibold"><?= htmlspecialchars($pickupAddress) ?></p>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="border rounded p-3" style="background-color: #e8f5e9;">
                                <h6 class="text-muted mb-2 small">Pickup Date & Time</h6>
                                <p class="mb-0 fw-semibold"><?= htmlspecialchars($pickupDate) ?></p>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="border rounded p-3" style="background-color: #e8f5e9;">
                                <h6 class="text-muted mb-2 small">Donor</h6>
                                <p class="mb-0 fw-semibold"><?= htmlspecialchars($donor_name) ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Assign Volunteer Form -->
            <div class="app-card app-card-settings shadow-sm">
                <div class="app-card-body p-4">
                    <h5 class="mb-4" style="color: #5cb85c; font-weight: 600;">
                        <i class="bi bi-person-check me-2"></i>Assign a Volunteer
                    </h5>

                    <form method="POST">
                        <div class="mb-3">
                            <label for="volunteer_id" class="form-label fw-semibold">Select Volunteer</label>
                            <select name="volunteer_id" id="volunteer_id" class="form-select" required>
                                <option value="">-- Select Volunteer --</option>
                                <?php foreach ($volunteers as $v): ?>
                                <option value="<?= $v['UserId'] ?>"
                                    <?= $v['active_count'] > 0 ? 'disabled style="color:gray;"' : '' ?>>
                                    <?= htmlspecialchars($v['Fname'] . ' ' . $v['Lname']) ?>
                                    <?= $v['active_count'] > 0 ? '(already has active assignment)' : '' ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" name="assign_volunteer" class="btn btn-success">
                                <i class="bi bi-check-circle me-1"></i>Assign Volunteer
                            </button>
                            <a href="manage-donations.php" class="btn btn-secondary">
                                <i class="bi bi-x-circle me-1"></i>Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>