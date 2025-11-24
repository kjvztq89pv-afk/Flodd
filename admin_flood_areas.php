<?php
require_once 'config.php';
requireAdmin();

$pdo = getDBConnection();
$csrfToken = generateCSRFToken();

$districts = $pdo->query("SELECT id, name_th FROM districts ORDER BY name_th")->fetchAll();

$success = false;
$error = '';

// เพิ่มพื้นที่น้ำท่วม
if (isPostRequest() && isset($_POST['action']) && $_POST['action'] === 'add_flood_area') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token';
    } else {
        try {
            $area_name = sanitizeInput($_POST['area_name'] ?? '');
            $district_id = filter_input(INPUT_POST, 'district_id', FILTER_VALIDATE_INT);
            $latitude = filter_input(INPUT_POST, 'latitude', FILTER_VALIDATE_FLOAT);
            $longitude = filter_input(INPUT_POST, 'longitude', FILTER_VALIDATE_FLOAT);
            $water_level = $_POST['water_level'] ?? 'medium';
            $affected_people = filter_input(INPUT_POST, 'affected_people', FILTER_VALIDATE_INT) ?? 0;
            $description = sanitizeInput($_POST['description'] ?? '');
            
            $sql = "INSERT INTO flood_areas (
                area_name, district_id, latitude, longitude,
                water_level, affected_people, description,
                verified_by, verified_at
            ) VALUES (
                :area_name, :district_id, :latitude, :longitude,
                :water_level, :affected_people, :description,
                :verified_by, NOW()
            )";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'area_name' => $area_name,
                'district_id' => $district_id,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'water_level' => $water_level,
                'affected_people' => $affected_people,
                'description' => $description,
                'verified_by' => $_SESSION['admin_id']
            ]);
            
            logActivity("Created flood area: $area_name");
            $success = true;
            
        } catch (Exception $e) {
            logActivity("Error creating flood area: " . $e->getMessage(), 'ERROR');
            $error = 'เกิดข้อผิดพลาดในการบันทึกข้อมูล';
        }
    }
}

