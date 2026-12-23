
<?php

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Administrator-only access
requireAdmin();

$pageTitle = 'Manage Applications | Franchise Nepal';

$pdo = db();

$errors = [];
$applications = [];

$allowedStatuses = [
    'Pending',
    'Under Review',
    'Approved',
    'Rejected'
];

// Update application status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrf()) {
        $errors[] = 'Invalid form submission. Please refresh and try again.';
    } else {

        $applicationId = (int) ($_POST['application_id'] ?? 0);
        $status = trim($_POST['status'] ?? '');

        if ($applicationId <= 0) {
            $errors[] = 'Invalid application selected.';
        } elseif (!in_array($status, $allowedStatuses, true)) {
            $errors[] = 'Invalid application status.';
        } else {
            try {
                $check = $pdo->prepare(
                    'SELECT id FROM applications WHERE id = ?'
                );
                $check->execute([$applicationId]);

                if (!$check->fetch()) {
                    $errors[] = 'Application not found.';
                } else {
                    $update = $pdo->prepare(
                        'UPDATE applications SET status = ? WHERE id = ?'
                    );
                    $update->execute([$status, $applicationId]);

                    header(
                        'Location: ' . BASE_URL .
                        '/admin/applications.php?updated=1'
                    );
                    exit;
                }

            } catch (PDOException $e) {
                error_log($e->getMessage());
                $errors[] = 'Could not update application status.';
            }
        }
    }
}

// Fetch applications
try {

    $stmt = $pdo->query("
        SELECT
            a.id,
            a.full_name,
            a.email,
            a.phone,
            a.address,
            a.investment_budget,
            a.business_experience,
            a.message,
            a.status,
            a.created_at,
            f.name AS franchise_name,
            f.category AS franchise_category
        FROM applications a
        LEFT JOIN franchises f
            ON f.id = a.franchise_id
        ORDER BY a.created_at DESC
    ");

    $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log($e->getMessage());
    $errors[] = 'Could not load applications. Please check your database.';
}

function applicationStatusClass(string $status): string
{
    return match ($status) {
        'Approved' => 'status-approved',
        'Rejected' => 'status-rejected',
        'Under Review' => 'status-review',
        default => 'status-pending'
    };
}

require_once __DIR__ . '/../includes/header.php';
?>

<style>
.admin-applications {
    padding: 45px 0 70px;
    background: #f7f9f7;
    min-height: 70vh;
}

.admin-applications .page-heading {
    margin-bottom: 28px;
}

.admin-applications h1 {
    color: #173f35;
    font-size: 30px;
    margin-bottom: 8px;
}

.admin-applications .page-heading p {
    color: #748078;
    margin: 0;
}

.application-count {
    background: #fff;
    border: 1px solid #e8eee9;
    border-radius: 12px;
    padding: 20px 24px;
    margin-bottom: 22px;
    display: inline-block;
}

.application-count strong {
    display: block;
    font-size: 27px;
    color: #173f35;
}

.application-count span {
    font-size: 13px;
    color: #748078;
}

.application-table-card {
    background: #fff;
    border: 1px solid #e8eee9;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 8px 25px rgba(20, 55, 42, .04);
}

.application-table-scroll {
    overflow-x: auto;
}

.application-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1050px;
}

.application-table th {
    background: #f1f5f1;
    color: #52635a;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: .5px;
    padding: 16px;
    text-align: left;
    white-space: nowrap;
}

.application-table td {
    padding: 17px 16px;
    border-bottom: 1px solid #edf1ed;
    color: #526057;
    font-size: 13px;
    vertical-align: middle;
}

.application-table tr:last-child td {
    border-bottom: none;
}

.applicant-name {
    color: #173f35;
    font-weight: 700;
    font-size: 14px;
}

.applicant-contact {
    color: #7a867f;
    font-size: 12px;
    margin-top: 5px;
}

.franchise-name {
    color: #173f35;
    font-weight: 600;
}

.franchise-category {
    display: block;
    color: #89948d;
    font-size: 12px;
    margin-top: 4px;
}

