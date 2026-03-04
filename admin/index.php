<?php
require_once __DIR__ . '/auth.php';

require_once '../config/database.php';

// تضمين ملف الاتصال بقاعدة البيانات
// إنشاء الاتصال بقاعدة البيانات
$database = new Database();
$conn = $database->getConnection();

// التحقق من نجاح الاتصال
$stats = [
    'total_reports' => 0,
    'new_reports' => 0,
    'total_news' => 0,
    'pending_reports' => 0
];

if ($conn) {
    // جلب عدد البلاغات الكلي
    $query = "SELECT COUNT(*) as total FROM reports";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['total_reports'] = $result['total'];

    // جلب عدد البلاغات الجديدة (الحالة معلقة)
    $query = "SELECT COUNT(*) as new FROM reports WHERE status = 'pending'";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['new_reports'] = $result['new'];
    $stats['pending_reports'] = $result['new'];

    // جلب عدد الأخبار
    $query = "SELECT COUNT(*) as total FROM news";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['total_news'] = $result['total'];

    // جلب آخر 5 بلاغات
    $query = "SELECT * FROM reports ORDER BY created_at DESC LIMIT 5";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $recent_reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // جلب آخر 5 أخبار
    $query = "SELECT * FROM news ORDER BY created_at DESC LIMIT 5";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $recent_news = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - سد مأرب الرقمي</title>
    <link rel="stylesheet" href="../css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .page-content { padding: 30px 40px; }
        
        /* تحسين البطاقات الإحصائية */
        .stats-section { margin-bottom: 30px; }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
        }
        .stat-card {
            background: var(--bg-white);
            border-radius: var(--radius-lg);
            padding: 24px;
            display: flex;
            align-items: center;
            gap: 20px;
            box-shadow: var(--shadow-sm);
            transition: all var(--transition-fast);
            border: 1px solid var(--border-color);
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            flex-shrink: 0;
        }
        .stat-icon.reports-icon {
            background: rgba(230, 57, 70, 0.1);
            color: var(--danger-color);
        }
        .stat-icon.new-icon {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning-color);
        }
        .stat-icon.news-icon {
            background: rgba(15, 76, 129, 0.1);
            color: var(--primary-color);
        }
        .stat-icon.pending-icon {
            background: rgba(42, 157, 143, 0.1);
            color: var(--success-color);
        }
        .stat-info h3 {
            font-size: 28px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 5px;
        }
        .stat-info p {
            font-size: 14px;
            color: var(--text-gray);
        }
        
        /* قسم الإجراءات السريعة */
        .quick-actions { margin-bottom: 30px; }
        .quick-actions h2 {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 16px;
        }
        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
        }
        .action-card {
            background: var(--bg-white);
            border-radius: var(--radius-md);
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            color: var(--text-dark);
            font-weight: 600;
            transition: all var(--transition-fast);
            border: 1px solid var(--border-color);
            text-decoration: none;
        }
        .action-card:hover {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
        }
        .action-card i {
            font-size: 22px;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--bg-light);
            border-radius: var(--radius-sm);
        }
        .action-card:hover i {
            background: rgba(255,255,255,0.2);
        }
        
        /* قسم الأنشطة الحديثة */
        .recent-section { margin-bottom: 30px; }
        .recent-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
        }
        .recent-card {
            background: var(--bg-white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
            overflow: hidden;
        }
        .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 20px;
            background: var(--bg-light);
            border-bottom: 1px solid var(--border-color);
        }
        .card-header h3 {
            font-size: 16px;
            font-weight: 700;
            color: var(--text-dark);
        }
        .view-all {
            font-size: 13px;
            color: var(--primary-color);
            text-decoration: none;
            transition: color var(--transition-fast);
        }
        .view-all:hover { color: var(--primary-dark); }
        .card-body { padding: 10px 0; }
        .recent-list { list-style: none; margin: 0; padding: 0; }
        .recent-list li { border-bottom: 1px solid var(--border-color); }
        .recent-list li:last-child { border-bottom: none; }
        .recent-list a {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 14px 20px;
            color: var(--text-dark);
            text-decoration: none;
            transition: background var(--transition-fast);
        }
        .recent-list a:hover {
            background: var(--bg-light);
        }
        .news-title {
            flex: 1;
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .news-date {
            font-size: 12px;
            color: var(--text-light);
            white-space: nowrap;
        }
        .report-type {
            display: flex;
            align-items: center;
            gap: 8px;
            width: 100px;
            font-size: 13px;
            color: var(--text-gray);
        }
        .report-name {
            flex: 1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .report-status {
            font-size: 11px;
            padding: 4px 10px;
            border-radius: 50px;
            white-space: nowrap;
        }
        .status-pending {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning-color);
        }
        .status-in_progress {
            background: rgba(0, 117, 255, 0.1);
            color: var(--info-color);
        }
        .status-resolved {
            background: rgba(42, 157, 143, 0.1);
            color: var(--success-color);
        }
        .status-closed {
            background: rgba(100, 116, 139, 0.1);
            color: var(--text-gray);
        }
        .empty-message {
            text-align: center;
            color: var(--text-light);
            padding: 40px 20px;
            font-style: italic;
        }
        
        /* معلومات النظام */
        .system-info .info-card {
            background: var(--bg-white);
            border-radius: var(--radius-lg);
            padding: 20px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
        }
        .info-card h3 {
            font-size: 16px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .info-card h3 i { color: var(--primary-color); }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        .info-item {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .info-item .label {
            font-size: 12px;
            color: var(--text-light);
        }
        .info-item .value {
            font-size: 14px;
            font-weight: 600;
            color: var(--text-dark);
        }
        .status-connected {
            color: var(--success-color) !important;
        }
        
        @media (max-width: 768px) {
            .page-content { padding: 20px; }
            .recent-grid { grid-template-columns: 1fr; }
            .actions-grid { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 480px) {
            .actions-grid { grid-template-columns: 1fr; }
            .stat-card { padding: 16px; }
            .stat-icon { width: 50px; height: 50px; font-size: 20px; }
            .stat-info h3 { font-size: 24px; }
        }
    </style>
</head>
<body>
    <!-- القائمة الجانبية -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <i class="fas fa-shield-alt"></i>
                <span>سد مأرب الرقمي</span>
            </div>
            <p class="subtitle">لوحة التحكم</p>
        </div>
        
        <nav class="sidebar-nav">
            <a href="index.php" class="active">
                <i class="fas fa-home"></i>
                <span>الرئيسية</span>
            </a>
            <a href="news.php">
                <i class="fas fa-newspaper"></i>
                <span>إدارة الأخبار</span>
            </a>
            <a href="reports.php">
                <i class="fas fa-exclamation-triangle"></i>
                <span>البلاغات والاستفسارات</span>
            </a>
            <a href="categories.php">
                <i class="fas fa-list"></i>
                <span>التصنيفات</span>
            </a>
            <a href="settings.php">
                <i class="fas fa-cog"></i>
                <span>الإعدادات</span>
            </a>
        </nav>
        
        <div class="sidebar-footer">
            <form method="POST" action="logout.php" class="logout-form">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['admin_csrf_token']); ?>">
                <button type="submit" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>تسجيل الخروج</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- المحتوى الرئيسي -->
    <main class="main-content">
        <!-- رأس الصفحة -->
        <header class="page-header">
            <div class="header-title">
                <h1>لوحة التحكم</h1>
                <p>مرحباً بك في نظام إدارة سد مأرب الرقمي</p>
            </div>
            <div class="header-actions">
                <div class="admin-info">
                    <span class="admin-name"><?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                    <i class="fas fa-user-circle"></i>
                </div>
            </div>
        </header>

        <!-- إحصائيات الموقع -->
        <section class="stats-section">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon reports-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_reports']; ?></h3>
                        <p>إجمالي البلاغات</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon new-icon">
                        <i class="fas fa-bell"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['new_reports']; ?></h3>
                        <p>بلاغات جديدة</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon news-icon">
                        <i class="fas fa-newspaper"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_news']; ?></h3>
                        <p>عدد الأخبار</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon pending-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['pending_reports']; ?></h3>
                        <p>قيد المعالجة</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- قسم الإجراءات السريعة -->
        <section class="quick-actions">
            <h2>الإجراءات السريعة</h2>
            <div class="actions-grid">
                <a href="news-add.php" class="action-card">
                    <i class="fas fa-plus-circle"></i>
                    <span>إضافة خبر جديد</span>
                </a>
                <a href="reports.php?status=pending" class="action-card">
                    <i class="fas fa-eye"></i>
                    <span>مراجعة البلاغات الجديدة</span>
                </a>
                <a href="reports.php" class="action-card">
                    <i class="fas fa-list"></i>
                    <span>جميع البلاغات</span>
                </a>
                <a href="settings.php" class="action-card">
                    <i class="fas fa-sliders-h"></i>
                    <span>إعدادات الموقع</span>
                </a>
            </div>
        </section>

        <!-- قسم آخر الأخبار والبلاغات -->
        <section class="recent-section">
            <div class="recent-grid">
                <!-- آخر الأخبار -->
                <div class="recent-card">
                    <div class="card-header">
                        <h3>أحدث الأخبار</h3>
                        <a href="news.php" class="view-all">عرض الكل <i class="fas fa-arrow-left"></i></a>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($recent_news)): ?>
                            <ul class="recent-list">
                                <?php foreach ($recent_news as $news): ?>
                                    <li>
                                        <a href="news-edit.php?id=<?php echo $news['id']; ?>">
                                            <span class="news-title"><?php echo htmlspecialchars($news['title']); ?></span>
                                            <span class="news-date"><?php echo date('Y/m/d', strtotime($news['created_at'])); ?></span>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="empty-message">لا توجد أخبار حالياً</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- آخر البلاغات -->
                <div class="recent-card">
                    <div class="card-header">
                        <h3>أحدث البلاغات</h3>
                        <a href="reports.php" class="view-all">عرض الكل <i class="fas fa-arrow-left"></i></a>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($recent_reports)): ?>
                            <ul class="recent-list reports-list">
                                <?php foreach ($recent_reports as $report): ?>
                                    <li>
                                        <a href="report-view.php?id=<?php echo $report['id']; ?>">
                                            <span class="report-type">
                                                <?php 
                                                    $type_icon = $report['type'] === 'report' ? 'exclamation-circle' : 'question-circle';
                                                    $type_text = $report['type'] === 'report' ? 'بلاغ' : 'استفسار';
                                                ?>
                                                <i class="fas fa-<?php echo $type_icon; ?>"></i>
                                                <?php echo $type_text; ?>
                                            </span>
                                            <span class="report-name"><?php echo htmlspecialchars($report['name']); ?></span>
                                            <span class="report-status status-<?php echo $report['status']; ?>">
                                                <?php 
                                                    $status_map = [
                                                        'pending' => 'معلق',
                                                        'in_progress' => 'قيد المعالجة',
                                                        'resolved' => 'تم الحل',
                                                        'closed' => 'مغلق'
                                                    ];
                                                    echo $status_map[$report['status']] ?? $report['status'];
                                                ?>
                                            </span>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="empty-message">لا توجد بلاغات حالياً</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>

        <!-- معلومات النظام -->
        <section class="system-info">
            <div class="info-card">
                <h3><i class="fas fa-info-circle"></i> معلومات النظام</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="label">إصدار PHP:</span>
                        <span class="value"><?php echo phpversion(); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">حالة قاعدة البيانات:</span>
                        <span class="value status-connected">متصل</span>
                    </div>
                    <div class="info-item">
                        <span class="label">وقت الخادم:</span>
                        <span class="value"><?php echo date('Y-m-d H:i:s'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">مستخدم:</span>
                        <span class="value"><?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <script src="../js/admin.js"></script>
</body>
</html>
