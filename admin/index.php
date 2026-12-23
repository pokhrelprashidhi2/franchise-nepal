
<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Admin Dashboard | Franchise Nepal';

$user = currentUser();

if (!$user || ($user['role'] ?? '') !== 'admin') {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$pdo = db();

$stats = [
    'users' => 0,
    'active_users' => 0,
    'franchises' => 0,
    'active_franchises' => 0,
    'applications' => 0,
    'pending_applications' => 0,
    'approved_applications' => 0,
    'messages' => 0,
    'new_messages' => 0
];

$recentApplications = [];
$dashboardError = '';

try {
    $stats['users'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM users WHERE role = 'user'"
    )->fetchColumn();

    $stats['active_users'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM users WHERE role = 'user' AND status = 'active'"
    )->fetchColumn();

    $stats['franchises'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM franchises"
    )->fetchColumn();

    $stats['active_franchises'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM franchises WHERE status = 'active'"
    )->fetchColumn();

    $stats['applications'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM applications"
    )->fetchColumn();

    $stats['pending_applications'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM applications WHERE status = 'Pending'"
    )->fetchColumn();

    $stats['approved_applications'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM applications WHERE status = 'Approved'"
    )->fetchColumn();

    $stats['messages'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM contact_messages"
    )->fetchColumn();

    $stats['new_messages'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM contact_messages WHERE status = 'New'"
    )->fetchColumn();

    $stmt = $pdo->query(
        "SELECT
            a.id,
            a.full_name,
            a.email,
            a.status,
            a.created_at,
            f.name AS franchise_name
         FROM applications a
         LEFT JOIN franchises f ON a.franchise_id = f.id
         ORDER BY a.created_at DESC
         LIMIT 5"
    );

    $recentApplications = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log($e->getMessage());
    $dashboardError = 'Some dashboard information could not be loaded.';
}

require_once __DIR__ . '/../includes/header.php';
?>

<style>
.admin-dashboard {
    background: #f7f9f7;
    min-height: 75vh;
    padding: 45px 0 75px;
}

.admin-welcome {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 32px;
}

.admin-welcome h1 {
    color: #173f35;
    font-size: 30px;
    margin: 0 0 8px;
}

.admin-welcome p {
    color: #748078;
    margin: 0;
    font-size: 14px;
}

.admin-welcome-label {
    background: #e9f2eb;
    color: #245b49;
    padding: 10px 16px;
    border-radius: 30px;
    font-size: 12px;
    font-weight: 700;
}

.admin-dashboard-alert {
    background: #fff0e5;
    color: #9a5425;
    padding: 14px 17px;
    border-radius: 9px;
    margin-bottom: 20px;
    font-size: 13px;
}

.admin-dashboard-section-title {
    color: #173f35;
    font-size: 20px;
    margin: 35px 0 18px;
}

.admin-stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
}

.admin-stat-card {
    background: #fff;
    padding: 23px;
    border: 1px solid #e7eee8;
    border-radius: 14px;
    box-shadow: 0 5px 20px rgba(20, 55, 42, .035);
}

.admin-stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 18px;
}

.admin-stat-label {
    color: #748078;
    font-size: 13px;
    font-weight: 600;
}

.admin-stat-icon {
    width: 39px;
    height: 39px;
    border-radius: 10px;
    display: flex;
    justify-content: center;
    align-items: center;
    background: #edf4ef;
    color: #245b49;
    font-size: 18px;
}

.admin-stat-card strong {
    display: block;
    font-size: 29px;
    color: #173f35;
    line-height: 1.2;
}

.admin-stat-note {
    display: block;
    color: #89958d;
    font-size: 11px;
    margin-top: 8px;
}

.admin-management-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
}

.admin-management-card {
    display: block;
    text-decoration: none;
    background: #fff;
    border: 1px solid #e7eee8;
    border-radius: 13px;
    padding: 22px;
    transition: .2s ease;
}

.admin-management-card:hover {
    transform: translateY(-4px);
    border-color: #d8a85b;
    box-shadow: 0 8px 25px rgba(20, 55, 42, .07);
}

