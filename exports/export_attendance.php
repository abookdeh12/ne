<?php
require_once '../config/database.php';

if (!isLoggedIn()) {
    header('Location: ../index.php');
    exit();
}

// Get system settings
$system_name = 'Gym System';
try {
    $stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'system_name'");
    $res = $stmt->fetch();
    if ($res) {
        $system_name = $res['setting_value'];
    }
} catch (Exception $e) {}

$target_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$todayFormatted = date('d/m/Y', strtotime($target_date));

// Get attendance for specific date (unique clients)
$stmt = $pdo->prepare("
    SELECT a.*, c.name as client_name, c.family_name, c.phone, 
           IFNULL(p.name, 'No Package') as package_name,
           cp.start_date, cp.end_date, cp.visits_remaining,
           CASE 
               WHEN cp.id IS NULL THEN 'none'
               WHEN cp.visits_remaining IS NOT NULL AND cp.visits_remaining <= 0 THEN 'expired'
               WHEN cp.end_date < ? THEN 'expired' 
               ELSE IFNULL(cp.status, 'none') 
           END as status
    FROM attendance a
    JOIN clients c ON a.client_id = c.id
    LEFT JOIN packages p ON a.package_id = p.id
    LEFT JOIN (
        SELECT cp1.*
        FROM client_packages cp1
        WHERE cp1.id IN (SELECT MAX(id) FROM client_packages GROUP BY client_id)
    ) cp ON cp.client_id = c.id
    WHERE a.id IN (
        SELECT MAX(id) 
        FROM attendance 
        WHERE DATE(check_in_time) = ? 
        GROUP BY client_id
    )
    ORDER BY a.check_in_time DESC
");
$stmt->execute([$target_date, $target_date]);
$attendance = $stmt->fetchAll();

header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="' . $system_name . '_Attendance_' . $target_date . '.xls"');
header('Cache-Control: max-age=0');

echo "<html><head><meta charset='UTF-8'></head><body>";
echo "<h1>" . htmlspecialchars($system_name) . "</h1>";
echo "<h2>Daily Attendance Report - $todayFormatted</h2>";

echo "<table border='1'>";
echo "<tr style='background-color: #f2f2f2;'>
        <th>Time</th>
        <th>Client Name</th>
        <th>Family Name</th>
        <th>Phone</th>
        <th>Package</th>
        <th>Start Date</th>
        <th>End Date / Visits</th>
        <th>Status</th>
      </tr>";

foreach ($attendance as $att) {
    $statusText = ucfirst($att['status']);
    if ($att['status'] == 'active' && $att['visits_remaining'] !== null) {
        $statusText = $att['visits_remaining'] . ' visits';
    }
    
    $endInfo = $att['end_date'] ? date('d/m/Y', strtotime($att['end_date'])) : '-';
    if ($att['visits_remaining'] !== null) {
        $endInfo = $att['visits_remaining'] . ' visits left';
    }

    echo "<tr>";
    echo "<td>" . date('h:i A', strtotime($att['check_in_time'] . ' +2 hours')) . "</td>";
    echo "<td>" . htmlspecialchars($att['client_name']) . "</td>";
    echo "<td>" . htmlspecialchars($att['family_name']) . "</td>";
    echo "<td>" . $att['phone'] . "</td>";
    echo "<td>" . htmlspecialchars($att['package_name']) . "</td>";
    echo "<td>" . ($att['start_date'] ? date('d/m/Y', strtotime($att['start_date'])) : '-') . "</td>";
    echo "<td>" . $endInfo . "</td>";
    echo "<td>" . $statusText . "</td>";
    echo "</tr>";
}
echo "</table>";
echo "</body></html>";
exit();
