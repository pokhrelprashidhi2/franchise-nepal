
<?php

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$user = currentUser();

if (!$user) {
    header('Location: ' . url('login.php'));
    exit;
}

$pdo = db();
$userId = (int) $user['id'];

$pageTitle = 'My Dashboard | Franchise Nepal';

$totalApplications = 0;
$pendingApplications = 0;
$approvedApplications = 0;
$totalSaved = 0;

$applications = [];
$savedFranchises = [];

$dashboardError = false;

/*
|--------------------------------------------------------------------------
| Dashboard statistics
|--------------------------------------------------------------------------
*/

try {
    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) AS approved
        FROM applications
        WHERE user_id = ?
    ");

    $stmt->execute([$userId]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($stats) {
        $totalApplications = (int) $stats['total'];
        $pendingApplications = (int) $stats['pending'];
        $approvedApplications = (int) $stats['approved'];
    }

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM saved_franchises
        WHERE user_id = ?
    ");

    $stmt->execute([$userId]);
    $totalSaved = (int) $stmt->fetchColumn();

} catch (PDOException $e) {
    error_log('Dashboard statistics error: ' . $e->getMessage());
    $dashboardError = true;
}

/*
|--------------------------------------------------------------------------
| Recent applications
|--------------------------------------------------------------------------
*/

