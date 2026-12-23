
<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Manage Users | Franchise Nepal';

$user = currentUser();

if (!$user || ($user['role'] ?? '') !== 'admin') {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$pdo = db();

$errors = [];
$users = [];

// Update user status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['user_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($id <= 0) {
        $errors[] = 'Invalid user selected.';
    } elseif ($id === (int) $user['id']) {
        $errors[] = 'You cannot change your own account status.';
    } elseif (!in_array($action, ['activate', 'deactivate'], true)) {
        $errors[] = 'Invalid action.';
    } else {
        try {
            $status = $action === 'activate' ? 'active' : 'inactive';

            $stmt = $pdo->prepare(
                "UPDATE users
                 SET status = ?
                 WHERE id = ? AND role = 'user'"
            );

            $stmt->execute([$status, $id]);

            if ($stmt->rowCount() > 0) {
                header(
                    'Location: ' . BASE_URL .
                    '/admin/users.php?updated=1'
                );
                exit;
            }

            $errors[] = 'User was not found or their status was unchanged.';

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'Unable to update user status.';
        }
    }
}

// Load registered users
try {
    $stmt = $pdo->query(
        "SELECT id, name, email, phone, role, status, created_at
         FROM users
         ORDER BY id DESC"
    );

    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log($e->getMessage());
    $errors[] = 'Could not load registered users.';
}

$totalUsers = count($users);

$activeUsers = count(array_filter(
    $users,
    fn($member) => $member['role'] === 'user' &&
                   $member['status'] === 'active'
));

$inactiveUsers = count(array_filter(
    $users,
    fn($member) => $member['role'] === 'user' &&
                   $member['status'] === 'inactive'
));

require_once __DIR__ . '/../includes/header.php';
?>

<style>
.admin-users {
    background: #f7f9f7;
    min-height: 75vh;
    padding: 45px 0 75px;
}

.admin-users h1,
.admin-users h2 {
    color: #173f35;
}

.users-heading {
    margin-bottom: 28px;
}

.users-heading h1 {
    font-size: 30px;
    margin: 0 0 8px;
}

.users-heading p {
    color: #748078;
    margin: 0;
}

.users-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 28px;
}

.users-stat-card {
    background: #fff;
    border: 1px solid #e7eee8;
    border-radius: 13px;
    padding: 21px 23px;
}

.users-stat-card strong {
    display: block;
    font-size: 27px;
    color: #173f35;
}

.users-stat-card span {
    color: #78857d;
    font-size: 13px;
}

.users-table-card {
    background: #fff;
    border: 1px solid #e7eee8;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 7px 25px rgba(20, 55, 42, .035);
}

.users-table-heading {
    padding: 23px 25px;
    border-bottom: 1px solid #edf1ed;
}

.users-table-heading h2 {
    margin: 0;
    font-size: 20px;
}

.users-table-scroll {
    overflow-x: auto;
}

.users-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

.users-table th {
    background: #f2f6f2;
    color: #58675e;
    text-align: left;
    text-transform: uppercase;
    letter-spacing: .4px;
    font-size: 11px;
    padding: 15px;
    white-space: nowrap;
}

.users-table td {
    padding: 16px 15px;
    border-bottom: 1px solid #edf1ed;
    color: #536158;
    font-size: 13px;
    vertical-align: middle;
}

.users-table tr:last-child td {
    border-bottom: none;
}

.user-name {
    color: #173f35;
    font-weight: 700;
}

.user-email {
    color: #7c8980;
    font-size: 12px;
    margin-top: 4px;
}

.user-role,
.user-status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 30px;
    font-size: 11px;
    font-weight: 700;
    text-transform: capitalize;
}

.user-role.admin {
    background: #fff2dc;
    color: #a36b13;
}

.user-role.user {
    background: #e9f1ec;
    color: #356c50;
}

.user-status.active {
    background: #e5f5e9;
    color: #287b43;
}

