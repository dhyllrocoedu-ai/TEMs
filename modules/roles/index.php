<?php
$pageTitle = 'Roles & Access';
require_once __DIR__ . '/../../includes/auth.php';
requirePermission('roles');

$db = getDB();
$roles = $db->query("SELECT * FROM roles WHERE name != 'citizen' ORDER BY id")->fetchAll();

$roleLabels = [
    'administrator'    => 'Administrator',
    'traffic_enforcer' => 'Traffic Enforcer',
    'supervisor'       => 'Supervisor',
    'cashier'          => 'Cashier',
    'front_desk'       => 'Front Desk',
];

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-4">
    <p class="text-muted mb-0">Assign staff to roles via <a href="<?= BASE_URL ?>/modules/users/index.php">User Management</a>. Each role has fixed access based on office workflow.</p>
</div>

<div class="row g-4">
<?php foreach ($roles as $role):
    $perms = json_decode($role['permissions'], true) ?: [];
    $defined = ROLE_PERMISSIONS[$role['name']] ?? $perms;
?>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong><?= sanitize($roleLabels[$role['name']] ?? ucfirst(str_replace('_', ' ', $role['name']))) ?></strong>
                <span class="badge bg-secondary"><?= count($perms) ?> permissions</span>
            </div>
            <div class="card-body">
                <p class="small text-muted"><?= sanitize($role['description']) ?></p>
                <div class="d-flex flex-wrap gap-1">
                <?php foreach ($defined as $p): ?>
                    <span class="badge bg-light text-dark border"><?= sanitize(str_replace('_', ' ', $p)) ?></span>
                <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>
</div>

<div class="card mt-4">
    <div class="card-header"><strong>Quick reference</strong></div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead><tr><th>Role</th><th>Can do</th><th>Cannot do</th></tr></thead>
            <tbody>
                <tr>
                    <td><strong>Administrator</strong></td>
                    <td>Monitor all activity, manage users &amp; roles, reports, audit, appeals (adjust fines)</td>
                    <td>Add drivers, violations, citations, evidence, or process payments</td>
                </tr>
                <tr>
                    <td><strong>Enforcer</strong></td>
                    <td>Drivers, vehicles, violations, citations, evidence, GPS</td>
                    <td>Payments, appeals review, user management</td>
                </tr>
                <tr>
                    <td><strong>Supervisor</strong></td>
                    <td>Same as enforcer + appeals &amp; fine adjustment + reports</td>
                    <td>User management, payments</td>
                </tr>
                <tr>
                    <td><strong>Cashier</strong></td>
                    <td>All payments, receipts, view records for lookup</td>
                    <td>Create violations, edit enforcement data</td>
                </tr>
                <tr>
                    <td><strong>Front Desk</strong></td>
                    <td>Search by citation, plate, owner; follow-up notes</td>
                    <td>Create records, process payments (refer to cashier)</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
