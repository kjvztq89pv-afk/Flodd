<?php
require_once 'config.php';
require_once 'line_oa_functions.php';
requireAdmin();

$pdo = getDBConnection();
$csrfToken = generateCSRFToken();

$success = false;
$error = '';

// ดึงการตั้งค่า LINE OA ปัจจุบัน
$currentSettings = $pdo->query("SELECT * FROM line_oa_settings WHERE is_active = 1 LIMIT 1")->fetch();

// บันทึกการตั้งค่า LINE OA
if (isPostRequest() && isset($_POST['action']) && $_POST['action'] === 'save_line_oa') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token';
    } else {
        try {
            $channel_access_token = sanitizeInput($_POST['channel_access_token'] ?? '');
            $channel_secret = sanitizeInput($_POST['channel_secret'] ?? '');
            
            if (empty($channel_access_token) || empty($channel_secret)) {
                $error = 'กรุณากรอกข้อมูลให้ครบถ้วน';
            } else {
                if ($currentSettings) {
                    // อัปเดต
                    $stmt = $pdo->prepare("
                        UPDATE line_oa_settings 
                        SET channel_access_token = :token,
                            channel_secret = :secret,
                            updated_at = NOW()
                        WHERE id = :id
                    ");
                    $stmt->execute([
                        'token' => $channel_access_token,
                        'secret' => $channel_secret,
                        'id' => $currentSettings['id']
                    ]);
                } else {
                    // เพิ่มใหม่
                    $stmt = $pdo->prepare("
                        INSERT INTO line_oa_settings (channel_access_token, channel_secret)
                        VALUES (:token, :secret)
                    ");
                    $stmt->execute([
                        'token' => $channel_access_token,
                        'secret' => $channel_secret
                    ]);
                }
                
                logActivity("LINE OA settings saved");
                $success = true;
                
                // Refresh settings
                $currentSettings = $pdo->query("SELECT * FROM line_oa_settings WHERE is_active = 1 LIMIT 1")->fetch();
            }
            
        } catch (Exception $e) {
            logActivity("Error saving LINE OA: " . $e->getMessage(), 'ERROR');
            $error = 'เกิดข้อผิดพลาดในการบันทึกข้อมูล';
        }
    }
}

// เพิ่ม LINE User ID
if (isPostRequest() && isset($_POST['action']) && $_POST['action'] === 'add_line_user') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token';
    } else {
        try {
            $admin_id = filter_input(INPUT_POST, 'admin_id', FILTER_VALIDATE_INT);
            $line_user_id = sanitizeInput($_POST['line_user_id'] ?? '');
            
            if (!$admin_id || empty($line_user_id)) {
                $error = 'กรุณากรอกข้อมูลให้ครบถ้วน';
            } else {
                if (linkAdminLineUser($admin_id, $line_user_id)) {
                    // ส่งข้อความทดสอบ
                    $testMessage = [
                        [
                            'type' => 'text',
                            'text' => "✅ เชื่อมต่อ LINE OA สำเร็จ!\n\nคุณจะได้รับการแจ้งเตือนเมื่อมีรายงานใหม่"
                        ]
                    ];
                    sendLinePushMessage($line_user_id, $testMessage);
                    
                    logActivity("LINE user linked: " . $line_user_id);
                    $success = true;
                } else {
                    $error = 'ไม่สามารถเชื่อมต่อ LINE User ได้ กรุณาตรวจสอบ LINE User ID';
                }
            }
            
        } catch (Exception $e) {
            logActivity("Error linking LINE user: " . $e->getMessage(), 'ERROR');
            $error = 'เกิดข้อผิดพลาดในการเชื่อมต่อ';
        }
    }
}

// ทดสอบการส่งข้อความ
if (isPostRequest() && isset($_POST['action']) && $_POST['action'] === 'test_message') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token';
    } else {
        $testMessage = [
            [
                'type' => 'text',
                'text' => "🧪 ทดสอบการส่งข้อความ\n\nเวลา: " . date('d/m/Y H:i:s') . "\n\nระบบทำงานปกติ ✅"
            ]
        ];
        
        $result = sendLineToAllAdmins($testMessage);
        
        if ($result['sent'] > 0) {
            $success = true;
        } else {
            $error = 'ส่งข้อความไม่สำเร็จ: ' . ($result['message'] ?? 'Unknown error');
        }
    }
}

