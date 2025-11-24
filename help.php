<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>คำแนะนำการใช้งาน - ระบบรายงานน้ำท่วม</title>
    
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
        }
        
        .help-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            margin-bottom: 20px;
        }
        
        .help-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .help-header h1 {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        .help-body {
            padding: 40px;
        }
        
        .section {
            margin-bottom: 40px;
        }
        
        .section h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 3px solid #667eea;
        }
        
        .step {
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 20px;
            margin-bottom: 15px;
            border-radius: 8px;
        }
        
        .step h3 {
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            border: 2px solid #28a745;
            color: #155724;
        }
        
        .alert-warning {
            background: #fff3cd;
            border: 2px solid #ffc107;
            color: #856404;
        }
        
        .alert-danger {
            background: #f8d7da;
            border: 2px solid #dc3545;
            color: #721c24;
        }
        
        .tip-box {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding: 15px 20px;
            border-radius: 8px;
            margin-top: 20px;
        }
        
        ul {
            margin-left: 30px;
            margin-top: 10px;
        }
        
        li {
            margin-bottom: 10px;
            line-height: 1.6;
        }
        
        .video-placeholder {
            background: #f0f0f0;
            border: 2px dashed #ccc;
            border-radius: 8px;
            padding: 60px;
            text-align: center;
            color: #999;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="report_google.php" class="back-button">
            <i class="fas fa-arrow-left"></i> กลับไปแจ้งเหตุ
        </a>
        
        <div class="help-card">
            <div class="help-header">
                <h1><i class="fas fa-question-circle"></i> คำแนะนำการระบุตำแหน่งที่แม่นยำ</h1>
                <p>เรียนรู้วิธีการระบุตำแหน่งให้แม่นยำที่สุด</p>
            </div>
            
            <div class="help-body">
                <!-- แนะนำ 3 วิธี -->
                <div class="section">
                    <h2><i class="fas fa-map-marked-alt"></i> 3 วิธีระบุตำแหน่ง</h2>
                    
                    <div class="alert alert-success">
                        <strong><i class="fas fa-star"></i> แนะนำ!</strong> ใช้วิธีค้นหาสถานที่ (วิธีที่ 1) เพื่อความแม่นยำสูงสุด
                    </div>
                    
                    <!-- วิธีที่ 1 -->
                    <div class="step">
                        <h3>1️⃣ ค้นหาสถานที่ (แนะนำที่สุด ⭐⭐⭐⭐⭐)</h3>
                        <p><strong>ความแม่นยำ:</strong> 1-10 เมตร</p>
                        <p><strong>วิธีใช้:</strong></p>
                        <ul>
                            <li>พิมพ์ชื่อสถานที่ในช่องค้นหาด้านบนแผนที่</li>
                            <li>เช่น: "โรงเรียนบ้านนา", "วัดใหญ่ หาดใหญ่", "ตลาดกิมยง"</li>
                            <li>เลือกสถานที่จากรายการที่แสดง</li>
                            <li>หมุดสีแดงจะปรากฏที่ตำแหน่งนั้น</li>
                        </ul>
                        
                        <div class="tip-box">
                            <strong><i class="fas fa-lightbulb"></i> เคล็ดลับ:</strong>
                            <ul style="margin-bottom: 0;">
                                <li>พิมพ์ชื่อสถานที่ที่มีชื่อเป็นทางการ</li>
                                <li>ใส่ชื่ออำเภอหรือจังหวัดด้วยจะแม่นยำขึ้น</li>
                                <li>ถ้าไม่เจอ ลองพิมพ์ชื่อถนนหรือสถานที่ใกล้เคียง</li>
                            </ul>
                        </div>
                    </div>
                    
                    <!-- วิธีที่ 2 -->
                    <div class="step">
                        <h3>2️⃣ คลิกบนแผนที่ (⭐⭐⭐⭐)</h3>
                        <p><strong>ความแม่นยำ:</strong> 5-20 เมตร</p>
                        <p><strong>วิธีใช้:</strong></p>
                        <ul>
                            <li>ซูมแผนที่เข้าไปใกล้พื้นที่ (ยิ่งซูมมากยิ่งแม่นยำ)</li>
                            <li>คลิกบนแผนที่ตรงตำแหน่งที่ต้องการ</li>
                            <li>หมุดสีแดงจะปรากฏที่ตำแหน่งนั้น</li>
                            <li>ลากหมุดเพื่อปรับตำแหน่งให้แม่นยำ</li>
                        </ul>
                        
                        <div class="tip-box">
                            <strong><i class="fas fa-lightbulb"></i> เคล็ดลับ:</strong>
                            <ul style="margin-bottom: 0;">
                                <li>ซูมแผนที่ให้มากที่สุดเพื่อความแม่นยำ</li>
                                <li>ใช้ Satellite View เพื่อเห็นภาพจริง</li>
                                <li>ดูชื่อถนนและจุดสังเกตใกล้เคียง</li>
                            </ul>
                        </div>
                    </div>
                    
                    <!-- วิธีที่ 3 -->
                    <div class="step">
                        <h3>3️⃣ GPS ตำแหน่งปัจจุบัน (มือถือเท่านั้น ⭐⭐⭐)</h3>
                        <p><strong>ความแม่นยำ:</strong> 10-50 เมตร (บนมือถือ)</p>
                        <p><strong>ความแม่นยำ:</strong> 100-10,000 เมตร (บนคอมพิวเตอร์ - ไม่แนะนำ)</p>
                        <p><strong>วิธีใช้:</strong></p>
                        <ul>
                            <li>กดปุ่ม "GPS ตำแหน่งปัจจุบัน"</li>
                            <li>เลือก "Allow" เมื่อเว็บขอเข้าถึงตำแหน่ง</li>
                            <li>รอสักครู่ให้ GPS หาตำแหน่ง</li>
                            <li>ระบบจะแสดงความแม่นยำของ GPS</li>
                        </ul>
                        
                        <div class="alert alert-warning">
                            <strong><i class="fas fa-exclamation-triangle"></i> ข้อควรระวัง:</strong>
                            <ul style="margin-bottom: 0; margin-top: 10px;">
                                <li><strong>คอมพิวเตอร์:</strong> GPS ไม่แม่นยำ (ใช้ IP Address)</li>
                                <li><strong>มือถือ:</strong> ต้องอยู่ในที่โล่งและเปิด GPS</li>
                                <li>แนะนำให้ใช้วิธีที่ 1 หรือ 2 แทน</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <!-- การปรับตำแหน่ง -->
                <div class="section">
                    <h2><i class="fas fa-arrows-alt"></i> การปรับตำแหน่งให้แม่นยำ</h2>
                    
                    <div class="step">
                        <h3>ลากหมุดเพื่อปรับตำแหน่ง</h3>
                        <p>หลังจากระบุตำแหน่งด้วยวิธีใดก็ตาม คุณสามารถปรับแต่งได้:</p>
                        <ul>
                            <li>วางเมาส์บนหมุดสีแดง (หรือแตะค้างบนมือถือ)</li>
                            <li>ลากหมุดไปยังตำแหน่งที่ถูกต้อง</li>
                            <li>ดูพิกัดที่อัปเดตแบบ Real-time</li>
                            <li>ซูมแผนที่เข้าไปใกล้เพื่อความแม่นยำ</li>
                        </ul>
                    </div>
                </div>
                
                <!-- การตั้งค่า GPS บนมือถือ -->
                <div class="section">
                    <h2><i class="fas fa-mobile-alt"></i> การตั้งค่า GPS บนมือถือ</h2>
                    
                    <div class="step">
                        <h3>iPhone (iOS)</h3>
                        <ul>
                            <li>เปิด <strong>Settings</strong> > <strong>Privacy & Security</strong> > <strong>Location Services</strong></li>
                            <li>เปิด <strong>Location Services</strong></li>
                            <li>เลื่อนหา <strong>Safari</strong> หรือ <strong>Chrome</strong></li>
                            <li>เลือก <strong>While Using the App</strong></li>
                            <li>เปิดเบราว์เซอร์และไปที่เว็บไซต์</li>
                            <li>กดปุ่ม GPS และเลือก <strong>Allow</strong></li>
                        </ul>
                    </div>
                    
                    <div class="step">
                        <h3>Android</h3>
                        <ul>
                            <li>เปิด <strong>Settings</strong> > <strong>Location</strong></li>
                            <li>เปิด <strong>Location</strong></li>
                            <li>เลือกโหมด <strong>High accuracy</strong></li>
                            <li>เปิด <strong>Google Location Accuracy</strong></li>
                            <li>เปิดเบราว์เซอร์และไปที่เว็บไซต์</li>
                            <li>กดปุ่ม GPS และเลือก <strong>Allow</strong></li>
                        </ul>
                    </div>
                    
                    <div class="tip-box">
                        <strong><i class="fas fa-lightbulb"></i> เคล็ดลับสำหรับ GPS:</strong>
                        <ul style="margin-bottom: 0;">
                            <li>✅ อยู่ในที่โล่งหรือใกล้หน้าต่าง</li>
                            <li>✅ ถอดเคสมือถือออก (บางเคสกันสัญญาณ)</li>
                            <li>✅ รอให้ GPS หาตำแหน่งจนกว่าจะแม่นยำ (1-2 นาที)</li>
                            <li>❌ ไม่ควรใช้ในอาคาร</li>
                            <li>❌ ไม่ควรใช้บนคอมพิวเตอร์</li>
                        </ul>
                    </div>
                </div>
                
                <!-- แก้ปัญหา -->
                <div class="section">
                    <h2><i class="fas fa-wrench"></i> แก้ปัญหาที่พบบ่อย</h2>
                    
                    <div class="alert alert-danger">
                        <strong>❌ ปัญหา: ตำแหน่งไม่ตรงกับที่อยู่จริง</strong>
                        <p style="margin-top: 10px;"><strong>สาเหตุ:</strong> GPS ในคอมพิวเตอร์ใช้ IP Address (ไม่แม่นยำ)</p>
                        <p><strong>วิธีแก้:</strong></p>
                        <ul style="margin-bottom: 0;">
                            <li><strong>แนะนำ:</strong> ใช้วิธีค้นหาสถานที่แทน</li>
                            <li>หรือคลิกบนแผนที่ตรงตำแหน่งที่ถูกต้อง</li>
                            <li>ลากหมุดเพื่อปรับตำแหน่ง</li>
                        </ul>
                    </div>
                    
                    <div class="alert alert-danger">
                        <strong>❌ ปัญหา: GPS หาตำแหน่งช้ามาก</strong>
                        <p style="margin-top: 10px;"><strong>สาเหตุ:</strong> สัญญาณ GPS อ่อน</p>
                        <p><strong>วิธีแก้:</strong></p>
                        <ul style="margin-bottom: 0;">
                            <li>ออกไปยังที่โล่ง</li>
                            <li>ถอดเคสมือถือออก</li>
                            <li>รอสักครู่ (1-2 นาที)</li>
                            <li>ถ้ายังช้า ให้ใช้วิธีค้นหาสถานที่แทน</li>
                        </ul>
                    </div>
                </div>
                
                <!-- สรุป -->
                <div class="section">
                    <h2><i class="fas fa-check-circle"></i> สรุป: วิธีที่ดีที่สุด</h2>
                    
                    <div class="alert alert-success">
                        <h3 style="margin-bottom: 15px;">✅ แนะนำอันดับ 1: ค้นหาสถานที่</h3>
                        <ul style="margin-bottom: 0;">
                            <li>แม่นยำที่สุด (1-10 เมตร)</li>
                            <li>ใช้งานง่าย</li>
                            <li>เร็วที่สุด</li>
                            <li>ใช้ได้ทั้งคอมและมือถือ</li>
                        </ul>
                    </div>
                    
                    <div class="alert alert-warning">
                        <h3 style="margin-bottom: 15px;">⚠️ ใช้ GPS เฉพาะเมื่อ:</h3>
                        <ul style="margin-bottom: 0;">
                            <li>ใช้มือถือ (ไม่ใช่คอมพิวเตอร์)</li>
                            <li>อยู่ในพื้นที่จริงๆ</li>
                            <li>อยู่ในที่โล่ง</li>
                            <li>เปิด GPS และ Location Services แล้ว</li>
                        </ul>
                    </div>
                </div>
                
                <div style="text-align: center; margin-top: 40px;">
                    <a href="report_google.php" style="display: inline-block; padding: 15px 40px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 8px; font-size: 1.1rem; font-weight: 600;">
                        <i class="fas fa-arrow-right"></i> เริ่มแจ้งเหตุเลย
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>