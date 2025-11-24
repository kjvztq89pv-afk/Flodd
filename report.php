<?php
require_once 'config.php';

$pdo = getDBConnection();
$csrfToken = generateCSRFToken();

// ดึงข้อมูลอำเภอ
$districts = $pdo->query("SELECT id, name_th FROM districts ORDER BY name_th")->fetchAll();

// ดึงข้อมูลประเภทจุด (เฉพาะคำขอความช่วยเหลือ)
$locationTypes = $pdo->query("
    SELECT id, name_th 
    FROM location_types 
    WHERE type = 'request'
    ORDER BY name_th
")->fetchAll();

$success = false;
$reportCode = '';

// Process form submission
if (isPostRequest()) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token';
    } else {
        try {
            // Validate inputs
            $district_id = filter_input(INPUT_POST, 'district_id', FILTER_VALIDATE_INT);
            $subdistrict_id = filter_input(INPUT_POST, 'subdistrict_id', FILTER_VALIDATE_INT); // optional
            $location_type_id = filter_input(INPUT_POST, 'location_type_id', FILTER_VALIDATE_INT);
            $location_name = sanitizeInput($_POST['location_name'] ?? '');
            $address = sanitizeInput($_POST['address'] ?? '');
            $latitude = filter_input(INPUT_POST, 'latitude', FILTER_VALIDATE_FLOAT);
            $longitude = filter_input(INPUT_POST, 'longitude', FILTER_VALIDATE_FLOAT);
            $help_message = sanitizeInput($_POST['help_message'] ?? '');
            $urgency_level = $_POST['urgency_level'] ?? 'medium';
            $people_count = filter_input(INPUT_POST, 'people_count', FILTER_VALIDATE_INT) ?? 0;
            $contact_name = sanitizeInput($_POST['contact_name'] ?? '');
            $contact_phone = sanitizeInput($_POST['contact_phone'] ?? '');
            $contact_line = sanitizeInput($_POST['contact_line'] ?? '');
            
            // Validation
            $errors = [];
            
            if (!$district_id) $errors[] = 'กรุณาเลือกอำเภอ';
            if (!$location_type_id) $errors[] = 'กรุณาเลือกประเภทสถานที่';
            if (empty($location_name)) $errors[] = 'กรุณาระบุชื่อสถานที่';
            if (empty($address)) $errors[] = 'กรุณาระบุที่อยู่';
            if (!$latitude || !validateLatitude($latitude)) $errors[] = 'พิกัดละติจูดไม่ถูกต้อง';
            if (!$longitude || !validateLongitude($longitude)) $errors[] = 'พิกัดลองจิจูดไม่ถูกต้อง';
            if (empty($help_message)) $errors[] = 'กรุณาระบุรายละเอียดความช่วยเหลือ';
            if (empty($contact_name)) $errors[] = 'กรุณาระบุชื่อผู้ติดต่อ';
            if (empty($contact_phone)) $errors[] = 'กรุณาระบุเบอร์โทรศัพท์';
            if (!validateThaiPhone($contact_phone)) $errors[] = 'รูปแบบเบอร์โทรศัพท์ไม่ถูกต้อง';
            
            if (!in_array($urgency_level, ['low', 'medium', 'high', 'critical'])) {
                $urgency_level = 'medium';
            }
            
            if (empty($errors)) {
                // Handle image upload
                $uploadedImages = [];
                if (!empty($_FILES['images']['name'][0])) {
                    $imageCount = count($_FILES['images']['name']);
                    for ($i = 0; $i < min($imageCount, 5); $i++) {
                        if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
                            $file = [
                                'name' => $_FILES['images']['name'][$i],
                                'type' => $_FILES['images']['type'][$i],
                                'tmp_name' => $_FILES['images']['tmp_name'][$i],
                                'error' => $_FILES['images']['error'][$i],
                                'size' => $_FILES['images']['size'][$i]
                            ];
                            
                            $filename = uploadImage($file, 'report');
                            if ($filename) {
                                $uploadedImages[] = $filename;
                            }
                        }
                    }
                }
                
                // Generate report code
                $reportCode = generateReportCode();
                
                // Insert into database
                $sql = "
                    INSERT INTO flood_reports (
                        report_code, district_id, subdistrict_id, location_type_id,
                        location_name, address, latitude, longitude,
                        help_message, urgency_level, people_count,
                        contact_name, contact_phone, contact_line,
                        images, reporter_ip, reporter_user_agent
                    ) VALUES (
                        :report_code, :district_id, :subdistrict_id, :location_type_id,
                        :location_name, :address, :latitude, :longitude,
                        :help_message, :urgency_level, :people_count,
                        :contact_name, :contact_phone, :contact_line,
                        :images, :reporter_ip, :reporter_user_agent
                    )
                ";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'report_code' => $reportCode,
                    'district_id' => $district_id,
                    'subdistrict_id' => $subdistrict_id,
                    'location_type_id' => $location_type_id,
                    'location_name' => $location_name,
                    'address' => $address,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'help_message' => $help_message,
                    'urgency_level' => $urgency_level,
                    'people_count' => $people_count,
                    'contact_name' => $contact_name,
                    'contact_phone' => $contact_phone,
                    'contact_line' => $contact_line,
                    'images' => !empty($uploadedImages) ? json_encode($uploadedImages) : null,
                    'reporter_ip' => getClientIP(),
                    'reporter_user_agent' => getUserAgent()
                ]);
                
                logActivity("New report created: $reportCode");
                $success = true;
            }
            
        } catch (Exception $e) {
            logActivity("Error creating report: " . $e->getMessage(), 'ERROR');
            $errors[] = 'เกิดข้อผิดพลาดในการบันทึกข้อมูล';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แจ้งเหตุน้ำท่วม - ระบบรายงานน้ำท่วม จังหวัดสงขลา</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Sarabun', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
        }
        
        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: white;
            text-decoration: none;
            margin-bottom: 20px;
            font-size: 1.1rem;
            transition: transform 0.3s;
        }
        
        .back-button:hover {
            transform: translateX(-5px);
        }
        
        .form-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }
        
        .form-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .form-header h1 {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        .form-header p {
            opacity: 0.9;
        }
        
        .form-body {
            padding: 40px;
        }
        
        .success-message {
            background: #d4edda;
            border: 2px solid #28a745;
            border-radius: 12px;
            padding: 30px;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .success-message i {
            font-size: 4rem;
            color: #28a745;
            margin-bottom: 15px;
        }
        
        .success-message h2 {
            color: #155724;
            margin-bottom: 10px;
        }
        
        .report-code-display {
            background: white;
            border: 2px dashed #28a745;
            border-radius: 8px;
            padding: 15px;
            font-size: 1.5rem;
            font-weight: 700;
            color: #28a745;
            margin: 20px 0;
        }
        
        .error-message {
            background: #f8d7da;
            border: 2px solid #dc3545;
            border-radius: 12px;
            padding: 15px;
            color: #721c24;
            margin-bottom: 20px;
        }
        
        .error-message ul {
            margin: 10px 0 0 20px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 600;
            font-size: 1rem;
        }
        
        .form-group label .required {
            color: #e74c3c;
        }
        
        .form-control {
            width: 100%;
            padding: 12px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 1rem;
            font-family: 'Sarabun', sans-serif;
            transition: border-color 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #667eea;
        }
        
        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        #map {
            height: 450px;
            border-radius: 8px;
            margin-top: 10px;
            border: 2px solid #e9ecef;
        }
        
        .map-controls {
            display: flex;
            gap: 10px;
            margin-top: 10px;
            flex-wrap: wrap;
        }
        
        .map-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .map-btn-primary {
            background: #667eea;
            color: white;
        }
        
        .map-btn-primary:hover {
            background: #5568d3;
        }
        
        .map-btn-secondary {
            background: #34495e;
            color: white;
        }
        
        .map-btn-secondary:hover {
            background: #2c3e50;
        }
        
        .search-box {
            width: 100%;
            padding: 12px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 1rem;
            font-family: 'Sarabun', sans-serif;
            margin-bottom: 10px;
        }
        
        .search-box:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .coordinates-display {
            background: #e3f2fd;
            padding: 15px;
            border-radius: 8px;
            margin-top: 10px;
            font-size: 0.95rem;
        }
        
        .coordinates-display strong {
            color: #1976d2;
        }
        
        .map-help {
            background: #fff3cd;
            padding: 12px;
            border-radius: 8px;
            margin-top: 10px;
            font-size: 0.9rem;
            color: #856404;
            border: 1px solid #ffc107;
        }
        
        .urgency-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 10px;
        }
        
        .urgency-option {
            position: relative;
        }
        
        .urgency-option input[type="radio"] {
            position: absolute;
            opacity: 0;
        }
        
        .urgency-option label {
            display: block;
            padding: 15px;
            text-align: center;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
        }
        
        .urgency-option input[type="radio"]:checked + label {
            border-color: #667eea;
            background: #667eea;
            color: white;
        }
        
        .urgency-option.low input[type="radio"]:checked + label {
            background: #27ae60;
            border-color: #27ae60;
        }
        
        .urgency-option.medium input[type="radio"]:checked + label {
            background: #f39c12;
            border-color: #f39c12;
        }
        
        .urgency-option.high input[type="radio"]:checked + label {
            background: #e74c3c;
            border-color: #e74c3c;
        }
        
        .urgency-option.critical input[type="radio"]:checked + label {
            background: #c0392b;
            border-color: #c0392b;
        }
        
        .image-upload {
            border: 2px dashed #e9ecef;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .image-upload:hover {
            border-color: #667eea;
            background: #f8f9fa;
        }
        
        .image-upload i {
            font-size: 3rem;
            color: #95a5a6;
            margin-bottom: 10px;
        }
        
        .image-preview {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 10px;
            margin-top: 15px;
        }
        
        .preview-item {
            position: relative;
            padding-top: 100%;
            border-radius: 8px;
            overflow: hidden;
        }
        
        .preview-item img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .preview-item .remove {
            position: absolute;
            top: 5px;
            right: 5px;
            background: rgba(231, 76, 60, 0.9);
            color: white;
            border: none;
            border-radius: 50%;
            width: 25px;
            height: 25px;
            cursor: pointer;
            font-size: 0.8rem;
        }
        
        .submit-button {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.2rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s;
        }
        
        .submit-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .pac-container {
            font-family: 'Sarabun', sans-serif;
            z-index: 10000;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .form-body {
                padding: 20px;
            }
            
            #map {
                height: 350px;
            }
            
            .map-controls {
                flex-direction: column;
            }
            
            .map-btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-button">
            <i class="fas fa-arrow-left"></i> กลับหน้าแรก
        </a>
        
        <div class="form-card">
            <div class="form-header">
                <h1><i class="fas fa-exclamation-triangle"></i> แจ้งเหตุน้ำท่วม</h1>
                <p>กรอกข้อมูลเพื่อแจ้งเหตุและขอความช่วยเหลือ</p>
            </div>
            
            <div class="form-body">
                <?php if ($success): ?>
                    <div class="success-message">
                        <i class="fas fa-check-circle"></i>
                        <h2>แจ้งเหตุสำเร็จ!</h2>
                        <p>รหัสรายงานของคุณคือ</p>
                        <div class="report-code-display"><?= h($reportCode) ?></div>
                        <p>กรุณาจดบันทึกรหัสนี้ไว้สำหรับติดตามสถานะ</p>
                        <a href="index.php" class="btn btn-primary" style="display: inline-block; margin-top: 20px; padding: 12px 30px; background: #667eea; color: white; text-decoration: none; border-radius: 8px;">กลับหน้าแรก</a>
                    </div>
                <?php else: ?>
                    <?php if (!empty($errors)): ?>
                        <div class="error-message">
                            <strong><i class="fas fa-exclamation-circle"></i> พบข้อผิดพลาด:</strong>
                            <ul>
                                <?php foreach ($errors as $error): ?>
                                    <li><?= h($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" enctype="multipart/form-data" id="reportForm">
                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                        <input type="hidden" name="latitude" id="latitude">
                        <input type="hidden" name="longitude" id="longitude">
                        
                        <!-- ข้อมูลพื้นที่ -->
                        <h3 style="margin-bottom: 20px; color: #2c3e50;"><i class="fas fa-map-marker-alt"></i> ข้อมูลสถานที่</h3>
                        
                        <div class="form-group">
                            <label>อำเภอ <span class="required">*</span></label>
                            <select name="district_id" id="district" class="form-control" required>
                                <option value="">เลือกอำเภอ</option>
                                <?php foreach ($districts as $district): ?>
                                    <option value="<?= $district['id'] ?>"><?= h($district['name_th']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>ประเภทความช่วยเหลือที่ต้องการ <span class="required">*</span></label>
                            <select name="location_type_id" class="form-control" required>
                                <option value="">เลือกประเภทความช่วยเหลือ</option>
                                <?php foreach ($locationTypes as $type): ?>
                                    <option value="<?= $type['id'] ?>"><?= h($type['name_th']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>ชื่อสถานที่ <span class="required">*</span></label>
                            <input type="text" name="location_name" class="form-control" placeholder="เช่น โรงเรียนบ้านนา, วัดใหญ่" required>
                        </div>
                        
                        <div class="form-group">
                            <label>ที่อยู่ <span class="required">*</span></label>
                            <textarea name="address" class="form-control" placeholder="ระบุที่อยู่โดยละเอียด" required></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>ระบุตำแหน่งบนแผนที่ Google Maps <span class="required">*</span></label>
                            
                            <div style="background: #e3f2fd; padding: 12px; border-radius: 8px; margin-bottom: 10px; border: 1px solid #2196f3;">
                                <strong><i class="fas fa-question-circle"></i> ไม่แน่ใจวิธีระบุตำแหน่ง?</strong>
                                <a href="help.php" target="_blank" style="color: #1976d2; font-weight: 600; text-decoration: underline; margin-left: 10px;">
                                    คลิกดูคำแนะนำโดยละเอียด →
                                </a>
                            </div>
                            
                            <!-- Search Box -->
                            <input id="searchBox" class="search-box" type="text" placeholder="🔍 ค้นหาสถานที่บนแผนที่... (แนะนำ)">
                            
                            <div class="map-controls">
                                <button type="button" class="map-btn map-btn-primary" onclick="getCurrentLocation()">
                                    <i class="fas fa-location-arrow"></i> GPS ตำแหน่งปัจจุบัน
                                </button>
                                <button type="button" class="map-btn map-btn-secondary" onclick="clearMarker()">
                                    <i class="fas fa-eraser"></i> ล้างตำแหน่ง
                                </button>
                            </div>
                            
                            <div id="map"></div>
                            
                            <div class="coordinates-display" id="coordinatesDisplay" style="display: none;">
                                <strong><i class="fas fa-map-pin"></i> พิกัดที่เลือก:</strong><br>
                                ละติจูด: <span id="displayLat">-</span><br>
                                ลองจิจูด: <span id="displayLng">-</span>
                            </div>
                            
                            <div class="map-help">
                                <i class="fas fa-info-circle"></i> 
                                <strong>วิธีระบุตำแหน่งที่แม่นยำ:</strong><br>
                                1️⃣ <strong>ค้นหา</strong>: พิมพ์ชื่อสถานที่ในช่องค้นหาด้านบน (แนะนำ)<br>
                                2️⃣ <strong>คลิกแผนที่</strong>: คลิกบนแผนที่ตรงตำแหน่งที่ต้องการ<br>
                                3️⃣ <strong>GPS</strong>: กดปุ่ม "ใช้ตำแหน่งปัจจุบัน" (ต้องเปิด GPS)<br>
                                4️⃣ <strong>ลากหมุด</strong>: ลากหมุดสีแดงเพื่อปรับตำแหน่งให้แม่นยำ<br>
                                <br>
                                ⚠️ <strong>สำคัญ:</strong> GPS ในคอมพิวเตอร์มักไม่แม่นยำ แนะนำให้ใช้วิธีที่ 1 หรือ 2
                            </div>
                        </div>
                        
                        <!-- ข้อมูลความช่วยเหลือ -->
                        <h3 style="margin: 30px 0 20px; color: #2c3e50;"><i class="fas fa-hands-helping"></i> ข้อมูลความช่วยเหลือ</h3>
                        
                        <div class="form-group">
                            <label>รายละเอียดความช่วยเหลือที่ต้องการ <span class="required">*</span></label>
                            <textarea name="help_message" class="form-control" placeholder="ระบุรายละเอียดความช่วยเหลือที่ต้องการ เช่น อาหาร น้ำดื่ม ยารักษาโรค" required></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>ระดับความเร่งด่วน <span class="required">*</span></label>
                            <div class="urgency-options">
                                <div class="urgency-option low">
                                    <input type="radio" name="urgency_level" value="low" id="urgency_low">
                                    <label for="urgency_low">ต่ำ</label>
                                </div>
                                <div class="urgency-option medium">
                                    <input type="radio" name="urgency_level" value="medium" id="urgency_medium" checked>
                                    <label for="urgency_medium">ปานกลาง</label>
                                </div>
                                <div class="urgency-option high">
                                    <input type="radio" name="urgency_level" value="high" id="urgency_high">
                                    <label for="urgency_high">สูง</label>
                                </div>
                                <div class="urgency-option critical">
                                    <input type="radio" name="urgency_level" value="critical" id="urgency_critical">
                                    <label for="urgency_critical">วิกฤต</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>จำนวนผู้ต้องการความช่วยเหลือ (คน)</label>
                            <input type="number" name="people_count" class="form-control" min="0" value="1">
                        </div>
                        
                        <!-- ข้อมูลติดต่อ -->
                        <h3 style="margin: 30px 0 20px; color: #2c3e50;"><i class="fas fa-phone"></i> ข้อมูลติดต่อ</h3>
                        
                        <div class="form-group">
                            <label>ชื่อผู้ติดต่อ <span class="required">*</span></label>
                            <input type="text" name="contact_name" class="form-control" placeholder="ชื่อ-นามสกุล" required>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>เบอร์โทรศัพท์ <span class="required">*</span></label>
                                <input type="tel" name="contact_phone" class="form-control" placeholder="0812345678" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Line ID</label>
                                <input type="text" name="contact_line" class="form-control" placeholder="Line ID (ถ้ามี)">
                            </div>
                        </div>
                        
                        <!-- รูปภาพ -->
                        <div class="form-group">
                            <label>รูปภาพประกอบ (สูงสุด 5 รูป)</label>
                            <div class="image-upload" onclick="document.getElementById('images').click()">
                                <i class="fas fa-camera"></i>
                                <p>คลิกเพื่ออัปโหลดรูปภาพ</p>
                            </div>
                            <input type="file" name="images[]" id="images" accept="image/*" multiple style="display: none;">
                            <div class="image-preview" id="imagePreview"></div>
                        </div>
                        
                        <button type="submit" class="submit-button">
                            <i class="fas fa-paper-plane"></i> ส่งรายงาน
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Google Maps JavaScript API -->
    <script src="https://maps.googleapis.com/maps/api/js?key=<?= GOOGLE_MAPS_API_KEY ?>&libraries=places&language=th&region=TH"></script>
    
    <script>
        let map;
        let marker;
        let searchBox;
        
        // Initialize Google Maps
        function initMap() {
            // ตำแหน่งเริ่มต้น (จังหวัดสงขลา)
            const songkhla = { lat: 7.1756, lng: 100.6114 };
            
            map = new google.maps.Map(document.getElementById('map'), {
                zoom: 11,
                center: songkhla,
                mapTypeControl: true,
                streetViewControl: true,
                fullscreenControl: true,
                zoomControl: true,
                styles: [
                    {
                        featureType: "poi",
                        elementType: "labels",
                        stylers: [{ visibility: "on" }]
                    }
                ]
            });
            
            // Initialize SearchBox
            const input = document.getElementById('searchBox');
            searchBox = new google.maps.places.SearchBox(input);
            
            // Bias the SearchBox results towards current map's viewport
            map.addListener('bounds_changed', () => {
                searchBox.setBounds(map.getBounds());
            });
            
            // Listen for the event fired when the user selects a prediction
            searchBox.addListener('places_changed', () => {
                const places = searchBox.getPlaces();
                
                if (places.length == 0) {
                    return;
                }
                
                // For each place, get the icon, name and location
                const bounds = new google.maps.LatLngBounds();
                
                places.forEach((place) => {
                    if (!place.geometry || !place.geometry.location) {
                        console.log("Returned place contains no geometry");
                        return;
                    }
                    
                    // Set marker at the place
                    setMarker(place.geometry.location);
                    
                    if (place.geometry.viewport) {
                        bounds.union(place.geometry.viewport);
                    } else {
                        bounds.extend(place.geometry.location);
                    }
                });
                
                map.fitBounds(bounds);
                map.setZoom(17); // ซูมเข้าใกล้หลังค้นหา
            });
            
            // Click on map to add marker
            map.addListener('click', (event) => {
                setMarker(event.latLng);
            });
            
            // แสดงข้อความแนะนำเริ่มต้น
            setTimeout(() => {
                if (!marker) {
                    alert('💡 คำแนะนำ:\n\n1. ค้นหาสถานที่ในช่องค้นหา (แม่นยำที่สุด)\n2. คลิกบนแผนที่เพื่อระบุตำแหน่ง\n3. กดปุ่ม "ใช้ตำแหน่งปัจจุบัน" (ต้องเปิด GPS)');
                }
            }, 1000);
        }
        
        // Set marker on map
        function setMarker(location) {
            // Remove old marker
            if (marker) {
                marker.setMap(null);
            }
            
            // Create new marker with red color (easy to see)
            marker = new google.maps.Marker({
                position: location,
                map: map,
                animation: google.maps.Animation.DROP,
                draggable: true,
                title: 'ตำแหน่งที่เลือก - ลากเพื่อปรับตำแหน่ง',
                icon: {
                    url: 'http://maps.google.com/mapfiles/ms/icons/red-dot.png',
                    scaledSize: new google.maps.Size(48, 48)
                }
            });
            
            // Update coordinates
            updateCoordinates(location.lat(), location.lng());
            
            // Listen for drag
            marker.addListener('drag', () => {
                const pos = marker.getPosition();
                updateCoordinates(pos.lat(), pos.lng());
            });
            
            // Listen for drag end
            marker.addListener('dragend', () => {
                const pos = marker.getPosition();
                updateCoordinates(pos.lat(), pos.lng());
                map.panTo(pos);
            });
            
            // Center map on marker
            map.panTo(location);
            
            // Show info window with instructions
            if (!marker.infoShown) {
                const infoWindow = new google.maps.InfoWindow({
                    content: '<div style="font-family: Sarabun, sans-serif; padding: 5px;"><strong>✓ ตำแหน่งที่เลือก</strong><br>ลากหมุดเพื่อปรับตำแหน่งให้แม่นยำ</div>'
                });
                infoWindow.open(map, marker);
                setTimeout(() => infoWindow.close(), 3000);
                marker.infoShown = true;
            }
        }
        
        // Update coordinates display
        function updateCoordinates(lat, lng) {
            document.getElementById('latitude').value = lat.toFixed(8);
            document.getElementById('longitude').value = lng.toFixed(8);
            
            document.getElementById('displayLat').textContent = lat.toFixed(8);
            document.getElementById('displayLng').textContent = lng.toFixed(8);
            document.getElementById('coordinatesDisplay').style.display = 'block';
        }
        
        // Get current location with high accuracy
        function getCurrentLocation() {
            if (!navigator.geolocation) {
                alert('เบราว์เซอร์ของคุณไม่รองรับการหาตำแหน่ง GPS');
                return;
            }
            
            // Show loading
            const btn = event.target.closest('button');
            const originalHTML = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> กำลังหาตำแหน่ง...';
            btn.disabled = true;
            
            const options = {
                enableHighAccuracy: true,  // ใช้ GPS ความแม่นยำสูง
                timeout: 10000,            // รอสูงสุด 10 วินาที
                maximumAge: 0              // ไม่ใช้ค่าเก่า ต้องหาใหม่ทุกครั้ง
            };
            
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    const pos = {
                        lat: position.coords.latitude,
                        lng: position.coords.longitude
                    };
                    
                    const accuracy = position.coords.accuracy; // ระยะความแม่นยำเป็นเมตร
                    
                    // แสดงความแม่นยำ
                    console.log('GPS Accuracy:', accuracy, 'meters');
                    
                    map.setCenter(pos);
                    map.setZoom(18); // ซูมใกล้ขึ้นเพื่อความแม่นยำ
                    setMarker(pos);
                    
                    // แจ้งเตือนถ้าความแม่นยำต่ำกว่า 100 เมตร
                    if (accuracy > 100) {
                        alert(`⚠️ ตำแหน่ง GPS มีความแม่นยำประมาณ ${Math.round(accuracy)} เมตร\n\nแนะนำ: ลากหมุดเพื่อปรับตำแหน่งให้แม่นยำขึ้น`);
                    } else {
                        alert(`✅ ตำแหน่ง GPS แม่นยำ ${Math.round(accuracy)} เมตร`);
                    }
                    
                    btn.innerHTML = originalHTML;
                    btn.disabled = false;
                },
                (error) => {
                    btn.innerHTML = originalHTML;
                    btn.disabled = false;
                    
                    let errorMsg = '';
                    switch(error.code) {
                        case error.PERMISSION_DENIED:
                            errorMsg = '❌ คุณปฏิเสธการเข้าถึงตำแหน่ง\n\nกรุณาเปิดอนุญาตตำแหน่งในเบราว์เซอร์';
                            break;
                        case error.POSITION_UNAVAILABLE:
                            errorMsg = '❌ ไม่สามารถหาตำแหน่งได้\n\nกรุณาเปิด GPS และอยู่ในพื้นที่ที่รับสัญญาณได้';
                            break;
                        case error.TIMEOUT:
                            errorMsg = '❌ หมดเวลาในการหาตำแหน่ง\n\nกรุณาลองใหม่อีกครั้ง';
                            break;
                        default:
                            errorMsg = '❌ เกิดข้อผิดพลาดในการหาตำแหน่ง';
                    }
                    alert(errorMsg + '\n\n💡 ทางเลือก: ค้นหาสถานที่ หรือคลิกบนแผนที่เพื่อระบุตำแหน่ง');
                },
                options
            );
        }
        
        // Clear marker
        function clearMarker() {
            if (marker) {
                marker.setMap(null);
                marker = null;
            }
            document.getElementById('latitude').value = '';
            document.getElementById('longitude').value = '';
            document.getElementById('coordinatesDisplay').style.display = 'none';
            document.getElementById('searchBox').value = '';
        }
        
        // Initialize map when page loads
        window.onload = initMap;
        
        // Image preview
        document.getElementById('images').addEventListener('change', function(e) {
            const preview = document.getElementById('imagePreview');
            preview.innerHTML = '';
            
            const files = Array.from(e.target.files).slice(0, 5);
            
            files.forEach((file, index) => {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    const div = document.createElement('div');
                    div.className = 'preview-item';
                    div.innerHTML = `
                        <img src="${e.target.result}" alt="Preview">
                        <button type="button" class="remove" onclick="removeImage(${index})">
                            <i class="fas fa-times"></i>
                        </button>
                    `;
                    preview.appendChild(div);
                };
                
                reader.readAsDataURL(file);
            });
        });
        
        function removeImage(index) {
            const input = document.getElementById('images');
            const dt = new DataTransfer();
            const files = Array.from(input.files);
            
            files.splice(index, 1);
            
            files.forEach(file => dt.items.add(file));
            input.files = dt.files;
            
            // Trigger change event
            input.dispatchEvent(new Event('change'));
        }
        
        // Form validation
        document.getElementById('reportForm').addEventListener('submit', function(e) {
            const lat = document.getElementById('latitude').value;
            const lng = document.getElementById('longitude').value;
            
            if (!lat || !lng) {
                e.preventDefault();
                alert('กรุณาระบุตำแหน่งบนแผนที่');
                return false;
            }
        });
    </script>
</body>
</html>