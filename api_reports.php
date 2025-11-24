<?php
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = getDBConnection();
    
    // ดึงข้อมูลรายงานพร้อมข้อมูลที่เกี่ยวข้อง
    $sql = "
        SELECT 
            fr.*,
            d.name_th as district_name,
            sd.name_th as subdistrict_name,
            lt.name_th as location_type_name,
            lt.icon as location_type_icon,
            lt.color as location_type_color
        FROM flood_reports fr
        INNER JOIN districts d ON fr.district_id = d.id
        INNER JOIN subdistricts sd ON fr.subdistrict_id = sd.id
        INNER JOIN location_types lt ON fr.location_type_id = lt.id
        WHERE fr.is_active = 1
        ORDER BY 
            CASE fr.urgency_level
                WHEN 'critical' THEN 1
                WHEN 'high' THEN 2
                WHEN 'medium' THEN 3
                WHEN 'low' THEN 4
            END,
            fr.created_at DESC
    ";
    
    $stmt = $pdo->query($sql);
    $reports = $stmt->fetchAll();
    
    // แปลงข้อมูลรูปภาพเป็น array
    foreach ($reports as &$report) {
        $report['images_array'] = !empty($report['images']) ? json_decode($report['images'], true) : [];
        $report['people_count'] = (int)$report['people_count'];
        $report['latitude'] = (float)$report['latitude'];
        $report['longitude'] = (float)$report['longitude'];
    }
    
    sendJSON([
        'success' => true,
        'reports' => $reports,
        'total' => count($reports)
    ]);
    
} catch (Exception $e) {
    logActivity("Error fetching reports: " . $e->getMessage(), 'ERROR');
    sendJSON([
        'success' => false,
        'message' => 'เกิดข้อผิดพลาดในการดึงข้อมูล'
    ], 500);
}