<?php
/**
 * API - تتبع الزيارة
 * سجل زيارة جديدة للموقع
 */

define('AMAN_YEMEN', true);
require_once '../config/database.php';
require_once '../utils/functions.php';

// هذا الـ API متاح للجميع (Public)
header('Content-Type: application/json; charset=utf-8');

if (trackVisitor($pdo)) {
    echo json_encode(['success' => true, 'message' => 'Visit tracked']);
} else {
    echo json_encode(['success' => false, 'message' => 'Tracking failed']);
}
