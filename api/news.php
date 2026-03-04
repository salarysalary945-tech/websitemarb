<?php
/**
 * واجهة برمجة التطبيقات (API) - إدارة الأخبار
 * Yemen Aman News API
 *
 * ملاحظات مهمة:
 * - GET: متاح للجميع ويعرض الأخبار المنشورة فقط (status = published)
 * - POST/PUT/DELETE: للمشرفين فقط (يتطلب تسجيل دخول Session من /admin/login.php)
 */

require_once '../config/database.php';
require_once '../utils/functions.php';
require_once '../utils/auth_middleware.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/router.php';
api_init();
// تحديد طريقة الطلب
$method = $_SERVER['REQUEST_METHOD'];

/**
 * إنشاء slug بسيط وآمن
 */
function makeSlug($title) {
    $title = trim($title);
    // إذا العنوان عربي/مختلط، نخلي slug ثابت مع وقت + رقم عشوائي لتفادي مشاكل الترميز
    $rand = bin2hex(random_bytes(4));
    return 'n-' . time() . '-' . $rand;
}

/**
 * الحصول على category_id انطلاقًا من slug، وإن لم توجد يتم إنشاؤها
 */
function getOrCreateCategoryId(PDO $pdo, string $slug): ?int {
    $slug = sanitizeInput($slug);
    if ($slug === '') return null;

    $stmt = $pdo->prepare("SELECT id FROM categories WHERE slug = ? LIMIT 1");
    $stmt->execute([$slug]);
    $row = $stmt->fetch();
    if ($row) return (int)$row['id'];

    // أسماء عربية افتراضية
    $names = [
        'alert' => 'عاجل',
        'warning' => 'تحذير',
        'info' => 'إرشاد',
        'success' => 'مبادرة',
    ];
    $name = $names[$slug] ?? $slug;

    $stmt = $pdo->prepare("INSERT INTO categories (name, slug, type, created_at) VALUES (?, ?, 'news', NOW())");
    $stmt->execute([$name, $slug]);
    return (int)$pdo->lastInsertId();
}

/**
 * GET /api/news.php
 * - يدعم:
 *   - id=#
 *   - category=slug  (مثل alert / warning / info / success)
 *   - limit, page
 */
function getNews(PDO $pdo) {
    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : null;
        $categorySlug = isset($_GET['category']) ? trim($_GET['category']) : null;
        $excludeId = isset($_GET['exclude_id']) ? (int)$_GET['exclude_id'] : null;

        $limit = isset($_GET['limit']) ? min(50, max(1, (int)$_GET['limit'])) : 10;
        $page  = isset($_GET['page'])  ? max(1, (int)$_GET['page']) : 1;
        $offset = ($page - 1) * $limit;

        if ($id) {
            $sql = "SELECT n.*, c.slug AS category_slug, c.name AS category_name
                    FROM news n
                    LEFT JOIN categories c ON c.id = n.category_id
                    WHERE n.id = ? AND n.status = 'published'
                    LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id]);
            $news = $stmt->fetch();
            if (!$news) {
                sendResponse(null, 'error', 'الخبر غير موجود', 404);
            }
            sendResponse($news, 'success', 'تم جلب الخبر', 200);
        }

        $params = [];
        $where = "n.status = 'published'";
        if ($categorySlug) {
            $where .= " AND c.slug = ?";
            $params[] = $categorySlug;
        }

        if ($excludeId) {
            $where .= " AND n.id != ?";
            $params[] = $excludeId;
        }

        // العدد الإجمالي
        $countSql = "SELECT COUNT(*) AS total
                     FROM news n
                     LEFT JOIN categories c ON c.id = n.category_id
                     WHERE $where";

        // إضافة دعم البحث
        $search = isset($_GET['search']) ? trim($_GET['search']) : null;
        if ($search) {
            $where .= " AND (n.title LIKE ? OR n.content LIKE ?)";
            $searchTerm = '%' . $search . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        // إعادة بناء استعلام العد مع شرط البحث
        $countSql = "SELECT COUNT(*) AS total
                     FROM news n
                     LEFT JOIN categories c ON c.id = n.category_id
                     WHERE $where";
        
        $stmt = $pdo->prepare($countSql);
        $stmt->execute($params);
        $total = (int)($stmt->fetch()['total'] ?? 0);

        $sql = "SELECT n.*, c.slug AS category_slug, c.name AS category_name
                FROM news n
                LEFT JOIN categories c ON c.id = n.category_id
                WHERE $where
                ORDER BY n.created_at DESC
                LIMIT ? OFFSET ?";
        $params2 = array_merge($params, [$limit, $offset]);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params2);
        $news = $stmt->fetchAll();

        sendResponse([
            'news' => $news,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'total_pages' => $limit > 0 ? (int)ceil($total / $limit) : 0
            ]
        ], 'success', 'تم جلب الأخبار بنجاح', 200);

    } catch (Exception $e) {
        logError('Error fetching news: ' . $e->getMessage());
        sendResponse(null, 'error', 'حدث خطأ أثناء جلب الأخبار', 500);
    }
}

/**
 * POST /api/news.php
 * body: {title, content, category, status?}
 * - category: slug مثل alert/warning/info/success
 * - status: draft/published (افتراضي published)
 */
