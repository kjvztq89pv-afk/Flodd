<?php
/**
 * LINE Official Account (LINE OA) Functions
 * ฟังก์ชันสำหรับส่งข้อความผ่าน LINE Official Account
 */

/**
 * ดึงการตั้งค่า LINE OA
 * 
 * @return array|null
 */
function getLineOASettings() {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->query("
            SELECT * FROM line_oa_settings 
            WHERE is_active = 1 
            LIMIT 1
        ");
        return $stmt->fetch();
    } catch (Exception $e) {
        logActivity("Error getting LINE OA settings: " . $e->getMessage(), 'ERROR');
        return null;
    }
}

/**
 * ส่งข้อความ Push Message ไปยัง LINE User
 * 
 * @param string $lineUserId LINE User ID
 * @param array $messages ข้อความ (รองรับหลายข้อความ)
 * @return array ผลลัพธ์
 */
function sendLinePushMessage($lineUserId, $messages) {
    $settings = getLineOASettings();
    
    if (!$settings) {
        return [
            'success' => false,
            'message' => 'LINE OA ยังไม่ได้ตั้งค่า'
        ];
    }
    
    $url = 'https://api.line.me/v2/bot/message/push';
    
    $data = [
        'to' => $lineUserId,
        'messages' => $messages
    ];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $settings['channel_access_token']
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode == 200) {
        return ['success' => true];
    } else {
        $errorData = json_decode($response, true);
        return [
            'success' => false,
            'message' => $errorData['message'] ?? 'Unknown error',
            'http_code' => $httpCode
        ];
    }
}

/**
 * ส่งข้อความไปยัง Admin ทุกคนที่เปิดใช้งาน LINE OA
 * 
 * @param array $messages ข้อความ
 * @return array ผลลัพธ์
 */