try {
    $stmt = $pdo->prepare("
        SELECT
            a.id,
            a.full_name,
            a.email,
            a.phone,
            a.investment_budget,
            a.status,
            a.created_at,
            f.name AS franchise_name,
            f.category AS franchise_category
        FROM applications a
        LEFT JOIN franchises f ON f.id = a.franchise_id
        WHERE a.user_id = ?
        ORDER BY a.created_at DESC, a.id DESC
        LIMIT 10
    ");

    $stmt->execute([$userId]);
    $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Dashboard applications error: ' . $e->getMessage());
    $dashboardError = true;
}

/*
|--------------------------------------------------------------------------
| Saved franchises
|--------------------------------------------------------------------------
*/

try {
    $stmt = $pdo->prepare("
        SELECT f.*
        FROM saved_franchises s
        INNER JOIN franchises f ON f.id = s.franchise_id
        WHERE s.user_id = ?
        ORDER BY s.id DESC
        LIMIT 6
    ");

    $stmt->execute([$userId]);
    $savedFranchises = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Dashboard saved franchises error: ' . $e->getMessage());
    $dashboardError = true;
}

/*
|--------------------------------------------------------------------------
| Status display helper
|--------------------------------------------------------------------------
*/

function dashboardStatusClass($status)
{
    $status = strtolower(trim((string) $status));

    if ($status === 'approved') {
        return 'approved';
    }

    if ($status === 'pending') {
        return 'pending';
    }

    if ($status === 'rejected') {
        return 'rejected';
    }

    if ($status === 'under review') {
        return 'review';
    }

    return 'default';
}

/*
|--------------------------------------------------------------------------
| Franchise image helper
|--------------------------------------------------------------------------
*/

function dashboardFranchiseImage($image)
{
    if (empty($image)) {
        return '';
    }

    if (
        filter_var($image, FILTER_VALIDATE_URL) &&
        in_array(parse_url($image, PHP_URL_SCHEME), ['http', 'https'], true)
    ) {
        return $image;
    }

    return url(ltrim($image, '/'));
}

require_once __DIR__ . '/../includes/header.php';

?>

<div class="dashboard-page">
    <div class="dashboard-wrapper">

        <!-- Welcome section -->
        <section class="dashboard-welcome">

            <div>
                <span class="dashboard-eyebrow">YOUR FRANCHISE JOURNEY</span>

                <h1>
                    Welcome, <?= e($user['name'] ?? 'User') ?>!
                </h1>

                <p>
                    Manage your applications, track progress and explore
                    new business opportunities.
                </p>
            </div>

            <a href="<?= e(url('pages/explore.php')) ?>" class="dashboard-primary-btn">
                Explore Franchises <span>→</span>
            </a>

        </section>

        <?php if (isset($_GET['applied']) && $_GET['applied'] == '1'): ?>
            <div class="dashboard-success">
                <span>✓</span>
                Your franchise application has been submitted successfully!
            </div>
        <?php endif; ?>

        <?php if ($dashboardError): ?>
            <div class="dashboard-error">
                Some dashboard information could not be loaded.
                Please refresh the page. If the problem continues, check the database.
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <section class="dashboard-stats">

            <article class="dashboard-stat">
                <div class="stat-icon">▤</div>
                <span>Total Applications</span>
                <h2><?= $totalApplications ?></h2>
                <p>Applications submitted</p>
            </article>

            <article class="dashboard-stat">
                <div class="stat-icon pending-icon">◷</div>
                <span>Pending Applications</span>
                <h2><?= $pendingApplications ?></h2>
                <p>Waiting for review</p>
            </article>

            <article class="dashboard-stat">
                <div class="stat-icon approved-icon">✓</div>
                <span>Approved Applications</span>
                <h2><?= $approvedApplications ?></h2>
                <p>Successfully approved</p>
            </article>

            <article class="dashboard-stat">
                <div class="stat-icon saved-icon">♡</div>
                <span>Saved Franchises</span>
                <h2><?= $totalSaved ?></h2>
                <p>Your saved opportunities</p>
            </article>

        </section>

        <!-- Applications -->
        <section class="dashboard-section">

            <div class="dashboard-section-heading">
                <div>
                    <span class="dashboard-section-label">APPLICATION TRACKER</span>
                    <h2>My Applications</h2>
                    <p>Track the progress of your franchise applications.</p>
                </div>

                <a href="<?= e(url('pages/explore.php')) ?>" class="dashboard-text-link">
                    Find Opportunities →
                </a>
            </div>

            <?php if (!empty($applications)): ?>

                <div class="dashboard-table-wrapper">
                    <table class="dashboard-table">
                        <thead>
                            <tr>
                                <th>Franchise</th>
                                <th>Category</th>
                                <th>Investment Budget</th>
                                <th>Status</th>
                                <th>Applied On</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($applications as $application): ?>

                                <?php
                                $status = $application['status'] ?? 'Pending';
                                $statusClass = dashboardStatusClass($status);
                                ?>

                                <tr>
                                    <td>
                                        <strong>
                                            <?= e($application['franchise_name'] ?? 'Franchise') ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= e($application['franchise_category'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= e($application['investment_budget'] ?: 'Not specified') ?>
                                    </td>

                                    <td>
                                        <span class="dashboard-status <?= e($statusClass) ?>">
                                            <?= e($status) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= !empty($application['created_at'])
                                            ? e(date('d M Y', strtotime($application['created_at'])))
                                            : '-' ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php else: ?>

                <div class="dashboard-empty">
                    <div class="empty-icon">▤</div>
                    <h3>No applications yet</h3>
                    <p>
                        Your submitted franchise applications will appear here.
                        Start exploring opportunities today.
                    </p>

                    <a href="<?= e(url('pages/explore.php')) ?>" class="dashboard-primary-btn">
                        Explore Franchises →
                    </a>
                </div>

            <?php endif; ?>

        </section>

        <!-- Saved franchises -->
        <section class="dashboard-section">

            <div class="dashboard-section-heading">
                <div>
                    <span class="dashboard-section-label">YOUR SHORTLIST</span>
                    <h2>Saved Franchises</h2>
                    <p>Business opportunities you have saved for later.</p>
                </div>

                <a href="<?= e(url('pages/explore.php')) ?>" class="dashboard-text-link">
                    Explore All →
                </a>
            </div>

            <?php if (!empty($savedFranchises)): ?>

                <div class="saved-grid">

                    <?php foreach ($savedFranchises as $franchise): ?>

                        <?php
                        $image = dashboardFranchiseImage($franchise['image'] ?? '');
                        ?>

                        <article class="saved-card">

                            <?php if ($image): ?>
                                <img
                                    src="<?= e($image) ?>"
                                    alt="<?= e($franchise['name']) ?>"
                                    loading="lazy"
                                >
                            <?php else: ?>
                                <div class="saved-image-placeholder">
                                    Franchise Nepal
                                </div>
                            <?php endif; ?>

                            <div class="saved-card-content">

                                <span class="saved-category">
                                    <?= e($franchise['category'] ?? 'Franchise') ?>
                                </span>

                                <h3><?= e($franchise['name']) ?></h3>

                                <p>
                                    <?= e($franchise['location'] ?? 'Location not specified') ?>
                                </p>

                                <a
                                    href="<?= e(url('pages/details.php?id=' . (int) $franchise['id'])) ?>"
                                    class="dashboard-text-link"
                                >
                                    View Details →
                                </a>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="dashboard-empty">
                    <div class="empty-icon">♡</div>
                    <h3>No saved franchises</h3>
                    <p>
                        Save interesting business opportunities and
                        they will appear here.
                    </p>

                    <a href="<?= e(url('pages/explore.php')) ?>" class="dashboard-primary-btn">
                        Browse Franchises →
                    </a>
                </div>

            <?php endif; ?>

        </section>

    </div>
</div>

<style>
.dashboard-page {
    padding: 55px 0 80px;
    background: #f7f9f6;
    min-height: 75vh;
}

.dashboard-wrapper {
    width: min(1180px, 90%);
    margin: auto;
}

.dashboard-welcome {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 25px;
    margin-bottom: 35px;
}

.dashboard-eyebrow,
.dashboard-section-label {
    color: #b8873e;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.7px;
}

.dashboard-welcome h1 {
    color: #173f35;
    font-family: 'Manrope', sans-serif;
    font-size: clamp(27px, 4vw, 35px);
    font-weight: 800;
    margin: 10px 0;
}

.dashboard-welcome p {
    color: #718078;
    font-size: 14px;
    line-height: 1.7;
}

.dashboard-primary-btn {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 13px;
    background: #173f35;
    color: #fff;
    text-decoration: none;
    padding: 13px 19px;
    border-radius: 7px;
    font-size: 13px;
    font-weight: 700;
    transition: .2s;
}

.dashboard-primary-btn:hover {
    background: #245b4b;
    transform: translateY(-2px);
}

.dashboard-primary-btn span {
    color: #e5b96e;
}

.dashboard-success,
.dashboard-error {
    padding: 15px 18px;
    border-radius: 8px;
    margin-bottom: 25px;
    font-size: 13px;
}

.dashboard-success {
    background: #eaf6ed;
    border: 1px solid #cce8d2;
    color: #21633a;
}

.dashboard-success span {
    font-weight: 800;
    margin-right: 8px;
}

.dashboard-error {
    background: #fff1ef;
    border: 1px solid #f2d1cb;
    color: #a53d32;
}

.dashboard-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 35px;
}

.dashboard-stat {
    background: #fff;
    padding: 23px;
    border: 1px solid #e8ede8;
    border-radius: 13px;
    box-shadow: 0 5px 20px rgba(23, 63, 53, .025);
}

.stat-icon {
    width: 39px;
    height: 39px;
    display: grid;
    place-items: center;
    background: #edf4ef;
    color: #173f35;
    border-radius: 10px;
    font-size: 21px;
    margin-bottom: 18px;
}

.pending-icon {
    background: #fff5e5;
    color: #a87932;
}

.approved-icon {
    background: #e8f5eb;
    color: #267143;
}

.saved-icon {
    background: #f9eeee;
    color: #a34d4d;
}

.dashboard-stat > span {
    color: #718078;
    font-size: 12px;
    font-weight: 600;
}

.dashboard-stat h2 {
    color: #173f35;
    font-family: 'Manrope', sans-serif;
    font-size: 30px;
    margin: 7px 0 3px;
}

.dashboard-stat p {
    color: #a0aaa3;
    font-size: 11px;
    margin: 0;
}

.dashboard-section {
    background: #fff;
    border: 1px solid #e8ede8;
    border-radius: 14px;
    padding: 28px;
    margin-bottom: 25px;
    box-shadow: 0 5px 20px rgba(23, 63, 53, .025);
}

.dashboard-section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
}

.dashboard-section-heading h2 {
    color: #173f35;
    font-family: 'Manrope', sans-serif;
    font-size: 21px;
    margin: 7px 0;
}

.dashboard-section-heading p {
    color: #89948d;
    font-size: 12px;
    margin: 0;
}

.dashboard-text-link {
    color: #a87932;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    white-space: nowrap;
}

.dashboard-text-link:hover {
    color: #173f35;
}

.dashboard-table-wrapper {
    width: 100%;
    overflow-x: auto;
}

.dashboard-table {
    width: 100%;
    min-width: 680px;
    border-collapse: collapse;
}

.dashboard-table th,
.dashboard-table td {
    padding: 16px 13px;
    text-align: left;
    border-bottom: 1px solid #edf0ec;
    font-size: 12px;
}

.dashboard-table th {
    background: #f6f8f5;
    color: #52645a;
    font-size: 11px;
    font-weight: 700;
}

.dashboard-table td {
    color: #718078;
}

.dashboard-table td strong {
    color: #173f35;
    font-weight: 700;
}

.dashboard-status {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.dashboard-status.approved {
    background: #e5f5e9;
    color: #176534;
}

.dashboard-status.pending {
    background: #fff5df;
    color: #91631c;
}

.dashboard-status.rejected {
    background: #fff0ee;
    color: #a33125;
}

.dashboard-status.review {
    background: #eaf1ff;
    color: #315c9b;
}

.dashboard-status.default {
    background: #f1f3f1;
    color: #53635a;
}

.dashboard-empty {
    text-align: center;
    padding: 40px 15px;
}

.empty-icon {
    width: 54px;
    height: 54px;
    display: grid;
    place-items: center;
    margin: 0 auto 16px;
    border-radius: 50%;
    background: #edf4ef;
    color: #173f35;
    font-size: 25px;
}

.dashboard-empty h3 {
    color: #173f35;
    font-size: 17px;
    margin-bottom: 8px;
}

.dashboard-empty p {
    max-width: 420px;
    margin: 0 auto 20px;
    color: #89948d;
    font-size: 12px;
    line-height: 1.8;
}

.saved-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
}

.saved-card {
    border: 1px solid #e8ede8;
    border-radius: 11px;
    overflow: hidden;
    transition: transform .2s, box-shadow .2s;
}

.saved-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(23, 63, 53, .08);
}

.saved-card img,
.saved-image-placeholder {
    width: 100%;
    height: 165px;
    object-fit: cover;
    display: block;
}

.saved-image-placeholder {
    display: grid;
    place-items: center;
    background: #edf4ef;
    color: #557064;
    font-size: 13px;
    font-weight: 700;
}

.saved-card-content {
    padding: 18px;
}

.saved-category {
    color: #a87932;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .8px;
}

.saved-card-content h3 {
    color: #173f35;
    font-size: 16px;
    margin: 9px 0;
}

.saved-card-content p {
    color: #89948d;
    font-size: 12px;
    margin-bottom: 15px;
}

@media(max-width: 900px) {
    .dashboard-stats {
        grid-template-columns: repeat(2, 1fr);
    }

    .saved-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 600px) {
    .dashboard-page {
        padding: 35px 0 55px;
    }

    .dashboard-welcome {
        align-items: flex-start;
        flex-direction: column;
    }

    .dashboard-section {
        padding: 20px 15px;
    }

    .dashboard-section-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .dashboard-stats,
    .saved-grid {
        grid-template-columns: 1fr;
    }

    .dashboard-stat {
        padding: 20px;
    }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
