<?php
require_once __DIR__ . '/auth.php';
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

$message = '';
$messageType = '';

// جلب التصنيفات للعرض في النموذج
$stmt = $conn->prepare("SELECT id, name, slug FROM categories WHERE type = 'news' ORDER BY sort_order ASC, name ASC");
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// التأكد من وجود تصنيف "عاجل" للخبار العاجلة
$stmt = $conn->prepare("SELECT id FROM categories WHERE slug = 'alert' LIMIT 1");
$stmt->execute();
if (!$stmt->fetch()) {
    $stmt = $conn->prepare("INSERT INTO categories (name, slug, type, icon, color, sort_order, is_active) VALUES ('عاجل', 'alert', 'news', 'exclamation-circle', '#E63946', 0, 1)");
    $stmt->execute();
}

// معالجة الإضافة
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['admin_csrf_token'] ?? '';
    if (empty($csrf) || empty($_SESSION['admin_csrf_token']) || !hash_equals($_SESSION['admin_csrf_token'], $csrf)) {
        $message = 'طلب غير صالح (CSRF). حدّث الصفحة وحاول مرة أخرى.';
        $messageType = 'danger';
    } else {
        $title = trim($_POST['title'] ?? '');
        $summary = trim($_POST['summary'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $raw_category = $_POST['category_id'] ?? '';
        if ($raw_category === '' || $raw_category === '0' || $raw_category === 0) {
            $category_id = null;
            $category_slug = null;
        } else {
            // إذا كان التصنيف slug (مثل alert, warning, info, success)
            if (!is_numeric($raw_category)) {
                $category_slug = strtolower(trim($raw_category));
                // الحصول على معرف التصنيف من الـ slug
                $stmt = $conn->prepare("SELECT id FROM categories WHERE slug = ? AND type = 'news' LIMIT 1");
                $stmt->execute([$category_slug]);
                $cat = $stmt->fetch();
                if ($cat) {
                    $category_id = (int)$cat['id'];
                } else {
                    // إنشاء التصنيف إذا لم يكن موجوداً
                    $names = ['alert' => 'عاجل', 'warning' => 'تحذير', 'info' => 'إرشاد', 'success' => 'مبادرة'];
                    $colors = ['alert' => '#E63946', 'warning' => '#F59E0B', 'info' => '#0075FF', 'success' => '#2A9D8F'];
                    $name = $names[$category_slug] ?? ucfirst($category_slug);
                    $color = $colors[$category_slug] ?? '#0F4C81';
                    $stmt = $conn->prepare("INSERT INTO categories (name, slug, type, icon, color, sort_order, is_active) VALUES (?, ?, 'news', 'circle', ?, 0, 1)");
                    $stmt->execute([$name, $category_slug, $color]);
                    $category_id = (int)$conn->lastInsertId();
                }
            } else {
                $category_id = (int)$raw_category;
                $stmt = $conn->prepare("SELECT slug FROM categories WHERE id = ? LIMIT 1");
                $stmt->execute([$category_id]);
                $cat = $stmt->fetch();
                $category_slug = $cat ? $cat['slug'] : null;
            }
        }
        $author = trim($_POST['author'] ?? '');
        // افتراضيًا ننشر الخبر مباشرة حتى يظهر في واجهة الموقع.
        // يمكن للمشرف اختيار "مسودة" إذا أراد عدم إظهاره.
        $status = trim($_POST['status'] ?? 'published');
        $source = trim($_POST['source'] ?? '');
        $tags = trim($_POST['tags'] ?? '');
        $is_featured = isset($_POST['is_featured']) ? 1 : 0;
        $is_pinned = isset($_POST['is_pinned']) ? 1 : 0;

        $errors = [];

        // تحقق من أن التصنيف موجود (إن تم اختياره)
        if ($category_id !== null) {
            $chk = $conn->prepare("SELECT id FROM categories WHERE id = ? AND type = 'news' LIMIT 1");
            $chk->execute([$category_id]);
            if (!$chk->fetchColumn()) {
                $errors[] = 'التصنيف المختار غير صالح';
                $category_id = null;
            }
        }


        if ($title === '') $errors[] = 'عنوان الخبر مطلوب';
        if ($content === '') $errors[] = 'محتوى الخبر مطلوب';

        if ($author === '') {
            $author = $_SESSION['admin_username'] ?? 'سد مأرب الرقمي';
        }

        if ($summary === '') {
            $summary = mb_substr(strip_tags($content), 0, 180, 'UTF-8');
            if (mb_strlen(strip_tags($content), 'UTF-8') > 180) $summary .= '...';
        }

        if (!in_array($status, ['draft','published','archived'], true)) {
            $status = 'draft';
        }

        $slug = 'n-' . time() . '-' . bin2hex(random_bytes(4));

        // صورة اختيارية
        $image = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $maxSize = 5 * 1024 * 1024;

            $fileType = $_FILES['image']['type'];
            $fileSize = $_FILES['image']['size'];
            $fileName = $_FILES['image']['name'];
            $fileTmp  = $_FILES['image']['tmp_name'];

            if (!in_array($fileType, $allowedTypes, true)) {
                $errors[] = 'نوع الصورة غير مسموح به (JPG/PNG/GIF/WebP فقط)';
            }
            if ($fileSize > $maxSize) {
                $errors[] = 'حجم الصورة كبير جدًا (الحد 5MB)';
            }

            if (empty($errors)) {
                $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                $newFileName = uniqid('news_') . '.' . $ext;
                $targetPath = $uploadDir . $newFileName;

                if (move_uploaded_file($fileTmp, $targetPath)) {
                    $image = $newFileName;
                } else {
                    $errors[] = 'فشل رفع الصورة';
                }
            }
        }

        if (empty($errors)) {
            try {
                $createdBy = $_SESSION['admin_user_id'] ?? null;
                $publishedAt = ($status === 'published') ? date('Y-m-d H:i:s') : null;

                $sql = "INSERT INTO news
                        (category_id, title, slug, summary, content, image, author, source, tags, status, is_featured, is_pinned, created_by, published_at, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    $category_id ?: null,
                    sanitizeInput($title),
                    $slug,
                    $summary,
                    $content,
                    $image,
                    sanitizeInput($author),
                    $source ?: null,
                    $tags ?: null,
                    $status,
                    $is_featured,
                    $is_pinned,
                    $createdBy,
                    $publishedAt
                ]);

                header('Location: news.php');
                exit;
            } catch (Exception $e) {
                $message = 'حدث خطأ أثناء إضافة الخبر: ' . htmlspecialchars($e->getMessage());
                $messageType = 'danger';
            }
        } else {
            $message = implode('<br>', $errors);
            $messageType = 'danger';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إضافة خبر جديد - سد مأرب الرقمي</title>
    <link rel="stylesheet" href="../css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .page-content { padding: 30px 40px; }
        .form-container { background: var(--bg-white); border-radius: var(--radius-lg); padding: 35px; box-shadow: var(--shadow-sm); border: 1px solid var(--border-color); max-width: 980px; }
        .form-grid { display:grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .form-group { margin-bottom: 16px; }
        .form-group label { display:block; margin-bottom:8px; font-weight:700; color: var(--text-dark); }
        .form-control { width:100%; padding: 12px 14px; border: 1px solid var(--border-color); border-radius: var(--radius-md); font-family: inherit; transition: all var(--transition-fast); }
        .form-control:focus { outline: none; border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(15, 76, 129, 0.1); }
        textarea.form-control { min-height: 220px; resize: vertical; }
        .actions { display:flex; gap: 10px; margin-top: 18px; flex-wrap: wrap; }
        .actions .btn { display:inline-flex; align-items:center; gap:8px; }
        .help { color: var(--text-gray); font-size: 13px; margin-top: 6px; display:block; }
        
        /* Image Upload Styles */
        .image-upload-area {
            border: 2px dashed var(--border-color);
            border-radius: var(--radius-md);
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all var(--transition-fast);
            background: var(--bg-light);
        }
        .image-upload-area:hover {
            border-color: var(--primary-color);
            background: rgba(15, 76, 129, 0.05);
        }
        .image-upload-area.has-image {
            padding: 15px;
            border-style: solid;
        }
        .image-upload-area i {
            font-size: 48px;
            color: var(--text-light);
            margin-bottom: 10px;
        }
        .image-upload-area p {
            color: var(--text-gray);
            margin: 5px 0;
        }
        .image-upload-area .upload-hint {
            font-size: 12px;
            color: var(--text-light);
        }
        .image-preview {
            max-width: 100%;
            max-height: 200px;
            border-radius: var(--radius-md);
            margin-top: 10px;
            display: none;
        }
        .image-preview.visible {
            display: block;
        }
        .remove-image {
            margin-top: 10px;
            padding: 8px 16px;
            background: var(--danger-color);
            color: white;
            border: none;
            border-radius: var(--radius-sm);
            cursor: pointer;
            font-size: 13px;
        }
        .remove-image:hover {
            background: var(--danger-light);
        }
        
        /* Category Colors */
        .category-alert { border-right-color: var(--danger-color) !important; }
        .category-warning { border-right-color: var(--warning-color) !important; }
        .category-info { border-right-color: var(--info-color) !important; }
        .category-success { border-right-color: var(--success-color) !important; }
        
        /* Alert Styles */
        .alert { padding: 16px 20px; border-radius: var(--radius-md); margin-bottom: 20px; display: flex; align-items: flex-start; gap: 12px; animation: slideIn 0.3s ease; }
        .alert-success { background: rgba(42, 157, 143, 0.1); border: 1px solid var(--success-color); color: var(--success-color); }
        .alert-error { background: rgba(230, 57, 70, 0.1); border: 1px solid var(--danger-color); color: var(--danger-color); }
        .alert i { font-size: 20px; margin-top: 2px; }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @media (max-width: 900px){ .form-grid{ grid-template-columns: 1fr; } .page-content{padding:20px;} }
    </style>
</head>
<body>
<?php include __DIR__ . '/partials/sidebar.php'; ?>
<main class="main-content">
    <header class="page-header">
        <div class="header-title">
            <h1>إضافة خبر جديد</h1>
            <p>إنشاء خبر/تحذير جديد ونشره على الموقع</p>
        </div>
        <div class="header-actions">
            <a class="btn btn-secondary" href="news.php"><i class="fas fa-arrow-right"></i> الرجوع للأخبار</a>
        </div>
    </header>

    <div class="page-content">
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="admin_csrf_token" value="<?php echo htmlspecialchars($_SESSION['admin_csrf_token']); ?>">

                <div class="form-grid">
                    <div class="form-group">
                        <label>عنوان الخبر *</label>
                        <input class="form-control" type="text" name="title" required value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label>نوع الخبر</label>
                        <select class="form-control" name="category_id" id="categorySelect">
                            <option value="0">— عادي —</option>
                            <option value="alert" style="background-color: #E63946; color: white;">🚨 خبر عاجل (يظهر في الشريط العلوي)</option>
                            <option value="warning" style="background-color: #F59E0B; color: white;">⚠️ تحذير أمني</option>
                            <option value="info" style="background-color: #0075FF; color: white;">ℹ️ إرشاد توعوي</option>
                            <option value="success" style="background-color: #2A9D8F; color: white;">✅ مبادرة نجاح</option>
                            <?php foreach ($categories as $c): ?>
                                <?php if (!in_array($c['slug'], ['alert', 'warning', 'info', 'success'])): ?>
                                    <option value="<?php echo (int)$c['id']; ?>" <?php echo ((int)($_POST['category_id'] ?? 0) === (int)$c['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($c['name']); ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                        <span class="help" id="alertHelp" style="display:none; color: var(--danger-color); font-weight: bold;"><i class="fas fa-exclamation-triangle"></i> هذا الخبر سيظهر في الشريط الأحمر العلوي للموقع</span>
                    </div>

                    <div class="form-group">
                        <label>الكاتب</label>
                        <input class="form-control" type="text" name="author" value="<?php echo htmlspecialchars($_POST['author'] ?? ($_SESSION['admin_username'] ?? 'سد مأرب الرقمي')); ?>">
                    </div>

                    <div class="form-group">
                        <label>حالة النشر</label>
                        <select class="form-control" name="status">
                            <?php $st = $_POST['status'] ?? 'published'; ?>
                            <option value="draft" <?php echo $st === 'draft' ? 'selected' : ''; ?>>مسودة</option>
                            <option value="published" <?php echo $st === 'published' ? 'selected' : ''; ?>>منشور</option>
                            <option value="archived" <?php echo $st === 'archived' ? 'selected' : ''; ?>>مؤرشف</option>
                        </select>
                        <span class="help">المنشور يظهر في واجهة الموقع. المسودة لا تظهر للزوار. الخبر العاجل المنشور يظهر في الشريط العلوي.</span>
                    </div>

                    <div class="form-group" style="grid-column:1 / -1;">
                        <label>الملخص</label>
                        <textarea class="form-control" name="summary" style="min-height: 110px;"><?php echo htmlspecialchars($_POST['summary'] ?? ''); ?></textarea>
                        <span class="help">إن تركته فارغًا سيتم توليده تلقائيًا من المحتوى.</span>
                    </div>

                    <div class="form-group" style="grid-column:1 / -1;">
                        <label>المحتوى *</label>
                        <textarea class="form-control" name="content" required><?php echo htmlspecialchars($_POST['content'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>صورة الخبر</label>
                        <div class="image-upload-area" id="imageUploadArea" onclick="document.getElementById('imageInput').click()">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <p>اضغط هنا لرفع صورة أو اسحب الصورة وأفلتها</p>
                            <span class="upload-hint">التنسيقات المدعومة: JPG، PNG، GIF، WebP (بحد أقصى 5 ميجابايت)</span>
                            <img id="imagePreview" class="image-preview" alt="معاينة">
                        </div>
                        <input type="file" id="imageInput" name="image" accept="image/*" style="display:none" onchange="previewImage(event)">
                        <button type="button" class="remove-image" id="removeImageBtn" style="display:none" onclick="removeImage()">
                            <i class="fas fa-trash"></i> حذف الصورة
                        </button>
                    </div>

                    <div class="form-group">
                        <label>المصدر</label>
                        <input class="form-control" type="text" name="source" value="<?php echo htmlspecialchars($_POST['source'] ?? ''); ?>">
                    </div>

                    <div class="form-group" style="grid-column:1 / -1;">
                        <label>الوسوم (Tags)</label>
                        <input class="form-control" type="text" name="tags" placeholder="مثال: احتيال, فيشينغ, تحديثات" value="<?php echo htmlspecialchars($_POST['tags'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label style="display:flex;align-items:center;gap:10px;">
                            <input type="checkbox" name="is_featured" <?php echo !empty($_POST['is_featured']) ? 'checked' : ''; ?>>
                            خبر مميز
                        </label>
                    </div>

                    <div class="form-group">
                        <label style="display:flex;align-items:center;gap:10px;">
                            <input type="checkbox" name="is_pinned" <?php echo !empty($_POST['is_pinned']) ? 'checked' : ''; ?>>
                            خبر مثبت
                        </label>
                    </div>
                </div>

                <div class="actions">
                    <button class="btn btn-primary" type="submit"><i class="fas fa-save"></i> حفظ</button>
                    <a class="btn btn-secondary" href="news.php"><i class="fas fa-times"></i> إلغاء</a>
                </div>
            </form>
        </div>
    </div>
</main>
<script src="../js/admin.js"></script>
<script>
// Image Upload Functionality
function previewImage(event) {
    const file = event.target.files[0];
    if (!file) return;
    
    // التحقق من نوع الملف
    const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!allowedTypes.includes(file.type)) {
        showAlert('يرجى اختيار صورة بصيغة JPG أو PNG أو GIF أو WebP فقط', 'error');
        event.target.value = '';
        return;
    }
    
    // التحقق من الحجم (5MB)
    if (file.size > 5 * 1024 * 1024) {
        showAlert('حجم الصورة كبير جداً، الحد الأقصى 5 ميجابايت', 'error');
        event.target.value = '';
        return;
    }
    
    const reader = new FileReader();
    reader.onload = function(e) {
        const preview = document.getElementById('imagePreview');
        const uploadArea = document.getElementById('imageUploadArea');
        const removeBtn = document.getElementById('removeImageBtn');
        
        preview.src = e.target.result;
        preview.classList.add('visible');
        uploadArea.classList.add('has-image');
        uploadArea.innerHTML = '<img id=\"imagePreview\" class=\"image-preview visible\" src=\"' + e.target.result + '\" alt=\"صورة الخبر\">';
        removeBtn.style.display = 'inline-flex';
    };
    reader.readAsDataURL(file);
}

function removeImage() {
    const input = document.getElementById('imageInput');
    const preview = document.getElementById('imagePreview');
    const uploadArea = document.getElementById('imageUploadArea');
    const removeBtn = document.getElementById('removeImageBtn');
    
    input.value = '';
    preview.src = '';
    preview.classList.remove('visible');
    uploadArea.classList.remove('has-image');
    uploadArea.innerHTML = `
        <i class=\"fas fa-cloud-upload-alt\"></i>
        <p>اضغط هنا لرفع صورة أو اسحب الصورة وأفلتها</p>
        <span class=\"upload-hint\">التنسيقات المدعومة: JPG، PNG، GIF، WebP (بحد أقصى 5 ميجابايت)</span>
        <img id=\"imagePreview\" class=\"image-preview\" alt=\"معاينة\">
    `;
    removeBtn.style.display = 'none';
}

// Drag and Drop Support
document.addEventListener('DOMContentLoaded', function() {
    const uploadArea = document.getElementById('imageUploadArea');
    const input = document.getElementById('imageInput');
    
    // منع السلوك الافتراضي للـ drag and drop
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        uploadArea.addEventListener(eventName, function(e) {
            e.preventDefault();
            e.stopPropagation();
        });
    });
    
    // تأثير عند السحب فوق المنطقة
    ['dragenter', 'dragover'].forEach(eventName => {
        uploadArea.addEventListener(eventName, function() {
            uploadArea.style.borderColor = 'var(--primary-color)';
            uploadArea.style.background = 'rgba(15, 76, 129, 0.1)';
        });
    });
    
    ['dragleave', 'drop'].forEach(eventName => {
        uploadArea.addEventListener(eventName, function() {
            uploadArea.style.borderColor = '';
            uploadArea.style.background = '';
        });
    });
    
    // معالجة إفلات الملف
    uploadArea.addEventListener('drop', function(e) {
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            const fileInput = document.getElementById('imageInput');
            fileInput.files = files;
            
            // إنشاء حدث change محاكاة
            const event = new Event('change');
            fileInput.dispatchEvent(event);
        }
    });
    
    // إظهار/إخفاء رسالة الخبر العاجل عند تغيير التصنيف
    const categorySelect = document.getElementById('categorySelect');
    const alertHelp = document.getElementById('alertHelp');
    if (categorySelect && alertHelp) {
        categorySelect.addEventListener('change', function() {
            if (this.value === 'alert') {
                alertHelp.style.display = 'block';
            } else {
                alertHelp.style.display = 'none';
            }
        });
    }
});

// إظهار التنبيهات
function showAlert(message, type) {
    // إزالة تنبيه موجود إذا كان موجوداً
    const existingAlert = document.querySelector('.form-container > .alert');
    if (existingAlert) {
        existingAlert.remove();
    }
    
    const alertDiv = document.createElement('div');
    alertDiv.className = 'alert alert-' + type;
    alertDiv.innerHTML = '<i class=\"fas fa-' + (type === 'success' ? 'check-circle' : 'times-circle') + '\"></i><span>' + message + '</span>';
    
    const formContainer = document.querySelector('.form-container');
    formContainer.insertBefore(alertDiv, formContainer.firstChild);
    
    // إخفاء التنبيه بعد 5 ثوانٍ
    setTimeout(function() {
        alertDiv.style.opacity = '0';
        alertDiv.style.transform = 'translateY(-10px)';
        setTimeout(function() {
            alertDiv.remove();
        }, 300);
    }, 5000);
}
</script>
