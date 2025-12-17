<?php
include_once './config/database.php';

// Initialize messages
$successMsg = "";
$errorMsg = "";

// Handle form submission
if (isset($_POST['submit'])) {
    $fname = trim($_POST['fname']);
    $lname = trim($_POST['lname']);
    $email = trim($_POST['email']);
    $message = trim($_POST['message']);

    $stmt = $conn->prepare("INSERT INTO contact(FirstName, LastName, Email, Message) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $fname, $lname, $email, $message);

    if ($stmt->execute()) {
        $successMsg = "✅ Your message has been submitted successfully!";
    } else {
        $errorMsg = "❌ Sorry, something went wrong. Please try again.";
    }
    $stmt->close();
}

// Display messages based on GET parameters
$page_title = "Contact | ZeroWaste";
include './includes/header.php';
?>

<section class="contact-section section-padding" id="section_6">
    <div class="container">
        <div class="row">

            <!-- Contact Info -->
            <div class="col-lg-4 col-12 ms-auto mb-5 mb-lg-0">
                <div class="contact-info-wrap">
                    <h2>Get in touch</h2>
                    <div class="contact-image-wrap d-flex flex-wrap">
                        <img src="img/pretty-blonde-woman-wearing-white-t-shirt.jpg" class="img-fluid avatar-image"
                            alt="">
                        <div class="d-flex flex-column justify-content-center ms-3">
                            <p class="mb-0">Clara Barton</p>
                            <p class="mb-0"><strong>HR & Office Manager</strong></p>
                        </div>
                    </div>
                    <div class="contact-info">
                        <h5 class="mb-3">Contact Information</h5>
                        <p class="d-flex mb-2"><i class="bi-geo-alt me-2"></i>
                            Uka Tarsadia University (UTU), Bardoli-Mahuva Road, Tarsadi, Gujarat, India
                        </p>
                        <p class="d-flex mb-2"><i class="bi-telephone me-2"></i>
                            <a href="tel: +91 97845 61230">+91 97845 61230</a>
                        </p>
                        <p class="d-flex"><i class="bi-envelope me-2"></i>
                            <a href="mailto:noreplyleftoverfood@gmail.com">noreplyleftoverfood@gmail.com</a>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Contact Form -->

            <div class="col-lg-5 col-12 mx-auto">
                <?php if (!empty($successMsg)): ?>
                    <div class="alert alert-success mb-3" id="successAlert">
                        <?php echo $successMsg; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errorMsg)): ?>
                    <div class="alert alert-danger mb-3" id="errorAlert">
                        <?php echo $errorMsg; ?>
                    </div>
                <?php endif; ?>

                <form class="custom-form contact-form" action="" method="post" role="form">
                    <h2>Let's Talk</h2>

                    <p class="mb-4">Or, you can just send an email:
                        <a href="#">noreplyleftoverfood@gmail.com</a>
                    </p>
                    <div class="row">
                        <div class="col-lg-6 col-md-6 col-12">
                            <input type="text" name="fname" id="first-name" class="form-control"
                                placeholder="First Name" required>
                        </div>

                        <div class="col-lg-6 col-md-6 col-12">
                            <input type="text" name="lname" id="last-name" class="form-control" placeholder="Last Name"
                                required>
                        </div>
                    </div>

                    <input type="email" name="email" id="email" pattern="[^ @]*@[^ @]*" class="form-control"
                        placeholder="Email Address" required>

                    <textarea name="message" rows="5" class="form-control" id="message"
                        placeholder="Write message..."></textarea>

                    <button type="submit" name="submit" class="form-control">Send Message</button>
                </form>
            </div>
        </div>
    </div>
</section>

<script>
    // Hide alerts automatically after 3 seconds
    setTimeout(() => {
        const successAlert = document.getElementById('successAlert');
        if (successAlert) successAlert.style.display = 'none';

        const errorAlert = document.getElementById('errorAlert');
        if (errorAlert) errorAlert.style.display = 'none';
    }, 3000);
</script>

<?php include_once './includes/footer.php'; ?>