<?php
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = getDBConnection();
    
    // ดึงข้อมูลจุดช่วยเหลือทั้งหมด
    $sql = "
        SELECT 
            hc.*,
            lt.name_th as type_name,
            lt.name_en as type_name_en,
            lt.icon,
            lt.color
        FROM help_centers hc
        INNER JOIN location_types lt ON hc.location_type_id = lt.id
        WHERE hc.is_active = 1 AND lt.type = 'help_center'
        ORDER BY hc.created_at DESC
    ";
    
    $stmt = $pdo->query($sql);
    $helpCenters = $stmt->fetchAll();
    
    // แปลงข้อมูล
    foreach ($helpCenters as &$center) {
        $center['latitude'] = (float)$center['latitude'];
        $center['longitude'] = (float)$center['longitude'];
        $center['capacity'] = (int)$center['capacity'];
    }
    
    sendJSON([
        'success' => true,
        'help_centers' => $helpCenters,
        'total' => count($helpCenters)
    ]);
    
} catch (Exception $e) {
    logActivity("Error fetching help centers: " . $e->getMessage(), 'ERROR');
    sendJSON([
        'success' => false,
        'message' => 'เกิดข้อผิดพลาดในการดึงข้อมูล'
    ], 500);
}