<?php
session_start();
$page_title = "Profile | Admin - ZeroWaste";
require_once 'config/database.php';

// Redirect if not logged in
if (!isset($_SESSION['admin_user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['admin_user_id'];

// Fetch user data
$stmt = $con->prepare("SELECT * FROM user WHERE UserId = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    echo "<div class='alert alert-danger text-center mt-4'>❌ User not found.</div>";
    exit();
}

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
        $check = $con->prepare("SELECT UserId FROM user WHERE Email = ? AND UserId != ?");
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

                $stmt_update = $con->prepare("UPDATE user SET Fname=?, Lname=?, Email=?, Phone=? WHERE UserId=?");
                if ($stmt_update) {
                    $stmt_update->bind_param("ssssi", $fname, $lname, $email, $phone, $userId);
                    if ($stmt_update->execute()) {
                        $_SESSION['admin_user_name'] = $fname;
                        $_SESSION['admin_user_email'] = $email;
                        $user['Fname'] = $fname;
                        $user['Lname'] = $lname;
                        $user['Email'] = $email;
                        $user['Phone'] = $phone;
                        $update_success = "✅ Profile updated successfully!";
                    } else {
                        $update_error = "❌ Error updating profile.";
                    }
                    $stmt_update->close();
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

    if (password_verify($current_password, $user['Password']) || $current_password === $user['Password']) {
        if ($new_password === $confirm_password) {
            if (
                strlen($new_password) < 8 ||
                !preg_match("/[A-Z]/", $new_password) ||
                !preg_match("/[a-z]/", $new_password) ||
                !preg_match("/[0-9]/", $new_password)
            ) {
                $pass_error = "❌ Password must be at least 8 characters long and include uppercase, lowercase, and numeric characters.";
            } elseif ($new_password === $current_password) {
                $pass_error = "❌ New password cannot be the same as the current password.";
            } else {
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt_pass = $con->prepare("UPDATE user SET Password=? WHERE UserId=?");
                $stmt_pass->bind_param("si", $hashed, $userId);
                $stmt_pass->execute();
                $pass_success = "✅ Password changed successfully!";
                $stmt_pass->close();
            }
        } else {
            $pass_error = "❌ New password and confirm password do not match.";
        }
    } else {
        $pass_error = "❌ Current password is incorrect.";
    }
}

// Handle account deletion
// if (isset($_POST['delete_account'])) {
//     $userPhoto = "uploads/profile_pics/user_" . $userId . ".jpg";
//     if (file_exists($userPhoto)) {
//         unlink($userPhoto);
//     }

//     $stmt_delete = $con->prepare("DELETE FROM user WHERE UserId = ?");
//     $stmt_delete->bind_param("i", $userId);

//     if ($stmt_delete->execute()) {
//         session_unset();
//         session_destroy();
//         header("Location: login.php?msg=account_deleted");
//         exit();
//     } else {
//         $delete_error = "❌ Failed to delete account. Please try again later.";
//     }
//     $stmt_delete->close();
// }

include_once 'includes/header.php';
?>

<div class="app-wrapper">
    <div class="app-content pt-3 p-md-3 p-lg-4">
        <div class="container-fluid">

            <section class="contact-section section-padding" id="profile_section">
                <div class="row flex-nowrap">

                    <!-- Profile Sidebar -->
                    <div class="col-12 col-md-4 col-lg-3 offset-lg-1 mb-4 mb-md-0">
                        <div class="contact-info-wrap text-center shadow-sm p-3 rounded-4 bg-white h-100">
                            <h2>My Profile</h2>

                            <!-- Profile Image -->
                            <div class="contact-image-wrap d-flex flex-column align-items-center mb-3">
                                <?php
                                $uploadDir = "uploads/profile_pics/";
                                if (!is_dir($uploadDir))
                                    mkdir($uploadDir, 0777, true);
                                $userPhoto = $uploadDir . "user_" . $userId . ".jpg";

                                if (isset($_POST['upload_photo']) && isset($_FILES['profile_pic'])) {
                                    $fileType = $_FILES['profile_pic']['type'];
                                    $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
                                    if (in_array($fileType, $allowedTypes)) {
                                        if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $userPhoto)) {
                                            echo "<div class='alert alert-success w-100'>✅ Profile picture updated!</div>";
                                        } else {
                                            echo "<div class='alert alert-danger w-100'>❌ Failed to upload photo.</div>";
                                        }
                                    } else {
                                        echo "<div class='alert alert-danger w-100'>❌ Invalid file type.</div>";
                                    }
                                }

                                if (file_exists($userPhoto)) {
                                    echo "<img src='$userPhoto' class='img-fluid avatar-image rounded-circle profile-photo mb-3' alt='Profile Photo'>";
                                } else {
                                    echo "<img src='../img/profileicon.jpg' class='img-fluid avatar-image rounded-circle profile-photo mb-3' alt='Profile Photo'>";
                                }
                                ?>

                                <form method="post" enctype="multipart/form-data" class="mt-2 w-100">
                                    <label for="profilePic" class="btn btn-outline-secondary w-100 mb-2">
                                        <i class="bi bi-cloud-arrow-up"></i> Choose Photo
                                    </label>
                                    <input id="profilePic" type="file" name="profile_pic" accept="image/*"
                                        class="d-none" required>
                                    <button type="submit" name="upload_photo" class="btn btn-warning w-100">Upload
                                        Photo</button>
                                </form>
                            </div>

                            <div class="contact-info mt-3">
                                <h5 class="mb-3">Personal Information</h5>
                                <p class="fw-bold d-flex mb-2"><i class="bi-envelope me-2"></i>
                                    <a
                                        href="mailto:<?= htmlspecialchars($user['Email']); ?>"><?= htmlspecialchars($user['Email']); ?></a>
                                </p>
                                <p class="fw-bold d-flex mb-2"><i class="bi-telephone me-2"></i>
                                    <a
                                        href="tel:<?= htmlspecialchars($user['Phone']); ?>"><?= htmlspecialchars($user['Phone']); ?></a>
                                </p>
                                <p class="fw-bold d-flex mb-2"><i class="bi-calendar me-2"></i>
                                    Joined: <?= date("M d, Y", strtotime($user['CreatedAt'])); ?>
                                </p>

                                <!-- Delete Account -->
                                <!-- <form method="post" class="mt-4">
                                    <button type="submit" name="delete_account" class="btn btn-danger w-100"
                                        onclick="return confirm('⚠️ Are you sure you want to permanently delete your account?');">
                                        <i class="bi bi-trash3 me-2"></i> Delete My Account
                                    </button>
                                </form>
                                <?php if (isset($delete_error)) { ?>
                                <div class="alert alert-danger mt-2"><?php echo $delete_error; ?></div>
                                <?php } ?> -->
                            </div>
                        </div>
                    </div>


                    <!-- Profile Details & Change Password -->
                    <div class="col-md-8 col-lg-9 d-flex flex-column align-items-center">
                        <div class="custom-form contact-form shadow-sm p-4 rounded-4 bg-white mb-4 w-100"
                            style="max-width:700px;">
                            <p class="mb-4">
                                Hello 👋, <strong><?= htmlspecialchars($user['Fname']); ?></strong>. This is your
                                profile page, where you can view and manage your personal information.
                            </p>

                            <h5 class="mt-2 mb-3">Edit Profile</h5>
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
                                        <input type="text" name="fname" value="<?= htmlspecialchars($user['Fname']); ?>"
                                            class="form-control" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Last Name</label>
                                        <input type="text" name="lname" value="<?= htmlspecialchars($user['Lname']); ?>"
                                            class="form-control" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" value="<?= htmlspecialchars($user['Email']); ?>"
                                        class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Phone</label>
                                    <input type="text" name="phone" value="<?= htmlspecialchars($user['Phone']); ?>"
                                        class="form-control" required>
                                </div>
                                <!-- <div class="mb-3">
                                    <label class="form-label">Role</label>
                                    <input type="text" value="<?= ucfirst(htmlspecialchars($user['Role'])); ?>"
                                        class="form-control" disabled>
                                </div> -->
                                <button type="submit" class="btn btn-warning w-100">Save Changes</button>
                            </form>
                        </div>

                        <div class="custom-form contact-form shadow-sm p-4 rounded-4 bg-white w-100"
                            style="max-width:700px;">
                            <h5 class="mb-3">Change Password</h5>
                            <?php if (isset($pass_success)) { ?>
                                <div id="msgBox" class="alert alert-success"><?php echo $pass_success; ?></div>
                            <?php } elseif (isset($pass_error)) { ?>
                                <div id="msgBox" class="alert alert-danger"><?php echo $pass_error; ?></div>
                            <?php } ?>

                            <form method="post" id="changePasswordForm">
                                <input type="password" name="current_password" id="current_password"
                                    class="form-control mb-3" placeholder="Current Password" required>
                                <input type="password" name="new_password" id="new_password" class="form-control mb-3"
                                    placeholder="New Password" required>
                                <input type="password" name="confirm_password" id="confirm_password"
                                    class="form-control mb-3" placeholder="Confirm New Password" required>
                                <div id="passwordWarning" class="text-danger mb-3 fw-semibold" style="display:none;">
                                    ⚠️ New password cannot be the same as current password.
                                </div>
                                <button type="submit" name="change_password" class="btn btn-warning w-100">Change
                                    Password</button>
                            </form>
                        </div>
                    </div>


                </div>
            </section>

        </div>
    </div>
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

    // Password same check
    const currentPasswordInput = document.getElementById('current_password');
    const newPasswordInput = document.getElementById('new_password');
    const passwordWarning = document.getElementById('passwordWarning');
    const form = document.getElementById('changePasswordForm');

    function checkPassword() {
        if (newPasswordInput.value && currentPasswordInput.value === newPasswordInput.value) {
            passwordWarning.style.display = 'block';
        } else {
            passwordWarning.style.display = 'none';
        }
    }

    currentPasswordInput.addEventListener('input', checkPassword);
    newPasswordInput.addEventListener('input', checkPassword);
    form.addEventListener('submit', function (e) {
        if (currentPasswordInput.value === newPasswordInput.value) {
            e.preventDefault();
            passwordWarning.style.display = 'block';
            newPasswordInput.focus();
        }
    });
</script>



<?php include_once 'includes/footer.php'; ?>