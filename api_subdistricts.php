<?php
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $district_id = filter_input(INPUT_GET, 'district_id', FILTER_VALIDATE_INT);
    
    if (!$district_id) {
        sendJSON([
            'success' => false,
            'message' => 'Invalid district ID'
        ], 400);
    }
    
    $pdo = getDBConnection();
    
    $stmt = $pdo->prepare("
        SELECT id, name_th, name_en 
        FROM subdistricts 
        WHERE district_id = :district_id 
        ORDER BY name_th
    ");
    
    $stmt->execute(['district_id' => $district_id]);
    $subdistricts = $stmt->fetchAll();
    
    sendJSON([
        'success' => true,
        'subdistricts' => $subdistricts
    ]);
    
} catch (Exception $e) {
    logActivity("Error fetching subdistricts: " . $e->getMessage(), 'ERROR');
    sendJSON([
        'success' => false,
        'message' => 'เกิดข้อผิดพลาดในการดึงข้อมูล'
    ], 500);
}