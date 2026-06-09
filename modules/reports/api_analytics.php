<?php
/**
 * TEM Analytics API - Phase 4
 * 
 * Provides dashboard analytics data for charts
 */

require_once __DIR__ . '/../../includes/init.php';

header('Content-Type: application/json');

// Require authentication
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Require reports permission
if (!hasPermission('reports') && !hasPermission('dashboard')) {
    echo json_encode(['success' => false, 'message' => 'Permission denied']);
    exit;
}

$action = $_GET['action'] ?? 'dashboard';

switch ($action) {
    case 'dashboard':
        echo json_encode(getDashboardAnalytics());
        break;
    
    case 'violations_by_type':
        echo json_encode(getViolationsByType());
        break;
    
    case 'citations_trend':
        echo json_encode(getCitationsTrend());
        break;
    
    case 'payment_status':
        echo json_encode(getPaymentStatus());
        break;
    
    case 'officer_activity':
        echo json_encode(getOfficerActivity());
        break;
    
    case 'revenue_summary':
        echo json_encode(getRevenueSummary());
        break;
    
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

/**
 * Get complete dashboard analytics
 */
function getDashboardAnalytics() {
    global $conn;
    
    $data = [
        'success' => true,
        'violationsByType' => getViolationsByTypeData(),
        'citationsTrend' => getCitationsTrendData(),
        'paymentStatus' => getPaymentStatusData(),
        'kpi' => getKpiData(),
        'topViolations' => getTopViolations(),
        'recentActivity' => getRecentActivity()
    ];
    
    return $data;
}

/**
 * Get violations grouped by type
 */
function getViolationsByTypeData() {
    global $conn;
    
    $sql = "SELECT v.description as type, COUNT(c.id) as count 
            FROM citations c 
            JOIN violations v ON c.violation_id = v.id 
            WHERE c.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY v.id, v.description 
            ORDER BY count DESC 
            LIMIT 8";
    
    $result = $conn->query($sql);
    
    $labels = [];
    $values = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            // Truncate long descriptions
            $label = strlen($row['type']) > 20 ? substr($row['type'], 0, 20) . '...' : $row['type'];
            $labels[] = $label;
            $values[] = (int)$row['count'];
        }
    }
    
    // If no data, provide sample structure
    if (empty($labels)) {
        $labels = ['No Data'];
        $values = [0];
    }
    
    return [
        'labels' => $labels,
        'values' => $values
    ];
}

/**
 * Get citations trend over last 7 days
 */
function getCitationsTrendData() {
    global $conn;
    
    $labels = [];
    $values = [];
    
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $dayLabel = date('D', strtotime($date));
        $labels[] = $dayLabel;
        
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM citations WHERE DATE(created_at) = ?");
        $stmt->bind_param('s', $date);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $values[] = (int)($row['count'] ?? 0);
        $stmt->close();
    }
    
    return [
        'labels' => $labels,
        'values' => $values
    ];
}

/**
 * Get payment status breakdown
 */
function getPaymentStatusData() {
    global $conn;
    
    $sql = "SELECT 
                SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'overdue' THEN 1 ELSE 0 END) as overdue,
                COUNT(*) as total
            FROM citations";
    
    $result = $conn->query($sql);
    
    if ($result && $row = $result->fetch_assoc()) {
        return [
            'labels' => ['Paid', 'Pending', 'Overdue'],
            'values' => [
                (int)($row['paid'] ?? 0),
                (int)($row['pending'] ?? 0),
                (int)($row['overdue'] ?? 0)
            ],
            'total' => (int)($row['total'] ?? 0)
        ];
    }
    
    return [
        'labels' => ['Paid', 'Pending', 'Overdue'],
        'values' => [0, 0, 0],
        'total' => 0
    ];
}

/**
 * Get KPI summary data
 */
