<?php
require_once __DIR__ . '/../includes/functions.php';

$message = '';
$requestNumber = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    $requesterName = trim($_POST['requester_name'] ?? '');
    $phone = trim($_POST['requester_phone'] ?? '');
    $email = trim($_POST['requester_email'] ?? '');
    $address = trim($_POST['property_address'] ?? '');
    $plate = strtoupper(trim($_POST['plate_number'] ?? ''));
    $vehicleDesc = trim($_POST['vehicle_description'] ?? '');
    $reason = trim($_POST['reason'] ?? '');
    $lat = $_POST['latitude'] ?? '';
    $lng = $_POST['longitude'] ?? '';

    if (!$requesterName) $errors[] = 'Your name is required.';
    if (!$address) $errors[] = 'Property address is required.';
    if (!$plate) $errors[] = 'Plate number is required.';
    if (!$reason) $errors[] = 'Please explain why clamping is needed.';

    $photoPath = '';
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = CLAMPING_UPLOAD_PATH;
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
            $errors[] = 'Photo must be JPG, PNG, GIF, or WebP.';
        } elseif ($_FILES['photo']['size'] > 10 * 1024 * 1024) {
            $errors[] = 'Photo exceeds 10MB limit.';
        } else {
            $photoPath = 'CLQ-' . date('Ymd') . '-' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . $photoPath);
        }
    } else {
        $errors[] = 'Photo of the illegally parked vehicle is required.';
    }

    if (empty($errors)) {
        $db = getDB();
        $number = 'CLQ-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
        $stmt = $db->prepare('INSERT INTO clamping_requests (request_number, requester_name, requester_phone, requester_email, property_address, plate_number, vehicle_description, reason, photo_path, latitude, longitude, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([
            $number, $requesterName, $phone ?: null, $email ?: null,
            $address, $plate, $vehicleDesc ?: null, $reason,
            $photoPath, $lat ?: null, $lng ?: null, 'pending',
        ]);
        $requestNumber = $number;
        $message = 'Your clamping request has been submitted successfully.';
    } else {
        $message = implode('<br>', $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Vehicle Clamping - <?= APP_SHORT ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <span class="navbar-brand"><i class="bi bi-shield-check"></i> <?= APP_SHORT ?> — Request Clamping</span>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/portal/index.php" class="btn btn-sm btn-outline-light"><i class="bi bi-search"></i> Lookup / Appeal</a>
            <a href="<?= BASE_URL ?>/index.php" class="btn btn-sm btn-outline-light">Staff Login</a>
        </div>
    </div>
</nav>
<div class="container py-5">
    <div class="d-flex justify-content-start mb-3">
        <a href="<?= BASE_URL ?>/index.php" class="btn btn-dark" style="height:3rem;width:9rem;border-radius:1rem;display:flex;align-items:center;justify-content:center;font-size:1rem"><i class="bi bi-house"></i> Back to Home</a>
    </div>
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <?php if ($message): ?>
            <div class="alert alert-<?= $requestNumber ? 'success' : 'danger' ?>">
                <?= $message ?>
                <?php if ($requestNumber): ?>
                <br><strong>Request Number:</strong> <?= sanitize($requestNumber) ?>
                <br><small class="text-muted">Please save this number for future reference.</small>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if (!$requestNumber): ?>
            <div class="card">
                <div class="card-header"><strong><i class="bi bi-lock"></i> Request Vehicle Clamping</strong></div>
                <div class="card-body">
                    <p class="text-muted">Use this form to request clamping of a vehicle illegally parked inside your private property. All fields marked with * are required.</p>
                    <form method="POST" enctype="multipart/form-data">
                        <h6 class="text-secondary border-bottom pb-2">Your Information</h6>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Your Full Name *</label>
                                <input type="text" name="requester_name" class="form-control" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Phone</label>
                                <input type="tel" name="requester_phone" class="form-control" placeholder="09XX-XXX-XXXX">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="requester_email" class="form-control" placeholder="you@email.com">
                            </div>
                        </div>

                        <h6 class="text-secondary border-bottom pb-2">Property &amp; Vehicle Details</h6>
                        <div class="row g-3 mb-3">
                            <div class="col-md-12">
                                <label class="form-label">Property Address *</label>
                                <input type="text" name="property_address" class="form-control" placeholder="House/Unit No., Street, Barangay, City" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Plate Number *</label>
                                <input type="text" name="plate_number" class="form-control" placeholder="ABC 1234" required>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label">Vehicle Description</label>
                                <input type="text" name="vehicle_description" class="form-control" placeholder="e.g. Toyota Vios, White">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Latitude</label>
                                <input type="text" name="latitude" class="form-control" id="lat" placeholder="14.5995">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Longitude</label>
                                <input type="text" name="longitude" class="form-control" id="lng" placeholder="120.9842">
                            </div>
                            <div class="col-12">
                                <button type="button" class="btn btn-sm btn-outline-info" onclick="getLocation()"><i class="bi bi-geo-alt"></i> Use Current GPS</button>
                            </div>
                        </div>

                        <h6 class="text-secondary border-bottom pb-2">Reason &amp; Evidence</h6>
                        <div class="row g-3 mb-3">
                            <div class="col-12">
                                <label class="form-label">Reason for Clamping Request *</label>
                                <textarea name="reason" class="form-control" rows="4" placeholder="Describe the situation — e.g. vehicle has been parked on driveway for several days, blocking access, owner uncontactable..." required></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Photo Evidence *</label>
                                <input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp" required>
                                <small class="text-muted">Upload a clear photo of the vehicle on your property. Max 10MB. JPG, PNG, GIF, WebP only.</small>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-warning btn-lg"><i class="bi bi-lock"></i> Submit Clamping Request</button>
                        </div>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
function getLocation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function(p) {
            document.getElementById('lat').value = p.coords.latitude.toFixed(6);
            document.getElementById('lng').value = p.coords.longitude.toFixed(6);
        });
    }
}
</script>
</body>
</html>
