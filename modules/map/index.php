<?php
$pageTitle = 'Real-Time GPS Tracking';
require_once __DIR__ . '/../../includes/auth.php';
requireModule('map');

$canUpdateLocation = (bool) getOfficerId((int) $_SESSION['user_id']) && (hasPermission('gps') || moduleCanWrite('map'));

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="gps-page">
    <div class="gps-page-header mb-4">
        <div class="d-flex align-items-start gap-3">
            <div class="gps-page-icon"><i class="bi bi-geo-alt-fill"></i></div>
            <div>
                <h4 class="fw-bold mb-1">Real-Time GPS Tracking</h4>
                <p class="text-muted mb-0">Live tracking of traffic enforcement operations across the area.</p>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="gps-stat-card">
                <div class="gps-stat-icon bg-success-subtle text-success"><i class="bi bi-person-check-fill"></i></div>
                <div>
                    <div class="gps-stat-label">Active Officers</div>
                    <div class="gps-stat-value" id="statActiveOfficers">0</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="gps-stat-card">
                <div class="gps-stat-icon bg-primary-subtle text-primary"><i class="bi bi-exclamation-triangle-fill"></i></div>
                <div>
                    <div class="gps-stat-label">Violations on Map</div>
                    <div class="gps-stat-value" id="statViolations">0</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="gps-stat-card">
                <div class="gps-stat-icon bg-warning-subtle text-warning"><i class="bi bi-clock-fill"></i></div>
                <div>
                    <div class="gps-stat-label">Last Update</div>
                    <div class="gps-stat-value gps-stat-time" id="statLastUpdate">—</div>
                </div>
            </div>
        </div>
    </div>

    <div class="gps-toolbar card mb-3">
        <div class="card-body py-2 px-3">
            <div class="row g-2 align-items-center">
                <div class="col-lg-3">
                    <input type="text" id="officerSearch" class="form-control form-control-sm" placeholder="Search officer...">
                </div>
                <div class="col-lg-2">
                    <select id="statusFilter" class="form-select form-select-sm">
                        <option value="all">All Status</option>
                        <option value="online">Online</option>
                        <option value="offline">Offline</option>
                        <option value="break">On Break</option>
                    </select>
                </div>
                <div class="col-lg-3 d-flex align-items-center gap-2">
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" id="autoRefresh" checked>
                        <label class="form-check-label small" for="autoRefresh">Auto Refresh (5s)</label>
                    </div>
                    <button type="button" class="btn btn-sm btn-primary" id="refreshBtn">Refresh Now</button>
                </div>
                <div class="col-lg-4 d-flex flex-wrap gap-2 justify-content-lg-end">
                    <span class="badge bg-light text-dark border align-self-center" id="viewModeLabel">2D Map</span>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="basemapToggle" title="Satellite (2D only)">
                        <i class="bi bi-layers"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark" id="toggle3dBtn" title="Switch to 3D buildings view">
                        <i class="bi bi-badge-3d"></i> 3D View
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="myLocationBtn">
                        <i class="bi bi-crosshair"></i> My GPS
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="card gps-tracking-card">
        <div class="card-body p-0">
            <div class="gps-tracking-grid">
                <div class="gps-map-wrap">
                    <div class="map-shell" id="mapShell">
                        <div id="map2d"></div>
                        <div id="map3d" class="d-none"></div>
                    </div>
                    <div class="map-legend">
                        <div class="map-legend-title">Legend</div>
                        <div><span class="legend-dot legend-online"></span> Online</div>
                        <div><span class="legend-dot legend-offline"></span> Offline</div>
                        <div><span class="legend-dot legend-break"></span> On Break</div>
                        <div><span class="legend-dot legend-violation"></span> Violation</div>
                    </div>
                </div>
                <div class="gps-officers-panel">
                    <div class="gps-officers-header">
                        <strong>Active Officers</strong>
                        <span class="badge rounded-pill bg-primary" id="officerCountBadge">0</span>
                    </div>
                    <div class="gps-officers-list" id="officerList">
                        <div class="officer-empty text-muted">Loading...</div>
                    </div>
                    <div class="gps-my-location">
                        <div class="small fw-semibold mb-1">Your GPS</div>
                        <div class="small"><span class="text-muted">Coords:</span> <span id="myCoord">—</span></div>
                        <div class="small"><span class="text-muted">Accuracy:</span> <span id="myAccuracy">—</span> <span class="text-muted">(max 50m)</span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$extraHead = '
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<link rel="stylesheet" href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css">
';

$mapConfig = json_encode([
    'apiUrl' => BASE_URL . '/modules/map/api.php',
    'updateUrl' => BASE_URL . '/modules/map/update_location.php',
    'baseUrl' => BASE_URL,
    'canUpdateLocation' => $canUpdateLocation,
], JSON_UNESCAPED_SLASHES);

$extraScripts = '
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
<script>window.TEMS_MAP_CONFIG = ' . $mapConfig . ';</script>
<script src="' . BASE_URL . '/assets/js/map-dashboard.js"></script>
';

require_once __DIR__ . '/../../includes/footer.php';
