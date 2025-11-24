<?php
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = getDBConnection();
    
    // ดึงข้อมูลเบอร์ติดต่อฉุกเฉินทั้งหมด
    $sql = "
        SELECT 
            id,
            title,
            phone,
            description,
            display_order
        FROM emergency_contacts
        WHERE is_active = 1
        ORDER BY display_order ASC, id ASC
    ";
    
    $stmt = $pdo->query($sql);
    $contacts = $stmt->fetchAll();
    
    sendJSON([
        'success' => true,
        'contacts' => $contacts,
        'total' => count($contacts)
    ]);
    
} catch (Exception $e) {
    logActivity("Error fetching emergency contacts: " . $e->getMessage(), 'ERROR');
    sendJSON([
        'success' => false,
        'message' => 'เกิดข้อผิดพลาดในการดึงข้อมูล'
    ], 500);
}