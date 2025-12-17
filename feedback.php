<?php
session_start();
$page_title = "Feedback | ZeroWaste";
include './includes/header.php';
require_once './config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
// Initialize messages
$success = $error = "";

// Get logged-in user ID if available
$userId = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : NULL;

// Handle form submission
if (isset($_POST['submit'])) {
    $rating = isset($_POST['rating']) ? intval($_POST['rating']) : null;
    $comments = isset($_POST['comments']) ? trim($_POST['comments']) : null;

    if ($rating && $comments) {
        $stmt = $conn->prepare("INSERT INTO feedback (UserId, Rating, Comments) VALUES (?, ?, ?)");
        if ($stmt === false) {
            die("Prepare failed: " . htmlspecialchars($conn->error));
        }
        $stmt->bind_param("iis", $userId, $rating, $comments);

        if ($stmt->execute()) {
            $success = "Thank you for your feedback!";
        } else {
            $error = "Error submitting feedback. Please try again.";
        }
        $stmt->close();
    } else {
        $error = "Please provide both rating and comments.";
    }
}
?>

<section class="feedback-section section-padding" id="section_feedback">
    <div class="container">

        <!-- Centered Feedback Form -->
        <div class="row justify-content-center">
            <div class="col-lg-6 col-12">
                <h2 class="text-center">Feedback Form</h2>

                <?php if ($success): ?>
                    <div class="alert alert-success text-center"><?php echo $success; ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger text-center"><?php echo $error; ?></div>
                <?php endif; ?>

                <form class="custom-form feedback-form" action="" method="post" role="form">
                    <div class="mb-3">
                        <label class="form-label">
                            <p><b>Rating</b></p>
                        </label>
                        <div class="star-rating">
                            <input type="radio" id="star5" name="rating" value="5" required><label for="star5">★</label>
                            <input type="radio" id="star4" name="rating" value="4"><label for="star4">★</label>
                            <input type="radio" id="star3" name="rating" value="3"><label for="star3">★</label>
                            <input type="radio" id="star2" name="rating" value="2"><label for="star2">★</label>
                            <input type="radio" id="star1" name="rating" value="1"><label for="star1">★</label>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="comments" class="form-label">
                            <p><b>Comments</b></p>
                        </label>
                        <textarea name="comments" id="comments" rows="5" class="form-control"
                            placeholder="Write your feedback..." required></textarea>
                    </div>

                    <button type="submit" name="submit" class="btn-primary form-control">Submit Feedback</button>
                </form>
            </div>
        </div>

        <!-- Feedback Cards Carousel -->
        <h2 class="mt-5 text-center">User Feedback</h2>
        <?php
        $stmt = $conn->prepare("SELECT f.FeedbackId, f.Rating, f.Comments, u.Fname 
                                FROM feedback f 
                                LEFT JOIN user u ON f.UserId = u.UserId 
                                ORDER BY f.FeedbackId DESC");
        $stmt->execute();
        $q = $stmt->get_result();

        if ($q->num_rows > 0) {
            $feedbacks = [];
            while ($r = $q->fetch_assoc()) {
                $feedbacks[] = $r;
            }

            // Split feedbacks into groups of 8
            $feedbackGroups = array_chunk($feedbacks, 8);
            ?>

            <div id="feedback-carousel" class="carousel slide" data-bs-ride="carousel" data-bs-interval="5000">
                <div class="carousel-inner">
                    <?php foreach ($feedbackGroups as $index => $group): ?>
                        <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                            <div class="feedback-list">
                                <?php foreach ($group as $feedback): ?>
                                    <div class="feedback-card">
                                        <strong><?php echo htmlspecialchars($feedback['Fname'] ?? 'Anonymous'); ?></strong>
                                        <div class="star-display">
                                            <?php
                                            for ($i = 1; $i <= 5; $i++) {
                                                echo $i <= $feedback['Rating'] ? "★" : "☆";
                                            }
                                            ?>
                                        </div>
                                        <p><?php echo nl2br(htmlspecialchars($feedback['Comments'])); ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Carousel Controls -->
                <?php if (count($feedbackGroups) > 1): ?>
                    <button class="carousel-control-prev" type="button" data-bs-target="#feedback-carousel"
                        data-bs-slide="prev">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Previous</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#feedback-carousel"
                        data-bs-slide="next">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Next</span>
                    </button>

                    <!-- Carousel Indicators -->
                    <div class="carousel-indicators">
                        <?php foreach ($feedbackGroups as $index => $group): ?>
                            <button type="button" data-bs-target="#feedback-carousel" data-bs-slide-to="<?php echo $index; ?>"
                                class="<?php echo $index === 0 ? 'active' : ''; ?>"
                                aria-current="<?php echo $index === 0 ? 'true' : 'false'; ?>"
                                aria-label="Slide <?php echo $index + 1; ?>"></button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php
        } else {
            echo "<p class='text-center'>No feedback submitted yet.</p>";
        }
        $stmt->close();
        ?>
    </div>
</section>


<?php include_once './includes/footer.php' ?>