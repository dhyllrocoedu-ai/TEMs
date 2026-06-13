<?php
$pageTitle = 'Clamping Request Details';
require_once __DIR__ . '/../../includes/auth.php';
requireModule('clamping');

$id = (int) ($_GET['id'] ?? 0);
$db = getDB();
$r = $db->prepare("
    SELECT cr.*, o.badge_number, o.user_id AS officer_user_id,
           u_r.full_name AS reviewer_name, u_a.full_name AS assigner_name
    FROM clamping_requests cr
    LEFT JOIN officers o ON cr.assigned_officer_id = o.id
    LEFT JOIN users u_r ON cr.reviewed_by = u_r.id
    LEFT JOIN officers o_a ON cr.assigned_officer_id = o_a.id
    LEFT JOIN users u_a ON o_a.user_id = u_a.id
    WHERE cr.id = ?
");
$r->execute([$id]);
$r = $r->fetch();
if (!$r) { flash('danger', 'Request not found.'); redirect('/modules/clamping/index.php'); }

$officers = $db->query("SELECT o.id, o.badge_number, u.full_name FROM officers o JOIN users u ON o.user_id = u.id ORDER BY u.full_name")->fetchAll();
$canWrite = moduleCanWrite('clamping');

$vehicleExists = $db->prepare("SELECT id FROM vehicles WHERE plate_number = ?");
$vehicleExists->execute([$r['plate_number']]);
$vehicleExists = (bool) $vehicleExists->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canWrite) {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'assign') {
            $officerId = (int) ($_POST['officer_id'] ?? 0);
            if ($officerId) {
                $db->prepare('UPDATE clamping_requests SET assigned_officer_id = ? WHERE id = ?')->execute([$officerId, $id]);
                auditLog('assign_officer', 'clamping', $id, null, ['officer_id' => $officerId]);
                flash('success', 'Officer assigned successfully.');
            }
        } elseif ($action === 'approve') {
            if ($r['status'] !== 'pending') {
                flash('warning', 'This request has already been processed.');
            } elseif (empty($r['assigned_officer_id'])) {
                flash('danger', 'An officer must be assigned before approving this request.');
                redirect('/modules/clamping/view.php?id=' . $id);
            } else {
                $violationTypeId = $db->prepare("SELECT id FROM violation_types WHERE code = 'CL01'");
                $violationTypeId->execute();
                $typeId = (int) $violationTypeId->fetchColumn();
                if (!$typeId) { flash('danger', 'CL01 violation type not found.'); redirect('/modules/clamping/index.php'); }

                $oL = getOfficerId($_SESSION['user_id']);
                if (!$oL) {
                    $oL = $db->query('SELECT id FROM officers LIMIT 1')->fetchColumn();
                }
                if (!$oL) { flash('danger', 'No officer profile available.'); redirect('/modules/clamping/index.php'); }

                $vehicle = $db->prepare("SELECT id, driver_id FROM vehicles WHERE plate_number = ?");
                $vehicle->execute([$r['plate_number']]);
                $vehicle = $vehicle->fetch();
                $driverId = null;
                $vehicleId = null;

                if ($vehicle) {
                    $driverId = (int) $vehicle['driver_id'];
                    $vehicleId = (int) $vehicle['id'];
                } else {
                    $db->prepare("INSERT INTO drivers (license_number, first_name, last_name, address, phone, license_type, license_expiry) VALUES (?,?,?,?,?,?,?)")->execute([
                        'TMP-' . strtoupper(substr(uniqid(), -8)),
                        'Unknown',
                        'Driver (' . $r['plate_number'] . ')',
                        $r['property_address'],
                        '—',
                        'Non-Professional',
                        date('Y-m-d', strtotime('+1 year')),
                    ]);
                    $driverId = (int) $db->lastInsertId();
                    $db->prepare("INSERT INTO vehicles (plate_number, driver_id, make, model, year, color, vehicle_type, registration_expiry) VALUES (?,?,?,?,?,?,?,?)")->execute([
                        $r['plate_number'],
                        $driverId,
                        'Unknown', 'Unknown', date('Y'), 'Unknown', 'Other',
                        date('Y-m-d', strtotime('+1 year')),
                    ]);
                    $vehicleId = (int) $db->lastInsertId();
                }

                $violationNumber = generateNumber('VIO');
                $fine = 1500.00;
                $db->prepare('INSERT INTO violations (violation_number, driver_id, vehicle_id, officer_id, violation_type_id, location, latitude, longitude, violation_date, description, fine_amount, status, notes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute([
                    $violationNumber, $driverId, $vehicleId, $oL, $typeId,
                    $r['property_address'], $r['latitude'], $r['longitude'],
                    date('Y-m-d H:i:s'),
                    'Clamping request #' . $r['request_number'] . ': ' . $r['reason'],
                    $fine, 'cited', 'Auto-generated from clamping request.',
                ]);
                $vid = (int) $db->lastInsertId();

                $citationNumber = generateNumber('CIT');
                $dueDate = date('Y-m-d', strtotime('+30 days'));
                $qrData = json_encode(['citation' => $citationNumber, 'violation' => $violationNumber, 'fine' => $fine]);
                $signature = hash('sha256', $citationNumber . $violationNumber . time());
                $db->prepare('INSERT INTO citations (citation_number, violation_id, qr_code, digital_signature, issued_at, due_date) VALUES (?,?,?,?,?,?)')->execute([
                    $citationNumber, $vid, $qrData, $signature, date('Y-m-d H:i:s'), $dueDate,
                ]);

                $db->prepare('UPDATE clamping_requests SET status=?, violation_id=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?')->execute([
                    'approved', $vid, $_SESSION['user_id'], $id,
                ]);

                auditLog('approve', 'clamping', $id, null, ['violation_id' => $vid, 'violation_number' => $violationNumber]);
                flash('success', "Request approved. Violation $violationNumber and citation $citationNumber generated.");
                redirect('/modules/clamping/view.php?id=' . $id);
            }
        } elseif ($action === 'reject') {
            $notes = trim($_POST['notes'] ?? '');
            if (!$notes) { flash('danger', 'Please provide a reason for rejection.'); redirect('/modules/clamping/view.php?id=' . $id); }
            $db->prepare('UPDATE clamping_requests SET status=?, notes=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?')->execute([
                'rejected', $notes, $_SESSION['user_id'], $id,
            ]);
            auditLog('reject', 'clamping', $id, null, ['notes' => $notes]);
            flash('success', 'Request rejected.');
            redirect('/modules/clamping/view.php?id=' . $id);
        } elseif ($action === 'resolve') {
            $db->prepare('UPDATE clamping_requests SET status=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?')->execute([
                'resolved', $_SESSION['user_id'], $id,
            ]);
            auditLog('resolve', 'clamping', $id);
            flash('success', 'Request marked as resolved.');
            redirect('/modules/clamping/view.php?id=' . $id);
        }
    } catch (PDOException $e) {
        flash('danger', 'Database error: ' . $e->getMessage());
    }
    redirect('/modules/clamping/view.php?id=' . $id);
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between mb-3 flex-wrap gap-2">
    <div>
        <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back</a>
        <?= statusBadge($r['status']) ?>
    </div>
    <div class="d-flex gap-2">
        <?php if ($canWrite && $r['status'] === 'pending'): ?>
        <?php $noOfficer = empty($r['assigned_officer_id']); ?>
        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#approveModal" <?= $noOfficer ? 'disabled' : '' ?>><i class="bi bi-check-lg"></i> Approve</button>
        <?php if ($noOfficer): ?><small class="text-danger d-block mt-1">Assign an officer before approving.</small><?php endif; ?>
        <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal"><i class="bi bi-x-lg"></i> Reject</button>
        <?php endif; ?>
        <?php if ($canWrite && $r['status'] === 'approved'): ?>
        <button class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#resolveModal"><i class="bi bi-check-circle"></i> Mark Resolved</button>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-7">
        <div class="card">
            <div class="card-header"><strong>Request Information</strong></div>
            <div class="card-body">
                <table class="table table-sm">
                    <tr><th style="width:140px">Request #</th><td><?= sanitize($r['request_number']) ?></td></tr>
                    <tr><th>Requester</th><td><?= sanitize($r['requester_name']) ?></td></tr>
                    <tr><th>Phone</th><td><?= sanitize($r['requester_phone'] ?? '—') ?></td></tr>
                    <tr><th>Email</th><td><?= sanitize($r['requester_email'] ?? '—') ?></td></tr>
                    <tr><th>Property Address</th><td><?= sanitize($r['property_address']) ?></td></tr>
                    <tr><th>Submitted</th><td><?= formatDateTime($r['created_at']) ?></td></tr>
                    <tr><th>Status</th><td><?= statusBadge($r['status']) ?></td></tr>
                    <?php if ($r['reviewed_at']): ?>
                    <tr><th>Reviewed</th><td><?= formatDateTime($r['reviewed_at']) ?> by <?= sanitize($r['reviewer_name'] ?? '—') ?></td></tr>
                    <?php endif; ?>
                    <?php if ($r['violation_id']): ?>
                    <tr><th>Violation</th><td><a href="<?= BASE_URL ?>/modules/violations/view.php?id=<?= $r['violation_id'] ?>">View Violation #<?= $r['violation_id'] ?></a></td></tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header"><strong>Vehicle Details</strong></div>
            <div class="card-body">
                <table class="table table-sm">
                    <tr><th style="width:140px">Plate Number</th><td><?= sanitize($r['plate_number']) ?></td></tr>
                    <tr><th>Description</th><td><?= sanitize($r['vehicle_description'] ?? '—') ?></td></tr>
                    <?php if ($r['latitude'] && $r['longitude']): ?>
                    <tr><th>GPS</th><td><?= sanitize($r['latitude']) ?>, <?= sanitize($r['longitude']) ?></td></tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header"><strong>Reason</strong></div>
            <div class="card-body">
                <p class="mb-0"><?= nl2br(sanitize($r['reason'])) ?></p>
            </div>
        </div>

        <?php if ($r['notes'] && $r['status'] === 'rejected'): ?>
        <div class="card mt-3 border-danger">
            <div class="card-header text-danger"><strong>Rejection Notes</strong></div>
            <div class="card-body">
                <p class="mb-0"><?= nl2br(sanitize($r['notes'])) ?></p>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="col-md-5">
        <?php if ($r['photo_path']): ?>
        <div class="card">
            <div class="card-header"><strong>Evidence Photo</strong></div>
            <div class="card-body text-center">
                <a href="<?= BASE_URL ?>/uploads/clamping/<?= rawurlencode($r['photo_path']) ?>" target="_blank">
                    <img src="<?= BASE_URL ?>/uploads/clamping/<?= rawurlencode($r['photo_path']) ?>" alt="Evidence photo" class="img-fluid rounded" style="max-height:300px">
                </a>
                <br><small class="text-muted">Click to enlarge</small>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($canWrite): ?>
        <div class="card mt-3">
            <div class="card-header"><strong>Assign Officer</strong></div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="assign">
                    <div class="mb-2">
                        <select name="officer_id" class="form-select" required>
                            <option value="">Select officer...</option>
                            <?php foreach ($officers as $of): ?>
                            <option value="<?= $of['id'] ?>" <?= $of['id'] === $r['assigned_officer_id'] ? 'selected' : '' ?>>
                                <?= sanitize($of['full_name'] . ' (' . $of['badge_number'] . ')') ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-sm btn-outline-primary">Assign</button>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($canWrite && $r['status'] === 'approved'): ?>
