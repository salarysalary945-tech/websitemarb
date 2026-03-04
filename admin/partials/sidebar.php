<?php
// Sidebar partial for admin pages
?>
<aside class="sidebar">
    <div class="sidebar-header">
        <div class="logo">
            <i class="fas fa-shield-alt"></i>
            <span>أمان اليمن</span>
        </div>
        <p class="subtitle">لوحة التحكم</p>
    </div>

    <nav class="sidebar-nav">
        <a href="index.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : ''; ?>">
            <i class="fas fa-home"></i>
            <span>الرئيسية</span>
        </a>
        <a href="news.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'news.php' ? 'active' : ''; ?>">
            <i class="fas fa-newspaper"></i>
            <span>إدارة الأخبار</span>
        </a>
        <a href="reports.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'reports.php' ? 'active' : ''; ?>">
            <i class="fas fa-exclamation-triangle"></i>
            <span>البلاغات والاستفسارات</span>
        </a>
        <a href="categories.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'categories.php' ? 'active' : ''; ?>">
            <i class="fas fa-list"></i>
            <span>التصنيفات</span>
        </a>
        <a href="settings.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'settings.php' ? 'active' : ''; ?>">
            <i class="fas fa-cog"></i>
            <span>الإعدادات</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <form class="logout-form" method="POST" action="logout.php" style="margin:0;">
            <input type="hidden" name="admin_csrf_token" value="<?php echo htmlspecialchars($_SESSION['admin_csrf_token']); ?>">
            <button type="submit" class="logout-btn" style="width:100%; background:none; border:none; text-align:inherit; cursor:pointer;">
                <i class="fas fa-sign-out-alt"></i>
                <span>تسجيل الخروج</span>
            </button>
        </form>
    </div>
</aside>
