<?php
session_start();
$page_title = "Leaderboard | ZeroWaste";

require_once './config/database.php';
include './includes/header.php';

// pagination setup
$limit = 10;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$start = ($page - 1) * $limit;

// count total rows
$countSQL = "SELECT COUNT(*) AS total FROM user WHERE Role IN ('Donor','Volunteer')";
$totalRows = $conn->query($countSQL)->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $limit);

// fetch top 3 users
$top3SQL = "
    SELECT UserId, Fname, Lname, Email, Role, RewardPoints, DonorLevel
    FROM user 
    WHERE Role IN ('Donor','Volunteer')
    ORDER BY RewardPoints DESC, CreatedAt ASC
    LIMIT 3
";
$top3 = $conn->query($top3SQL)->fetch_all(MYSQLI_ASSOC);

// fetch leaderboard list with pagination
$listSQL = "
    SELECT UserId, Fname, Lname, Email, Role, RewardPoints, DonorLevel
    FROM user
    WHERE Role IN ('Donor','Volunteer')
    ORDER BY RewardPoints DESC, CreatedAt ASC
    LIMIT $start, $limit
";

$listResult = $conn->query($listSQL);

// Rank numbering based on page
$rank = $start;
?>

<style>
    /* Leaderboard custom styles */
    .leaderboard-section {
        font-family: var(--body-font-family);
    }

    .champion-card {
        background: var(--white-color);
        border-radius: var(--border-radius-medium);
        padding: 30px;
        box-shadow: 0 1rem 3rem rgba(0, 0, 0, 0.175);
        text-align: center;
        transition: all 0.3s;
        height: 100%;
    }

    .champion-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 1.5rem 4rem rgba(0, 0, 0, 0.2);
    }

    .champion-avatar {
        width: 90px;
        height: 90px;
        border-radius: 50%;
        background: var(--section-bg-color);
        font-size: 28px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 15px;
    }

    .champion-gold {
        border-top: 4px solid var(--primary-color);
    }

    .champion-silver {
        border-top: 4px solid var(--secondary-color);
    }

    .champion-bronze {
        border-top: 4px solid var(--custom-btn-bg-color);
    }

    /* TABLE */
    .table-modern {
        border-radius: var(--border-radius-medium);
        overflow: hidden;
        background: var(--white-color);
        box-shadow: 0 1rem 3rem rgba(0, 0, 0, 0.175);
        border: 0;
    }

    .table-modern thead {
        background: var(--section-bg-color);
        color: var(--p-color);
        font-weight: 600;
    }

    .table-modern tbody tr:hover {
        background: var(--section-bg-color);
    }

    .table-modern tbody tr:hover td {
        color: var(--dark-color);
    }

    .table-modern td,
    .table-modern th {
        vertical-align: middle;
    }

    .rank-circle {
        width: 36px;
        height: 36px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        font-weight: 700;
        font-size: 0.9rem;
    }

    .rank-1 {
        background: var(--primary-color);
        color: var(--white-color);
    }

    .rank-2 {
        background: var(--secondary-color);
        color: var(--white-color);
    }

    .rank-3 {
        background: var(--custom-btn-bg-color);
        color: var(--white-color);
    }

    .rank-other {
        background: var(--border-color);
        color: var(--p-color);
    }

    .badge-level {
        padding: 6px 14px;
        font-size: var(--copyright-font-size);
        border-radius: var(--border-radius-small);
        font-weight: var(--font-weight-semibold);
        display: inline-block;
        background: var(--primary-color);
        color: var(--white-color);
    }

    /* Level badges using theme colors */
    .badge-gold {
        background: var(--custom-btn-bg-color);
        color: var(--dark-color);
    }

    .badge-silver {
        background: var(--secondary-color);
        color: var(--white-color);
    }

    .badge-bronze {
        background: var(--custom-btn-bg-hover-color);
        color: var(--white-color);
    }

    .badge-platinum {
        background: var(--primary-color);
        color: var(--white-color);
    }
</style>

