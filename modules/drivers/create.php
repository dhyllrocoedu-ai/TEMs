<?php
$pageTitle = 'Add Driver';
require_once __DIR__ . '/../../includes/auth.php';
requireModuleWrite('drivers');

$db = getDB();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'license_number' => trim($_POST['license_number'] ?? ''),
        'first_name'     => trim($_POST['first_name'] ?? ''),
        'last_name'      => trim($_POST['last_name'] ?? ''),
        'middle_name'    => trim($_POST['middle_name'] ?? ''),
        'date_of_birth'  => $_POST['date_of_birth'] ?: null,
        'address'        => trim($_POST['address'] ?? ''),
        'phone'          => trim($_POST['phone'] ?? ''),
        'email'          => trim($_POST['email'] ?? ''),
        'license_type'   => trim($_POST['license_type'] ?? ''),
        'license_expiry' => $_POST['license_expiry'] ?: null,
        'status'         => $_POST['status'] ?? 'active',
    ];
    if (!$data['license_number'] || !$data['first_name'] || !$data['last_name']) {
        $errors[] = 'License number, first name, and last name are required.';
    } else {
        try {
            $stmt = $db->prepare('INSERT INTO drivers (license_number, first_name, last_name, middle_name, date_of_birth, address, phone, email, license_type, license_expiry, status) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute(array_values($data));
            $id = (int) $db->lastInsertId();
            auditLog('create', 'drivers', $id, null, $data);
            flash('success', 'Driver added successfully.');
            redirect('/modules/drivers/view.php?id=' . $id);
        } catch (PDOException $e) {
            $errors[] = str_contains($e->getMessage(), 'Duplicate') ? 'License number already exists.' : 'Error saving driver.';
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= sanitize($e) ?></div><?php endforeach; ?>
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">License Number *</label>
                            <input type="text" name="license_number" class="form-control" required value="<?= sanitize($_POST['license_number'] ?? '') ?>"></div>
                        <div class="col-md-6"><label class="form-label">Status</label>
                            <select name="status" class="form-select"><option value="active">Active</option><option value="suspended">Suspended</option><option value="revoked">Revoked</option></select></div>
                        <div class="col-md-4"><label class="form-label">First Name *</label><input type="text" name="first_name" class="form-control" required value="<?= sanitize($_POST['first_name'] ?? '') ?>"></div>
                        <div class="col-md-4"><label class="form-label">Middle Name</label><input type="text" name="middle_name" class="form-control" value="<?= sanitize($_POST['middle_name'] ?? '') ?>"></div>
                        <div class="col-md-4"><label class="form-label">Last Name *</label><input type="text" name="last_name" class="form-control" required value="<?= sanitize($_POST['last_name'] ?? '') ?>"></div>
                        <div class="col-md-4"><label class="form-label">Date of Birth</label><input type="date" name="date_of_birth" class="form-control" value="<?= sanitize($_POST['date_of_birth'] ?? '') ?>"></div>
                        <div class="col-md-4"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?= sanitize($_POST['phone'] ?? '') ?>"></div>
                        <div class="col-md-4"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= sanitize($_POST['email'] ?? '') ?>"></div>
                        <div class="col-md-6"><label class="form-label">License Type</label><input type="text" name="license_type" class="form-control" placeholder="Professional / Non-Professional" value="<?= sanitize($_POST['license_type'] ?? '') ?>"></div>
                        <div class="col-md-6"><label class="form-label">License Expiry</label><input type="date" name="license_expiry" class="form-control" value="<?= sanitize($_POST['license_expiry'] ?? '') ?>"></div>
                        <div class="col-12"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"><?= sanitize($_POST['address'] ?? '') ?></textarea></div>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">Save Driver</button>
                        <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
