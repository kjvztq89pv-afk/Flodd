<?php
require_once 'config.php';
requireAdmin();

$pdo = getDBConnection();

// ดึงสถิติ
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'verified' THEN 1 ELSE 0 END) as verified,
        SUM(CASE WHEN status = 'helping' THEN 1 ELSE 0 END) as helping,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN urgency_level = 'critical' THEN 1 ELSE 0 END) as critical,
        SUM(people_count) as total_people
    FROM flood_reports 
    WHERE is_active = 1
")->fetch();

// ดึงรายงานล่าสุด
$recentReports = $pdo->query("
    SELECT 
        fr.*,
        d.name_th as district_name,
        lt.name_th as location_type_name,
        lt.color as location_type_color
    FROM flood_reports fr
    INNER JOIN districts d ON fr.district_id = d.id
    INNER JOIN location_types lt ON fr.location_type_id = lt.id
    WHERE fr.is_active = 1
    ORDER BY fr.created_at DESC
    LIMIT 10
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - ระบบรายงานน้ำท่วม</title>
    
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
            min-height: 100vh;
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
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .navbar-brand i {
            color: #667eea;
        }
        
        .navbar-user {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
        }
        
        .btn {
            padding: 10px 20px;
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
        
        .btn-danger {
            background: #e74c3c;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c0392b;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px 20px;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .stat-icon {
            width: 70px;
            height: 70px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: white;
        }
        
        .stat-icon.total { background: linear-gradient(135deg, #667eea, #764ba2); }
        .stat-icon.pending { background: linear-gradient(135deg, #f39c12, #e67e22); }
        .stat-icon.helping { background: linear-gradient(135deg, #3498db, #2980b9); }
        .stat-icon.critical { background: linear-gradient(135deg, #e74c3c, #c0392b); }
        .stat-icon.completed { background: linear-gradient(135deg, #27ae60, #229954); }
        .stat-icon.people { background: linear-gradient(135deg, #9b59b6, #8e44ad); }
        
        .stat-content h3 {
            font-size: 2.2rem;
            color: #2c3e50;
            font-weight: 700;
        }
        
        .stat-content p {
            color: #7f8c8d;
            font-size: 1rem;
        }
        
        /* Content Card */
        .content-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }
        
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-header h2 {
            font-size: 1.4rem;
            font-weight: 600;
        }
        
        .card-body {
            padding: 25px;
        }
        
        /* Table */
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        thead tr {
            background: #f8f9fa;
        }
        
        th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #2c3e50;
            border-bottom: 2px solid #e9ecef;
        }
        
        td {
            padding: 15px;
            border-bottom: 1px solid #e9ecef;
        }
        
        tbody tr:hover {
            background: #f8f9fa;
        }
        
        .report-code {
            font-weight: 700;
            color: #667eea;
        }
        
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .badge-pending { background: #f39c12; color: white; }
        .badge-verified { background: #3498db; color: white; }
        .badge-helping { background: #9b59b6; color: white; }
        .badge-completed { background: #27ae60; color: white; }
        
        .badge-low { background: #d4edda; color: #155724; }
        .badge-medium { background: #fff3cd; color: #856404; }
        .badge-high { background: #f8d7da; color: #721c24; }
        .badge-critical { background: #721c24; color: white; }
        
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 0.85rem;
        }
        
        .btn-info {
            background: #3498db;
            color: white;
        }
        
        .btn-info:hover {
            background: #2980b9;
        }
        
        .btn-success {
            background: #27ae60;
            color: white;
        }
        
        .btn-success:hover {
            background: #229954;
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            table {
                font-size: 0.9rem;
            }
            
            .card-body {
                padding: 15px;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="navbar-brand">
            <i class="fas fa-water"></i>
            Admin Dashboard
        </div>
        <div class="navbar-user">
            <div class="user-info">
                <div class="user-avatar">
                    <?= strtoupper(substr($_SESSION['admin_name'], 0, 1)) ?>
                </div>
                <div>
                    <strong><?= h($_SESSION['admin_name']) ?></strong>
                    <div style="font-size: 0.85rem; color: #7f8c8d;"><?= h($_SESSION['admin_role']) ?></div>
                </div>
            </div>
            <a href="admin_logout.php" class="btn btn-danger">
                <i class="fas fa-sign-out-alt"></i> ออกจากระบบ
            </a>
        </div>
    </nav>
    
    <div class="container">
        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fas fa-clipboard-list"></i>
                </div>
                <div class="stat-content">
                    <h3><?= number_format($stats['total']) ?></h3>
                    <p>รายงานทั้งหมด</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon pending">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <h3><?= number_format($stats['pending']) ?></h3>
                    <p>รอตรวจสอบ</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon helping">
                    <i class="fas fa-hands-helping"></i>
                </div>
                <div class="stat-content">
                    <h3><?= number_format($stats['helping']) ?></h3>
                    <p>กำลังช่วยเหลือ</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon critical">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= number_format($stats['critical']) ?></h3>
                    <p>สถานการณ์วิกฤต</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon completed">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= number_format($stats['completed']) ?></h3>
                    <p>เสร็จสิ้น</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon people">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3><?= number_format($stats['total_people']) ?></h3>
                    <p>ผู้ต้องการความช่วยเหลือ</p>
                </div>
            </div>
        </div>
        
        <!-- Recent Reports -->
        <div class="content-card">
            <div class="card-header">
                <h2><i class="fas fa-list"></i> รายงานล่าสุด</h2>
                <a href="admin_reports.php" class="btn btn-sm" style="background: white; color: #667eea;">
                    ดูทั้งหมด <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            <div class="card-body">
                <table>
                    <thead>
                        <tr>
                            <th>รหัสรายงาน</th>
                            <th>สถานที่</th>
                            <th>อำเภอ</th>
                            <th>ความเร่งด่วน</th>
                            <th>สถานะ</th>
                            <th>วันที่</th>
                            <th>จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentReports as $report): ?>
                            <tr>
                                <td>
                                    <span class="report-code"><?= h($report['report_code']) ?></span>
                                </td>
                                <td><?= h($report['location_name']) ?></td>
                                <td><?= h($report['district_name']) ?></td>
                                <td>
                                    <span class="badge badge-<?= $report['urgency_level'] ?>">
                                        <?= getUrgencyLabel($report['urgency_level']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-<?= $report['status'] ?>">
                                        <?= getStatusLabel($report['status']) ?>
                                    </span>
                                </td>
                                <td><?= date('d/m/Y H:i', strtotime($report['created_at'])) ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="admin_report_view.php?id=<?= $report['id'] ?>" class="btn btn-sm btn-info">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="admin_report_edit.php?id=<?= $report['id'] ?>" class="btn btn-sm btn-success">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>