<div class="modal fade" id="resolveModal">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Resolution</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to mark this clamping request as <strong>resolved</strong>?</p>
                <p class="text-muted mb-0 small">This action confirms the issue has been addressed.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" class="d-inline">
                    <input type="hidden" name="action" value="resolve">
                    <button type="submit" class="btn btn-secondary"><i class="bi bi-check-circle"></i> Yes, Mark Resolved</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($canWrite && $r['status'] === 'pending'): ?>
<div class="modal fade" id="approveModal">
    <div class="modal-dialog"><form method="POST" class="modal-content">
        <input type="hidden" name="action" value="approve">
        <div class="modal-header"><h5 class="modal-title">Approve &amp; Auto-Generate Violation</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <p>Approving will:</p>
            <ul>
                <li>Create a <strong>CL01 - Illegal Parking on Private Property</strong> violation (₱1,500.00 fine)</li>
                <li>Generate a citation ticket</li>
                <?php if (!$vehicleExists): ?>
                <li>Auto-create a driver &amp; vehicle record for plate <strong><?= sanitize($r['plate_number']) ?></strong></li>
                <?php endif; ?>
                <li>Link the violation to this request</li>
            </ul>
            <p class="text-muted mb-0">The enforcer can update driver/vehicle details later from the violation page.</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-success"><i class="bi bi-check-lg"></i> Confirm &amp; Generate Violation</button>
        </div>
    </form></div>
</div>

<div class="modal fade" id="rejectModal">
    <div class="modal-dialog"><form method="POST" class="modal-content">
        <input type="hidden" name="action" value="reject">
        <div class="modal-header"><h5 class="modal-title">Reject Request</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="mb-3">
                <label class="form-label">Reason for rejection *</label>
                <textarea name="notes" class="form-control" rows="4" required></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-danger"><i class="bi bi-x-lg"></i> Reject Request</button>
        </div>
    </form></div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