function getKpiData() {
    global $conn;
    
    // Today's violations
    $todayViolations = $conn->query("SELECT COUNT(*) as count FROM citations WHERE DATE(created_at) = CURDATE()");
    $todayCount = $todayViolations->fetch_assoc()['count'] ?? 0;
    
    // Total pending payments
    $pendingPayments = $conn->query("SELECT COUNT(*) as count FROM citations WHERE status = 'pending'");
    $pendingCount = $pendingPayments->fetch_assoc()['count'] ?? 0;
    
    // Total revenue this month
    $revenueResult = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
    $revenue = $revenueResult->fetch_assoc()['total'] ?? 0;
    
    // Active officers (logged in today)
    $activeOfficers = $conn->query("SELECT COUNT(DISTINCT user_id) as count FROM officer_gps_locations WHERE DATE(updated_at) = CURDATE()");
    $officerCount = $activeOfficers->fetch_assoc()['count'] ?? 0;
    
    // Pending appeals
    $pendingAppeals = $conn->query("SELECT COUNT(*) as count FROM appeals WHERE status = 'pending'");
    $appealCount = $pendingAppeals->fetch_assoc()['count'] ?? 0;
    
    return [
        'todayViolations' => (int)$todayCount,
        'pendingPayments' => (int)$pendingCount,
        'monthlyRevenue' => (float)$revenue,
        'activeOfficers' => (int)$officerCount,
        'pendingAppeals' => (int)$appealCount
    ];
}

/**
 * Get top violations this month
 */
function getTopViolations() {
    global $conn;
    
    $sql = "SELECT v.description, v.code, COUNT(c.id) as count,
                   COALESCE(SUM(v.fine_amount), 0) as total_fines
            FROM citations c
            JOIN violations v ON c.violation_id = v.id
            WHERE MONTH(c.created_at) = MONTH(CURDATE()) 
              AND YEAR(c.created_at) = YEAR(CURDATE())
            GROUP BY v.id, v.description, v.code
            ORDER BY count DESC
            LIMIT 5";
    
    $result = $conn->query($sql);
    $topViolations = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $topViolations[] = [
                'description' => $row['description'],
                'code' => $row['code'],
                'count' => (int)$row['count'],
                'total_fines' => (float)$row['total_fines']
            ];
        }
    }
    
    return $topViolations;
}

/**
 * Get recent activity feed
 */
function getRecentActivity() {
    global $conn;
    
    $sql = "(SELECT 'citation' as type, c.id, c.citation_number as reference, 
                    c.created_at as timestamp, u.full_name as user_name,
                    CONCAT('Citation #', c.citation_number, ' issued') as description
             FROM citations c
             LEFT JOIN users u ON c.officer_id = u.id
             ORDER BY c.created_at DESC LIMIT 5)
            UNION ALL
            (SELECT 'payment' as type, p.id, p.receipt_number as reference,
                    p.created_at as timestamp, u.full_name as user_name,
                    CONCAT('Payment of ₱', FORMAT(p.amount, 2), ' received') as description
             FROM payments p
             LEFT JOIN users u ON p.processed_by = u.id
             ORDER BY p.created_at DESC LIMIT 5)
            UNION ALL
            (SELECT 'appeal' as type, a.id, a.id as reference,
                    a.created_at as timestamp, u.full_name as user_name,
                    CONCAT('Appeal filed for citation #', c.citation_number) as description
             FROM appeals a
             LEFT JOIN citations c ON a.citation_id = c.id
             LEFT JOIN users u ON a.citizen_id = u.id
             ORDER BY a.created_at DESC LIMIT 5)
            ORDER BY timestamp DESC LIMIT 10";
    
    $result = $conn->query($sql);
    $activity = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $activity[] = [
                'type' => $row['type'],
                'id' => (int)$row['id'],
                'reference' => $row['reference'],
                'timestamp' => $row['timestamp'],
                'user_name' => $row['user_name'] ?? 'System',
                'description' => $row['description']
            ];
        }
    }
    
    return $activity;
}

/**
 * Get violations by type (standalone)
 */
function getViolationsByType() {
    return [
        'success' => true,
        'data' => getViolationsByTypeData()
    ];
}

/**
 * Get citations trend (standalone)
 */