.application-status {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 30px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.status-pending {
    background: #fff4dc;
    color: #a36b13;
}

.status-review {
    background: #e8f0ff;
    color: #4168a5;
}

.status-approved {
    background: #e4f5e9;
    color: #278044;
}

.status-rejected {
    background: #fdeaea;
    color: #b83b3b;
}

.application-update-form {
    display: flex;
    align-items: center;
    gap: 8px;
}

.application-update-form select {
    min-width: 125px;
    padding: 9px;
    border: 1px solid #dce5dd;
    border-radius: 7px;
    background: #fff;
    color: #34483c;
    font-size: 12px;
}

.application-update-form button {
    border: none;
    border-radius: 7px;
    background: #173f35;
    color: #fff;
    padding: 10px 13px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.application-update-form button:hover {
    background: #245b49;
}

.application-message {
    max-width: 220px;
    white-space: normal;
    line-height: 1.6;
}

.admin-alert {
    padding: 13px 17px;
    border-radius: 9px;
    margin-bottom: 18px;
    font-size: 13px;
}

.admin-alert.success {
    background: #e7f5eb;
    color: #287641;
}

.admin-alert.error {
    background: #fdecec;
    color: #ae3535;
}

.application-empty {
    text-align: center;
    padding: 55px 20px;
    color: #77847b;
}

.application-empty h3 {
    color: #173f35;
    margin-bottom: 8px;
}

@media (max-width: 600px) {
    .admin-applications {
        padding: 30px 0 50px;
    }

    .admin-applications h1 {
        font-size: 25px;
    }
}
</style>

<div class="admin-applications">
    <div class="container">

        <div class="page-heading">
            <h1>Manage Applications</h1>
            <p>Review applicants and manage their franchise application status.</p>
        </div>

        <?php if (isset($_GET['updated'])): ?>
            <div class="admin-alert success">
                Application status updated successfully.
            </div>
        <?php endif; ?>

        <?php foreach ($errors as $error): ?>
            <div class="admin-alert error">
                <?= e($error) ?>
            </div>
        <?php endforeach; ?>

        <div class="application-count">
            <strong><?= count($applications) ?></strong>
            <span>Total Applications</span>
        </div>

        <div class="application-table-card">

            <?php if (empty($applications)): ?>

                <div class="application-empty">
                    <h3>No Applications Yet</h3>
                    <p>Franchise applications will appear here when users apply.</p>
                </div>

            <?php else: ?>

                <div class="application-table-scroll">
                    <table class="application-table">

                        <thead>
                            <tr>
                                <th>Applicant</th>
                                <th>Franchise</th>
                                <th>Investment Budget</th>
                                <th>Experience</th>
                                <th>Message</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Update</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php foreach ($applications as $application): ?>

                            <tr>
                                <td>
                                    <div class="applicant-name">
                                        <?= e($application['full_name']) ?>
                                    </div>

                                    <div class="applicant-contact">
                                        <?= e($application['email']) ?><br>
                                        <?= e($application['phone']) ?>
                                    </div>
                                </td>

                                <td>
                                    <span class="franchise-name">
                                        <?= e($application['franchise_name'] ?? 'Franchise unavailable') ?>
                                    </span>

                                    <span class="franchise-category">
                                        <?= e($application['franchise_category'] ?? '') ?>
                                    </span>
                                </td>

                                <td>
                                    <?= e($application['investment_budget'] ?: 'Not provided') ?>
                                </td>

                                <td>
                                    <div class="application-message">
                                        <?= e($application['business_experience'] ?: 'Not provided') ?>
                                    </div>
                                </td>

                                <td>
                                    <div class="application-message">
                                        <?= e($application['message'] ?: 'No message') ?>
                                    </div>
                                </td>

                                <td>
                                    <?= e(date('d M Y', strtotime($application['created_at']))) ?>
                                </td>

                                <td>
                                    <span class="application-status <?= e(applicationStatusClass($application['status'])) ?>">
                                        <?= e($application['status']) ?>
                                    </span>
                                </td>

                                <td>
                                    <form method="POST" class="application-update-form">

                                        <?= csrfField() ?>

                                        <input
                                            type="hidden"
                                            name="application_id"
                                            value="<?= (int) $application['id'] ?>"
                                        >

                                        <select name="status" required>
                                            <?php foreach ($allowedStatuses as $status): ?>
                                                <option
                                                    value="<?= e($status) ?>"
                                                    <?= $application['status'] === $status ? 'selected' : '' ?>
                                                >
                                                    <?= e($status) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <button type="submit">Update</button>

                                    </form>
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
