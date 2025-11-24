<?php
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = getDBConnection();
    
    // ดึงข้อมูลพื้นที่น้ำท่วมทั้งหมด
    $sql = "
        SELECT 
            fa.*,
            d.name_th as district_name,
            sd.name_th as subdistrict_name
        FROM flood_areas fa
        INNER JOIN districts d ON fa.district_id = d.id
        LEFT JOIN subdistricts sd ON fa.subdistrict_id = sd.id
        WHERE fa.is_active = 1
        ORDER BY 
            CASE fa.water_level
                WHEN 'critical' THEN 1
                WHEN 'high' THEN 2
                WHEN 'medium' THEN 3
                WHEN 'low' THEN 4
            END,
            fa.created_at DESC
    ";
    
    $stmt = $pdo->query($sql);
    $floodAreas = $stmt->fetchAll();
    
    // แปลงข้อมูลและเพิ่มข้อมูลสี
    foreach ($floodAreas as &$area) {
        $area['latitude'] = (float)$area['latitude'];
        $area['longitude'] = (float)$area['longitude'];
        $area['affected_people'] = (int)$area['affected_people'];
        
        // กำหนดสีและไอคอนตามระดับน้ำ
        $area['color'] = match($area['water_level']) {
            'low' => '#27ae60',
            'medium' => '#f39c12',
            'high' => '#e74c3c',
            'critical' => '#c0392b',
            default => '#95a5a6'
        };
        
        $area['level_text'] = match($area['water_level']) {
            'low' => 'ต่ำ',
            'medium' => 'ปานกลาง',
            'high' => 'สูง',
            'critical' => 'วิกฤต',
            default => 'ไม่ระบุ'
        };
    }
    
    sendJSON([
        'success' => true,
        'flood_areas' => $floodAreas,
        'total' => count($floodAreas)
    ]);
    
} catch (Exception $e) {
    logActivity("Error fetching flood areas: " . $e->getMessage(), 'ERROR');
    sendJSON([
        'success' => false,
        'message' => 'เกิดข้อผิดพลาดในการดึงข้อมูล'
    ], 500);
}