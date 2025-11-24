<?php
require_once 'config.php';
requireAdmin();

$pdo = getDBConnection();
$csrfToken = generateCSRFToken();

$success = false;
$error = '';

// เพิ่มเบอร์ติดต่อ
if (isPostRequest() && isset($_POST['action']) && $_POST['action'] === 'add_contact') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token';
    } else {
        try {
            $title = sanitizeInput($_POST['title'] ?? '');
            $phone = sanitizeInput($_POST['phone'] ?? '');
            $description = sanitizeInput($_POST['description'] ?? '');
            $display_order = filter_input(INPUT_POST, 'display_order', FILTER_VALIDATE_INT) ?? 0;
            
            $sql = "INSERT INTO emergency_contacts (title, phone, description, display_order) 
                    VALUES (:title, :phone, :description, :display_order)";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'title' => $title,
                'phone' => $phone,
                'description' => $description,
                'display_order' => $display_order
            ]);
            
            logActivity("Created emergency contact: $title");
            $success = true;
            
        } catch (Exception $e) {
            logActivity("Error creating emergency contact: " . $e->getMessage(), 'ERROR');
            $error = 'เกิดข้อผิดพลาดในการบันทึกข้อมูล';
        }
    }
}

// ลบเบอร์ติดต่อ
if (isPostRequest() && isset($_POST['action']) && $_POST['action'] === 'delete_contact') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token';
    } else {
        try {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            
            $stmt = $pdo->prepare("UPDATE emergency_contacts SET is_active = 0 WHERE id = :id");
            $stmt->execute(['id' => $id]);
            
            logActivity("Deleted emergency contact ID: $id");
            $success = true;
            
        } catch (Exception $e) {
            logActivity("Error deleting emergency contact: " . $e->getMessage(), 'ERROR');
            $error = 'เกิดข้อผิดพลาดในการลบข้อมูล';
        }
    }
}

// ดึงรายการเบอร์ติดต่อ
$contacts = $pdo->query("
    SELECT * FROM emergency_contacts 
    WHERE is_active = 1 
    ORDER BY display_order ASC, id ASC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการเบอร์ติดต่อฉุกเฉิน - Admin</title>
    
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
            max-width: 1200px;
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
        
        .contact-list {
            display: grid;
            gap: 15px;
        }
        
        .contact-item {
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 20px;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: start;
            transition: all 0.3s;
        }
        
        .contact-item:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .contact-info h3 {
            color: #2c3e50;
            margin-bottom: 8px;
            font-size: 1.2rem;
        }
        
        .contact-phone {
            font-size: 1.5rem;
            font-weight: 700;
            color: #667eea;
            margin-bottom: 5px;
        }
        
        .contact-description {
            color: #7f8c8d;
            font-size: 0.95rem;
        }
        
        .contact-order {
            background: #667eea;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.2rem;
        }
        
        .contact-actions {
            display: flex;
            gap: 10px;
        }
        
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
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #95a5a6;
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">
            <i class="fas fa-phone"></i> จัดการเบอร์ติดต่อฉุกเฉิน
        </div>
        <div class="navbar-links">
            <a href="admin_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
            <a href="admin_help_centers.php"><i class="fas fa-map-pin"></i> จุดช่วยเหลือ</a>
            <a href="admin_flood_areas.php"><i class="fas fa-water"></i> พื้นที่น้ำท่วม</a>
            <a href="admin_logout.php"><i class="fas fa-sign-out-alt"></i> ออกจากระบบ</a>
        </div>
    </nav>
    
    <div class="container">
        <div style="margin-bottom: 30px;">
            <h1 style="color: #2c3e50;"><i class="fas fa-phone-alt"></i> จัดการเบอร์ติดต่อฉุกเฉิน</h1>
            <p style="color: #7f8c8d; margin-top: 10px;">เบอร์เหล่านี้จะแสดงที่มุมขวาบนหน้าแรก</p>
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
        
        <!-- ฟอร์มเพิ่มเบอร์ติดต่อ -->
        <div class="card">
            <h2><i class="fas fa-plus-circle"></i> เพิ่มเบอร์ติดต่อใหม่</h2>
            
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                <input type="hidden" name="action" value="add_contact">
                
                <div class="form-row">
                    <div class="form-group">
                        <label>ชื่อหน่วยงาน *</label>
                        <input type="text" name="title" class="form-control" placeholder="เช่น ศูนย์ป้องกันฯ จ.สงขลา" required>
                    </div>
                    
                    <div class="form-group">
                        <label>เบอร์โทรศัพท์ *</label>
                        <input type="text" name="phone" class="form-control" placeholder="เช่น 074-331-055 หรือ 1669" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>คำอธิบาย</label>
                        <input type="text" name="description" class="form-control" placeholder="เช่น แจ้งเหตุฉุกเฉิน">
                    </div>
                    
                    <div class="form-group">
                        <label>ลำดับการแสดง</label>
                        <input type="number" name="display_order" class="form-control" min="0" value="0" placeholder="0 = แสดงก่อนสุด">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> บันทึกเบอร์ติดต่อ
                </button>
            </form>
        </div>
        
        <!-- รายการเบอร์ติดต่อ -->
        <div class="card">
            <h2><i class="fas fa-list"></i> เบอร์ติดต่อทั้งหมด (<?= count($contacts) ?>)</h2>
            
            <?php if (empty($contacts)): ?>
                <div class="empty-state">
                    <i class="fas fa-phone-slash"></i>
                    <p>ยังไม่มีเบอร์ติดต่อฉุกเฉิน</p>
                </div>
            <?php else: ?>
                <div class="contact-list">
                    <?php foreach ($contacts as $contact): ?>
                        <div class="contact-item">
                            <div style="display: flex; gap: 20px; align-items: start; flex: 1;">
                                <div class="contact-order"><?= $contact['display_order'] ?></div>
                                <div class="contact-info">
                                    <h3><?= h($contact['title']) ?></h3>
                                    <div class="contact-phone">
                                        <i class="fas fa-phone"></i> <?= h($contact['phone']) ?>
                                    </div>
                                    <?php if ($contact['description']): ?>
                                        <div class="contact-description">
                                            <?= h($contact['description']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="contact-actions">
                                <form method="POST" style="display: inline;" onsubmit="return confirm('ต้องการลบเบอร์นี้หรือไม่?')">
                                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                    <input type="hidden" name="action" value="delete_contact">
                                    <input type="hidden" name="id" value="<?= $contact['id'] ?>">
                                    <button type="submit" class="btn btn-danger" style="padding: 8px 16px; font-size: 0.9rem;">
                                        <i class="fas fa-trash"></i> ลบ
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>