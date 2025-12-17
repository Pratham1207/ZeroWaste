<?php
session_start();
include './config/database.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$userId = $_SESSION['user_id'];

// Handle AJAX password validation request
if (isset($_POST['check_password']) && isset($_POST['current_password'])) {
    header('Content-Type: application/json');

    // Fetch user data for password verification
    $stmt = $conn->prepare("SELECT Password FROM user WHERE UserId = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $userData = $result->fetch_assoc();

    if ($userData && password_verify($_POST['current_password'], $userData['Password'])) {
        echo json_encode(['valid' => true]);
    } else {
        echo json_encode(['valid' => false, 'message' => '❌ Current password is incorrect.']);
    }
    exit;
}

// Fetch user data
$stmt = $conn->prepare("SELECT *, IFNULL(RewardPoints,0) AS Points FROM user WHERE UserId = ?");

$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Handle profile update
if (isset($_POST['update_profile'])) {
    // Trim inputs
    $fname = trim($_POST['fname'] ?? '');
    $lname = trim($_POST['lname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    // ---- VALIDATIONS (copied from register-process.php) ----
    if (empty($fname) || empty($lname) || empty($email) || empty($phone)) {
        $update_error = "❌ All fields are required.";
    } elseif (!preg_match("/^[A-Za-z]+$/", $fname) || !preg_match("/^[A-Za-z]+$/", $lname)) {
        $update_error = "❌ Names must contain only alphabets.";
    } elseif (!preg_match("/^[6-9][0-9]{9}$/", $phone)) {
        $update_error = "❌ Invalid contact number. Enter a 10-digit number starting with 6-9.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $update_error = "❌ Invalid email address.";
    } else {
        // Check if email already exists for another user
        $check = $conn->prepare("SELECT UserId FROM user WHERE Email = ? AND UserId != ?");
        if ($check) {
            $check->bind_param("si", $email, $userId);
            $check->execute();
            $check->store_result();
            if ($check->num_rows > 0) {
                $update_error = "❌ Email already in use by another account.";
                $check->close();
            } else {
                $check->close();

                // SANITIZE / Normalize
                $fname = ucfirst(strtolower($fname));
                $lname = ucfirst(strtolower($lname));

                $stmt_update = $conn->prepare("UPDATE user SET Fname=?, Lname=?, Email=?, Phone=? WHERE UserId=?");
                if ($stmt_update) {
                    $stmt_update->bind_param("ssssi", $fname, $lname, $email, $phone, $userId);
                    if ($stmt_update->execute()) {
                        $user['Fname'] = $fname;
                        $user['Lname'] = $lname;
                        $user['Email'] = $email;
                        $user['Phone'] = $phone;
                        $_SESSION['user_name'] = $fname;
                        $update_success = "✅ Profile updated successfully!";
                    } else {
                        $update_error = "❌ Error updating profile.";
                    }
                } else {
                    $update_error = "❌ Database error while preparing update.";
                }
            }
        } else {
            $update_error = "❌ Database error while checking email.";
        }
    }
}

// Handle password change
if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (password_verify($current_password, $user['Password'])) {
        if ($new_password === $confirm_password) {
            if (strlen($new_password) < 8 || !preg_match("/[A-Z]/", $new_password) || !preg_match("/[a-z]/", $new_password) || !preg_match("/[0-9]/", $new_password)) {
                $pass_error = "❌ Password must be at least 8 characters long and include uppercase, lowercase, and numeric characters.";
            } elseif ($new_password === $current_password) {
                $pass_error = "❌ New password cannot be same as current password.";
            } else {
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt_update = $conn->prepare("UPDATE user SET Password=? WHERE UserId=?");
                $stmt_update->bind_param("si", $hashed, $userId);
                $stmt_update->execute();
                $pass_success = "✅ Password changed successfully!";
            }
        } else {
            $pass_error = "❌ New password and confirm password do not match.";
        }
    } else {
        $pass_error = "❌ Current password is incorrect.";
    }
}

// Handle account deletion
if (isset($_POST['delete_account'])) {
    // Start transaction for safe deletion
    $conn->begin_transaction();

    try {
        // Delete related records first to avoid foreign key constraints

        // Delete volunteer assignments
        $stmt_vol = $conn->prepare("DELETE FROM volunteerassignment WHERE UserId = ?");
        $stmt_vol->bind_param("i", $userId);
        $stmt_vol->execute();
        $stmt_vol->close();

        // Delete feedback
        $stmt_feedback = $conn->prepare("DELETE FROM feedback WHERE UserId = ?");
        $stmt_feedback->bind_param("i", $userId);
        $stmt_feedback->execute();
        $stmt_feedback->close();

        // Delete food donations
        $stmt_donation = $conn->prepare("DELETE FROM fooddonation WHERE UserId = ?");
        $stmt_donation->bind_param("i", $userId);
        $stmt_donation->execute();
        $stmt_donation->close();

        // Delete profile photo
        $userPhoto = "uploads/profile_pics/user_" . $userId . ".jpg";
        if (file_exists($userPhoto)) {
            unlink($userPhoto);
        }

        // Finally delete the user account
        $stmt_delete = $conn->prepare("DELETE FROM user WHERE UserId = ?");
        $stmt_delete->bind_param("i", $userId);
        $stmt_delete->execute();
        $stmt_delete->close();

        // Commit transaction
        $conn->commit();

        // Destroy session and redirect
        session_unset();
        session_destroy();
        header("Location: login.php?msg=account_deleted");
        exit;

    } catch (Exception $e) {
        // Rollback on error
        $conn->rollback();
        $delete_error = "❌ Failed to delete account. Please try again later.";
    }
}

$page_title = "My Profile | ZeroWaste";
include './includes/header.php';
?>

<section class="contact-section section-padding" id="profile_section">
    <div class="container">
        <div class="row">

            <!-- Profile Sidebar -->
            <div class="col-lg-4 col-12 ms-auto mb-5 mb-lg-0">
                <div class="contact-info-wrap text-center">
                    <h2>My Profile</h2>

                    <!-- Profile Image -->
                    <div class="contact-image-wrap d-flex flex-column align-items-center">
                        <?php
                        $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
                        $uploadDir = "uploads/profile_pics/";
                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0777, true);
                        }
                        $userPhoto = $uploadDir . "user_" . $userId . ".jpg";

                        if (isset($_POST['upload_photo'])) {
                            // Check if file was actually uploaded
                            if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
                                $src = $_FILES['profile_pic']['tmp_name'];
                                $fileType = $_FILES['profile_pic']['type'];
                                $fileSize = $_FILES['profile_pic']['size'];
                                $dest = $uploadDir . "user_" . $userId . ".jpg";

                                // Validate file type
                                if (!in_array($fileType, $allowedTypes)) {
                                    echo "<div class='alert alert-danger w-100'>❌ Invalid file type. Please upload a JPEG, JPG, PNG, or GIF image.</div>";
                                }
                                // Validate file size (max 10MB)
                                elseif ($fileSize > 10485760) {
                                    echo "<div class='alert alert-danger w-100'>❌ File size too large. Maximum size is 10MB.</div>";
                                }
                                // Move uploaded file
                                else {
                                    if (move_uploaded_file($src, $dest)) {
                                        // Update the page to show new image
                                        $userPhoto = $dest;
                                        echo "<div class='alert alert-success w-100'>✅ Profile picture updated!</div>";
                                        echo "<script>setTimeout(function(){ location.reload(); }, 1500);</script>";
                                    } else {
                                        echo "<div class='alert alert-danger w-100'>❌ Failed to upload photo. Please check folder permissions.</div>";
                                    }
                                }
                            } else {
                                // Check specific error
                                $errorMsg = "❌ No file uploaded or upload error occurred.";
                                if (isset($_FILES['profile_pic']['error'])) {
                                    switch ($_FILES['profile_pic']['error']) {
                                        case UPLOAD_ERR_INI_SIZE:
                                        case UPLOAD_ERR_FORM_SIZE:
                                            $errorMsg = "❌ File size exceeds maximum limit.";
                                            break;
                                        case UPLOAD_ERR_NO_FILE:
                                            $errorMsg = "❌ No file was selected.";
                                            break;
                                        case UPLOAD_ERR_NO_TMP_DIR:
                                            $errorMsg = "❌ Missing temporary upload folder.";
                                            break;
                                        case UPLOAD_ERR_CANT_WRITE:
                                            $errorMsg = "❌ Failed to write file to disk.";
                                            break;
                                    }
                                }
                                echo "<div class='alert alert-danger w-100'>$errorMsg</div>";
                            }
                        }

                        if (file_exists($userPhoto)) {
                            echo "<img src='$userPhoto' class='img-fluid avatar-image rounded-circle mb-3 profile-photo' alt='Profile Photo'>";
                        } else {
                            echo "<img src='img/profileicon.jpg' class='img-fluid avatar-image rounded-circle mb-3 profile-photo' alt='Profile Photo'>";
                        }
                        ?>

                        <!-- Upload Form -->
                        <form method="post" enctype="multipart/form-data" class="mt-3 upload-photo">
                            <label for="profilePic" class="custom-file-upload">
                                <i class="bi bi-cloud-arrow-up"></i> Choose Photo
                            </label>
                            <input id="profilePic" type="file" name="profile_pic" accept="image/*">
                            <button type="submit" name="upload_photo" class="upload-btn">Upload Photo</button>
                        </form>
                        <small class="text-muted d-block mt-2 text-center">Maximum file size: 10MB</small>
                    </div>

                    <div class="contact-info mt-4">
                        <h5 class="mb-3">Personal Information</h5>
                        <p class="fw-bold d-flex mb-2">
                            <i class="bi-envelope me-2"></i>
                            <a href="mailto:<?php echo $user['Email']; ?>"><?php echo $user['Email']; ?></a>
                        </p>
                        <p class="fw-bold d-flex mb-2">
                            <i class="bi-telephone me-2"></i>
                            <a href="tel:<?php echo $user['Phone']; ?>"><?php echo $user['Phone']; ?></a>
                        </p>
                        <p class="fw-bold d-flex mb-2">
                            <i class="bi-calendar me-2"></i>
                            Joined: <?php echo date("M d, Y", strtotime($user['CreatedAt'])); ?>
                        </p>

                        <!-- Rewards Section -->
                        <?php
                        $points = $user['Points'];

                        // Badge Logic
                        if ($points >= 701) {
                            $badge = "Platinum";
                            $color = "#E5E4E2";
                        } elseif ($points >= 301) {
                            $badge = "Gold";
                            $color = "#FFD700";
                        } elseif ($points >= 101) {
                            $badge = "Silver";
                            $color = "#C0C0C0";
                        } else {
                            $badge = "Bronze";
                            $color = "#CD7F32";
                        }
                        ?>

                        <div class="rewards-section mt-4 p-3" style="background: #f2f2ee; border-radius: 15px;">
                            <h5 class="fw-bold mb-3 text-center">🎉 Your Rewards</h5>

                            <!-- Points Card -->
                            <div class="reward-card p-3 mb-3 text-center" style="background: #fffbe6; border-radius: 12px;
                                    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
                                    border: 2px solid #f5d67b;">
                                <i class="bi bi-gift-fill" style="font-size: 1.5rem; color: #d4a017;"></i>
                                <h6 class="fw-bold mb-2" style="color:#8a6d1d;">Points</h6>
                                <h3 class="fw-bold mb-2" style="color:#d4a017;"><?php echo $points; ?></h3>
                                <p class="text-muted small mb-0">Earn more by donating!</p>
                            </div>

                            <!-- Badge Card -->
                            <div class="reward-card p-3 text-center" style="background: #fffbe6; border-radius: 12px; 
                                    box-shadow: 0 4px 15px rgba(0,0,0,0.1); border: 2px solid #f5d67b;">
                                <i class="bi bi-award-fill fs-3 mb-2" style="color: <?php echo $color; ?>;"></i>
                                <h6 class="fw-bold mb-2" style="color:#8a6d1d;">Badge</h6>

                                <!-- Badge Stars -->
                                <div class="badge-stars mb-2">
                                    <?php
                                    $badgeStars = [
                                        'Bronze' => 1,
                                        'Silver' => 3,
                                        'Gold' => 5,
                                        'Platinum' => 7
                                    ];

                                    $stars = $badgeStars[$badge];
                                    for ($i = 0; $i < $stars; $i++) {
                                        echo '<i class="bi bi-star-fill" style="color:#d4a017; font-size:1rem;"></i> ';
                                    }
                                    ?>
                                </div>

                                <p class="fw-semibold mb-2" style="color:#8a6d1d;"><?php echo $badge; ?> Level</p>

                                <!-- PROGRESS BAR LOGIC -->
                                <?php
                                // Points needed for next level
                                if ($badge === 'Bronze')
                                    $nextLevelPoints = 100;
                                elseif ($badge === 'Silver')
                                    $nextLevelPoints = 300;
                                elseif ($badge === 'Gold')
                                    $nextLevelPoints = 700;
                                else
                                    $nextLevelPoints = $points;

                                $levelBase = [
                                    'Bronze' => 0,
                                    'Silver' => 100,
                                    'Gold' => 300,
                                    'Platinum' => 700
                                ];

                                $progress = min(100, (($points - $levelBase[$badge]) / ($nextLevelPoints - $levelBase[$badge])) * 100);
                                ?>

                                <!-- Progress Bar -->
                                <div class="progress rounded-pill" style="height: 12px; background:#fff3c4;">
                                    <div class="progress-bar" style="width: <?php echo $progress; ?>%; 
                                            background: linear-gradient(90deg, #f7d774, #d4a017); 
                                            border-radius: 15px;">
                                    </div>
                                </div>

                                <small class="text-muted d-block mt-1">
                                    <?php if ($badge !== "Platinum") { ?>
                                        <?php echo $points; ?>/<?php echo $nextLevelPoints; ?> to next badge
                                    <?php } else { ?>
                                        Highest level! 🏆
                                    <?php } ?>
                                </small>
                            </div>
                        </div>

                        <style>
                            .reward-card {
                                transition: transform 0.3s, box-shadow 0.3s;
                            }

                            .reward-card:hover {
                                transform: translateY(-3px);
                                box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
                            }

                            .badge-stars i {
                                margin: 0 2px;
                            }
                        </style>

                        <!-- Delete Account Section -->
                        <form method="post" id="deleteAccountForm" class="text-center mt-4">
                            <button type="submit" name="delete_account"
                                class="btn btn-danger btn-lg px-4 py-2 fw-semibold shadow-sm rounded-3 delete-btn"
                                onclick="return confirm('⚠️ Are you sure you want to permanently delete your account? This action cannot be undone.');">
                                <i class="bi bi-trash3 me-2"></i> Delete My Account
                            </button>
                        </form>


                        <?php if (isset($delete_error)) { ?>
                            <div class="alert alert-danger mt-3"><?php echo $delete_error; ?></div>
                        <?php } ?>
                    </div>
                </div>
            </div>

            <!-- Profile Details & Change Password -->
            <div class="col-lg-7 col-12 mx-auto">
                <div class="custom-form contact-form mb-4">
                    <p class="mb-4">
                        Hello 👋, <strong><?php echo $user['Fname']; ?></strong>.
                        This is your profile page, where you can view and manage your personal information.
                    </p>

                    <h5 class="mt-4 mb-3">Edit Profile</h5>
                    <?php if (isset($update_success)) { ?>
                        <div id="updateMsg" class="alert alert-success"><?php echo $update_success; ?></div>
                    <?php } elseif (isset($update_error)) { ?>
                        <div id="updateMsg" class="alert alert-danger"><?php echo $update_error; ?></div>
                    <?php } ?>

                    <form method="post">
                        <input type="hidden" name="update_profile" value="1">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">First Name</label>
                                <input type="text" name="fname" value="<?php echo $user['Fname']; ?>"
                                    class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Last Name</label>
                                <input type="text" name="lname" value="<?php echo $user['Lname']; ?>"
                                    class="form-control" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" value="<?php echo $user['Email']; ?>" class="form-control"
                                required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" value="<?php echo $user['Phone']; ?>" class="form-control"
                                required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <input type="text" value="<?php echo ucfirst($user['Role']); ?>" class="form-control"
                                disabled>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn-warning btn-lg d-block mx-auto px-5 py-2 fw-bold">Save
                                Changes</button>
                        </div>
                    </form>
                </div>

                <!-- Change Password Form -->
                <div class="custom-form contact-form p-4 password-box">
                    <h2>Change Password</h2>
                    <?php if (isset($pass_success)) { ?>
                        <div id="msgBox" class="alert alert-success"><?php echo $pass_success; ?></div>
                    <?php } elseif (isset($pass_error)) { ?>
                        <div id="msgBox" class="alert alert-danger"><?php echo $pass_error; ?></div>
                    <?php } ?>
                    <div id="currentPasswordError" class="alert alert-danger mb-3" style="display:none;"></div>
                    <form method="post" id="changePasswordForm">
                        <input type="password" name="current_password" id="current_password" class="form-control mb-3"
                            placeholder="Current Password" required>
                        <input type="password" name="new_password" id="new_password" class="form-control mb-3"
                            placeholder="New Password" required>
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control mb-3"
                            placeholder="Confirm New Password" required>
                        <div id="passwordWarning" class="text-danger mb-3 fw-semibold" style="display:none;">
                            ⚠️ New password cannot be the same as current password.
                        </div>
                        <button type="submit" name="change_password" id="changePasswordBtn"
                            class="btn-warning btn-lg d-block mx-auto px-5 py-2 fw-bold">Change Password</button>
                    </form>
                </div>

                <script>
                    // Auto-hide alerts
                    ["updateMsg", "msgBox"].forEach(id => {
                        const el = document.getElementById(id);
                        if (el) {
                            setTimeout(() => {
                                el.style.transition = "opacity 0.5s ease-out";
                                el.style.opacity = 0;
                                setTimeout(() => el.remove(), 500);
                            }, 3000);
                        }
                    });

                    // Real-time password validation
                    const currentPasswordInput = document.getElementById('current_password');
                    const newPasswordInput = document.getElementById('new_password');
                    const confirmPasswordInput = document.getElementById('confirm_password');
                    const passwordWarning = document.getElementById('passwordWarning');
                    const currentPasswordError = document.getElementById('currentPasswordError');
                    const changePasswordBtn = document.getElementById('changePasswordBtn');
                    const form = document.getElementById('changePasswordForm');
                    let passwordCheckTimeout;
                    let isCurrentPasswordValid = false;

                    // Function to check current password via AJAX
                    function checkCurrentPassword() {
                        const currentPassword = currentPasswordInput.value.trim();

                        // Clear previous timeout
                        clearTimeout(passwordCheckTimeout);

                        // Hide error if input is empty
                        if (currentPassword === '') {
                            currentPasswordError.style.display = 'none';
                            isCurrentPasswordValid = false;
                            updateButtonState();
                            return;
                        }

                        // Debounce: Wait 500ms after user stops typing
                        passwordCheckTimeout = setTimeout(() => {
                            // Show loading state
                            currentPasswordError.style.display = 'none';
                            changePasswordBtn.disabled = true;

                            // Create FormData for AJAX request
                            const formData = new FormData();
                            formData.append('check_password', '1');
                            formData.append('current_password', currentPassword);

                            // Make AJAX request
                            fetch(window.location.href, {
                                method: 'POST',
                                body: formData
                            })
                                .then(response => response.json())
                                .then(data => {
                                    if (data.valid) {
                                        // Password is correct
                                        currentPasswordError.style.display = 'none';
                                        isCurrentPasswordValid = true;
                                    } else {
                                        // Password is incorrect
                                        currentPasswordError.textContent = data.message ||
                                            '❌ Current password is incorrect.';
                                        currentPasswordError.style.display = 'block';
                                        isCurrentPasswordValid = false;
                                    }
                                    updateButtonState();
                                })
                                .catch(error => {
                                    console.error('Error:', error);
                                    currentPasswordError.textContent =
                                        '❌ Error checking password. Please try again.';
                                    currentPasswordError.style.display = 'block';
                                    isCurrentPasswordValid = false;
                                    updateButtonState();
                                });
                        }, 500);
                    }

                    // Function to update button state
                    function updateButtonState() {
                        if (isCurrentPasswordValid && currentPasswordInput.value.trim() !== '') {
                            changePasswordBtn.disabled = false;
                            changePasswordBtn.classList.remove('disabled');
                        } else {
                            changePasswordBtn.disabled = true;
                            changePasswordBtn.classList.add('disabled');
                        }
                    }

                    // Add event listener for real-time password checking
                    currentPasswordInput.addEventListener('input', checkCurrentPassword);
                    currentPasswordInput.addEventListener('blur', checkCurrentPassword);

                    // Password same check
                    function checkPasswordMatch() {
                        if (newPasswordInput.value && currentPasswordInput.value === newPasswordInput.value) {
                            passwordWarning.style.display = 'block';
                        } else {
                            passwordWarning.style.display = 'none';
                        }
                    }

                    newPasswordInput.addEventListener('input', checkPasswordMatch);

                    form.addEventListener('submit', function (e) {
                        // If current password is not valid, prevent submission
                        if (!isCurrentPasswordValid || currentPasswordInput.value.trim() === '') {
                            e.preventDefault();
                            if (currentPasswordInput.value.trim() === '') {
                                currentPasswordError.textContent = '❌ Please enter your current password.';
                                currentPasswordError.style.display = 'block';
                            } else {
                                checkCurrentPassword();
                            }
                            currentPasswordInput.focus();
                            return false;
                        }

                        if (currentPasswordInput.value === newPasswordInput.value) {
                            e.preventDefault();
                            passwordWarning.style.display = 'block';
                            newPasswordInput.focus();
                            return false;
                        }
                    });

                    // Initialize button state on page load
                    updateButtonState();
                </script>
            </div>
        </div>
    </div>
</section>

<?php include './includes/footer.php'; ?>
</body>

</html>