<section class="section-padding section-bg">
    <div class="container">
        <div class="row">
            <div class="col-lg-12 col-12 text-center">
                <h2 class="mb-2"><i class="bi bi-trophy-fill" style="color: var(--custom-btn-bg-color);"></i>
                    Leaderboard</h2>
                <p class="mb-5">Celebrating our most dedicated donors & volunteers.</p>
            </div>
        </div>

        <!-- TOP 3 -->
        <div class="row g-3 mb-4">
            <?php
            $champClasses = ["champion-gold", "champion-silver", "champion-bronze"];
            foreach ($top3 as $i => $p):
                $initials = strtoupper($p["Fname"][0] . $p["Lname"][0]);
                ?>
                <div class="col-md-4">
                    <div class="champion-card <?= $champClasses[$i] ?>">
                        <div class="champion-avatar"><?= $initials ?></div>
                        <h4 class="mt-2 mb-1"><?= $p['Fname'] . " " . $p['Lname'] ?></h4>
                        <p class="text-muted mb-2"><?= $p['Role'] ?></p>
                        <h5 class="fw-bold text-dark"><?= number_format($p['RewardPoints']) ?> pts</h5>
                        <span class="badge-level badge-<?= strtolower($p['DonorLevel']) ?>"><?= $p['DonorLevel'] ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- TABLE -->
        <div class="card shadow-sm table-modern">
            <div class="card-header d-flex justify-content-between align-items-center"
                style="background: var(--white-color); border-bottom: 1px solid var(--border-color);">
                <h5 class="mb-0" style="color: var(--primary-color); font-weight: var(--font-weight-semibold);">
                    Leaderboard Rankings</h5>
                <small class="text-muted">Showing page <?= $page ?> of <?= $totalPages ?></small>
            </div>

            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Name</th>
                            <th>Role</th>
                            <th class="text-end">Points</th>
                            <th class="text-end">Level</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $listResult->fetch_assoc()):
                            $rank++;
                            $initials = strtoupper($row["Fname"][0] . $row["Lname"][0]);
                            $level = strtolower($row["DonorLevel"]);
                            ?>
                            <tr>
                                <td>
                                    <?php if ($rank <= 3): ?>
                                        <span class="rank-circle rank-<?= $rank ?>"><?= $rank ?></span>
                                    <?php else: ?>
                                        <span class="rank-circle rank-other"><?= $rank ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?= $row['Fname'] . " " . $row['Lname'] ?></strong><br>
                                    <small class="text-muted"><?= $row['Email'] ?></small>
                                </td>
                                <td><?= $row['Role'] ?></td>
                                <td class="text-end fw-bold"><?= number_format($row['RewardPoints']) ?></td>
                                <td class="text-end">
                                    <span class="badge-level badge-<?= $level ?>"><?= $row['DonorLevel'] ?></span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- PAGINATION -->
        <nav aria-label="Leaderboard Pagination">
            <ul class="pagination justify-content-center mt-4">
                <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?= $page - 1 ?>" aria-label="Previous">
                            <span aria-hidden="true">&laquo;</span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= ($i == $page ? 'active' : '') ?>">
                        <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?= $page + 1 ?>" aria-label="Next">
                            <span aria-hidden="true">&raquo;</span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>

        <style>
            .pagination {
                gap: 0.4rem;
            }

            .pagination .page-item .page-link {
                border-radius: 50% !important;
                min-width: 40px;
                min-height: 40px;
                display: flex;
                align-items: center;
                justify-content: center;
                color: var(--p-color);
                font-weight: 500;
                border: 1px solid var(--border-color);
                transition: all 0.2s;
            }

            .pagination .page-item .page-link:hover {
                background: var(--primary-color);
                color: var(--white-color);
                border-color: var(--primary-color);
                box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            }

            .pagination .page-item.active .page-link {
                background: var(--primary-color);
                color: var(--white-color);
                border-color: var(--primary-color);
                font-weight: 600;
            }

            .pagination .page-item:first-child .page-link,
            .pagination .page-item:last-child .page-link {
                border-radius: var(--border-radius-small);
                min-width: 45px;
                font-size: var(--h6-font-size);
            }

            .pagination .page-item .page-link span {
                display: inline-block;
                transform: scale(1.1);
            }
        </style>


    </div>
</section>

<?php include './includes/footer.php'; ?>