// ดึงรายการพื้นที่น้ำท่วม
$floodAreas = $pdo->query("
    SELECT fa.*, d.name_th as district_name,
           a.full_name as verifier_name
    FROM flood_areas fa
    INNER JOIN districts d ON fa.district_id = d.id
    LEFT JOIN admins a ON fa.verified_by = a.id
    WHERE fa.is_active = 1
    ORDER BY 
        CASE fa.water_level
            WHEN 'critical' THEN 1
            WHEN 'high' THEN 2
            WHEN 'medium' THEN 3
            WHEN 'low' THEN 4
        END,
        fa.created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการพื้นที่น้ำท่วม - Admin</title>
    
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
            background: #f5f7fa;
        }
        
        .navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .navbar-brand {
            font-size: 1.5rem;
            font-weight: 700;
            color: #2c3e50;
        }
        
        .navbar-links a {
            margin-left: 20px;
            text-decoration: none;
            color: #667eea;
            font-weight: 600;
        }
        
        .container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .card h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 3px solid #667eea;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 600;
        }
        
        .form-control {
            width: 100%;
            padding: 12px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 1rem;
            font-family: 'Sarabun', sans-serif;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        
        #map {
            height: 400px;
            border-radius: 8px;
            margin: 15px 0;
        }
        
        .water-level-options {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
        }
        
        .water-level-option {
            position: relative;
        }
        
        .water-level-option input[type="radio"] {
            position: absolute;
            opacity: 0;
        }
        
        .water-level-option label {
            display: block;
            padding: 15px;
            text-align: center;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
        }
        
        .water-level-option.low input[type="radio"]:checked + label {
            background: #27ae60;
            border-color: #27ae60;
            color: white;
        }
        
        .water-level-option.medium input[type="radio"]:checked + label {
            background: #f39c12;
            border-color: #f39c12;
            color: white;
        }
        
        .water-level-option.high input[type="radio"]:checked + label {
            background: #e74c3c;
            border-color: #e74c3c;
            color: white;
        }
        
        .water-level-option.critical input[type="radio"]:checked + label {
            background: #c0392b;
            border-color: #c0392b;
            color: white;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        thead {
            background: #f8f9fa;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }
        
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .water-level-low { background: #d4edda; color: #155724; }
        .water-level-medium { background: #fff3cd; color: #856404; }
        .water-level-high { background: #f8d7da; color: #721c24; }
        .water-level-critical { background: #721c24; color: white; }
        
        .success-message {
            background: #d4edda;
            border: 2px solid #28a745;
            border-radius: 12px;
            padding: 15px 20px;
            margin-bottom: 20px;
            color: #155724;
        }
        
        .error-message {
            background: #f8d7da;
            border: 2px solid #dc3545;
            border-radius: 12px;
            padding: 15px 20px;
            margin-bottom: 20px;
            color: #721c24;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">
            <i class="fas fa-water"></i> จัดการพื้นที่น้ำท่วม
        </div>
        <div class="navbar-links">
            <a href="admin_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
            <a href="admin_help_centers.php"><i class="fas fa-map-pin"></i> จุดช่วยเหลือ</a>
            <a href="admin_logout.php"><i class="fas fa-sign-out-alt"></i> ออกจากระบบ</a>
        </div>
    </nav>
    
    <div class="container">
        <div style="margin-bottom: 30px;">
            <h1 style="color: #2c3e50;"><i class="fas fa-water"></i> จัดการพื้นที่น้ำท่วม</h1>
        </div>
        
        <?php if ($success): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i> บันทึกข้อมูลสำเร็จ!
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i> <?= h($error) ?>
            </div>
        <?php endif; ?>
        
        <!-- ฟอร์มเพิ่มพื้นที่น้ำท่วม -->
        <div class="card">
            <h2><i class="fas fa-plus-circle"></i> เพิ่มพื้นที่น้ำท่วมใหม่</h2>
            
            <form method="POST" id="floodAreaForm">
                <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                <input type="hidden" name="action" value="add_flood_area">
                <input type="hidden" name="latitude" id="latitude">
                <input type="hidden" name="longitude" id="longitude">
                
                <div class="form-row">
                    <div class="form-group">
                        <label>ชื่อพื้นที่ *</label>
                        <input type="text" name="area_name" class="form-control" placeholder="เช่น หมู่บ้านบ้านนา" required>
                    </div>
                    
                    <div class="form-group">
                        <label>อำเภอ *</label>
                        <select name="district_id" class="form-control" required>
                            <option value="">เลือกอำเภอ</option>
                            <?php foreach ($districts as $district): ?>
                                <option value="<?= $district['id'] ?>"><?= h($district['name_th']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>ระดับน้ำ *</label>
                    <div class="water-level-options">
                        <div class="water-level-option low">
                            <input type="radio" name="water_level" value="low" id="level_low">
                            <label for="level_low">
                                <i class="fas fa-flag"></i> ต่ำ
                            </label>
                        </div>
                        <div class="water-level-option medium">
                            <input type="radio" name="water_level" value="medium" id="level_medium" checked>
                            <label for="level_medium">
                                <i class="fas fa-flag"></i> ปานกลาง
                            </label>
                        </div>
                        <div class="water-level-option high">
                            <input type="radio" name="water_level" value="high" id="level_high">
                            <label for="level_high">
                                <i class="fas fa-flag"></i> สูง
                            </label>
                        </div>
                        <div class="water-level-option critical">
                            <input type="radio" name="water_level" value="critical" id="level_critical">
                            <label for="level_critical">
                                <i class="fas fa-flag"></i> วิกฤต
                            </label>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>จำนวนผู้ได้รับผลกระทบ (คน)</label>
                    <input type="number" name="affected_people" class="form-control" min="0" value="0">
                </div>
                
                <div class="form-group">
                    <label>รายละเอียดเพิ่มเติม</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="ระบุรายละเอียดพื้นที่น้ำท่วม"></textarea>
                </div>
                
                <div class="form-group">
                    <label>ระบุตำแหน่งบนแผนที่ *</label>
                    <input id="searchBox" type="text" class="form-control" placeholder="🔍 ค้นหาสถานที่..." style="margin-bottom: 10px;">
                    <div id="map"></div>
                    <div id="coordDisplay" style="display: none; background: #e3f2fd; padding: 10px; border-radius: 8px; margin-top: 10px;">
                        <strong>พิกัดที่เลือก:</strong><br>
                        ละติจูด: <span id="displayLat">-</span><br>
                        ลองจิจูด: <span id="displayLng">-</span>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> บันทึกพื้นที่น้ำท่วม
                </button>
            </form>
        </div>
        
        <!-- รายการพื้นที่น้ำท่วม -->
        <div class="card">
            <h2><i class="fas fa-list"></i> พื้นที่น้ำท่วมทั้งหมด (<?= count($floodAreas) ?>)</h2>
            
            <?php if (empty($floodAreas)): ?>
                <p style="text-align: center; color: #95a5a6; padding: 40px;">ยังไม่มีพื้นที่น้ำท่วมที่บันทึก</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>พื้นที่</th>
                            <th>อำเภอ</th>
                            <th>ระดับน้ำ</th>
                            <th>ผู้ได้รับผลกระทบ</th>
                            <th>ยืนยันโดย</th>
                            <th>วันที่</th>
                            <th>จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($floodAreas as $area): ?>
                            <tr>
                                <td><strong><?= h($area['area_name']) ?></strong></td>
                                <td><?= h($area['district_name']) ?></td>
                                <td>
                                    <span class="badge water-level-<?= $area['water_level'] ?>">
                                        <i class="fas fa-flag"></i>
                                        <?php
                                        echo match($area['water_level']) {
                                            'low' => 'ต่ำ',
                                            'medium' => 'ปานกลาง',
                                            'high' => 'สูง',
                                            'critical' => 'วิกฤต',
                                            default => 'ไม่ระบุ'
                                        };
                                        ?>
                                    </span>
                                </td>
                                <td><?= number_format($area['affected_people']) ?> คน</td>
                                <td><?= h($area['verifier_name'] ?? '-') ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($area['verified_at'])) ?></td>
                                <td>
                                    <button onclick="viewOnMap(<?= $area['latitude'] ?>, <?= $area['longitude'] ?>)" class="btn" style="background: #27ae60; color: white; padding: 5px 10px; font-size: 0.85rem;">
                                        <i class="fas fa-map"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://maps.googleapis.com/maps/api/js?key=<?= GOOGLE_MAPS_API_KEY ?>&libraries=places&language=th&region=TH"></script>
    
    <script>
        let map, marker, searchBox;
        
        function initMap() {
            const songkhla = { lat: 7.1756, lng: 100.6114 };
            
            map = new google.maps.Map(document.getElementById('map'), {
                zoom: 11,
                center: songkhla
            });
            
            const input = document.getElementById('searchBox');
            searchBox = new google.maps.places.SearchBox(input);
            
            map.addListener('bounds_changed', () => {
                searchBox.setBounds(map.getBounds());
            });
            
            searchBox.addListener('places_changed', () => {
                const places = searchBox.getPlaces();
                if (places.length == 0) return;
                
                places.forEach((place) => {
                    if (!place.geometry || !place.geometry.location) return;
                    setMarker(place.geometry.location);
                    map.setCenter(place.geometry.location);
                    map.setZoom(17);
                });
            });
            
            map.addListener('click', (event) => {
                setMarker(event.latLng);
            });
        }
        
        function setMarker(location) {
            if (marker) {
                marker.setMap(null);
            }
            
            marker = new google.maps.Marker({
                position: location,
                map: map,
                draggable: true,
                icon: {
                    url: 'http://maps.google.com/mapfiles/ms/icons/blue-dot.png',
                    scaledSize: new google.maps.Size(48, 48)
                }
            });
            
            updateCoordinates(location.lat(), location.lng());
            
            marker.addListener('dragend', () => {
                const pos = marker.getPosition();
                updateCoordinates(pos.lat(), pos.lng());
            });
        }
        
        function updateCoordinates(lat, lng) {
            document.getElementById('latitude').value = lat.toFixed(8);
            document.getElementById('longitude').value = lng.toFixed(8);
            document.getElementById('displayLat').textContent = lat.toFixed(8);
            document.getElementById('displayLng').textContent = lng.toFixed(8);
            document.getElementById('coordDisplay').style.display = 'block';
        }
        
        function viewOnMap(lat, lng) {
            window.open(`https://www.google.com/maps?q=${lat},${lng}`, '_blank');
        }
        
        window.onload = initMap;
        
        document.getElementById('floodAreaForm').addEventListener('submit', function(e) {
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