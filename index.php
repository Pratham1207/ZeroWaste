<?php 
include_once './includes/header.php';
include_once './config/database.php';

// Fetch counter data from database
$totalDonations = 0;
$totalVolunteers = 0;

// Get total donations
$donationQuery = "SELECT COUNT(*) as total FROM fooddonation";
$donationResult = $conn->query($donationQuery);
if ($donationResult) {
    $donationData = $donationResult->fetch_assoc();
    $totalDonations = $donationData['total'];
}

// Get total volunteers
$volunteerQuery = "SELECT COUNT(*) as total FROM user WHERE Role = 'Volunteer'";
$volunteerResult = $conn->query($volunteerQuery);
if ($volunteerResult) {
    $volunteerData = $volunteerResult->fetch_assoc();
    $totalVolunteers = $volunteerData['total'];
}
?>

<?php if (isset($_SESSION['logout_message']) && $_SESSION['logout_message'] == 'logout_success'): ?>
    <div class="alert alert-success alert-dismissible fade show position-fixed top-0 start-50 translate-middle-x mt-3"
        role="alert" style="z-index: 9999; max-width: 500px;">
        ✅ You have been logged out successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <script>
        setTimeout(function () {
            const alert = document.querySelector('.alert');
            if (alert) {
                alert.style.transition = 'opacity 0.5s ease-out';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            }
        }, 3000);
    </script>
    <?php unset($_SESSION['logout_message']); ?>
<?php endif; ?>