function createNews(PDO $pdo) {
    // حماية: مشرف فقط
    requireAdminAuth();

    try {
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        $input = array_merge($_POST, $input);

        $title = trim($input['title'] ?? '');
        $content = trim($input['content'] ?? '');
        $categorySlug = trim($input['category'] ?? 'info');
        $status = trim($input['status'] ?? 'published'); // published أو draft

        if ($title === '' || $content === '') {
            sendResponse(null, 'error', 'عنوان الخبر والمحتوى مطلوبان', 400);
        }

        // توليد summary تلقائيًا (لأن الجدول يطلبه)
        $summary = mb_substr(strip_tags($content), 0, 180, 'UTF-8');
        if (mb_strlen(strip_tags($content), 'UTF-8') > 180) {
            $summary .= '...';
        }

        $slug = makeSlug($title);
        $categoryId = getOrCreateCategoryId($pdo, $categorySlug);

        $author = $_SESSION['admin_username'] ?? 'سد مأرب الرقمي';
        $createdBy = $_SESSION['admin_user_id'] ?? null;

        $sql = "INSERT INTO news (category_id, title, slug, summary, content, author, status, created_by, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $categoryId,
            sanitizeInput($title),
            $slug,
            $summary,
            allowedHtmlTags($content), // تعقيم المحتوى مع الحفاظ على التنسيق الآمن
            sanitizeInput($author),
            in_array($status, ['draft','published','archived'], true) ? $status : 'published',
            $createdBy
        ]);

        $newsId = (int)$pdo->lastInsertId();

        sendResponse(['id' => $newsId, 'slug' => $slug], 'success', 'تم إضافة الخبر بنجاح', 201);

    } catch (Exception $e) {
        logError('Error creating news: ' . $e->getMessage());
        sendResponse(null, 'error', 'حدث خطأ أثناء إضافة الخبر', 500);
    }
}

/**
 * PUT /api/news.php
 * body: {id, title?, content?, category?, status?}
 */
function updateNews(PDO $pdo) {
    requireAdminAuth();

    try {
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        $id = isset($input['id']) ? (int)$input['id'] : 0;
        if (!$id) {
            sendResponse(null, 'error', 'معرف الخبر مطلوب', 400);
        }

        // تحقق وجود الخبر
        $stmt = $pdo->prepare("SELECT id FROM news WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            sendResponse(null, 'error', 'الخبر غير موجود', 404);
        }

        $updates = [];
        $params = [];

        if (isset($input['title'])) {
            $updates[] = 'title = ?';
            $params[] = sanitizeInput(trim($input['title']));
        }
        if (isset($input['content'])) {
            $updates[] = 'content = ?';
            $params[] = allowedHtmlTags($input['content']);
            // حدّث summary تلقائيًا
            $summary = mb_substr(strip_tags($input['content']), 0, 180, 'UTF-8');
            if (mb_strlen(strip_tags($input['content']), 'UTF-8') > 180) $summary .= '...';
            $updates[] = 'summary = ?';
            $params[] = $summary;
        }
        if (isset($input['category'])) {
            $categoryId = getOrCreateCategoryId($pdo, trim($input['category']));
            $updates[] = 'category_id = ?';
            $params[] = $categoryId;
        }
        if (isset($input['status'])) {
            $status = trim($input['status']);
            if (!in_array($status, ['draft','published','archived'], true)) {
                $status = 'draft';
            }
            $updates[] = 'status = ?';
            $params[] = $status;
        }

        if (!$updates) {
            sendResponse(null, 'error', 'لا توجد بيانات لتحديثها', 400);
        }

        $updates[] = 'updated_at = NOW()';
        $params[] = $id;

        $sql = "UPDATE news SET " . implode(', ', $updates) . " WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        sendResponse(['id' => $id], 'success', 'تم تحديث الخبر بنجاح', 200);

    } catch (Exception $e) {
        logError('Error updating news: ' . $e->getMessage());
        sendResponse(null, 'error', 'حدث خطأ أثناء تحديث الخبر', 500);
    }
}

/**
 * DELETE /api/news.php?id=#
 */
function deleteNews(PDO $pdo) {
    requireAdminAuth();

    try {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if (!$id) {
            sendResponse(null, 'error', 'معرف الخبر مطلوب', 400);
        }

        $stmt = $pdo->prepare("SELECT id FROM news WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            sendResponse(null, 'error', 'الخبر غير موجود', 404);
        }

        $stmt = $pdo->prepare("DELETE FROM news WHERE id = ?");
        $stmt->execute([$id]);

        sendResponse(null, 'success', 'تم حذف الخبر بنجاح', 200);

    } catch (Exception $e) {
        logError('Error deleting news: ' . $e->getMessage());
        sendResponse(null, 'error', 'حدث خطأ أثناء حذف الخبر', 500);
    }
}

// تنفيذ الطلب
api_route($method, [
    'GET' => function() use ($pdo) { getNews($pdo); },
    'POST' => function() use ($pdo) { requireAdminAuth(); createNews($pdo); },
    'PUT' => function() use ($pdo) { requireAdminAuth(); updateNews($pdo); },
    'PATCH' => function() use ($pdo) { requireAdminAuth(); updateNews($pdo); },
    'DELETE' => function() use ($pdo) { requireAdminAuth(); deleteNews($pdo); },
]);
