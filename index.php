<?php
require_once 'config.php';

$pdo = getDBConnection();

// ดึงข้อมูลสถิติ
$stats = [];

// รายงานจากประชาชน
$stmt = $pdo->query("SELECT COUNT(*) as total FROM flood_reports WHERE is_active = 1");
$stats['reports'] = $stmt->fetch()['total'];

// จุดช่วยเหลือ
$stmt = $pdo->query("SELECT COUNT(*) as total FROM help_centers WHERE is_active = 1");
$stats['help_centers'] = $stmt->fetch()['total'];

// พื้นที่น้ำท่วม
$stmt = $pdo->query("SELECT COUNT(*) as total FROM flood_areas WHERE is_active = 1");
$stats['flood_areas'] = $stmt->fetch()['total'];

// ผู้ต้องการความช่วยเหลือ
$stmt = $pdo->query("SELECT COALESCE(SUM(people_count), 0) as total FROM flood_reports WHERE is_active = 1 AND status != 'completed'");
$stats['people'] = $stmt->fetch()['total'];

// ดึงข้อมูลอำเภอ
$districts = $pdo->query("SELECT id, name_th FROM districts ORDER BY name_th")->fetchAll();

// ดึงข้อมูลประเภท
$locationTypes = $pdo->query("SELECT id, name_th, icon, color FROM location_types ORDER BY name_th")->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ระบบรายงานน้ำท่วม จังหวัดสงขลา</title>
    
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
        }
        
        .container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* Header */
        header {
            background: rgba(255, 255, 255, 0.95);
            padding: 20px 30px;
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        h1 {
            color: #2c3e50;
            font-size: 2rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        h1 i {
            color: #667eea;
        }
        
        .header-buttons {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: #34495e;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #2c3e50;
        }
        
        /* Stats */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }
        
        .stat-icon.reports { background: linear-gradient(135deg, #667eea, #764ba2); }
        .stat-icon.help-centers { background: linear-gradient(135deg, #27ae60, #229954); }
        .stat-icon.flood-areas { background: linear-gradient(135deg, #e74c3c, #c0392b); }
        .stat-icon.people { background: linear-gradient(135deg, #f39c12, #e67e22); }
        
        .stat-content h3 {
            font-size: 2rem;
            color: #2c3e50;
            font-weight: 700;
        }
        
        .stat-content p {
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        
        /* Main Content */
        .main-content {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 20px;
        }
        
        .map-section {
            background: white;
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .section-header {
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .section-header h2 {
            font-size: 1.3rem;
            font-weight: 600;
        }
        
        #map {
            height: 700px;
            width: 100%;
        }
        
        /* Emergency Contacts Sidebar */
        .emergency-sidebar {
            background: white;
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            max-height: 770px;
            display: flex;
            flex-direction: column;
        }
        
        .emergency-header {
            padding: 20px;
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
        }
        
        .emergency-header h2 {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .emergency-header p {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .emergency-list {
            padding: 15px;
            overflow-y: auto;
            flex: 1;
        }
        
        .emergency-item {
            background: #f8f9fa;
            border-left: 4px solid #e74c3c;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 12px;
            transition: all 0.3s;
        }
        
        .emergency-item:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transform: translateX(5px);
        }
        
        .emergency-item h3 {
            color: #2c3e50;
            font-size: 1rem;
            margin-bottom: 8px;
        }
        
        .emergency-phone {
            font-size: 1.5rem;
            font-weight: 700;
            color: #e74c3c;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .emergency-phone a {
            color: #e74c3c;
            text-decoration: none;
        }
        
        .emergency-phone a:hover {
            text-decoration: underline;
        }
        
        .emergency-description {
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        
        .call-button {
            display: inline-block;
            background: #27ae60;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            margin-top: 8px;
            transition: all 0.3s;
        }
        
        .call-button:hover {
            background: #229954;
            transform: translateY(-2px);
        }
        
        /* Legend */
        .map-legend {
            padding: 20px;
            background: #f8f9fa;
            border-top: 1px solid #e9ecef;
        }
        
        .legend-title {
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 1.1rem;
        }
        
        .legend-items {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 10px;
        }
        
        .legend-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.9rem;
        }
        
        .legend-icon {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 0.8rem;
        }
        
        .loading {
            text-align: center;
            padding: 40px;
            color: #95a5a6;
        }
        
        @media (max-width: 1200px) {
            .main-content {
                grid-template-columns: 1fr;
            }
            
            .emergency-sidebar {
                max-height: 400px;
            }
        }
        
        @media (max-width: 768px) {
            h1 {
                font-size: 1.5rem;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            #map {
                height: 400px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <header>
            <div class="header-content">
                <h1>
                    <i class="fas fa-water"></i>
                    ระบบรายงานน้ำท่วม จังหวัดสงขลา
                </h1>
                <div class="header-buttons">
                    <a href="report_google.php" class="btn btn-primary">
                        <i class="fas fa-plus-circle"></i> แจ้งเหตุน้ำท่วม
                    </a>
                    <a href="admin_login.php" class="btn btn-secondary">
                        <i class="fas fa-user-shield"></i> Admin
                    </a>
                </div>
            </div>
        </header>
        
        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon reports">
                    <i class="fas fa-clipboard-list"></i>
                </div>
                <div class="stat-content">
                    <h3><?= number_format($stats['reports']) ?></h3>
                    <p>รายงานจากประชาชน</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon help-centers">
                    <i class="fas fa-hands-helping"></i>
                </div>
                <div class="stat-content">
                    <h3><?= number_format($stats['help_centers']) ?></h3>
                    <p>จุดช่วยเหลือ</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon flood-areas">
                    <i class="fas fa-water"></i>
                </div>
                <div class="stat-content">
                    <h3><?= number_format($stats['flood_areas']) ?></h3>
                    <p>พื้นที่น้ำท่วม</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon people">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3><?= number_format($stats['people']) ?></h3>
                    <p>ผู้ต้องการความช่วยเหลือ</p>
                </div>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <!-- Map Section -->
            <div class="map-section">
                <div class="section-header">
                    <h2><i class="fas fa-map-marked-alt"></i> แผนที่สถานการณ์น้ำท่วม</h2>
                </div>
                <div id="map"></div>
                
                <!-- Legend -->
                <div class="map-legend">
                    <div class="legend-title"><i class="fas fa-info-circle"></i> สัญลักษณ์บนแผนที่</div>
                    <div class="legend-items">
                        <div class="legend-item">
                            <div class="legend-icon" style="background: #27ae60;">
                                <i class="fas fa-home"></i>
                            </div>
                            <span>จุดอพยพ</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon" style="background: #16a085;">
                                <i class="fas fa-utensils"></i>
                            </div>
                            <span>จุดอาหาร</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon" style="background: #2980b9;">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                            <span>จุดขายอาหาร</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon" style="background: #8e44ad;">
                                <i class="fas fa-hands-helping"></i>
                            </div>
                            <span>ศูนย์ช่วยเหลือ</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon" style="background: #27ae60;">
                                <i class="fas fa-flag"></i>
                            </div>
                            <span>น้ำท่วมต่ำ</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon" style="background: #f39c12;">
                                <i class="fas fa-flag"></i>
                            </div>
                            <span>น้ำท่วมปานกลาง</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon" style="background: #e74c3c;">
                                <i class="fas fa-flag"></i>
                            </div>
                            <span>น้ำท่วมสูง</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon" style="background: #c0392b;">
                                <i class="fas fa-flag"></i>
                            </div>
                            <span>น้ำท่วมวิกฤต</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Emergency Contacts Sidebar -->
            <div class="emergency-sidebar">
                <div class="emergency-header">
                    <h2><i class="fas fa-phone-alt"></i> เบอร์ติดต่อฉุกเฉิน</h2>
                    <p>โทรด่วนเมื่อต้องการความช่วยเหลือ</p>
                </div>
                <div class="emergency-list" id="emergencyList">
                    <div class="loading">
                        <i class="fas fa-spinner fa-spin" style="font-size: 2rem;"></i>
                        <p>กำลังโหลด...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://maps.googleapis.com/maps/api/js?key=<?= GOOGLE_MAPS_API_KEY ?>&language=th&region=TH"></script>
    
    <script>
        let map;
        let markers = [];
        
        // Initialize Map
        function initMap() {
            const songkhla = { lat: 7.1756, lng: 100.6114 };
            
            map = new google.maps.Map(document.getElementById('map'), {
                zoom: 10,
                center: songkhla,
                mapTypeControl: true,
                streetViewControl: true,
                fullscreenControl: true,
                zoomControl: true
            });
            
            // Load all data
            loadEmergencyContacts();
            loadAllMarkers();
        }
        
        // Load Emergency Contacts
        function loadEmergencyContacts() {
            fetch('api_emergency_contacts.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.contacts.length > 0) {
                        displayEmergencyContacts(data.contacts);
                    } else {
                        document.getElementById('emergencyList').innerHTML = `
                            <div class="loading">
                                <i class="fas fa-phone-slash" style="font-size: 2rem; opacity: 0.3;"></i>
                                <p>ยังไม่มีเบอร์ติดต่อ</p>
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    console.error('Error loading contacts:', error);
                    document.getElementById('emergencyList').innerHTML = `
                        <div class="loading" style="color: #e74c3c;">
                            <i class="fas fa-exclamation-triangle" style="font-size: 2rem;"></i>
                            <p>เกิดข้อผิดพลาดในการโหลด</p>
                        </div>
                    `;
                });
        }
        
        // Display Emergency Contacts
        function displayEmergencyContacts(contacts) {
            const html = contacts.map(contact => `
                <div class="emergency-item">
                    <h3>${contact.title}</h3>
                    <div class="emergency-phone">
                        <i class="fas fa-phone"></i>
                        <a href="tel:${contact.phone.replace(/[^0-9]/g, '')}">${contact.phone}</a>
                    </div>
                    ${contact.description ? `<div class="emergency-description">${contact.description}</div>` : ''}
                    <a href="tel:${contact.phone.replace(/[^0-9]/g, '')}" class="call-button">
                        <i class="fas fa-phone"></i> โทรเลย
                    </a>
                </div>
            `).join('');
            
            document.getElementById('emergencyList').innerHTML = html;
        }
        
        // Load All Markers
        async function loadAllMarkers() {
            try {
                // Load all data in parallel
                const [reportsData, helpCentersData, floodAreasData] = await Promise.all([
                    fetch('api_reports.php').then(r => r.json()),
                    fetch('api_help_centers.php').then(r => r.json()),
                    fetch('api_flood_areas.php').then(r => r.json())
                ]);
                
                // Add Reports from public
                if (reportsData.success) {
                    reportsData.reports.forEach(report => {
                        addReportMarker(report);
                    });
                }
                
                // Add Help Centers
                if (helpCentersData.success) {
                    helpCentersData.help_centers.forEach(center => {
                        addHelpCenterMarker(center);
                    });
                }
                
                // Add Flood Areas
                if (floodAreasData.success) {
                    floodAreasData.flood_areas.forEach(area => {
                        addFloodAreaMarker(area);
                    });
                }
                
            } catch (error) {
                console.error('Error loading markers:', error);
            }
        }
        
        // Add Report Marker (from public reports)
        function addReportMarker(report) {
            const color = {
                'low': '#27ae60',
                'medium': '#f39c12',
                'high': '#e74c3c',
                'critical': '#c0392b'
            }[report.urgency_level] || '#95a5a6';
            
            const marker = new google.maps.Marker({
                position: { lat: report.latitude, lng: report.longitude },
                map: map,
                title: report.report_code,
                icon: {
                    path: google.maps.SymbolPath.CIRCLE,
                    scale: 8,
                    fillColor: color,
                    fillOpacity: 0.8,
                    strokeColor: '#ffffff',
                    strokeWeight: 2
                }
            });
            
            const infoWindow = new google.maps.InfoWindow({
                content: createReportInfoWindow(report)
            });
            
            marker.addListener('click', () => {
                closeAllInfoWindows();
                infoWindow.open(map, marker);
            });
            
            markers.push({ marker, infoWindow });
        }
        
        // Add Help Center Marker
        function addHelpCenterMarker(center) {
            const marker = new google.maps.Marker({
                position: { lat: center.latitude, lng: center.longitude },
                map: map,
                title: center.name,
                icon: {
                    path: google.maps.SymbolPath.CIRCLE,
                    scale: 12,
                    fillColor: center.color,
                    fillOpacity: 1,
                    strokeColor: '#ffffff',
                    strokeWeight: 3
                }
            });
            
            const infoWindow = new google.maps.InfoWindow({
                content: createHelpCenterInfoWindow(center)
            });
            
            marker.addListener('click', () => {
                closeAllInfoWindows();
                infoWindow.open(map, marker);
            });
            
            markers.push({ marker, infoWindow });
        }
        
        // Add Flood Area Marker (with Flag)
        function addFloodAreaMarker(area) {
            // Create custom flag icon
            const flagIcon = {
                url: `data:image/svg+xml;charset=UTF-8,${encodeURIComponent(`
                    <svg xmlns="http://www.w3.org/2000/svg" width="40" height="60" viewBox="0 0 40 60">
                        <path d="M5,5 L35,5 L35,25 L20,20 L5,25 Z" fill="${area.color}" stroke="#ffffff" stroke-width="2"/>
                        <line x1="5" y1="5" x2="5" y2="55" stroke="${area.color}" stroke-width="3"/>
                        <circle cx="5" cy="55" r="3" fill="${area.color}"/>
                    </svg>
                `)}`,
                scaledSize: new google.maps.Size(40, 60),
                anchor: new google.maps.Point(5, 55)
            };
            
            const marker = new google.maps.Marker({
                position: { lat: area.latitude, lng: area.longitude },
                map: map,
                title: area.area_name,
                icon: flagIcon,
                zIndex: 1000 // Show on top
            });
            
            const infoWindow = new google.maps.InfoWindow({
                content: createFloodAreaInfoWindow(area)
            });
            
            marker.addListener('click', () => {
                closeAllInfoWindows();
                infoWindow.open(map, marker);
            });
            
            markers.push({ marker, infoWindow });
        }
        
        // Create Info Window Content
        function createReportInfoWindow(report) {
            return `
                <div style="font-family: 'Sarabun', sans-serif; min-width: 250px;">
                    <h3 style="margin: 0 0 10px 0; color: #2c3e50;">${report.report_code}</h3>
                    <p style="margin: 5px 0;"><strong>สถานที่:</strong> ${report.location_name}</p>
                    <p style="margin: 5px 0;"><strong>ประเภท:</strong> ${report.location_type_name}</p>
                    <p style="margin: 5px 0;"><strong>ความเร่งด่วน:</strong> <span style="color: ${getUrgencyColor(report.urgency_level)}; font-weight: 600;">${getUrgencyText(report.urgency_level)}</span></p>
                    <p style="margin: 5px 0;"><strong>ผู้ต้องการช่วยเหลือ:</strong> ${report.people_count} คน</p>
                    <hr style="margin: 10px 0; border: none; border-top: 1px solid #e9ecef;">
                    <p style="margin: 5px 0;"><strong>รายละเอียด:</strong></p>
                    <p style="margin: 0; color: #666;">${report.help_message}</p>
                    <p style="margin: 10px 0 0 0;"><strong>ติดต่อ:</strong> ${report.contact_name} (${report.contact_phone})</p>
                </div>
            `;
        }
        
        function createHelpCenterInfoWindow(center) {
            return `
                <div style="font-family: 'Sarabun', sans-serif; min-width: 250px;">
                    <h3 style="margin: 0 0 10px 0; color: ${center.color};">
                        <i class="fas fa-${center.icon}"></i> ${center.name}
                    </h3>
                    <p style="margin: 5px 0;"><strong>ประเภท:</strong> ${center.type_name}</p>
                    ${center.description ? `<p style="margin: 5px 0;">${center.description}</p>` : ''}
                    <p style="margin: 5px 0;"><strong>ที่อยู่:</strong> ${center.address}</p>
                    ${center.operating_hours ? `<p style="margin: 5px 0;"><strong>เวลาทำการ:</strong> ${center.operating_hours}</p>` : ''}
                    ${center.capacity > 0 ? `<p style="margin: 5px 0;"><strong>จำนวนรองรับ:</strong> ${center.capacity} คน</p>` : ''}
                    <hr style="margin: 10px 0; border: none; border-top: 1px solid #e9ecef;">
                    ${center.contact_phone ? `
                        <p style="margin: 5px 0;"><strong>ติดต่อ:</strong></p>
                        <p style="margin: 5px 0;"><i class="fas fa-phone"></i> ${center.contact_phone}</p>
                    ` : ''}
                    ${center.contact_line ? `<p style="margin: 5px 0;"><i class="fab fa-line"></i> ${center.contact_line}</p>` : ''}
                </div>
            `;
        }
        
        function createFloodAreaInfoWindow(area) {
            return `
                <div style="font-family: 'Sarabun', sans-serif; min-width: 250px;">
                    <h3 style="margin: 0 0 10px 0; color: ${area.color};">
                        <i class="fas fa-flag"></i> ${area.area_name}
                    </h3>
                    <p style="margin: 5px 0;"><strong>พื้นที่:</strong> ${area.district_name}${area.subdistrict_name ? ' > ' + area.subdistrict_name : ''}</p>
                    <p style="margin: 5px 0;">
                        <strong>ระดับน้ำ:</strong> 
                        <span style="background: ${area.color}; color: white; padding: 3px 10px; border-radius: 15px; font-weight: 600;">
                            ${area.level_text}
                        </span>
                    </p>
                    ${area.affected_people > 0 ? `<p style="margin: 5px 0;"><strong>ผู้ได้รับผลกระทบ:</strong> ${area.affected_people} คน</p>` : ''}
                    ${area.description ? `
                        <hr style="margin: 10px 0; border: none; border-top: 1px solid #e9ecef;">
                        <p style="margin: 5px 0;"><strong>รายละเอียด:</strong></p>
                        <p style="margin: 0; color: #666;">${area.description}</p>
                    ` : ''}
                    <p style="margin: 10px 0 0 0; font-size: 0.85rem; color: #95a5a6;">
                        <i class="fas fa-check-circle"></i> ยืนยันโดย Admin
                    </p>
                </div>
            `;
        }
        
        function closeAllInfoWindows() {
            markers.forEach(item => {
                if (item.infoWindow) {
                    item.infoWindow.close();
                }
            });
        }
        
        function getUrgencyColor(level) {
            const colors = {
                'low': '#27ae60',
                'medium': '#f39c12',
                'high': '#e74c3c',
                'critical': '#c0392b'
            };
            return colors[level] || '#95a5a6';
        }
        
        function getUrgencyText(level) {
            const labels = {
                'low': 'ต่ำ',
                'medium': 'ปานกลาง',
                'high': 'สูง',
                'critical': 'วิกฤต'
            };
            return labels[level] || 'ไม่ระบุ';
        }
        
        // Initialize
        window.onload = initMap;
        
        // Auto refresh every 30 seconds
        setInterval(() => {
            // Clear old markers
            markers.forEach(item => item.marker.setMap(null));
            markers = [];
            
            // Reload all markers
            loadAllMarkers();
        }, 30000);
    </script>
</body>
</html>