function sendLineToAllAdmins($messages) {
    try {
        $pdo = getDBConnection();
        
        // ดึงรายการ Admin ที่เชื่อม LINE
        $stmt = $pdo->query("
            SELECT alu.line_user_id, a.full_name
            FROM admin_line_users alu
            INNER JOIN admins a ON alu.admin_id = a.id
            WHERE alu.is_active = 1 AND a.is_active = 1
        ");
        $admins = $stmt->fetchAll();
        
        if (empty($admins)) {
            return [
                'success' => false,
                'message' => 'ไม่มี Admin ที่เชื่อม LINE OA',
                'total' => 0,
                'sent' => 0,
                'failed' => 0
            ];
        }
        
        $results = [
            'total' => count($admins),
            'sent' => 0,
            'failed' => 0,
            'details' => []
        ];
        
        foreach ($admins as $admin) {
            $result = sendLinePushMessage($admin['line_user_id'], $messages);
            
            if ($result['success']) {
                $results['sent']++;
            } else {
                $results['failed']++;
            }
            
            $results['details'][] = [
                'admin' => $admin['full_name'],
                'success' => $result['success'],
                'message' => $result['message'] ?? ''
            ];
        }
        
        logActivity("LINE OA sent to {$results['sent']}/{$results['total']} admins");
        
        return $results;
        
    } catch (Exception $e) {
        logActivity("Error sending LINE OA: " . $e->getMessage(), 'ERROR');
        return [
            'success' => false,
            'message' => $e->getMessage(),
            'total' => 0,
            'sent' => 0,
            'failed' => 0
        ];
    }
}

/**
 * สร้างข้อความ Flex Message สำหรับรายงานใหม่
 * 
 * @param array $report ข้อมูลรายงาน
 * @return array Flex Message
 */
function createNewReportFlexMessage($report) {
    $urgencyColor = match($report['urgency_level']) {
        'critical' => '#c0392b',
        'high' => '#e74c3c',
        'medium' => '#f39c12',
        'low' => '#27ae60',
        default => '#95a5a6'
    };
    
    $urgencyText = match($report['urgency_level']) {
        'critical' => 'วิกฤต',
        'high' => 'สูง',
        'medium' => 'ปานกลาง',
        'low' => 'ต่ำ',
        default => 'ไม่ระบุ'
    };
    
    $urgencyEmoji = match($report['urgency_level']) {
        'critical' => '🚨',
        'high' => '⚠️',
        'medium' => '⚡',
        'low' => 'ℹ️',
        default => '📢'
    };
    
    return [
        'type' => 'flex',
        'altText' => "มีรายงานใหม่! {$report['report_code']}",
        'contents' => [
            'type' => 'bubble',
            'header' => [
                'type' => 'box',
                'layout' => 'vertical',
                'contents' => [
                    [
                        'type' => 'text',
                        'text' => "{$urgencyEmoji} มีรายงานใหม่!",
                        'weight' => 'bold',
                        'size' => 'xl',
                        'color' => '#ffffff'
                    ]
                ],
                'backgroundColor' => $urgencyColor
            ],
            'body' => [
                'type' => 'box',
                'layout' => 'vertical',
                'contents' => [
                    [
                        'type' => 'text',
                        'text' => $report['report_code'],
                        'weight' => 'bold',
                        'size' => 'lg',
                        'color' => $urgencyColor
                    ],
                    [
                        'type' => 'separator',
                        'margin' => 'md'
                    ],
                    [
                        'type' => 'box',
                        'layout' => 'vertical',
                        'margin' => 'md',
                        'spacing' => 'sm',
                        'contents' => [
                            [
                                'type' => 'box',
                                'layout' => 'baseline',
                                'spacing' => 'sm',
                                'contents' => [
                                    [
                                        'type' => 'text',
                                        'text' => 'ประเภท:',
                                        'color' => '#aaaaaa',
                                        'size' => 'sm',
                                        'flex' => 2
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => $report['location_type_name'],
                                        'wrap' => true,
                                        'color' => '#666666',
                                        'size' => 'sm',
                                        'flex' => 5
                                    ]
                                ]
                            ],
                            [
                                'type' => 'box',
                                'layout' => 'baseline',
                                'spacing' => 'sm',
                                'contents' => [
                                    [
                                        'type' => 'text',
                                        'text' => 'พื้นที่:',
                                        'color' => '#aaaaaa',
                                        'size' => 'sm',
                                        'flex' => 2
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => $report['district_name'],
                                        'wrap' => true,
                                        'color' => '#666666',
                                        'size' => 'sm',
                                        'flex' => 5
                                    ]
                                ]
                            ],
                            [
                                'type' => 'box',
                                'layout' => 'baseline',
                                'spacing' => 'sm',
                                'contents' => [
                                    [
                                        'type' => 'text',
                                        'text' => 'สถานที่:',
                                        'color' => '#aaaaaa',
                                        'size' => 'sm',
                                        'flex' => 2
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => $report['location_name'],
                                        'wrap' => true,
                                        'color' => '#666666',
                                        'size' => 'sm',
                                        'flex' => 5
                                    ]
                                ]
                            ],
                            [
                                'type' => 'box',
                                'layout' => 'baseline',
                                'spacing' => 'sm',
                                'contents' => [
                                    [
                                        'type' => 'text',
                                        'text' => 'ความเร่งด่วน:',
                                        'color' => '#aaaaaa',
                                        'size' => 'sm',
                                        'flex' => 2
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => $urgencyText,
                                        'wrap' => true,
                                        'color' => $urgencyColor,
                                        'weight' => 'bold',
                                        'size' => 'sm',
                                        'flex' => 5
                                    ]
                                ]
                            ],
                            [
                                'type' => 'box',
                                'layout' => 'baseline',
                                'spacing' => 'sm',
                                'contents' => [
                                    [
                                        'type' => 'text',
                                        'text' => 'ผู้ต้องการช่วยเหลือ:',
                                        'color' => '#aaaaaa',
                                        'size' => 'sm',
                                        'flex' => 2
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => $report['people_count'] . ' คน',
                                        'wrap' => true,
                                        'color' => '#666666',
                                        'size' => 'sm',
                                        'flex' => 5
                                    ]
                                ]
                            ]
                        ]
                    ],
                    [
                        'type' => 'separator',
                        'margin' => 'md'
                    ],
                    [
                        'type' => 'box',
                        'layout' => 'vertical',
                        'margin' => 'md',
                        'spacing' => 'sm',
                        'contents' => [
                            [
                                'type' => 'text',
                                'text' => 'รายละเอียด:',
                                'color' => '#aaaaaa',
                                'size' => 'sm'
                            ],
                            [
                                'type' => 'text',
                                'text' => mb_substr($report['help_message'], 0, 150) . (mb_strlen($report['help_message']) > 150 ? '...' : ''),
                                'wrap' => true,
                                'color' => '#666666',
                                'size' => 'sm'
                            ]
                        ]
                    ],
                    [
                        'type' => 'separator',
                        'margin' => 'md'
                    ],
                    [
                        'type' => 'box',
                        'layout' => 'vertical',
                        'margin' => 'md',
                        'spacing' => 'sm',
                        'contents' => [
                            [
                                'type' => 'text',
                                'text' => 'ข้อมูลติดต่อ:',
                                'color' => '#aaaaaa',
                                'size' => 'sm'
                            ],
                            [
                                'type' => 'text',
                                'text' => $report['contact_name'],
                                'wrap' => true,
                                'color' => '#666666',
                                'size' => 'sm'
                            ],
                            [
                                'type' => 'text',
                                'text' => '📞 ' . $report['contact_phone'],
                                'wrap' => true,
                                'color' => '#666666',
                                'size' => 'sm'
                            ]
                        ]
                    ]
                ]
            ],
            'footer' => [
                'type' => 'box',
                'layout' => 'vertical',
                'spacing' => 'sm',
                'contents' => [
                    [
                        'type' => 'button',
                        'style' => 'primary',
                        'height' => 'sm',
                        'action' => [
                            'type' => 'uri',
                            'label' => 'ดูแผนที่',
                            'uri' => 'https://www.google.com/maps?q=' . $report['latitude'] . ',' . $report['longitude']
                        ],
                        'color' => $urgencyColor
                    ],
                    [
                        'type' => 'button',
                        'style' => 'link',
                        'height' => 'sm',
                        'action' => [
                            'type' => 'uri',
                            'label' => 'โทรติดต่อ',
                            'uri' => 'tel:' . preg_replace('/[^0-9]/', '', $report['contact_phone'])
                        ]
                    ],
                    [
                        'type' => 'text',
                        'text' => '⏰ ' . date('d/m/Y H:i', strtotime($report['created_at'])),
                        'color' => '#aaaaaa',
                        'size' => 'xxs',
                        'align' => 'center'
                    ]
                ],
                'flex' => 0
            ]
        ]
    ];
}

/**
 * ส่งการแจ้งเตือนเมื่อมีรายงานใหม่ผ่าน LINE OA
 * 
 * @param array $report ข้อมูลรายงาน
 * @return array ผลลัพธ์
 */
function notifyNewReportViaLineOA($report) {
    // สร้าง Flex Message
    $flexMessage = createNewReportFlexMessage($report);
    
    // ส่งไปยัง Admin ทั้งหมด
    return sendLineToAllAdmins([$flexMessage]);
}

/**
 * ดึงข้อมูล Profile จาก LINE User ID
 * 
 * @param string $lineUserId LINE User ID
 * @return array|null
 */
function getLineProfile($lineUserId) {
    $settings = getLineOASettings();
    
    if (!$settings) {
        return null;
    }
    
    $url = "https://api.line.me/v2/bot/profile/{$lineUserId}";
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $settings['channel_access_token']
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode == 200) {
        return json_decode($response, true);
    }
    
    return null;
}