function getCitationsTrend() {
    return [
        'success' => true,
        'data' => getCitationsTrendData()
    ];
}

/**
 * Get payment status (standalone)
 */
function getPaymentStatus() {
    return [
        'success' => true,
        'data' => getPaymentStatusData()
    ];
}

/**
 * Get officer activity stats
 */
function getOfficerActivity() {
    global $conn;
    
    $sql = "SELECT u.full_name, u.username,
                   COUNT(c.id) as citations_issued,
                   MAX(c.created_at) as last_citation,
                   (SELECT COUNT(*) FROM officer_gps_locations g 
                    WHERE g.user_id = u.id AND DATE(g.updated_at) = CURDATE()) as gps_pings
            FROM users u
            LEFT JOIN citations c ON u.id = c.officer_id 
                AND MONTH(c.created_at) = MONTH(CURDATE())
                AND YEAR(c.created_at) = YEAR(CURDATE())
            WHERE u.role = 'enforcer'
            GROUP BY u.id, u.full_name, u.username
            ORDER BY citations_issued DESC";
    
    $result = $conn->query($sql);
    $officers = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $officers[] = [
                'name' => $row['full_name'],
                'username' => $row['username'],
                'citations_issued' => (int)$row['citations_issued'],
                'last_citation' => $row['last_citation'],
                'gps_pings_today' => (int)$row['gps_pings']
            ];
        }
    }
    
    return [
        'success' => true,
        'data' => $officers
    ];
}

/**
 * Get revenue summary
 */
function getRevenueSummary() {
    global $conn;
    
    // This month
    $thisMonth = $conn->query("SELECT COALESCE(SUM(amount), 0) as total, COUNT(*) as count 
                                FROM payments 
                                WHERE MONTH(created_at) = MONTH(CURDATE()) 
                                  AND YEAR(created_at) = YEAR(CURDATE())");
    $thisMonthData = $thisMonth->fetch_assoc();
    
    // Last month
    $lastMonth = $conn->query("SELECT COALESCE(SUM(amount), 0) as total, COUNT(*) as count 
                                FROM payments 
                                WHERE MONTH(created_at) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) 
                                  AND YEAR(created_at) = YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))");
    $lastMonthData = $lastMonth->fetch_assoc();
    
    // This year
    $thisYear = $conn->query("SELECT COALESCE(SUM(amount), 0) as total, COUNT(*) as count 
                               FROM payments 
                               WHERE YEAR(created_at) = YEAR(CURDATE())");
    $thisYearData = $thisYear->fetch_assoc();
    
    // Calculate growth
    $growth = 0;
    if ($lastMonthData['total'] > 0) {
        $growth = (($thisMonthData['total'] - $lastMonthData['total']) / $lastMonthData['total']) * 100;
    }
    
    // Monthly trend for the year
    $monthlyTrend = [];
    $trendResult = $conn->query("SELECT MONTH(created_at) as month, 
                                         COALESCE(SUM(amount), 0) as total,
                                         COUNT(*) as count
                                  FROM payments 
                                  WHERE YEAR(created_at) = YEAR(CURDATE())
                                  GROUP BY MONTH(created_at)
                                  ORDER BY month");
    
    if ($trendResult) {
        while ($row = $trendResult->fetch_assoc()) {
            $monthlyTrend[] = [
                'month' => date('M', mktime(0, 0, 0, $row['month'], 1)),
                'total' => (float)$row['total'],
                'count' => (int)$row['count']
            ];
        }
    }
    
    return [
        'success' => true,
        'data' => [
            'this_month' => [
                'total' => (float)$thisMonthData['total'],
                'count' => (int)$thisMonthData['count']
            ],
            'last_month' => [
                'total' => (float)$lastMonthData['total'],
                'count' => (int)$lastMonthData['count']
            ],
            'this_year' => [
                'total' => (float)$thisYearData['total'],
                'count' => (int)$thisYearData['count']
            ],
            'growth_percentage' => round($growth, 2),
            'monthly_trend' => $monthlyTrend
        ]
    ];
}