<?php
$page_title = "Donate | ZeroWaste";
include_once './includes/header.php';
include './config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require './PHPMailer/src/Exception.php';
require './PHPMailer/src/PHPMailer.php';
require './PHPMailer/src/SMTP.php';

$successMsg = "";
$errorMsg = "";

// Initialize variables for form preservation
$foodName = $foodType = $quantity = $expiryDate = $pickupAddress = $pickupDateTime = $specialNotes = "";

// Handle form submission
if (isset($_POST['submit'])) {
    $foodName       = trim($_POST['FoodName'] ?? '');
    $foodType       = $_POST['FoodType'] ?? '';
    $quantity       = $_POST['Quantity'] ?? '';
    $expiryDate     = $_POST['ExpiryDate'] ?? '';
    $pickupAddress  = trim($_POST['PickupAddress'] ?? '');
    $pickupDateTime = $_POST['PickupDateTime'] ?? '';
    $specialNotes   = $_POST['SpecialNotes'] ?? '';
    $userId         = $_SESSION['user_id'];

    // Validate pickup time (09:00 - 21:00)
    $pickupHour = (int) date('H', strtotime($pickupDateTime));

    if ($pickupHour < 9 || $pickupHour > 21) {
        $errorMsg = "⚠️ Pickup time must be between 09:00 AM and 09:00 PM.";
    } else {

        $foodName = ucfirst(strtolower($foodName));

        $sql = "INSERT INTO fooddonation 
                (UserId, FoodName, FoodType, Quantity, ExpiryDate, PickupAddress, PickupDateTime, SpecialNotes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

        if ($stmt = $conn->prepare($sql)) {

            $stmt->bind_param(
                "isssssss",
                $userId,
                $foodName,
                $foodType,
                $quantity,
                $expiryDate,
                $pickupAddress,
                $pickupDateTime,
                $specialNotes
            );

            if ($stmt->execute()) {

                $successMsg = "✅ Your donation has been submitted successfully!";

                // -------- REWARD POINTS --------
                $pointQuery = $conn->prepare("SELECT RewardPoints FROM user WHERE UserId = ?");
                $pointQuery->bind_param("i", $userId);
                $pointQuery->execute();
                $pointResult    = $pointQuery->get_result();
                $currentPoints  = $pointResult->fetch_assoc()['RewardPoints'];

                $pointsEarned   = 10;
                $newPoints      = $currentPoints + $pointsEarned;

                $updatePoints = $conn->prepare("UPDATE user SET RewardPoints = ? WHERE UserId = ?");
                $updatePoints->bind_param("ii", $newPoints, $userId);
                $updatePoints->execute();

                // Determine donor level
                $donorLevel = "Bronze";
                if ($newPoints >= 151) {
                    $donorLevel = "Gold";
                } elseif ($newPoints >= 51) {
                    $donorLevel = "Silver";
                }

                $updateLevel = $conn->prepare("UPDATE user SET DonorLevel = ? WHERE UserId = ?");
                $updateLevel->bind_param("si", $donorLevel, $userId);
                $updateLevel->execute();

                $successMsg .= "<br>🌟 You earned <strong>$pointsEarned points</strong>! Current Level: <strong>$donorLevel</strong>.";

                // -------- SEND EMAIL --------
                $emailQuery = $conn->prepare("SELECT Email, Fname FROM user WHERE UserId = ?");
                $emailQuery->bind_param("i", $userId);
                $emailQuery->execute();
                $emailResult = $emailQuery->get_result();
                $userData    = $emailResult->fetch_assoc();

                $donorEmail  = $userData['Email'];
                $donorName   = $userData['Fname'];

                $mail = new PHPMailer(true);

                try {

                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = 'noreply.zerowaste10@gmail.com';
                    $mail->Password   = 'fpkf kelv ebsh btep';
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = 587;

                    $mail->setFrom('noreply.zerowaste10@gmail.com', 'Zero Waste');
                    $mail->addAddress($donorEmail, $donorName);

                    $mail->isHTML(true);
                    $mail->Subject = 'Thank You for Your Food Donation!';

                    // EMAIL BODY
                    $mail->Body = "
                        <html>
                        <body style='background:#f8f9fa; font-family:Segoe UI, Roboto, Helvetica, Arial;'>
                            <div style='max-width:600px; margin:30px auto; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 4px 15px rgba(0,0,0,0.1);'>

                                <div style='background:linear-gradient(135deg,#00796B,#26A69A); color:white; text-align:center; padding:25px;'>
                                    <h1 style='margin:0;'>🌱 Zero Waste</h1>
                                    <p style='margin:5px 0 0;'>Leftover Food Management System</p>
                                </div>

                                <div style='padding:30px;'>
                                    <h2 style='color:#004D40; text-align:center;'>Thank You, $donorName!</h2>
                                    <p>We appreciate your generous donation. Here are the details:</p>

                                    <table style='width:100%; border-collapse:collapse; margin-top:20px;'>
                                        <tr><td><strong>Food Name:</strong></td><td>$foodName</td></tr>
                                        <tr><td><strong>Food Type:</strong></td><td>$foodType</td></tr>
                                        <tr><td><strong>Quantity:</strong></td><td>$quantity</td></tr>
                                        <tr><td><strong>Expiry Date:</strong></td><td>$expiryDate</td></tr>
                                        <tr><td><strong>Pickup Address:</strong></td><td>$pickupAddress</td></tr>
                                        <tr><td><strong>Pickup Date & Time:</strong></td><td>$pickupDateTime</td></tr>";

                    if (!empty($specialNotes)) {
                        $mail->Body .= "
                            <tr><td><strong>Special Notes:</strong></td><td>$specialNotes</td></tr>";
                    }

                    $mail->Body .= "
                                    </table>

                                    <div style='margin-top:30px; padding:20px; background:#eef7ff; border-left:6px solid #1976D2; border-radius:8px;'>
                                        <h3 style='text-align:center;'>🎉 You Earned $pointsEarned Points!</h3>
                                        <p style='text-align:center;'>Your reward balance has been updated.</p>

                                        <div style='text-align:center; margin-top:15px;'>
                                            <span style='background:#0D47A1; color:white; padding:12px 25px; border-radius:30px;'>
                                                Total Points: $newPoints
                                            </span>
                                        </div>

                                        <p style='text-align:center; margin-top:15px;'><strong>Current Level:</strong> $donorLevel</p>
                                    </div>

                                    <p style='margin-top:25px;'>Our team will arrange the pickup soon. Please have the food safely packed.</p>
                                </div>

                                <div style='background:#f1f8e9; text-align:center; padding:15px; font-size:13px;'>
                                    — The Zero Waste Support Team
                                </div>
                            </div>
                        </body>
                        </html>";

                    $mail->send();

                    // Clear form values after successful submission
                    $foodName = $foodType = $quantity = $expiryDate = $pickupAddress = $pickupDateTime = $specialNotes = "";

                } catch (Exception $e) {
                    $errorMsg = "Donation saved but email failed. Error: {$mail->ErrorInfo}";
                }

            } else {
                $errorMsg = "❌ Error submitting donation: " . $stmt->error;
            }

            $stmt->close();

        } else {
            $errorMsg = "❌ Error preparing statement: " . $conn->error;
        }
    }
}

$conn->close();
?>

<!-- HTML SECTION -->
<section class="donate-section"
    style="background:url('img/about2.webp') center/cover no-repeat; padding:80px 0; position:relative;">

    <div class="section-overlay" style="position:absolute; inset:0; background:rgba(0,0,0,0.5); z-index:1;">
    </div>

    <div class="container" style="position:relative; z-index:2;">
        <div class="row">
            <div class="col-lg-8 col-12 mx-auto">

                <?php if ($successMsg): ?>
                <div class="alert alert-success mb-3" id="successAlert"><?= $successMsg ?></div>
                <?php endif; ?>

                <?php if ($errorMsg): ?>
                <div class="alert alert-danger mb-3" id="errorAlert"><?= $errorMsg ?></div>
                <?php endif; ?>

                <form class="custom-form donate-form p-4" method="post">
                    <h3 class="mb-4 text-center">Donate Food</h3>

                    <!-- Food Name -->
                    <div class="mb-3">
                        <label for="FoodName" class="form-label">Food Name</label>
                        <input type="text" name="FoodName" id="FoodName" class="form-control"
                            placeholder="e.g. Cooked Rice, Bread Packets" value="<?= htmlspecialchars($foodName) ?>"
                            required>
                    </div>

                    <!-- Food Type -->
                    <div class="mb-3">
                        <label class="form-label">Food Type</label>

                        <div class="form-check">
                            <input type="radio" class="form-check-input" name="FoodType" id="veg" value="vegetarian"
                                <?= $foodType === 'vegetarian' ? 'checked' : '' ?> required>
                            <label for="veg" class="form-check-label">Vegetarian</label>
                        </div>

                        <div class="form-check">
                            <input type="radio" class="form-check-input" name="FoodType" id="nonveg"
                                value="non-vegetarian" <?= $foodType === 'non-vegetarian' ? 'checked' : '' ?>>
                            <label for="nonveg" class="form-check-label">Non-Vegetarian</label>
                        </div>
                    </div>

                    <!-- Quantity -->
                    <div class="mb-3">
                        <label for="Quantity" class="form-label">Quantity</label>
                        <input type="text" name="Quantity" id="Quantity" class="form-control"
                            placeholder="e.g. 5 kg, 10 plates" value="<?= htmlspecialchars($quantity) ?>" required>
                    </div>

                    <!-- Expiry Date -->
                    <div class="mb-3">
                        <label for="ExpiryDate" class="form-label">Expiry Date</label>
                        <input type="date" name="ExpiryDate" id="ExpiryDate" class="form-control"
                            value="<?= htmlspecialchars($expiryDate) ?>" min="<?= date('Y-m-d') ?>" required>
                    </div>

                    <!-- Pickup Address -->
                    <div class="mb-3">
                        <label for="PickupAddress" class="form-label">Pickup Address</label>
                        <textarea name="PickupAddress" id="PickupAddress" class="form-control" rows="2"
                            placeholder="Enter full pickup address (House No, Street, City)"
                            required><?= htmlspecialchars($pickupAddress) ?></textarea>
                    </div>

                    <!-- Pickup Date & Time -->
                    <div class="mb-3">
                        <label for="PickupDateTime" class="form-label">Pickup Date & Time</label>
                        <input type="datetime-local" name="PickupDateTime" id="PickupDateTime" class="form-control"
                            value="<?= htmlspecialchars($pickupDateTime) ?>" min="<?= date('Y-m-d\TH:i') ?>" required>
                        <small class="form-text text-muted">Pickup time must be between 09:00 and 21:00</small>
                    </div>

                    <!-- Special Notes -->
                    <div class="mb-3">
                        <label for="SpecialNotes" class="form-label">Special Notes</label>
                        <textarea name="SpecialNotes" id="SpecialNotes" class="form-control"
                            placeholder="Optional: mention packaging details, allergies, or handling instructions"
                            rows="3"><?= htmlspecialchars($specialNotes) ?></textarea>
                    </div>

                    <!-- Submit -->
                    <div class="mt-4">
                        <button type="submit" name="submit" class="form-control btn-success">
                            Submit Donation
                        </button>
                    </div>

                </form>

            </div>
        </div>
    </div>

</section>

<?php include_once './includes/footer.php'; ?>
</body>

</html>