<?php
require_once 'config.php';
requireAdmin();

$pdo = getDBConnection();
$csrfToken = generateCSRFToken();

// ดึงข้อมูลประเภทจุดช่วยเหลือ (เฉพาะ help_center)
$helpCenterTypes = $pdo->query("
    SELECT * FROM location_types 
    WHERE type = 'help_center' 
    ORDER BY name_th
")->fetchAll();

// ดึงข้อมูลอำเภอ
$districts = $pdo->query("SELECT id, name_th FROM districts ORDER BY name_th")->fetchAll();

$success = false;
$error = '';

// เพิ่มจุดช่วยเหลือ
if (isPostRequest() && isset($_POST['action']) && $_POST['action'] === 'add_help_center') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token';
    } else {
        try {
            $location_type_id = filter_input(INPUT_POST, 'location_type_id', FILTER_VALIDATE_INT);
            $name = sanitizeInput($_POST['name'] ?? '');
            $description = sanitizeInput($_POST['description'] ?? '');
            $address = sanitizeInput($_POST['address'] ?? '');
            $latitude = filter_input(INPUT_POST, 'latitude', FILTER_VALIDATE_FLOAT);
            $longitude = filter_input(INPUT_POST, 'longitude', FILTER_VALIDATE_FLOAT);
            $contact_name = sanitizeInput($_POST['contact_name'] ?? '');
            $contact_phone = sanitizeInput($_POST['contact_phone'] ?? '');
            $contact_line = sanitizeInput($_POST['contact_line'] ?? '');
            $operating_hours = sanitizeInput($_POST['operating_hours'] ?? '');
            $capacity = filter_input(INPUT_POST, 'capacity', FILTER_VALIDATE_INT) ?? 0;
            
            $sql = "INSERT INTO help_centers (
                location_type_id, name, description, address, 
                latitude, longitude, contact_name, contact_phone, 
                contact_line, operating_hours, capacity, created_by
            ) VALUES (
                :location_type_id, :name, :description, :address,
                :latitude, :longitude, :contact_name, :contact_phone,
                :contact_line, :operating_hours, :capacity, :created_by
            )";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'location_type_id' => $location_type_id,
                'name' => $name,
                'description' => $description,
                'address' => $address,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'contact_name' => $contact_name,
                'contact_phone' => $contact_phone,
                'contact_line' => $contact_line,
                'operating_hours' => $operating_hours,
                'capacity' => $capacity,
                'created_by' => $_SESSION['admin_id']
            ]);
            
            logActivity("Created help center: $name");
            $success = true;
            
        } catch (Exception $e) {
            logActivity("Error creating help center: " . $e->getMessage(), 'ERROR');
            $error = 'เกิดข้อผิดพลาดในการบันทึกข้อมูล';
        }
    }
}