.user-status.inactive {
    background: #f1eeee;
    color: #777;
}

.user-action-form button {
    border: none;
    border-radius: 7px;
    padding: 9px 13px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.user-action-form .deactivate-btn {
    background: #fff1e5;
    color: #a45b19;
}

.user-action-form .activate-btn {
    background: #e5f5e9;
    color: #287b43;
}

.user-action-form button:hover {
    filter: brightness(.96);
}

.admin-account-label {
    color: #9a7a42;
    font-size: 12px;
    font-weight: 600;
}

.users-alert {
    padding: 13px 16px;
    border-radius: 9px;
    margin-bottom: 17px;
    font-size: 13px;
}

.users-alert.success {
    background: #e6f5e9;
    color: #287b43;
}

.users-alert.error {
    background: #fdeaea;
    color: #b83b3b;
}

.users-empty {
    padding: 45px 20px;
    text-align: center;
    color: #78857d;
}

@media(max-width: 700px) {
    .users-stats {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .users-heading h1 {
        font-size: 25px;
    }
}
</style>

<div class="admin-users">
    <div class="container">

        <div class="users-heading">
            <h1>Manage Users</h1>
            <p>View registered members and manage their account access.</p>
        </div>

        <?php if (isset($_GET['updated'])): ?>
            <div class="users-alert success">
                User status updated successfully.
            </div>
        <?php endif; ?>

        <?php foreach ($errors as $error): ?>
            <div class="users-alert error">
                <?= e($error) ?>
            </div>
        <?php endforeach; ?>

        <div class="users-stats">

            <div class="users-stat-card">
                <strong><?= $totalUsers ?></strong>
                <span>Total Accounts</span>
            </div>

            <div class="users-stat-card">
                <strong><?= $activeUsers ?></strong>
                <span>Active Members</span>
            </div>

            <div class="users-stat-card">
                <strong><?= $inactiveUsers ?></strong>
                <span>Inactive Members</span>
            </div>

        </div>

        <div class="users-table-card">

            <div class="users-table-heading">
                <h2>Registered Accounts</h2>
            </div>

            <?php if (empty($users)): ?>

                <div class="users-empty">
                    No registered users found.
                </div>

            <?php else: ?>

                <div class="users-table-scroll">
                    <table class="users-table">

                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Member</th>
                                <th>Phone</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Registered</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php foreach ($users as $member): ?>

                            <tr>
                                <td><?= (int) $member['id'] ?></td>

                                <td>
                                    <div class="user-name">
                                        <?= e($member['name']) ?>
                                    </div>

                                    <div class="user-email">
                                        <?= e($member['email']) ?>
                                    </div>
                                </td>

                                <td>
                                    <?= e($member['phone'] ?: '—') ?>
                                </td>

                                <td>
                                    <span class="user-role <?= e($member['role']) ?>">
                                        <?= e(ucfirst($member['role'])) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="user-status <?= e($member['status']) ?>">
                                        <?= e(ucfirst($member['status'])) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= e(date('d M Y', strtotime($member['created_at']))) ?>
                                </td>

                                <td>
                                    <?php if ($member['role'] === 'user'): ?>

                                        <form
                                            method="POST"
                                            class="user-action-form"
                                            onsubmit="return confirm('Are you sure you want to change this account status?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="user_id"
                                                value="<?= (int) $member['id'] ?>"
                                            >

                                            <?php if ($member['status'] === 'active'): ?>

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="deactivate"
                                                >

                                                <button
                                                    type="submit"
                                                    class="deactivate-btn"
                                                >
                                                    Deactivate
                                                </button>

                                            <?php else: ?>

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="activate"
                                                >

                                                <button
                                                    type="submit"
                                                    class="activate-btn"
                                                >
                                                    Activate
                                                </button>

                                            <?php endif; ?>

                                        </form>

                                    <?php else: ?>

                                        <span class="admin-account-label">
                                            Admin Account
                                        </span>

                                    <?php endif; ?>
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