.admin-management-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 43px;
    height: 43px;
    background: #edf4ef;
    color: #245b49;
    border-radius: 11px;
    font-size: 19px;
    margin-bottom: 16px;
}

.admin-management-card h3 {
    color: #173f35;
    font-size: 14px;
    margin: 0 0 7px;
}

.admin-management-card p {
    color: #849087;
    font-size: 12px;
    line-height: 1.6;
    margin: 0;
}

.admin-management-arrow {
    display: block;
    color: #c28e42;
    font-size: 12px;
    font-weight: 700;
    margin-top: 16px;
}

.admin-recent-card {
    background: #fff;
    border: 1px solid #e7eee8;
    border-radius: 14px;
    overflow: hidden;
}

.admin-recent-card h2 {
    padding: 22px 24px;
    margin: 0;
    font-size: 18px;
    color: #173f35;
    border-bottom: 1px solid #edf1ed;
}

.admin-recent-scroll {
    overflow-x: auto;
}

.admin-recent-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

.admin-recent-table th {
    background: #f2f6f2;
    color: #66746b;
    font-size: 11px;
    text-transform: uppercase;
    text-align: left;
    padding: 14px 18px;
}

.admin-recent-table td {
    padding: 16px 18px;
    border-bottom: 1px solid #edf1ed;
    color: #536158;
    font-size: 13px;
}

.admin-recent-table tr:last-child td {
    border-bottom: none;
}

.admin-recent-name {
    color: #173f35;
    font-weight: 700;
}

.admin-app-status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 30px;
    font-size: 11px;
    font-weight: 700;
}

.admin-status-pending {
    background: #fff2dc;
    color: #a36b13;
}

.admin-status-approved {
    background: #e5f5e9;
    color: #287b43;
}

.admin-status-rejected {
    background: #fdeaea;
    color: #b83b3b;
}

.admin-status-review {
    background: #e9f1ff;
    color: #4168a5;
}

.admin-view-link {
    color: #245b49;
    font-weight: 700;
    text-decoration: none;
    font-size: 12px;
}

.admin-view-link:hover {
    color: #c28e42;
}

.admin-empty {
    padding: 35px 20px;
    text-align: center;
    color: #849087;
    font-size: 13px;
}