<main>

    <section class="hero-section hero-section-full-height">
        <div class="container-fluid">
            <div class="row">

                <div class="col-lg-12 col-12 p-0">
                    <div id="hero-slide" class="carousel carousel-fade slide" data-bs-ride="carousel">
                        <div class="carousel-inner">
                            <div class="carousel-item active">
                                <img src="img/i3.jpeg" class="carousel-image img-fluid" alt="...">

                                <div class="carousel-caption d-flex flex-column justify-content-end">
                                    <h1>ZeroWaste</h1>

                                    <p>Plates for people</p>
                                </div>
                            </div>

                            <div class="carousel-item">
                                <img src="img/img1.jpg" class="carousel-image img-fluid" alt="...">

                                <div class="carousel-caption d-flex flex-column justify-content-end">
                                    <h1>Join Our Mission</h1>
                                    <p>Become a donor or volunteer to make a difference</p>
                                </div>
                            </div>

                            <div class="carousel-item">
                                <img src="img/i2.jpeg" class="carousel-image img-fluid" alt="...">

                                <div class="carousel-caption d-flex flex-column justify-content-end">
                                    <h1>Quality Assured</h1>
                                    <p>All donations undergo strict quality and safety checks</p>
                                </div>
                            </div>
                            <div class="carousel-item">
                                <img src="img/i12.png" class="carousel-image img-fluid" alt="...">

                                <div class="carousel-caption d-flex flex-column justify-content-end">
                                    <h1>Non-profit</h1>
                                    <p>You can support us to grow more</p>
                                </div>
                            </div>
                        </div>

                        <button class="carousel-control-prev" type="button" data-bs-target="#hero-slide"
                            data-bs-slide="prev">
                            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Previous</span>
                        </button>

                        <button class="carousel-control-next" type="button" data-bs-target="#hero-slide"
                            data-bs-slide="next">
                            <span class="carousel-control-next-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Next</span>
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <section class="section-padding section-bg">
        <div class="container">
            <div class="row justify-content-center text-center">

                <div class="col-lg-10 col-12 text-center mx-auto">
                    <h2 class="mb-5">Welcome to Zero Waste</h2>
                </div>

                <div class="col-lg-3 col-md-6 col-12 mb-4 mb-lg-0">
                    <div class="featured-block d-flex justify-content-center align-items-center">
                        <div class="d-block">
                            <img src="img/icons/hands.png" class="featured-block-image img-fluid" alt="">
                            <p class="featured-block-text">Become a <strong>volunteer</strong></p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 col-12 mb-4 mb-lg-0 mb-md-4">
                    <div class="featured-block d-flex justify-content-center align-items-center">
                        <div class="d-block">
                            <img src="img/icons/heart.png" class="featured-block-image img-fluid" alt="">
                            <p class="featured-block-text"><strong>Caring</strong> Earth</p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 col-12 mb-4 mb-lg-0 mb-md-4">
                    <div class="featured-block d-flex justify-content-center align-items-center">
                        <div class="d-block">
                            <img src="img/icons/receive.png" class="featured-block-image img-fluid" alt="">
                            <p class="featured-block-text">Make a <strong>Donation</strong></p>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>
    <section id="image-gallery" class="py-5">
        <div class="container">
            <div class="row g-4 justify-content-center">

                <!-- Image 1 -->
                <div class="col-lg-4 col-md-6">
                    <div class="image-box">
                        <img src="img/p3.jpeg" alt="Image 1">
                    </div>
                </div>

                <!-- Image 2 -->
                <div class="col-lg-4 col-md-6">
                    <div class="image-box">
                        <img src="img/i10_2.png" alt="Image 2">
                    </div>
                </div>

                <!-- Image 3 -->
                <div class="col-lg-4 col-md-6">
                    <div class="image-box">
                        <img src="img/img3.jpg" alt="Image 3">
                    </div>
                </div>

            </div>
        </div>
    </section>

    <section id="our-focus" class="section-padding">
        <div class="container">
            <div class="row g-0 text-center justify-content-center">


                <div class="col-lg-3 col-md-6 col-sm-12">
                    <!-- <div class="p-5 h-100" style="background:#32C57D; color:#fff;"> -->
                    <!-- <div class="p-5 h-100" style="background:#A7BEA9; color:#fff;"> -->
                    <div class="p-5 h-100" style="background:#9FB892; color:#fff;">


                        <h3 class="fw-bold" style="font-size: 33px;">We Rescue</h3>
                        <p class="mt-3" style="font-size: 18px; color:#fff;font-weight: 500;">
                            We collect surplus food from homes, restaurants, and organizations,
                            ensuring good meals are saved from waste and redirected to people in need.
                        </p>
                        <hr class="mx-auto mt-4" style="width:50px; height:5px; background:#fff; border:0;">
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 col-sm-12">
                    <!-- <div class="p-5 h-100" style="background:#28B573; color:#fff;"> -->
                    <!-- <div class="p-5 h-100" style="background:#84A98C; color:#fff;"> -->
                    <div class="p-5 h-100" style="background:#88A178; color:#fff;">


                        <h3 class="fw-bold" style="font-size: 33px;">We Nourish</h3>
                        <p class="mt-3" style="font-size: 18px; color:#fff;font-weight: 500;">
                            Every donation provides more than a meal — it restores dignity, hope,
                            and health to vulnerable families across our communities.
                        </p>
                        <hr class="mx-auto mt-4" style="width:50px; height:3px; background:#fff; border:0;">
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 col-sm-12">
                    <!-- <div class="p-5 h-100" style="background:#239B67; color:#fff;"> -->
                    <!-- <div class="p-5 h-100" style="background:#588157; color:#fff;"> -->
                    <div class="p-5 h-100" style="background:#6F8F63; color:#fff;">


                        <h3 class="fw-bold" style="font-size: 33px;">We Empower</h3>
                        <p class="mt-3" style="font-size: 18px; color:#fff;font-weight: 500;">
                            Our volunteers are the heartbeat of ZeroWaste — collecting,
                            packaging, and delivering meals while spreading kindness.
                        </p>
                        <hr class="mx-auto mt-4" style="width:50px; height:3px; background:#fff; border:0;">
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 col-sm-12">
                    <!-- <div class="p-5 h-100" style="background:#1a9159; color:#fff;"> -->
                    <!-- <div class="p-5 h-100" style="background:#496E4C; color:#fff;"> -->
                    <div class="p-5 h-100" style="background:#4E6B46; color:#fff;">


                        <h3 class="fw-bold" style="font-size: 33px;">We Protect</h3>
                        <p class="mt-3" style="font-size:18px;color:#fff; font-weight: 500;">
                            Reducing food waste means cutting emissions, saving resources,
                            and protecting our planet for future generations.
                        </p>
                        <hr class="mx-auto mt-4" style="width:50px; height:3px; background:#fff; border:0;">
                    </div>
                </div>
            </div>
        </div>
    </section>



    <section class="section-padding section-bg" id="section_2">
        <div class="container">
            <div class="row">

                <!-- Left Side: Image -->
                <div class="col-lg-6 col-12 mb-5 mb-lg-0">
                    <img src="img/group-people-volunteering-foodbank-poor-people.jpg"
                        class="custom-text-box-image img-fluid" style="height: 100%;" alt="ZeroWaste - Donating Food">
                </div>

                <!-- Right Side: Content -->
                <div class="col-lg-6 col-12">
                    <div class="custom-text-box">
                        <h2 class="mb-2">Our Story</h2>
                        <h5 class="mb-3">ZeroWaste – Plate to People</h5>

                        <p class="mb-0">
                            At <strong>ZeroWaste</strong>, we believe that no food should go to waste while people go
                            hungry.
                            Our journey began with a simple mission: to connect surplus food from individuals,
                            restaurants,
                            and organizations with communities in need. Together, we strive to fight hunger, reduce food
                            waste,
                            and create a more sustainable future.
                        </p>
                    </div>

                    <div class="row mt-4">
                        <!-- Mission -->
                        <div class="col-lg-6 col-md-6 col-12">
                            <div class="custom-text-box mb-lg-0">
                                <h5 class="mb-3">Our Mission</h5>
                                <p>To reduce food waste and ensure every plate is filled with dignity.</p>

                                <ul class="custom-list mt-2">
                                    <li class="custom-list-item d-flex">
                                        <i class="bi-check custom-text-box-icon me-2"></i>
                                        Save surplus food
                                    </li>
                                    <li class="custom-list-item d-flex">
                                        <i class="bi-check custom-text-box-icon me-2"></i>
                                        Feed hungry communities
                                    </li>
                                    <li class="custom-list-item d-flex">
                                        <i class="bi-check custom-text-box-icon me-2"></i>
                                        Promote sustainability
                                    </li>
                                </ul>

                            </div>
                            <br><br>
                            <a href="about.php"><button class="b1">Read More</button></a>

                        </div>

                        <!-- Counters -->
                        <div class="col-lg-6 col-md-6 col-12">
                            <div class="custom-text-box d-flex flex-wrap d-lg-block mb-lg-0">
                                <div class="counter-thumb">
                                    <div class="d-flex">
                                        <span class="counter-number" data-from="1" data-to="2025"
                                            data-speed="1000"></span>
                                    </div>
                                    <span class="counter-text">Founded</span>
                                </div>

                                <div class="counter-thumb mt-4">
                                    <div class="d-flex">
                                        <span class="counter-number" data-from="1" data-to="<?php echo $totalDonations; ?>"
                                            data-speed="2000"></span>
                                        <span class="counter-number-text">+</span>
                                    </div>
                                    <span class="counter-text">Meals Donated</span>
                                </div>

                                <div class="counter-thumb mt-4">
                                    <div class="d-flex">
                                        <span class="counter-number" data-from="1" data-to="<?php echo $totalVolunteers; ?>"
                                            data-speed="2000"></span>
                                        <span class="counter-number-text">+</span>
                                    </div>
                                    <span class="counter-text">Volunteers</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

</main>

<?php include_once './includes/footer.php' ?>
</body>

</html>