/**
 * เพิ่ม LINE User เป็น Admin
 * 
 * @param int $adminId Admin ID
 * @param string $lineUserId LINE User ID
 * @return bool
 */
function linkAdminLineUser($adminId, $lineUserId) {
    try {
        $pdo = getDBConnection();
        
        // ดึงข้อมูล Profile จาก LINE
        $profile = getLineProfile($lineUserId);
        
        if (!$profile) {
            return false;
        }
        
        // ตรวจสอบว่ามีอยู่แล้วหรือไม่
        $stmt = $pdo->prepare("SELECT id FROM admin_line_users WHERE line_user_id = :line_user_id");
        $stmt->execute(['line_user_id' => $lineUserId]);
        
        if ($stmt->fetch()) {
            // อัปเดต
            $stmt = $pdo->prepare("
                UPDATE admin_line_users 
                SET admin_id = :admin_id,
                    display_name = :display_name,
                    picture_url = :picture_url,
                    is_active = 1,
                    updated_at = NOW()
                WHERE line_user_id = :line_user_id
            ");
        } else {
            // เพิ่มใหม่
            $stmt = $pdo->prepare("
                INSERT INTO admin_line_users 
                (admin_id, line_user_id, display_name, picture_url)
                VALUES 
                (:admin_id, :line_user_id, :display_name, :picture_url)
            ");
        }
        
        $stmt->execute([
            'admin_id' => $adminId,
            'line_user_id' => $lineUserId,
            'display_name' => $profile['displayName'] ?? '',
            'picture_url' => $profile['pictureUrl'] ?? ''
        ]);
        
        return true;
        
    } catch (Exception $e) {
        logActivity("Error linking LINE user: " . $e->getMessage(), 'ERROR');
        return false;
    }
}