@media(max-width: 900px) {
    .admin-management-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .admin-stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 550px) {
    .admin-welcome {
        align-items: flex-start;
        flex-direction: column;
    }

    .admin-welcome h1 {
        font-size: 25px;
    }

    .admin-stats-grid,
    .admin-management-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="admin-dashboard">
    <div class="container">

        <div class="admin-welcome">
            <div>
                <h1>Admin Dashboard</h1>
                <p>
                    Welcome, <?= e($user['name'] ?? 'Admin') ?>.
                    Manage your Franchise Nepal platform from here.
                </p>
            </div>

            <span class="admin-welcome-label">Administrator</span>
        </div>

        <?php if ($dashboardError): ?>
            <div class="admin-dashboard-alert">
                <?= e($dashboardError) ?>
            </div>
        <?php endif; ?>

        <h2 class="admin-dashboard-section-title">
            Platform Overview
        </h2>

        <div class="admin-stats-grid">

            <div class="admin-stat-card">
                <div class="admin-stat-top">
                    <span class="admin-stat-label">Total Users</span>
                    <span class="admin-stat-icon">♙</span>
                </div>
                <strong><?= $stats['users'] ?></strong>
                <span class="admin-stat-note">
                    <?= $stats['active_users'] ?> active accounts
                </span>
            </div>

            <div class="admin-stat-card">
                <div class="admin-stat-top">
                    <span class="admin-stat-label">Total Franchises</span>
                    <span class="admin-stat-icon">▦</span>
                </div>
                <strong><?= $stats['franchises'] ?></strong>
                <span class="admin-stat-note">
                    <?= $stats['active_franchises'] ?> active listings
                </span>
            </div>

            <div class="admin-stat-card">
                <div class="admin-stat-top">
                    <span class="admin-stat-label">Applications</span>
                    <span class="admin-stat-icon">▤</span>
                </div>
                <strong><?= $stats['applications'] ?></strong>
                <span class="admin-stat-note">
                    <?= $stats['pending_applications'] ?> pending applications
                </span>
            </div>

            <div class="admin-stat-card">
                <div class="admin-stat-top">
                    <span class="admin-stat-label">Approved Applications</span>
                    <span class="admin-stat-icon">✓</span>
                </div>
                <strong><?= $stats['approved_applications'] ?></strong>
                <span class="admin-stat-note">Successfully approved</span>
            </div>

            <div class="admin-stat-card">
                <div class="admin-stat-top">
                    <span class="admin-stat-label">Contact Messages</span>
                    <span class="admin-stat-icon">✉</span>
                </div>
                <strong><?= $stats['messages'] ?></strong>
                <span class="admin-stat-note">
                    <?= $stats['new_messages'] ?> new messages
                </span>
            </div>

            <div class="admin-stat-card">
                <div class="admin-stat-top">
                    <span class="admin-stat-label">Active Franchises</span>
                    <span class="admin-stat-icon">↗</span>
                </div>
                <strong><?= $stats['active_franchises'] ?></strong>
                <span class="admin-stat-note">Currently visible listings</span>
            </div>

        </div>

        <h2 class="admin-dashboard-section-title">
            Management
        </h2>

        <div class="admin-management-grid">

            <a href="<?= e(url('admin/franchises.php')) ?>"
               class="admin-management-card">
                <span class="admin-management-icon">▦</span>
                <h3>Manage Franchises</h3>
                <p>Add, edit, activate or deactivate franchise listings.</p>
                <span class="admin-management-arrow">Manage →</span>
            </a>

            <a href="<?= e(url('admin/applications.php')) ?>"
               class="admin-management-card">
                <span class="admin-management-icon">▤</span>
                <h3>Applications</h3>
                <p>Review applications and update their approval status.</p>
                <span class="admin-management-arrow">Manage →</span>
            </a>

            <a href="<?= e(url('admin/users.php')) ?>"
               class="admin-management-card">
                <span class="admin-management-icon">♙</span>
                <h3>Manage Users</h3>
                <p>View registered users and manage account status.</p>
                <span class="admin-management-arrow">Manage →</span>
            </a>

            <a href="<?= e(url('admin/contact.php')) ?>"
               class="admin-management-card">
                <span class="admin-management-icon">✉</span>
                <h3>Contact Messages</h3>
                <p>Read enquiries and manage visitor messages.</p>
                <span class="admin-management-arrow">Manage →</span>
            </a>

        </div>

        <h2 class="admin-dashboard-section-title">
            Recent Applications
        </h2>

        <div class="admin-recent-card">

            <h2>Latest 5 Applications</h2>

            <?php if (empty($recentApplications)): ?>

                <div class="admin-empty">
                    No applications have been submitted yet.
                </div>

            <?php else: ?>

                <div class="admin-recent-scroll">
                    <table class="admin-recent-table">
                        <thead>
                            <tr>
                                <th>Applicant</th>
                                <th>Franchise</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($recentApplications as $application): ?>

                                <?php
                                $status = $application['status'];
                                $statusClass = 'admin-status-pending';

                                if ($status === 'Approved') {
                                    $statusClass = 'admin-status-approved';
                                } elseif ($status === 'Rejected') {
                                    $statusClass = 'admin-status-rejected';
                                } elseif ($status === 'Under Review') {
                                    $statusClass = 'admin-status-review';
                                }
                                ?>

                                <tr>
                                    <td>
                                        <div class="admin-recent-name">
                                            <?= e($application['full_name']) ?>
                                        </div>
                                        <small><?= e($application['email']) ?></small>
                                    </td>

                                    <td>
                                        <?= e($application['franchise_name'] ?? 'Unavailable') ?>
                                    </td>

                                    <td>
                                        <?= e(date('d M Y', strtotime($application['created_at']))) ?>
                                    </td>

                                    <td>
                                        <span class="admin-app-status <?= e($statusClass) ?>">
                                            <?= e($status) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <a class="admin-view-link"
                                           href="<?= e(url('admin/applications.php')) ?>">
                                            View
                                        </a>
                                    </td>
                                </tr>

                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php endif; ?>

        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