// ดึงรายการ Admin ทั้งหมด
$admins = $pdo->query("
    SELECT id, full_name, username 
    FROM admins 
    WHERE is_active = 1 
    ORDER BY full_name
")->fetchAll();

// ดึงรายการ Admin ที่เชื่อม LINE แล้ว
$linkedAdmins = $pdo->query("
    SELECT alu.*, a.full_name, a.username
    FROM admin_line_users alu
    INNER JOIN admins a ON alu.admin_id = a.id
    WHERE alu.is_active = 1
    ORDER BY alu.created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตั้งค่า LINE Official Account - Admin</title>
    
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
            background: #06c755;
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
            border-bottom: 3px solid #06c755;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            border: 2px solid #28a745;
            color: #155724;
        }
        
        .alert-error {
            background: #f8d7da;
            border: 2px solid #dc3545;
            color: #721c24;
        }
        
        .alert-info {
            background: #d1ecf1;
            border: 2px solid #17a2b8;
            color: #0c5460;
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
            border-color: #06c755;
        }
        
        .tutorial {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }
        
        .tutorial h3 {
            color: #1976d2;
            margin-bottom: 15px;
        }
        
        .tutorial ol {
            margin-left: 20px;
        }
        
        .tutorial li {
            margin-bottom: 10px;
            line-height: 1.6;
        }
        
        .tutorial code {
            background: #fff;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: monospace;
            color: #e91e63;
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
        
        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .user-profile img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
        }
        
        .webhook-url {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            border: 2px solid #e9ecef;
            font-family: monospace;
            word-break: break-all;
            margin: 15px 0;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">
            <i class="fab fa-line"></i> ตั้งค่า LINE Official Account
        </div>
        <div class="navbar-links">
            <a href="admin_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
            <a href="admin_logout.php"><i class="fas fa-sign-out-alt"></i> ออกจากระบบ</a>
        </div>
    </nav>
    
    <div class="container">
        <div style="margin-bottom: 30px;">
            <h1 style="color: #2c3e50;"><i class="fab fa-line"></i> ตั้งค่า LINE Official Account</h1>
            <p style="color: #7f8c8d; margin-top: 10px;">รับการแจ้งเตือนผ่าน LINE OA เมื่อมีรายงานใหม่</p>
        </div>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> บันทึกข้อมูลสำเร็จ!
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?= h($error) ?>
            </div>
        <?php endif; ?>
        
        <!-- ตั้งค่า LINE OA Channel -->
        <div class="card">
            <h2><i class="fas fa-cog"></i> ตั้งค่า LINE Official Account</h2>
            
            <?php if ($currentSettings): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> ระบบได้ตั้งค่า LINE OA แล้ว<br>
                    <small>อัปเดตล่าสุด: <?= date('d/m/Y H:i', strtotime($currentSettings['updated_at'])) ?></small>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                <input type="hidden" name="action" value="save_line_oa">
                
                <div class="form-group">
                    <label>Channel Access Token (Long-lived) *</label>
                    <textarea name="channel_access_token" 
                              class="form-control" 
                              rows="3"
                              placeholder="กรอก Channel Access Token"
                              required><?= $currentSettings ? h($currentSettings['channel_access_token']) : '' ?></textarea>
                    <small style="color: #7f8c8d;">ได้จาก LINE Developers Console > Messaging API > Channel access token</small>
                </div>
                
                <div class="form-group">
                    <label>Channel Secret *</label>
                    <input type="text" 
                           name="channel_secret" 
                           class="form-control"
                           placeholder="กรอก Channel Secret"
                           value="<?= $currentSettings ? h($currentSettings['channel_secret']) : '' ?>"
                           required>
                    <small style="color: #7f8c8d;">ได้จาก LINE Developers Console > Basic settings > Channel secret</small>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> <?= $currentSettings ? 'อัปเดตการตั้งค่า' : 'บันทึกการตั้งค่า' ?>
                </button>
                
                <?php if ($currentSettings): ?>
                    <form method="POST" style="display: inline-block; margin-left: 10px;">
                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                        <input type="hidden" name="action" value="test_message">
                        <button type="submit" class="btn" style="background: #3498db; color: white;">
                            <i class="fas fa-paper-plane"></i> ทดสอบส่งข้อความ
                        </button>
                    </form>
                <?php endif; ?>
            </form>
        </div>
        
        <!-- เพิ่ม LINE User ID -->
        <?php if ($currentSettings): ?>
            <div class="card">
                <h2><i class="fas fa-user-plus"></i> เชื่อมต่อ LINE User กับ Admin</h2>
                
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="action" value="add_line_user">
                    
                    <div class="form-group">
                        <label>เลือก Admin *</label>
                        <select name="admin_id" class="form-control" required>
                            <option value="">เลือก Admin</option>
                            <?php foreach ($admins as $admin): ?>
                                <option value="<?= $admin['id'] ?>" <?= $admin['id'] == $_SESSION['admin_id'] ? 'selected' : '' ?>>
                                    <?= h($admin['full_name']) ?> (<?= h($admin['username']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>LINE User ID *</label>
                        <input type="text" 
                               name="line_user_id" 
                               class="form-control"
                               placeholder="เช่น U1234567890abcdef1234567890abcdef"
                               required>
                        <small style="color: #7f8c8d;">
                            ดูวิธีหา LINE User ID ได้จากคู่มือด้านล่าง
                        </small>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-link"></i> เชื่อมต่อ LINE User
                    </button>
                </form>
            </div>
        <?php endif; ?>
        
        <!-- รายการ Admin ที่เชื่อม LINE -->
        <?php if (count($linkedAdmins) > 0): ?>
            <div class="card">
                <h2><i class="fas fa-users"></i> Admin ที่เชื่อม LINE แล้ว (<?= count($linkedAdmins) ?> คน)</h2>
                
                <table>
                    <thead>
                        <tr>
                            <th>Admin</th>
                            <th>LINE Display Name</th>
                            <th>LINE User ID</th>
                            <th>เชื่อมต่อเมื่อ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($linkedAdmins as $admin): ?>
                            <tr <?= $admin['admin_id'] == $_SESSION['admin_id'] ? 'style="background: #e8f5e9;"' : '' ?>>
                                <td>
                                    <strong><?= h($admin['full_name']) ?></strong>
                                    <?php if ($admin['admin_id'] == $_SESSION['admin_id']): ?>
                                        <span style="color: #27ae60; font-size: 0.85rem;"> (คุณ)</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($admin['picture_url']): ?>
                                        <div class="user-profile">
                                            <img src="<?= h($admin['picture_url']) ?>" alt="Profile">
                                            <span><?= h($admin['display_name']) ?></span>
                                        </div>
                                    <?php else: ?>
                                        <?= h($admin['display_name']) ?>
                                    <?php endif; ?>
                                </td>
                                <td style="font-family: monospace; font-size: 0.9rem;">
                                    <?= h($admin['line_user_id']) ?>
                                </td>
                                <td><?= date('d/m/Y H:i', strtotime($admin['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        
        <!-- คู่มือการใช้งาน -->
        <div class="card">
            <h2><i class="fas fa-book"></i> คู่มือการตั้งค่า LINE Official Account</h2>
            
            <div class="tutorial">
                <h3><i class="fas fa-lightbulb"></i> ขั้นตอนที่ 1: สร้าง LINE Official Account</h3>
                <ol>
                    <li>เปิดเว็บ <code>https://developers.line.biz/</code></li>
                    <li>Login ด้วยบัญชี LINE Business</li>
                    <li>คลิก <strong>"Create a new provider"</strong> (สร้างครั้งเดียว)</li>
                    <li>คลิก <strong>"Create a Messaging API channel"</strong></li>
                    <li>กรอกข้อมูล:
                        <ul>
                            <li>Channel name: ระบบรายงานน้ำท่วม</li>
                            <li>Channel description: ระบบแจ้งเตือนรายงานน้ำท่วม</li>
                            <li>Category: Government & public service</li>
                        </ul>
                    </li>
                    <li>คลิก <strong>"Create"</strong></li>
                </ol>
            </div>
            
            <div class="tutorial" style="margin-top: 20px;">
                <h3><i class="fas fa-key"></i> ขั้นตอนที่ 2: ดึง Channel Access Token</h3>
                <ol>
                    <li>เข้าไปที่ Channel ที่สร้าง</li>
                    <li>ไปที่แท็บ <strong>"Messaging API"</strong></li>
                    <li>ในส่วน <strong>"Channel access token"</strong>
                        <ul>
                            <li>คลิก <strong>"Issue"</strong> (ถ้ายังไม่มี)</li>
                            <li>คัดลอก Token ที่ได้</li>
                        </ul>
                    </li>
                    <li>ไปที่แท็บ <strong>"Basic settings"</strong></li>
                    <li>คัดลอก <strong>"Channel secret"</strong></li>
                    <li>นำทั้ง 2 ค่ามากรอกในฟอร์มด้านบน</li>
                </ol>
            </div>
            
            <div class="tutorial" style="margin-top: 20px;">
                <h3><i class="fas fa-user-check"></i> ขั้นตอนที่ 3: หา LINE User ID</h3>
                <p><strong>วิธีที่ 1: ใช้ LINE Official Account Manager</strong></p>
                <ol>
                    <li>เพิ่มเพื่อน LINE OA ที่สร้างขึ้น</li>
                    <li>ส่งข้อความไปหา Bot</li>
                    <li>ไปที่ <code>https://manager.line.biz/</code></li>
                    <li>เลือก Account</li>
                    <li>ไปที่ <strong>"Chats"</strong></li>
                    <li>คลิกที่ชื่อผู้ใช้</li>
                    <li>จะเห็น <strong>"User ID"</strong> ด้านขวา</li>
                </ol>
                
                <p style="margin-top: 15px;"><strong>วิธีที่ 2: ใช้ Webhook (แนะนำ)</strong></p>
                <ol>
                    <li>ตั้งค่า Webhook URL ใน LINE Developers:
                        <div class="webhook-url">
                            <?= (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] ?>/line_webhook.php
                        </div>
                    </li>
                    <li>เปิดใช้งาน <strong>"Use webhook"</strong></li>
                    <li>เพิ่มเพื่อน LINE OA</li>
                    <li>ส่งข้อความใดก็ได้ไปหา Bot</li>
                    <li>ระบบจะบันทึก User ID อัตโนมัติ</li>
                    <li>ตรวจสอบใน Log หรือ Database</li>
                </ol>
            </div>
            
            <div style="background: #fff3cd; padding: 15px; border-radius: 8px; margin-top: 20px; border-left: 4px solid #ffc107;">
                <strong><i class="fas fa-exclamation-triangle"></i> ข้อควรระวัง:</strong>
                <ul style="margin: 10px 0 0 20px;">
                    <li>Channel Access Token จะไม่หมดอายุ (Long-lived)</li>
                    <li>เก็บรักษา Token และ Secret ให้ปลอดภัย</li>
                    <li>ห้ามแชร์ Token ให้ผู้อื่น</li>
                    <li>แต่ละ Admin ต้องเพิ่มเพื่อน LINE OA และลิงก์ User ID</li>
                </ul>
            </div>
        </div>
        
        <!-- ตัวอย่างข้อความ -->
        <div class="card">
            <h2><i class="fas fa-envelope"></i> ตัวอย่างข้อความที่จะได้รับ</h2>
            
            <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; border-left: 4px solid #06c755;">
                <p style="margin: 0 0 10px 0;"><strong>📱 Flex Message (Rich UI)</strong></p>
                <ul style="margin-left: 20px;">
                    <li>แสดงข้อมูลครบถ้วนในรูปแบบ Card</li>
                    <li>มีสีตามระดับความเร่งด่วน</li>
                    <li>ปุ่มดูแผนที่ (เปิด Google Maps)</li>
                    <li>ปุ่มโทรติดต่อ (โทรออกทันที)</li>
                    <li>แสดงข้อมูล: รหัส, ประเภท, พื้นที่, ความเร่งด่วน, ผู้ต้องการช่วยเหลือ</li>
                </ul>
            </div>
        </div>
    </div>
</body>
</html>