// ดึงรายการจุดช่วยเหลือทั้งหมด
$helpCenters = $pdo->query("
    SELECT hc.*, lt.name_th as type_name, lt.color, lt.icon,
           a.full_name as creator_name
    FROM help_centers hc
    INNER JOIN location_types lt ON hc.location_type_id = lt.id
    LEFT JOIN admins a ON hc.created_by = a.id
    WHERE hc.is_active = 1
    ORDER BY hc.created_at DESC
")->fetchAll();

// ดึงรายการพื้นที่น้ำท่วม
$floodAreas = $pdo->query("
    SELECT fa.*, d.name_th as district_name,
           a.full_name as verifier_name
    FROM flood_areas fa
    INNER JOIN districts d ON fa.district_id = d.id
    LEFT JOIN admins a ON fa.verified_by = a.id
    WHERE fa.is_active = 1
    ORDER BY fa.water_level DESC, fa.created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการจุดช่วยเหลือ - Admin</title>
    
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
        
        /* Navbar */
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
        
        .page-title {
            margin-bottom: 30px;
        }
        
        .page-title h1 {
            font-size: 2rem;
            color: #2c3e50;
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
        
        .btn-success {
            background: #27ae60;
            color: white;
        }
        
        .btn-danger {
            background: #e74c3c;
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
    <!-- Navbar -->
    <nav class="navbar">
        <div class="navbar-brand">
            <i class="fas fa-map-marked-alt"></i> จัดการจุดช่วยเหลือ
        </div>
        <div class="navbar-links">
            <a href="admin_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
            <a href="admin_reports.php"><i class="fas fa-list"></i> รายงาน</a>
            <a href="admin_logout.php"><i class="fas fa-sign-out-alt"></i> ออกจากระบบ</a>
        </div>
    </nav>
    
    <div class="container">
        <div class="page-title">
            <h1><i class="fas fa-map-pin"></i> จัดการจุดช่วยเหลือและพื้นที่น้ำท่วม</h1>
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
        
        <!-- ฟอร์มเพิ่มจุดช่วยเหลือ -->
        <div class="card">
            <h2><i class="fas fa-plus-circle"></i> เพิ่มจุดช่วยเหลือใหม่</h2>
            
            <form method="POST" id="helpCenterForm">
                <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                <input type="hidden" name="action" value="add_help_center">
                <input type="hidden" name="latitude" id="latitude">
                <input type="hidden" name="longitude" id="longitude">
                
                <div class="form-row">
                    <div class="form-group">
                        <label>ประเภทจุด *</label>
                        <select name="location_type_id" class="form-control" required>
                            <option value="">เลือกประเภท</option>
                            <?php foreach ($helpCenterTypes as $type): ?>
                                <option value="<?= $type['id'] ?>"><?= h($type['name_th']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>ชื่อจุด *</label>
                        <input type="text" name="name" class="form-control" placeholder="เช่น จุดอพยพวัดใหญ่" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>รายละเอียด</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="ระบุรายละเอียดเพิ่มเติม"></textarea>
                </div>
                
                <div class="form-group">
                    <label>ที่อยู่ *</label>
                    <textarea name="address" class="form-control" rows="2" placeholder="ระบุที่อยู่โดยละเอียด" required></textarea>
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
                
                <h3 style="margin: 30px 0 15px; color: #2c3e50;">ข้อมูลติดต่อ</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>ชื่อผู้ติดต่อ</label>
                        <input type="text" name="contact_name" class="form-control" placeholder="ชื่อ-นามสกุล">
                    </div>
                    
                    <div class="form-group">
                        <label>เบอร์โทรศัพท์</label>
                        <input type="tel" name="contact_phone" class="form-control" placeholder="0XX-XXX-XXXX">
                    </div>
                    
                    <div class="form-group">
                        <label>Line ID</label>
                        <input type="text" name="contact_line" class="form-control" placeholder="Line ID">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>เวลาทำการ</label>
                        <input type="text" name="operating_hours" class="form-control" placeholder="เช่น 08:00-20:00">
                    </div>
                    
                    <div class="form-group">
                        <label>จำนวนที่รองรับ (คน)</label>
                        <input type="number" name="capacity" class="form-control" min="0" value="0">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> บันทึกจุดช่วยเหลือ
                </button>
            </form>
        </div>
        
        <!-- รายการจุดช่วยเหลือ -->
        <div class="card">
            <h2><i class="fas fa-list"></i> รายการจุดช่วยเหลือทั้งหมด (<?= count($helpCenters) ?>)</h2>
            
            <?php if (empty($helpCenters)): ?>
                <p style="text-align: center; color: #95a5a6; padding: 40px;">ยังไม่มีจุดช่วยเหลือ</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ประเภท</th>
                            <th>ชื่อจุด</th>
                            <th>ที่อยู่</th>
                            <th>ติดต่อ</th>
                            <th>จำนวนรองรับ</th>
                            <th>สร้างโดย</th>
                            <th>จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($helpCenters as $center): ?>
                            <tr>
                                <td>
                                    <span class="badge" style="background: <?= h($center['color']) ?>; color: white;">
                                        <i class="fas fa-<?= h($center['icon']) ?>"></i>
                                        <?= h($center['type_name']) ?>
                                    </span>
                                </td>
                                <td><strong><?= h($center['name']) ?></strong></td>
                                <td><?= h(mb_substr($center['address'], 0, 50)) ?>...</td>
                                <td>
                                    <?php if ($center['contact_phone']): ?>
                                        <i class="fas fa-phone"></i> <?= h($center['contact_phone']) ?><br>
                                    <?php endif; ?>
                                    <?php if ($center['contact_line']): ?>
                                        <i class="fab fa-line"></i> <?= h($center['contact_line']) ?>
                                    <?php endif; ?>
                                </td>
                                <td><?= number_format($center['capacity']) ?> คน</td>
                                <td><?= h($center['creator_name'] ?? '-') ?></td>
                                <td>
                                    <button onclick="viewOnMap(<?= $center['latitude'] ?>, <?= $center['longitude'] ?>)" class="btn btn-success" style="padding: 5px 10px; font-size: 0.85rem;">
                                        <i class="fas fa-map"></i> ดูแผนที่
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        
        <!-- รายการพื้นที่น้ำท่วม -->
        <div class="card">
            <h2><i class="fas fa-water"></i> พื้นที่น้ำท่วมที่ยืนยันแล้ว (<?= count($floodAreas) ?>)</h2>
            
            <?php if (empty($floodAreas)): ?>
                <p style="text-align: center; color: #95a5a6; padding: 40px;">ยังไม่มีพื้นที่น้ำท่วมที่ยืนยัน</p>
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
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($floodAreas as $area): ?>
                            <tr>
                                <td><strong><?= h($area['area_name']) ?></strong></td>
                                <td><?= h($area['district_name']) ?></td>
                                <td>
                                    <span class="badge water-level-<?= $area['water_level'] ?>">
                                        <?php
                                        $levelText = match($area['water_level']) {
                                            'low' => 'ต่ำ',
                                            'medium' => 'ปานกลาง',
                                            'high' => 'สูง',
                                            'critical' => 'วิกฤต',
                                            default => 'ไม่ระบุ'
                                        };
                                        echo $levelText;
                                        ?>
                                    </span>
                                </td>
                                <td><?= number_format($area['affected_people']) ?> คน</td>
                                <td><?= h($area['verifier_name'] ?? '-') ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($area['verified_at'])) ?></td>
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
                    url: 'http://maps.google.com/mapfiles/ms/icons/red-dot.png',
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
        
        // Form validation
        document.getElementById('helpCenterForm').addEventListener('submit', function(e) {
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