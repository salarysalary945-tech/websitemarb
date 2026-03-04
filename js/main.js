/**
 * أمان اليمن - ملف الجافاسكريبت الرئيسي
 * Yemen Cyber Awareness Platform - Main JavaScript
 */


// ===============================
// API (الأخبار والتحذيرات)
// ===============================
const API_NEWS = new URL('api/news.php', window.location.href).toString();
const API_AUTH = new URL('api/auth.php', window.location.href).toString();
const API_TRACK = new URL('api/track_visit.php', window.location.href).toString();
const API_DASHBOARD = new URL('api/dashboard.php', window.location.href).toString();

// طلب API بسيط (يدعم Session Cookie)
async function apiRequest(url, options = {}) {
    const res = await fetch(url, {
        credentials: 'include',
        headers: {
            'Accept': 'application/json',
            ...(options.headers || {})
        },
        ...options
    });

    const text = await res.text();
    let data;
    try { data = JSON.parse(text); }
    catch { throw new Error('API لم يرجع JSON: ' + text.slice(0, 200)); }

    // utils/functions.php يرجع status: success/error
    if (!res.ok || (data.status && data.status !== 'success') || (data.success === false)) {
        throw new Error(data.message || 'Request failed');
    }
    return data;
}

// إظهار/إخفاء زر لوحة الإدارة حسب تسجيل الدخول (Session عبر API)
async function initAdminToggle() {
    const toggle = document.getElementById('admin-toggle');
    if (!toggle) return;

    // افتراضياً نخفيه حتى نتأكد
    toggle.style.display = 'none';

    try {
        const res = await fetch(API_AUTH + '?action=check', { credentials: 'include' });
        if (res.ok) {
            // المستخدم أدمن: نظهر الزر ونحوّله لرابط لوحة التحكم
            toggle.style.display = '';
            toggle.addEventListener('click', function (e) {
                e.preventDefault();
                window.location.href = 'admin/index.php';
            });
        }
    } catch (e) {
        // لا شيء: يبقى مخفي
    }
}



/**
 * التحقق من وضع الصيانة
 */
document.addEventListener('DOMContentLoaded', function () {
    // checkMaintenanceMode handled by maintenance-check.js
    initUX();
    initDarkMode();
    // تهيئة جميع المكونات
    initMobileMenu();
    initSearch();
    // تحميل البيانات الحقيقية من قاعدة البيانات
    loadTickerFromAPI();
    loadNewsGridFromAPI();
    loadNewsDetail();
    initAdminToggle();
    initBreakingNewsTicker();
    initStatisticsAnimation();
    handleVisitorTracking(); // إضافة تتبع الزوار الحقيقي
    initSecurityTabs();
    initPasswordChecker();
    initPasswordGenerator();
    initUrlChecker();
    initQuiz();
    initReportForm();
    initFaqAccordion();
    initAdminPanel();
    initScrollEffects();
    initScrollIndicator();
    initDataBreachChecker();
    initFileScanner();
});

/* ============================================
   قائمة الجوال الجانبية
   ============================================ */
function initMobileMenu() {
    const menuToggle = document.querySelector('.mobile-toggle');
    const mobileSidebar = document.querySelector('.mobile-sidebar');
    const closeSidebar = document.querySelector('.close-sidebar');
    const sidebarOverlay = document.querySelector('.sidebar-overlay');
    const sidebarLinks = document.querySelectorAll('.sidebar-menu a');

    function openSidebar() {
        if (mobileSidebar && sidebarOverlay) {
            mobileSidebar.classList.add('active');
            sidebarOverlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeSidebarFunction() {
        if (mobileSidebar && sidebarOverlay) {
            mobileSidebar.classList.remove('active');
            sidebarOverlay.classList.remove('active');
            document.body.style.overflow = '';
        }
    }

    if (menuToggle && mobileSidebar) {
        menuToggle.addEventListener('click', function (e) {
            e.preventDefault();
            openSidebar();
        });

        if (closeSidebar) {
            closeSidebar.addEventListener('click', closeSidebarFunction);
        }

        if (sidebarOverlay) {
            sidebarOverlay.addEventListener('click', closeSidebarFunction);
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && mobileSidebar.classList.contains('active')) {
                closeSidebarFunction();
            }
        });

        sidebarLinks.forEach(link => {
            link.addEventListener('click', function () {
                closeSidebarFunction();
            });
        });
    }
}

/* ============================================
   شريط الأخبار العاجلة
   ============================================ */
function initBreakingNewsTicker() {
    const tickerContent = document.querySelector('.ticker-content');
    if (tickerContent) {
        const items = tickerContent.querySelectorAll('.ticker-item');
        if (items.length > 0) {
            // تكرار العناصر لإنشاء تأثير الحركة المستمرة
            items.forEach(item => {
                const clone = item.cloneNode(true);
                tickerContent.appendChild(clone);
            });
        }
    }
}

/* ============================================
   الإحصائيات المتحركة
   ============================================ */
function initStatisticsAnimation() {
    const statNumbers = document.querySelectorAll('.stat-number[data-count]');

    const observerOptions = {
        threshold: 0.5
    };

    const observer = new IntersectionObserver(function (entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const target = parseInt(entry.target.getAttribute('data-count'));
                animateNumber(entry.target, target);
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    statNumbers.forEach(stat => {
        observer.observe(stat);
    });
}

/**
 * تتبع الزيارات وجلب الإحصائيات الحقيقية
 */
async function handleVisitorTracking() {
    try {
        // 1. تسجيل الزيارة الحالية
        fetch(API_TRACK).catch(err => console.error('Tracking error:', err));

        // 2. تحديث عداد الزوار في التذييل بالإحصائيات الحقيقية
        const visitorCountEl = document.getElementById('visitor-count');
        if (visitorCountEl) {
            // جلب الإحصائيات عبر نظرة عامة (متاحة للمشرفين، سنحاول جلبها إذا أمكن أو نستخدم API مخصص)
            // بما أن العميل طلب جلبها في الواجهة، سنقوم بتحديث dashboard.php ليدعم طلب stats عامة أو ننشئ API بسيط
            const res = await fetch(API_DASHBOARD + '?action=overview').catch(() => null);
            if (res && res.ok) {
                const data = await res.json();
                if (data.success && data.data.overview.visitors) {
                    const count = data.data.overview.visitors.total;
                    visitorCountEl.textContent = formatNumber(count);
                }
            }
        }

        // 3. تحديث الإحصائيات في لوحة الإدارة (إذا كانت مفتوحة)
        updateAdminStats();
    } catch (e) {
        console.error('Visitor tracking handler error:', e);
    }
}

/**
 * تحديث الإحصائيات في لوحة الإدارة
 */
async function updateAdminStats() {
    const totalVisitorsEl = document.getElementById('total-visitors');
    if (!totalVisitorsEl) return;

    try {
        const res = await fetch(API_DASHBOARD + '?action=overview');
        const data = await res.json();
        if (data.success) {
            const stats = data.data.overview;
            if (document.getElementById('total-visitors')) document.getElementById('total-visitors').textContent = formatNumber(stats.visitors.total);
            if (document.getElementById('total-reports')) document.getElementById('total-reports').textContent = formatNumber(stats.reports.total);
            if (document.getElementById('total-news')) document.getElementById('total-news').textContent = formatNumber(stats.news.total);
        }
    } catch (e) {
        console.error('Update admin stats error:', e);
    }
}

function animateNumber(element, target) {
    const duration = 2000;
    const start = 0;
    const startTime = performance.now();

    function update(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);

        // دالة التخفيف
        const easeOut = 1 - Math.pow(1 - progress, 3);
        const current = Math.floor(start + (target - start) * easeOut);

        element.textContent = formatNumber(current);

        if (progress < 1) {
            requestAnimationFrame(update);
        } else {
            element.textContent = formatNumber(target);
        }
    }

    requestAnimationFrame(update);
}

function formatNumber(num) {
    return num.toLocaleString('ar-SA');
}

/* ============================================
   تبويبات الأمان
   ============================================ */
function initSecurityTabs() {
    const tabButtons = document.querySelectorAll('.tab-btn');
    const tabPanels = document.querySelectorAll('.tab-panel');
    tabButtons.forEach(button => {
        button.addEventListener('click', function () {
            const targetTab = this.getAttribute('data-tab');

            // إزالة النشاط من جميع الأزرار
            tabButtons.forEach(btn => btn.classList.remove('active'));
            // إضافة النشاط للزر الحالي
            this.classList.add('active');

            // إخفاء جميع المحتويات
            tabPanels.forEach(panel => {
                panel.classList.remove('active');
            });

            // إظهار المحتوى المستهدف
            const targetPanel = document.querySelector(`#${targetTab}`);
            if (targetPanel) {
                targetPanel.classList.add('active');
            }
        });
    });
}

/* ============================================
   فحص قوة كلمة المرور
   ============================================ */
function initPasswordChecker() {
    const passwordInput = document.getElementById('password-check-input');

    if (passwordInput) {
        const requirements = [
            { id: 'pass-req-length', regex: /.{8,}/ },
            { id: 'pass-req-upper', regex: /[A-Z]/ },
            { id: 'pass-req-lower', regex: /[a-z]/ },
            { id: 'pass-req-number', regex: /[0-9]/ },
            { id: 'pass-req-special', regex: /[!@#$%^&*(),.?":{}|<>]/ }
        ];

        passwordInput.addEventListener('input', function () {
            const password = this.value;
            let strength = 0;

            requirements.forEach(req => {
                const element = document.getElementById(req.id);
                if (element) {
                    if (req.regex.test(password)) {
                        element.classList.add('valid');
                        element.querySelector('i').classList.remove('fa-circle');
                        element.querySelector('i').classList.add('fa-check-circle');
                        strength += 20;
                    } else {
                        element.classList.remove('valid');
                        element.querySelector('i').classList.add('fa-circle');
                        element.querySelector('i').classList.remove('fa-check-circle');
                    }
                }
            });

            // تحديث شريط القوة
            const strengthFill = document.getElementById('password-strength-fill');
            const strengthText = document.getElementById('password-strength-text');

            if (strengthFill) {
                strengthFill.style.width = password.length === 0 ? '0%' : strength + '%';
                strengthFill.className = 'strength-fill';

                if (strength <= 20) {
                    strengthFill.classList.add('weak');
                    if (strengthText) strengthText.textContent = 'ضعيفة جداً';
                } else if (strength <= 40) {
                    strengthFill.classList.add('fair');
                    if (strengthText) strengthText.textContent = 'ضعيفة';
                } else if (strength <= 60) {
                    strengthFill.classList.add('good');
                    if (strengthText) strengthText.textContent = 'متوسطة';
                } else {
                    strengthFill.classList.add('strong');
                    if (strengthText) strengthText.textContent = 'قوية جداً';
                }
            }
        });
    }
}

/* ============================================
   مولد كلمات المرور
   ============================================ */
function initPasswordGenerator() {
    const generateBtn = document.getElementById('generate-password-btn');
    const passwordInput = document.getElementById('generated-password');
    const copyBtn = document.getElementById('copy-password');
    const refreshBtn = document.getElementById('regenerate-password');
    const lengthSlider = document.getElementById('password-length');
    const lengthValue = document.getElementById('pass-length-value');

    function generatePassword() {
        const length = parseInt(lengthSlider ? lengthSlider.value : 16);
        const chars = {
            uppercase: 'ABCDEFGHIJKLMNOPQRSTUVWXYZ',
            lowercase: 'abcdefghijklmnopqrstuvwxyz',
            numbers: '0123456789',
            symbols: '!@#$%^&*(),.?":{}|<>'
        };

        const checkboxes = {
            uppercase: document.getElementById('gen-uppercase'),
            lowercase: document.getElementById('gen-lowercase'),
            numbers: document.getElementById('gen-nums'),
            symbols: document.getElementById('gen-symbols')
        };

        let availableChars = '';

        for (const key in checkboxes) {
            if (checkboxes[key] && checkboxes[key].checked) {
                availableChars += chars[key];
            }
        }

        if (availableChars === '') {
            availableChars = chars.lowercase + chars.numbers;
        }

        let password = '';
        for (let i = 0; i < length; i++) {
            password += availableChars.charAt(Math.floor(Math.random() * availableChars.length));
        }

        return password;
    }

    // تحديث قيمة الطول
    if (lengthSlider && lengthValue) {
        lengthSlider.addEventListener('input', function () {
            lengthValue.textContent = this.value;
        });
    }

    // توليد كلمة المرور
    if (generateBtn && passwordInput) {
        generateBtn.addEventListener('click', function () {
            passwordInput.value = generatePassword();
        });

        // توليد كلمة مرور عند تحميل الصفحة
        passwordInput.value = generatePassword();
    }

    // نسخ كلمة المرور
    if (copyBtn && passwordInput) {
        copyBtn.addEventListener('click', function () {
            passwordInput.select();
            document.execCommand('copy');

            const icon = this.querySelector('i');
            const originalClass = icon.className;
            icon.className = 'fas fa-check';

            setTimeout(() => {
                icon.className = originalClass;
            }, 2000);
        });
    }

    // إعادة التوليد
    if (refreshBtn && passwordInput) {
        refreshBtn.addEventListener('click', function () {
            passwordInput.value = generatePassword();
        });
    }
}

/* ============================================
   فحص الروابط
   ============================================ */
function initUrlChecker() {
    const urlInput = document.getElementById('url-check-input');
    const checkBtn = document.getElementById('check-url-btn');
    const urlResult = document.getElementById('url-check-result');

    if (checkBtn && urlInput) {
        checkBtn.addEventListener('click', async function () {
            const url = urlInput.value.trim();

            if (!url) {
                showUrlResult('warning', 'الرجاء إدخال رابط للتحقق منه');
                return;
            }

            // تحقق مبدئي
            if (url.length > 2048) {
                showUrlResult('warning', 'الرابط طويل جداً');
                return;
            }

            // إظهار التحميل
            if (urlResult) {
                urlResult.style.display = 'block';
                urlResult.className = 'url-result info';
                urlResult.innerHTML = `
                    <div class="result-icon"><i class="fas fa-spinner fa-spin"></i></div>
                    <p class="result-text">جاري فحص الرابط عبر VirusTotal...</p>
                `;
            }

            checkBtn.disabled = true;

            try {
                // استدعاء API
                const res = await fetch('api/tool_scan.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ url: url })
                });

                const data = await res.json();

                if (data.status === 'success') {
                    const scan = data.data;
                    if (scan.status === 'safe') {
                        showUrlResult('success', 'الرابط يبدو آمناً (لم يتم اكتشاف تهديدات)');
                    } else if (scan.status === 'danger') {
                        let msg = 'تحذير: الرابط قد يكون خبيثاً!';
                        if (scan.stats) {
                            msg += `<br>تم اكتشافه بواسطة ${scan.stats.malicious} محرك حماية`;
                        }
                        showUrlResult('danger', msg);
                    } else if (scan.status === 'scanning') {
                        showUrlResult('info', 'جاري تحليل الرابط في VirusTotal، يرجى المحاولة لاحقاً');
                    } else {
                        // Fallback logic for demo/simulation
                        showUrlResult(scan.status || 'warning', scan.message || 'نتائج الفحص غير حاسمة');
                    }
                } else {
                    showUrlResult('warning', data.message || 'حدث خطأ أثناء الفحص');
                }
            } catch (e) {
                showUrlResult('warning', 'حدث خطأ في الاتصال بالخادم');
                console.error(e);
            } finally {
                checkBtn.disabled = false;
            }
        });

        // فحص عند الضغط على Enter
        urlInput.addEventListener('keypress', function (e) {
            if (e.key === 'Enter') {
                checkBtn.click();
            }
        });
    }

    function showUrlResult(status, message) {
        if (urlResult) {
            urlResult.style.display = 'block';
            urlResult.className = 'url-result ' + status;

            let icon = '<i class="fas fa-info-circle"></i>';
            if (status === 'success') icon = '<i class="fas fa-check-circle"></i>';
            if (status === 'danger') icon = '<i class="fas fa-radiation"></i>';
            if (status === 'warning') icon = '<i class="fas fa-exclamation-triangle"></i>';

            urlResult.innerHTML = `
                <div class="result-icon">${icon}</div>
                <p class="result-text">${message}</p>
            `;
        }
    }
}

/* ============================================
   فحص تسريب البيانات
   ============================================ */
function initDataBreachChecker() {
    const checkBtn = document.getElementById('check-breach-btn');
    const input = document.getElementById('breach-input');
    const typeSelect = document.getElementById('breach-type');
    const resultDiv = document.getElementById('breach-result');

    if (!checkBtn || !input) return;

    // تغيير Placeholder عند تغيير النوع
    if (typeSelect) {
        typeSelect.addEventListener('change', function () {
            if (this.value === 'phone') {
                input.placeholder = 'أدخل رقم الهاتف مع الرمز الدولي (مثلاً 96777xxxxxxx)';
                input.type = 'tel';
            } else if (this.value === 'password') {
                input.placeholder = 'أدخل كلمة المرور للفحص (لا يتم تخزينها)';
                input.type = 'password';
            } else {
                input.placeholder = 'أدخل البريد الإلكتروني...';
                input.type = 'email';
            }
        });
    }

    checkBtn.addEventListener('click', async function () {
        const query = input.value.trim();
        const type = typeSelect ? typeSelect.value : 'email';

        if (!query) {
            showBreachResult('warning', 'الرجاء إدخال البيانات المطلوبة');
            return;
        }

        // إظهار التحميل
        if (resultDiv) {
            resultDiv.style.display = 'block';
            resultDiv.className = 'breach-result info';
            resultDiv.innerHTML = `
                <div style="text-align:center; padding: 20px;">
                    <i class="fas fa-spinner fa-spin fa-2x"></i>
                    <p style="margin-top:10px;">جاري الفحص في قاعدة البيانات العالمية...</p>
                </div>
            `;
        }

        checkBtn.disabled = true;

        try {
            const res = await fetch('api/tool_breach.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ query: query, type: type })
            });

            const data = await res.json();

            if (data.status === 'success') {
                const info = data.data;
                if (info.found) {
                    // تم العثور على تسريبات
                    let html = `
                        <div class="alert alert-danger" style="background:#fee2e2; color:#991b1b; padding:15px; border-radius:8px; margin-bottom:15px;">
                            <strong><i class="fas fa-radiation"></i> تنبيه!</strong>
                            وجدنا بياناتك في ${info.count} تسريب/اختراق بيانات.
                        </div>
                        <ul class="breach-list" style="list-style:none; padding:0;">
                    `;

                    info.breaches.forEach(breach => {
                        html += `
                            <li style="border-bottom:1px solid #eee; padding:10px 0;">
                                <div style="font-weight:bold; color:#d32f2f;">${breach.Title || breach.Name}</div>
                                <div style="font-size:0.9em; color:#666;">${breach.BreachDate}</div>
                                <p style="font-size:0.9em; margin-top:5px;">${breach.Description || ''}</p>
                            </li>
                        `;
                    });

                    html += `</ul>`;

                    if (info.advice && info.advice.length > 0) {
                        html += `<div class="breach-advice" style="margin-top:15px; background:#f0f9ff; padding:15px; border-radius:8px;">
                            <h4 style="margin-top:0; color:#0c4a6e;">نصائح الحماية:</h4>
                            <ul style="padding-right:20px; color:#0369a1;">
                                ${info.advice.map(a => `<li>${a}</li>`).join('')}
                            </ul>
                        </div>`;
                    }

                    showBreachResult('danger', html, true);
                } else {
                    // لم يتم العثور
                    const successMsg = `
                        <div style="text-align:center; color:#166534;">
                            <i class="fas fa-shield-alt fa-3x" style="margin-bottom:10px;"></i>
                            <h3>حسابك آمن!</h3>
                            <p>لم يتم العثور على بريدك الإلكتروني في أي تسريبات بيانات معروفة لدينا.</p>
                            <p style="font-size:0.9em; color:#666;">ملاحظة: هذا لا يغني عن استخدام كلمات مرور قوية وتفعيل المصادقة الثنائية.</p>
                        </div>
                    `;
                    showBreachResult('success', successMsg, true);
                }
            } else {
                showBreachResult('warning', data.message || 'حدث خطأ أثناء الفحص');
            }

        } catch (e) {
            console.error(e);
            showBreachResult('warning', 'فشل الاتصال بالخادم. يرجى المحاولة لاحقاً.');
        } finally {
            checkBtn.disabled = false;
        }
    });

    function showBreachResult(type, content, isHtml = false) {
        if (!resultDiv) return;

        resultDiv.style.display = 'block';
        resultDiv.className = 'breach-result ' + (type === 'danger' ? '' : type);

        if (isHtml) {
            resultDiv.innerHTML = content;
        } else {
            let color = type === 'warning' ? '#b45309' : '#1f2937';
            let bg = type === 'warning' ? '#fffbeb' : '#f3f4f6';
            resultDiv.innerHTML = `<div style="padding:15px; background:${bg}; color:${color}; border-radius:8px;">${content}</div>`;
        }
    }
}

/* ============================================
   فحص الملفات الآمن (File Scanner)
   ============================================ */
function initFileScanner() {
    const dropArea = document.getElementById('file-drop-area');
    const fileInput = document.getElementById('file-input');
    const resultDiv = document.getElementById('file-scan-result');

    if (!dropArea || !fileInput) return;

    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        dropArea.addEventListener(eventName, preventDefaults, false);
    });

    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }

    ['dragenter', 'dragover'].forEach(eventName => {
        dropArea.addEventListener(eventName, () => dropArea.classList.add('dragover'), false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
        dropArea.addEventListener(eventName, () => dropArea.classList.remove('dragover'), false);
    });

    dropArea.addEventListener('drop', handleDrop, false);
    dropArea.addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', function () {
        handleFiles(this.files);
    });

    function handleDrop(e) {
        const dt = e.dataTransfer;
        const files = dt.files;
        handleFiles(files);
    }

    function handleFiles(files) {
        if (files.length > 0) {
            scanFile(files[0]);
        }
    }

    async function scanFile(file) {
        if (file.size > 100 * 1024 * 1024) { // 100MB limit
            showResult('warning', 'حجم الملف كبير جداً. الحد الأقصى 100 ميجابايت.');
            return;
        }

        showResult('info', `
            <div style="text-align:center;">
                <i class="fas fa-spinner fa-spin fa-2x"></i>
                <p>جاري حساب البصمة الرقمية (Hash) للملف...</p>
                <small>${file.name}</small>
            </div>
        `, true);

        try {
            const hash = await calculateSHA256(file);

            showResult('info', `
                <div style="text-align:center;">
                    <i class="fas fa-spinner fa-spin fa-2x"></i>
                    <p>جاري التحقق من الهاش في VirusTotal...</p>
                </div>
            `, true);

            const res = await fetch('api/tool_file_scan.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ hash: hash })
            });

            const data = await res.json();

            if (data.status === 'success') {
                const scan = data.data;
                if (scan.status === 'safe') {
                    showResult('success', `
                        <div style="text-align:center; color:#166534;">
                            <i class="fas fa-check-circle fa-3x" style="margin-bottom:10px;"></i>
                            <h3>الملف آمن</h3>
                            <p>لم يتم العثور على تهديدات في هذا الملف.</p>
                            <small>تم فحصه مسبقاً في VirusTotal (Scan Date: ${new Date(scan.scan_date * 1000).toLocaleDateString()})</small>
                        </div>
                    `, true);
                } else if (scan.status === 'danger') {
                    showResult('danger', `
                        <div style="text-align:center; color:#991b1b;">
                            <i class="fas fa-radiation fa-3x" style="margin-bottom:10px;"></i>
                            <h3>ملف مشبوه!</h3>
                            <p>تنبيه: هذا الملف تم تصنيفه كملف خبيث من قبل ${scan.stats.malicious} محرك حماية.</p>
                        </div>
                    `, true);
                } else if (scan.status === 'unknown') {
                    showResult('warning', `
                        <div style="text-align:center;">
                            <i class="fas fa-question-circle fa-3x" style="margin-bottom:10px;"></i>
                            <h3>ملف غير معروف</h3>
                            <p>${scan.message}</p>
                            <p class="small-text">${scan.advice}</p>
                        </div>
                    `, true);
                }
            } else {
                showResult('warning', data.message || 'حدث خطأ غير متوقع');
            }

        } catch (e) {
            console.error(e);
            showResult('warning', 'حدث خطأ أثناء معالجة الملف.');
        }
    }

    function showResult(type, content, isHtml = false) {
        if (!resultDiv) return;
        resultDiv.style.display = 'block';

        resultDiv.className = 'file-scan-result';

        let bg = '#f3f4f6';
        let color = '#1f2937';

        if (type === 'info') { bg = '#eff6ff'; color = '#1e3a8a'; }
        if (type === 'success') { bg = '#f0fdf4'; color = '#166534'; }
        if (type === 'warning') { bg = '#fffbeb'; color = '#b45309'; }
        if (type === 'danger') { bg = '#fef2f2'; color = '#991b1b'; }

        if (isHtml) {
            resultDiv.innerHTML = `<div style="padding:20px; background:${bg}; color:${color}; border-radius:8px;">${content}</div>`;
        } else {
            resultDiv.textContent = content;
        }
    }

    async function calculateSHA256(file) {
        const buffer = await file.arrayBuffer();
        const hashBuffer = await crypto.subtle.digest('SHA-256', buffer);
        const hashArray = Array.from(new Uint8Array(hashBuffer));
        const hashHex = hashArray.map(b => b.toString(16).padStart(2, '0')).join('');
        return hashHex;
    }
}



/* ============================================
   أداة معلوماتي (IP Info)
   ============================================ */


/* ============================================
   اختبار الوعي الأمني
   ============================================ */
function initQuiz() {
    const quizOptions = document.querySelectorAll('#quiz-se-options .quiz-option');
    const nextQuestionBtn = document.getElementById('next-se-q');
    const quizResult = document.getElementById('quiz-se-result');

    let currentQuestion = 0;

    // أسئلة الاختبار
    const quizQuestions = [
        {
            question: 'أي من هذه الرسائل يبدو رسالة تصيد احتيالي؟',
            options: [
                { text: 'رسالة من صديق تسألك كيف حالك', correct: false },
                { text: 'رسالة تدعي من البنك تطلب منك النقر على رابط لتحديث بياناتك', correct: true },
                { text: 'إشعار من متجر إلكتروني بتأكيد طلبية قمت بها', correct: false },
                { text: 'رسالة من تطبيق موثوق بتحديث للإعدادات', correct: false }
            ]
        },
        {
            question: 'ماذا يجب أن تفعل عند تلقي مكالمة من شخص يدّعي أنه من البنك؟',
            options: [
                { text: 'إعطائه معلوماتك الشخصية للتحقق', correct: false },
                { text: 'إغلاق المكالمة والاتصال بالبنك من رقمه الرسمي', correct: true },
                { text: 'سؤاله عن رقم حسابك للتأكد', correct: false },
                { text: 'إعطائه رمز التحقق الذي وصلك', correct: false }
            ]
        },
        {
            question: 'أي مما يلي يعد من علامات التصيد الاحتيالي؟',
            options: [
                { text: 'البريد الإلكتروني من عنوان معروف', correct: false },
                { text: 'طلب عاجل لإدخال كلمة المرور', correct: true },
                { text: 'رسالة بلغة عربية سليمة', correct: false },
                { text: 'توقيع رقمي معتمد', correct: false }
            ]
        }
    ];

    function loadQuestion() {
        if (currentQuestion >= quizQuestions.length) {
            currentQuestion = 0; // إعادة البدء
        }

        const q = quizQuestions[currentQuestion];
        const questionEl = document.getElementById('quiz-se');
        const optionsEl = document.getElementById('quiz-se-options');

        if (questionEl) {
            questionEl.innerHTML = `<p>${q.question} (${currentQuestion + 1}/${quizQuestions.length})</p>`;
        }

        if (optionsEl) {
            optionsEl.innerHTML = '';
            q.options.forEach((option, index) => {
                const button = document.createElement('button');
                button.className = 'quiz-option';
                button.setAttribute('data-correct', option.correct);
                button.textContent = option.text;
                button.addEventListener('click', selectOption);
                optionsEl.appendChild(button);
            });
        }

        if (quizResult) {
            quizResult.style.display = 'none';
        }
    }

    function selectOption(e) {
        const button = e.target;
        const isCorrect = button.getAttribute('data-correct') === 'true';

        const buttons = document.querySelectorAll('#quiz-se-options .quiz-option');
        buttons.forEach(btn => {
            btn.disabled = true;
            if (btn.getAttribute('data-correct') === 'true') {
                btn.classList.add('correct');
            }
        });

        if (!isCorrect) {
            button.classList.add('incorrect');
        }

        if (quizResult) {
            quizResult.style.display = 'block';
            const resultMsg = quizResult.querySelector('.result-msg');
            if (resultMsg) {
                resultMsg.textContent = isCorrect ? 'إجابة صحيحة! أحسنت.' : 'إجابة خاطئة. الجواب الصحيح محدد بالأخضر.';
            }
        }

        currentQuestion++;
    }

    if (nextQuestionBtn) {
        nextQuestionBtn.addEventListener('click', loadQuestion);
    }

    // تحميل السؤال الأول
    loadQuestion();
}

/* ============================================
   نموذج البلاغات
   ============================================ */
function initReportForm() {
    const reportForm = document.getElementById('report-form');
    const reportSuccess = document.getElementById('report-success');
    const newReportBtn = document.getElementById('new-report-btn');
    const fileInput = document.getElementById('report-files');
    const fileList = document.getElementById('file-list');

    // التعامل مع رفع الملفات
    if (fileInput && fileList) {
        fileInput.addEventListener('change', updateFileList);
    }

    function updateFileList() {
        const files = fileInput.files;

        if (fileList) {
            fileList.innerHTML = '';

            if (files.length > 0) {
                for (let i = 0; i < files.length; i++) {
                    const file = files[i];
                    const fileItem = document.createElement('div');
                    fileItem.className = 'file-item';
                    fileItem.innerHTML = `
                <span ><i class="fas fa-file"></i> ${file.name} (${formatFileSize(file.size)})</span>
                    <button type="button" data-index="${i}"><i class="fas fa-times"></i></button>
    `;
                    fileList.appendChild(fileItem);
                }

                // إضافة حدث الحذف
                fileList.querySelectorAll('button').forEach(btn => {
                    btn.addEventListener('click', function () {
                        const index = parseInt(this.getAttribute('data-index'));
                        removeFile(index);
                    });
                });
            }
        }
    }

    function removeFile(index) {
        const dt = new DataTransfer();
        const files = fileInput.files;

        for (let i = 0; i < files.length; i++) {
            if (i !== index) {
                dt.items.add(files[i]);
            }
        }

        fileInput.files = dt.files;
        updateFileList();
    }

    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    // إرسال النموذج الحقيقي إلى API
    if (reportForm) {
        reportForm.addEventListener('submit', async function (e) {
            e.preventDefault();

            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;

            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الإرسال...';
            submitBtn.disabled = true;

            try {
                // تجميع البيانات
                const formData = new FormData();

                // تحويل نوع البلاغ من صيغة 'account-hack' إلى 'account_hack' (الـ API يتوقع شرطات سفلية)
                let reportType = document.getElementById('report-type').value;
                reportType = reportType.replace(/-/g, '_');
                formData.append('report_type', reportType);

                formData.append('description', document.getElementById('report-description').value);
                formData.append('name', document.getElementById('report-name').value || '');

                // تحديد إذا كان الاسم والبريد اختياريين بناءً على اختيار المستخدم
                const isAnonymous = document.getElementById('report-anonymous').checked;

                if (!isAnonymous) {
                    // إذا لم يكن مجهول الهوية، نرسل البيانات
                    const contactValue = document.getElementById('report-contact').value || '';
                    // تحديد إذا كان البريد إلكتروني أو رقم هاتف
                    if (contactValue.includes('@')) {
                        formData.append('email', contactValue);
                    } else {
                        formData.append('phone', contactValue);
                    }
                }

                formData.append('incident_date', document.getElementById('report-date').value);
                formData.append('is_anonymous', isAnonymous);
                formData.append('related_links', document.getElementById('report-links').value);

                // إضافة الملفات إن وجدت
                const files = fileInput.files;
                for (let i = 0; i < files.length; i++) {
                    formData.append('attachments[]', files[i]);
                }

                // إرسال إلى API
                const response = await fetch('api/reports.php?action=create', {
                    method: 'POST',
                    body: formData,
                    credentials: 'include'
                });

                const result = await response.json();

                if (result.success || result.status === 'success') {
                    // إظهار رسالة النجاح
                    const reportNumber = result.data?.report_number || 'REP-' + new Date().getFullYear() + '-' + Math.floor(10000 + Math.random() * 90000);
                    document.getElementById('report-reference').textContent = reportNumber;

                    reportForm.style.display = 'none';
                    if (reportSuccess) {
                        reportSuccess.style.display = 'block';
                    }
                } else {
                    throw new Error(result.message || 'حدث خطأ أثناء إرسال البلاغ');
                }
            } catch (error) {
                console.error('خطأ في إرسال البلاغ:', error);
                alert('حدث خطأ: ' + error.message + '. الرجاء المحاولة مرة أخرى أو التواصل مباشرة.');
            } finally {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        });
    }

    // بلاغ جديد
    if (newReportBtn && reportForm && reportSuccess) {
        newReportBtn.addEventListener('click', function () {
            reportForm.reset();
            reportForm.style.display = 'block';
            reportSuccess.style.display = 'none';

            // إعادة تعيين قائمة الملفات
            if (fileList) {
                fileList.innerHTML = '';
            }
        });
    }
}

/* ============================================
   الأسئلة الشائعة (الأكورديون)
   ============================================ */
function initFaqAccordion() {
    const faqItems = document.querySelectorAll('.faq-item');

    faqItems.forEach(item => {
        const question = item.querySelector('.faq-question');

        if (question) {
            question.addEventListener('click', function () {
                const isActive = item.classList.contains('active');

                // إغلاق جميع العناصر الأخرى
                faqItems.forEach(otherItem => {
                    otherItem.classList.remove('active');
                });

                // تبديل العنصر الحالي
                if (!isActive) {
                    item.classList.add('active');
                }
            });
        }
    });
}

/* ============================================
   لوحة الإدارة
   ============================================ */
function initAdminPanel() {
    // تم إلغاء لوحة الإدارة داخل الواجهة العامة.
    // الإدارة تتم عبر /admin فقط.
}


function addAlertItem(text) {
    const alertsList = document.getElementById('alerts-list');
    if (alertsList) {
        const alertItem = document.createElement('div');
        alertItem.className = 'alert-item';
        alertItem.innerHTML = `
        <span>${text}</span>
            <button onclick="this.parentElement.remove()"><i class="fas fa-trash"></i></button>
    `;
        alertsList.insertBefore(alertItem, alertsList.firstChild);

        // حفظ في localStorage
        saveAlertsToStorage();
    }
}

function saveNewsToStorage() { /* تم إيقاف localStorage بعد الربط مع الـ API */ }

function loadSavedData() { /* تم إيقاف localStorage بعد الربط مع الـ API */ }

/* ============================================
   تأثيرات التمرير
   ============================================ */
function initScrollEffects() {
    // التنقل السلس للروابط
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const targetId = this.getAttribute('href');
            if (targetId === '#') return;

            const targetElement = document.querySelector(targetId);
            if (targetElement) {
                e.preventDefault();

                const headerHeight = document.querySelector('.main-header').offsetHeight;
                const tickerHeight = document.querySelector('.breaking-news-ticker')?.offsetHeight || 0;
                const targetPosition = targetElement.offsetTop - headerHeight - tickerHeight - 20;

                window.scrollTo({
                    top: targetPosition,
                    behavior: 'smooth'
                });
            }
        });
    });

    // تحديث الرابط النشط في القائمة
    const sections = document.querySelectorAll('section[id]');
    const navLinks = document.querySelectorAll('.nav-list a');

    let ticking = false;
    window.addEventListener('scroll', function () {
        if (!ticking) {
            window.requestAnimationFrame(function () {
                let current = '';
                const headerHeight = document.querySelector('.main-header').offsetHeight;
                const tickerHeight = document.querySelector('.breaking-news-ticker')?.offsetHeight || 0;

                sections.forEach(section => {
                    const sectionTop = section.offsetTop - headerHeight - tickerHeight - 100;
                    const sectionHeight = section.offsetHeight;

                    if (window.pageYOffset >= sectionTop && window.pageYOffset < sectionTop + sectionHeight) {
                        current = section.getAttribute('id');
                    }
                });

                navLinks.forEach(link => {
                    link.classList.remove('active');
                    if (link.getAttribute('href') === `#${current} `) { // Note: Kept the logic, though the space in '#${current} ' looks suspicious in original code, respecting original logic for now
                        link.classList.add('active');
                    } else if (link.getAttribute('href') === `#${current}`) { // Added cleaner check just in case
                        link.classList.add('active');
                    }
                });

                ticking = false;
            });
            ticking = true;
        }
    }, { passive: true });

    // تأثير الظهور عند التمرير
    const animatedElements = document.querySelectorAll('.news-card, .guide-card, .pc-card, .se-card, .tool-card, .tip-item, .type-item');

    const animationObserver = new IntersectionObserver(function (entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
                animationObserver.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    });

    animatedElements.forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        el.style.transition = 'all 0.6s ease';
        animationObserver.observe(el);
    });
}

/* ============================================
   مؤشر التمرير لأسفل
   ============================================ */
function initScrollIndicator() {
    const scrollIndicator = document.getElementById('scrollIndicator');

    if (!scrollIndicator) return;

    // إظهار/إخفاء المؤشر بناءً على التمرير
    function updateScrollIndicator() {
        if (window.scrollY > 300) {
            scrollIndicator.classList.add('hidden');
        } else {
            scrollIndicator.classList.remove('hidden');
        }
    }

    // عند النقر على المؤشر، انتقل للقسم التالي
    scrollIndicator.addEventListener('click', function () {
        const heroSection = document.querySelector('.hero-section');
        if (heroSection) {
            const nextSection = heroSection.nextElementSibling;
            if (nextSection) {
                nextSection.scrollIntoView({ behavior: 'smooth' });
            }
        }
    });

    // استمع لأحداث التمرير
    window.addEventListener('scroll', updateScrollIndicator, { passive: true });
    updateScrollIndicator();
}

/* ============================================
   تأثير الظهور عند التمرير (Fade On Scroll)
   ============================================ */
function initFadeOnScroll() {
    const fadeElements = document.querySelectorAll('.fade-on-scroll');

    if (fadeElements.length === 0) return;

    const observerOptions = {
        root: null,
        rootMargin: '0px 0px -50px 0px',
        threshold: 0.1
    };

    const observer = new IntersectionObserver(function (entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    fadeElements.forEach(el => {
        observer.observe(el);
    });
}

/* ============================================
   النشرة البريدية
   ============================================ */
function initNewsletter() {
    const newsletterForms = document.querySelectorAll('.newsletter-form');

    newsletterForms.forEach(form => {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const email = this.querySelector('input[type="email"]').value;

            if (isValidEmail(email)) {
                showNotification('شكراً لاشتراكك في النشرة البريدية!', 'success');
                this.reset();
            } else {
                showNotification('الرجاء إدخال بريد إلكتروني صحيح', 'error');
            }
        });
    });
}

/* ============================================
   أدوات مساعدة
   ============================================ */

// دالة للانتقال إلى قسم
function scrollToSection(sectionId) {
    const section = document.getElementById(sectionId);

    // إذا القسم موجود في نفس الصفحة: نعمل سكرول ناعم
    if (section) {
        const headerHeight = document.querySelector('.main-header')?.offsetHeight || 0;
        const tickerHeight = document.querySelector('.breaking-news-ticker')?.offsetHeight || 0;
        const targetPosition = section.offsetTop - headerHeight - tickerHeight - 20;

        window.scrollTo({
            top: targetPosition,
            behavior: 'smooth'
        });
        return;
    }

    // إذا القسم غير موجود (لأننا قسمنا الموقع لصفحات): نوجّه للصفحة المناسبة
    const route = {
        'hero': 'index.html#hero',
        'news': 'news.html#news',
        'mobile-security': 'guides.html#mobile-security',
        'pc-security': 'guides.html#pc-security',
        'social-engineering': 'guides.html#social-engineering',
        'tools': 'tools.html#tools',
        'report': 'report.html#report',
        'most-ask': 'faq.html#most-ask'
    };

    if (route[sectionId]) {
        window.location.href = route[sectionId];
    }
}


// دالة للتحقق من صحة البريد الإلكتروني
function isValidEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

// دالة لإظهار الإشعارات
function showNotification(message, type = 'info') {
    // إزالة أي إشعار موجود
    const existingNotification = document.querySelector('.notification');
    if (existingNotification) {
        existingNotification.remove();
    }

    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;

    const icons = {
        success: 'fa-check-circle',
        error: 'fa-times-circle',
        warning: 'fa-exclamation-triangle',
        info: 'fa-info-circle'
    };

    notification.innerHTML = `
        <i class="fas ${icons[type] || icons.info}"></i>
            <span>${message}</span>
    `;

    document.body.appendChild(notification);

    // إظهار الإشعار
    requestAnimationFrame(() => {
        notification.classList.add('show');
    });

    // إزالة الإشعار بعد 3 ثوانٍ
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => {
            notification.remove();
        }, 400);
    }, 3000);
}

/* ============================================
   تحميل شريط التنبيهات العاجلة من السيرفر
   ============================================ */
async function loadTickerFromAPI() {
    const ticker = document.querySelector('.breaking-news-ticker');
    const tickerContent = document.querySelector('.ticker-content');
    if (!tickerContent) return;

    try {
        const res = await apiRequest(`${API_NEWS}?category=alert&limit=10&page=1`);
        const items = (res.data && res.data.news) ? res.data.news : (res.data?.news || []);

        // أخفِ الشريط إذا لا توجد عناصر
        if (!items || items.length === 0) {
            tickerContent.innerHTML = '';
            if (ticker) ticker.style.display = 'none';
            return;
        }

        if (ticker) ticker.style.display = '';

        tickerContent.innerHTML = '';

        // إنشاء عناصر الشريط المتحرك مع تأثير PULSE للأخبار العاجلة
        items.forEach((n, index) => {
            const div = document.createElement('div');
            div.className = 'ticker-item urgent';
            div.innerHTML = '<i class="fas fa-exclamation-circle pulse-icon"></i> <span class="ticker-text">' + (n.content || n.summary || n.title) + '</span>';
            div.setAttribute('data-news-id', n.id);
            div.setAttribute('data-news-title', n.title || '');
            div.setAttribute('data-news-content', n.content || n.summary || '');
            tickerContent.appendChild(div);
        });

        // تكرار العناصر للحركة المستمرة
        const originals = tickerContent.querySelectorAll('.ticker-item');
        originals.forEach(item => {
            const clone = item.cloneNode(true);
            clone.removeAttribute('data-news-id');
            clone.removeAttribute('data-news-title');
            clone.removeAttribute('data-news-content');
            tickerContent.appendChild(clone);
        });

        // تفعيل الحركة
        initTickerAnimation();
        initTickerControls();

    } catch (err) {
        // console.warn('Ticker API error:', err);
        // في حالة الخطأ، نخفي الشريط تماماً كما طلب المستخدم
        if (ticker) ticker.style.display = 'none';
    }
}

/* ============================================
   تفعيل حركة الشريط المتحرك
   ============================================ */
function initTickerAnimation() {
    const tickerContent = document.querySelector('.ticker-content');
    if (!tickerContent) return;

    const items = tickerContent.querySelectorAll('.ticker-item');
    if (items.length === 0) return;

    // إيقاف أي رسوم متحركة سابقة
    tickerContent.style.animation = 'none';
    tickerContent.offsetHeight; // إجبار إعادة العرض

    // إضافة حركة الانزلاق
    tickerContent.style.display = 'flex';
    tickerContent.style.animation = 'ticker-scroll 60s linear infinite';
    tickerContent.style.transition = 'animation-play-state 0.3s';
}

/* ============================================
   إيقاف/تشغيل الحركة عند التحويم والنقر
   ============================================ */
function initTickerControls() {
    const ticker = document.querySelector('.breaking-news-ticker');
    if (!ticker) return;

    ticker.addEventListener('mouseenter', function () {
        const tickerContent = this.querySelector('.ticker-content');
        if (tickerContent) {
            tickerContent.style.animationPlayState = 'paused';
        }
    });

    ticker.addEventListener('mouseleave', function () {
        const tickerContent = this.querySelector('.ticker-content');
        if (tickerContent) {
            tickerContent.style.animationPlayState = 'running';
        }
    });

    // عند النقر على عنصر في الشريط
    ticker.addEventListener('click', function (e) {
        const item = e.target.closest('.ticker-item');
        if (item && item.getAttribute('data-news-id')) {
            const newsId = item.getAttribute('data-news-id');
            showNewsDetails(newsId);
        }
    });
}

/* ============================================
   تحميل قسم الأخبار (الكروت) من السيرفر
   ============================================ */
function formatRelativeDate(dateStr) {
    if (!dateStr) return '';
    const d = new Date(dateStr.replace(' ', 'T'));
    if (isNaN(d.getTime())) return '';
    const now = new Date();
    const diffMs = now - d;
    const diffH = Math.floor(diffMs / (1000 * 60 * 60));
    const diffD = Math.floor(diffMs / (1000 * 60 * 60 * 24));
    if (diffD === 0) return 'اليوم';
    if (diffD === 1) return 'أمس';
    if (diffD < 7) return `قبل ${diffD} أيام`;
    if (diffH < 24) return `قبل ${diffH} ساعة`;
    return d.toLocaleDateString('ar-SA');
}

async function loadNewsGridFromAPI() {
    const grid = document.getElementById('news-grid-container');
    if (!grid) return;

    try {
        const res = await apiRequest(`${API_NEWS}?limit=9&page=1`);
        const items = (res.data && res.data.news) ? res.data.news : [];

        if (!items || items.length === 0) {
            grid.innerHTML = '<div style="grid-column:1/-1; text-align:center; padding:50px; color:var(--text-gray);">لا توجد أخبار حالياً</div>';
            return;
        }

        grid.innerHTML = '';

        items.forEach((n, index) => {
            const cat = (n.category_slug || 'info').toLowerCase();
            const typeLabelMap = {
                warning: { label: 'تحذير', color: '#F59E0B' },
                info: { label: 'خبر', color: '#0F4C81' },
                success: { label: 'مبادرة', color: '#2A9D8F' },
                alert: { label: 'عاجل', color: '#E63946' }
            };
            const typeInfo = typeLabelMap[cat] || typeLabelMap.info;

            // Image handling
            const imageValue = n.image || n.image_path || '';
            const hasImage = imageValue && String(imageValue).trim() !== '' && imageValue !== 'null';
            const imageUrl = hasImage ? 'uploads/' + imageValue : 'assets/default-news.jpg'; // Fallback image if needed or handle in CSS

            // Date formatting
            const dateObj = new Date(n.created_at);
            const dateStr = dateObj.toLocaleDateString('ar-SA', { day: 'numeric', month: 'long', year: 'numeric' });

            const article = document.createElement('article');
            article.className = 'nca-news-card fade-on-scroll';
            article.style.animationDelay = (index * 0.1) + 's';

            let imgHtml = '';
            if (hasImage) {
                imgHtml = `<img src="${imageUrl}" alt="${n.title}" loading="lazy" onerror="this.src='assets/logo.png'">`;
            } else {
                // Place holder or just logo
                imgHtml = `<img src="assets/bg-pattern.png" style="opacity:0.1" alt="">`;
            }

            article.innerHTML = `
                <div class="nca-news-img">
                    <span class="nca-news-date-badge"><i class="far fa-calendar-alt"></i> ${dateStr}</span>
                    ${imgHtml}
                </div>
                <div class="nca-news-body">
                    <span class="nca-news-type" style="color:${typeInfo.color}; background:${typeInfo.color}10;">${typeInfo.label}</span>
                    <h3 class="nca-news-title"><a href="news-detail.html?id=${n.id}">${n.title}</a></h3>
                    <p class="nca-news-summary">${n.summary || ''}</p>
                    <a href="news-detail.html?id=${n.id}" class="nca-read-more">قراءة المزيد <i class="fas fa-arrow-left"></i></a>
                </div>
            `;
            grid.appendChild(article);
        });

        initFadeOnScroll();

    } catch (err) {
        console.warn('News grid API error:', err);
        grid.innerHTML = '<div style="grid-column:1/-1; text-align:center; color:var(--danger-color); padding:50px;">حدث خطأ أثناء تحميل الأخبار</div>';
    }
}

/* ============================================
   عرض تفاصيل الخبر في نافذة منبثقة
   ============================================ */
/* ============================================
   عرض تفاصيل الخبر (توجيه للصفحة)
   ============================================ */
function showNewsDetails(newsId) {
    window.location.href = `news-detail.html?id=${newsId}`;
}

/* ============================================
   تحميل تفاصيل الخبر في صفحة التفاصيل
   ============================================ */
async function loadNewsDetail() {
    const container = document.getElementById('news-detail-container');
    if (!container) return; // لست في صفحة التفاصيل

    const urlParams = new URLSearchParams(window.location.search);
    const id = urlParams.get('id');

    if (!id) {
        container.innerHTML = '<div class="container"><div class="alert alert-warning text-center">لم يتم تحديد الخبر المطلوب</div></div>';
        return;
    }

    try {
        const res = await apiRequest(`${API_NEWS}?id=${id}`);
        const n = res.data;

        if (!n) {
            container.innerHTML = '<div class="container"><div class="alert alert-danger text-center">الخبر غير موجود أو تم حذفه</div></div>';
            return;
        }

        // تحديث عنوان الصفحة
        document.title = `${n.title} | سد مأرب الرقمي`;

        // Image
        const imageValue = n.image || n.image_path || '';
        const hasImage = imageValue && String(imageValue).trim() !== '' && imageValue !== 'null';
        const imageUrl = hasImage ? 'uploads/' + imageValue : '';

        // Date
        const dateObj = new Date(n.created_at);
        const dateStr = dateObj.toLocaleDateString('ar-SA', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

        let imgHtml = '';
        if (hasImage) {
            imgHtml = `
            <div class="news-detail-img-nca">
                <img src="${imageUrl}" alt="${n.title}" onerror="this.style.display='none'">
            </div>`;
        }

        // HTML
        container.innerHTML = `
            <div class="container news-detail-container-wrapper">
                <article class="news-detail-card professional-news-layout">

                    <div class="news-detail-body-wrapper">
                        <div class="news-detail-content-nca">
                            <header class="news-detail-header-nca">
                                <h1 class="news-detail-title-nca">${n.title}</h1>
                                ${n.summary ? `<p class="news-detail-excerpt-nca">${n.summary}</p>` : ''}
                                <div class="news-detail-meta-nca">
                                    <span><i class="far fa-calendar-alt"></i> ${dateStr}</span>
                                    <span><i class="far fa-eye"></i> ${n.views || 0} مشاهدة</span>
                                    ${n.category_name ? `<span><i class="fas fa-tag"></i> ${n.category_name}</span>` : ''}
                                </div>
                            </header>
                            ${imgHtml}
                            ${n.content}
                            <div style="clear: both;"></div>
                        </div>
                    </div>
                </article>
            </div>
        `;

        // تحميل الأخبار ذات الصلة/المزيد
        loadRelatedNews(n.id);

    } catch (err) {
        console.error('Error loading news detail:', err);
        container.innerHTML = '<div class="container"><div class="alert alert-danger text-center">حدث خطأ أثناء تحميل تفاصيل الخبر</div></div>';
    }
}

/* ============================================
   تحميل المزيد من الأخبار (لصفحة التفاصيل)
   ============================================ */
async function loadRelatedNews(currentId) {
    const container = document.getElementById('more-news-grid');
    if (!container) return;

    try {
        // نطلب 3 أخبار, ونستثني الخبر الحالي
        const res = await apiRequest(`${API_NEWS}?limit=3&exclude_id=${currentId}`);
        const items = (res.data && res.data.news) ? res.data.news : [];

        if (!items || items.length === 0) {
            document.querySelector('.more-news-section').style.display = 'none';
            return;
        }

        container.innerHTML = '';
        items.forEach((n, index) => {
            const dateObj = new Date(n.created_at);
            const dateStr = dateObj.toLocaleDateString('ar-SA', { day: 'numeric', month: 'long', year: 'numeric' });

            const imageValue = n.image || '';
            const hasImage = imageValue && imageValue.trim() !== '';
            const imageUrl = hasImage ? 'uploads/' + imageValue : 'assets/logo.png';

            const card = document.createElement('article');
            card.className = 'nca-news-card';
            card.innerHTML = `
                <div class="nca-news-img">
                    <span class="nca-news-date-badge">${dateStr}</span>
                    <img src="${imageUrl}" alt="${n.title}" onerror="this.src='assets/logo.png'">
                </div>
                <div class="nca-news-body">
                    <h3 class="nca-news-title" style="font-size:16px;"><a href="news-detail.html?id=${n.id}">${n.title}</a></h3>
                    <a href="news-detail.html?id=${n.id}" class="nca-read-more">قراءة المزيد</a>
                </div>
            `;
            container.appendChild(card);
        });

    } catch (e) {
        console.warn('Error loading related news', e);
    }
}

/* ============================================
   تفعيل تأثير الظهور للأخبار
   ============================================ */
function initFadeOnScrollForNews() {
    const newsCards = document.querySelectorAll('.news-grid .news-card');

    if (newsCards.length === 0) return;

    const observerOptions = {
        root: null,
        rootMargin: '0px 0px -50px 0px',
        threshold: 0.1
    };

    const observer = new IntersectionObserver(function (entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    newsCards.forEach((card, index) => {
        card.style.transitionDelay = `${index * 0.1} s`;
        observer.observe(card);
    });
}

/* ============================================
   تحميل قوائم لوحة الإدارة من السيرفر
   ============================================ */
async function loadAdminListsFromAPI() {
    const newsList = document.getElementById('news-list');
    const alertsList = document.getElementById('alerts-list');

    if (!newsList && !alertsList) return;

    try {
        const res = await apiRequest(`${API_NEWS}?limit = 50 & page=1`);
        const items = (res.data && res.data.news) ? res.data.news : [];

        const alerts = items.filter(n => (n.category_slug || '') === 'alert');
        const news = items.filter(n => (n.category_slug || '') !== 'alert');

        if (newsList) {
            newsList.innerHTML = '';
            news.forEach(n => {
                const div = document.createElement('div');
                div.className = 'news-item';
                div.innerHTML = `< span > ${n.title}</span > `;
                newsList.appendChild(div);
            });
        }

        if (alertsList) {
            alertsList.innerHTML = '';
            alerts.forEach(n => {
                const div = document.createElement('div');
                div.className = 'alert-item';
                div.innerHTML = `< span > ${(n.content || n.summary || '').replace(/<[^>]*>/g, '').slice(0, 120)}</span > `;
                alertsList.appendChild(div);
            });
        }

        const totalNewsEl = document.getElementById('total-news');
        if (totalNewsEl) totalNewsEl.textContent = String(items.length);

    } catch (err) {
        console.warn('Admin list API error:', err);
    }
}


/* ============================================
   تحسين تجربة المستخدم (UX)
   - تمييز رابط الصفحة الحالية
   - Breadcrumb
   - أزرار عائمة (مشاركة + للأعلى)
   ============================================ */
function initUX() {
    setActiveNavLink();
    buildBreadcrumb();
    initFloatingButtons();
}

function setActiveNavLink() {
    const links = document.querySelectorAll('.nav-list a, .sidebar-menu a');
    const current = (location.pathname.split('/').pop() || 'index.html').toLowerCase();

    links.forEach(a => {
        const href = (a.getAttribute('href') || '').split('#')[0].toLowerCase();
        if (!href) return;
        if (href === current) {
            a.classList.add('active');
            a.setAttribute('aria-current', 'page');
        }
    });
}

function buildBreadcrumb() {
    const bc = document.querySelector('.breadcrumb-list');
    if (!bc) return;

    const current = (location.pathname.split('/').pop() || 'index.html').toLowerCase();

    const map = {
        'index.html': 'الرئيسية',
        'news.html': 'الأخبار والتحذيرات',
        'guides.html': 'التوعية والحماية',
        'tools.html': 'الأدوات',
        'report.html': 'البلاغات',
        'faq.html': 'الأسئلة الشائعة'
    };

    bc.innerHTML = '';
    const homeLi = document.createElement('li');
    homeLi.innerHTML = '<a href="index.html">الرئيسية</a>';
    bc.appendChild(homeLi);

    if (current !== 'index.html') {
        const li = document.createElement('li');
        li.textContent = map[current] || 'صفحة';
        bc.appendChild(li);
    }
}

function initFloatingButtons() {
    const floatingWrap = document.querySelector('.floating-buttons');

    const topBtn = document.getElementById('topBtn');
    const shareBtn = document.getElementById('shareBtn');
    let bottomBtn = document.getElementById('bottomBtn');

    // إنشاء زر للأسفل تلقائياً (بدون الحاجة لتعديل صفحات HTML)
    if (floatingWrap && !bottomBtn) {
        bottomBtn = document.createElement('button');
        bottomBtn.id = 'bottomBtn';
        bottomBtn.className = 'float-btn bottom-btn';
        bottomBtn.setAttribute('aria-label', 'الانتقال للأسفل');
        bottomBtn.setAttribute('title', 'الانتقال للأسفل');
        bottomBtn.innerHTML = '<i class="fas fa-arrow-down"></i>';

        // ضعه قبل زر الأعلى إن وجد ليتكوّن ترتيب (مشاركة -> أسفل -> أعلى)
        if (topBtn) {
            floatingWrap.insertBefore(bottomBtn, topBtn);
        } else {
            floatingWrap.appendChild(bottomBtn);
        }
    }

    // شريط تقدّم التمرير
    let progressBar = document.querySelector('.scroll-progress__bar');
    if (!progressBar) {
        const wrap = document.createElement('div');
        wrap.className = 'scroll-progress';
        wrap.setAttribute('aria-hidden', 'true');
        wrap.innerHTML = '<div class="scroll-progress__bar"></div>';

        const header = document.querySelector('.main-header');
        if (header && header.parentNode) {
            header.insertAdjacentElement('afterend', wrap);
        } else {
            document.body.appendChild(wrap);
        }
        progressBar = wrap.querySelector('.scroll-progress__bar');
    }

    // عناوين سريعة عند تمرير الماوس
    if (shareBtn && !shareBtn.getAttribute('title')) shareBtn.setAttribute('title', 'مشاركة الصفحة');
    if (topBtn && !topBtn.getAttribute('title')) topBtn.setAttribute('title', 'العودة للأعلى');

    // تحديث الظهور + التقدم
    const updateScrollUI = () => {
        const doc = document.documentElement;
        const maxScroll = Math.max(0, doc.scrollHeight - window.innerHeight);
        const y = window.scrollY || window.pageYOffset || 0;
        const ratio = maxScroll > 0 ? Math.min(1, Math.max(0, y / maxScroll)) : 0;

        // شريط التقدم
        if (progressBar) {
            progressBar.style.transform = `scaleX(${ratio})`;
        }

        // متغيرات CSS (مفيدة لأي تأثيرات مستقبلية)
        if (floatingWrap) {
            floatingWrap.style.setProperty('--scroll-progress', `${(ratio * 100).toFixed(2)}% `);
            floatingWrap.style.setProperty('--scroll-progress-reverse', `${((1 - ratio) * 100).toFixed(2)}% `);
        }

        // زر للأعلى
        if (topBtn) {
            if (y > 450) {
                topBtn.classList.add('show');
            } else {
                topBtn.classList.remove('show');
            }
        }

        // زر للأسفل (يظهر فقط في الصفحات الطويلة، ويختفي قرب نهاية الصفحة)
        if (bottomBtn) {
            const shouldShow = maxScroll > 600 && y < (maxScroll - 450);
            if (shouldShow) {
                bottomBtn.classList.add('show');
            } else {
                bottomBtn.classList.remove('show');
            }
        }
    };

    updateScrollUI();
    window.addEventListener('scroll', updateScrollUI, { passive: true });
    window.addEventListener('resize', updateScrollUI, { passive: true });

    // زر للأعلى
    if (topBtn && !topBtn.dataset.bound) {
        topBtn.dataset.bound = '1';
        topBtn.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    // زر للأسفل
    if (bottomBtn && !bottomBtn.dataset.bound) {
        bottomBtn.dataset.bound = '1';
        bottomBtn.addEventListener('click', () => {
            const doc = document.documentElement;
            window.scrollTo({ top: doc.scrollHeight, behavior: 'smooth' });
        });
    }

    // زر مشاركة
    if (shareBtn && !shareBtn.dataset.bound) {
        shareBtn.dataset.bound = '1';
        shareBtn.addEventListener('click', async () => {
            const shareData = {
                title: document.title,
                text: 'منصة سد مأرب الرقمي - التوعية السيبرانية',
                url: window.location.href
            };

            try {
                if (navigator.share) {
                    await navigator.share(shareData);
                } else {
                    await navigator.clipboard.writeText(shareData.url);
                    showNotification('تم نسخ رابط الصفحة ✅', 'success');
                }
            } catch (e) {
                // تجاهل إلغاء المشاركة
            }
        });
    }
}

/* ============================================
   ميزة البحث (مثل الزيرو ويب)
   ============================================ */
function initSearch() {
    const searchToggle = document.getElementById('searchToggle');
    const searchOverlay = document.getElementById('searchOverlay');
    const closeSearch = document.getElementById('closeSearch');
    const searchInput = document.getElementById('searchInput');
    const searchForm = document.getElementById('searchForm');
    const searchResults = document.getElementById('searchResults');
    const suggestionTags = document.querySelectorAll('.suggestion-tag');

    // فتح نافذة البحث
    if (searchToggle && searchOverlay) {
        searchToggle.addEventListener('click', () => {
            searchOverlay.classList.add('active');
            document.body.style.overflow = 'hidden';
            if (searchInput) {
                setTimeout(() => searchInput.focus(), 300);
            }
        });
    }

    // إغلاق نافذة البحث
    if (closeSearch && searchOverlay) {
        closeSearch.addEventListener('click', closeSearchFunction);
    }

    // إغلاق عند النقر خارج المحتوى
    if (searchOverlay) {
        searchOverlay.addEventListener('click', (e) => {
            if (e.target === searchOverlay) {
                closeSearchFunction();
            }
        });
    }

    // إغلاق عند الضغط على Escape
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && searchOverlay && searchOverlay.classList.contains('active')) {
            closeSearchFunction();
        }
    });

    function closeSearchFunction() {
        if (searchOverlay) {
            searchOverlay.classList.remove('active');
            document.body.style.overflow = '';
            if (searchInput) {
                searchInput.value = '';
            }
            if (searchResults) {
                searchResults.innerHTML = '';
            }
        }
    }

    // الاقتراحات
    if (suggestionTags) {
        suggestionTags.forEach(tag => {
            tag.addEventListener('click', () => {
                if (searchInput) {
                    searchInput.value = tag.getAttribute('data-query');
                    searchInput.focus();
                    performSearch(tag.getAttribute('data-query'));
                }
            });
        });
    }

    // البحث عند الإرسال
    if (searchForm && searchInput && searchResults) {
        searchForm.addEventListener('submit', (e) => {
            e.preventDefault();
            performSearch(searchInput.value);
        });

        // البحث أثناء الكتابة
        searchInput.addEventListener('input', debounce((e) => {
            performSearch(e.target.value);
        }, 300));
    }

    function performSearch(query) {
        if (!query || query.trim() === '') {
            searchResults.innerHTML = '';
            return;
        }

        const results = searchInContent(query.trim());
        displayResults(results, query);
    }

    function displayResults(results, query) {
        if (!searchResults) return;

        if (results.length === 0) {
            searchResults.innerHTML = `
                <div class="no-results">
                    <i class="fas fa-search"></i>
                    <p>لا توجد نتائج لـ "${query}"</p>
                </div>
            `;
            return;
        }

        searchResults.innerHTML = results.map(result => `
            <a href="${result.url}" class="search-result-item">
                <div class="result-icon">
                    <i class="fas ${result.icon || 'fa-file-alt'}"></i>
                </div>
                <div class="result-content">
                    <h4>${result.title}</h4>
                    <p>${result.description}</p>
                </div>
            </a>
        `).join('');
    }
}

// دالة للبحث في محتوى الموقع
function searchInContent(query) {
    // 1. القائمة المنسقة والأساسية (أولوية عالية)
    const curatedContent = [
        {
            title: 'حماية الهاتف من الاختراق',
            description: 'تعلم كيفية حماية هاتفك الذكي من التطبيقات الخبيثة والاختراقات الأمنية',
            url: 'guides.html#mobile-security',
            icon: 'fa-mobile-alt',
            keywords: ['حماية الهاتف', 'اختراق', 'تطبيقات', 'أمن', 'جوال']
        },
        {
            title: 'حماية الحاسوب الشخصي',
            description: 'نصائح أساسية لحماية حاسوبك من الفيروسات والبرمجيات الخبيثة',
            url: 'guides.html#pc-security',
            icon: 'fa-laptop',
            keywords: ['حماية الحاسوب', 'فايروس', 'ويندوز', 'كمبيوتر']
        },
        {
            title: 'الهندسة الاجتماعية والتصيد',
            description: 'تعرف على أساليب الاحتيال الإلكتروني وكيفية الحماية منها',
            url: 'guides.html#social-engineering',
            icon: 'fa-user-secret',
            keywords: ['هندسة اجتماعية', 'تصيد', 'احتيال', 'خداع']
        },
        {
            title: 'أدوات فحص الروابط',
            description: 'تحقق من سلامة الروابط قبل النقر عليها وتجنب المواقع المشبوهة',
            url: 'tools.html#link-checker',
            icon: 'fa-link',
            keywords: ['فحص روابط', 'روابط مشبوهة', 'أمان']
        },
        {
            title: 'مولد كلمات المرور',
            description: 'أنشئ كلمات مرور قوية وآمنة لحساباتك المختلفة',
            url: 'tools.html#password-generator',
            icon: 'fa-key',
            keywords: ['كلمة مرور', 'باسوورد', 'رمز سري']
        },
        {
            title: 'الأخبار والتحذيرات الأمنية',
            description: 'اطلع على آخر التهديدات الأمنية والتحذيرات الجديدة',
            url: 'news.html',
            icon: 'fa-newspaper',
            keywords: ['أخبار', 'تحذيرات', 'تهديدات']
        },
        {
            title: 'إرسال بلاغ أمني',
            description: 'أبلغ عن أي نشاط مشبوه أو تهديد إلكتروني',
            url: 'report.html',
            icon: 'fa-flag',
            keywords: ['بلاغ', 'تبليغ', 'إبلاغ']
        },
        {
            title: 'الأسئلة الشائعة',
            description: 'إجابات على أكثر الأسئلة شيوعاً حول الأمن السيبراني',
            url: 'faq.html',
            icon: 'fa-question-circle',
            keywords: ['أسئلة', 'faq', 'استفسارات']
        }
    ];

    const queryLower = query.toLowerCase();

    // نتائج من القائمة المنسقة
    let results = curatedContent.filter(item => {
        return item.title.toLowerCase().includes(queryLower) ||
            item.description.toLowerCase().includes(queryLower) ||
            (item.keywords && item.keywords.some(keyword => keyword.toLowerCase().includes(queryLower)));
    });

    // 2. البحث الديناميكي في محتوى الصفحة الحالية (إذا لم تكن هناك نتائج كافية)
    if (results.length < 5) {
        const pageElements = document.querySelectorAll('h1, h2, h3, h4, p, .section-title');
        const dynamicResults = [];
        const seenTexts = new Set(results.map(r => r.title.toLowerCase()));

        pageElements.forEach((el, index) => {
            const text = el.textContent.trim();
            if (text.length > 10 && text.toLowerCase().includes(queryLower)) {
                // تجنب التكرار
                if (!seenTexts.has(text.toLowerCase())) {
                    // محاولة إيجاد ID قريب للذهاب إليه
                    let targetId = el.id || el.closest('[id]')?.id;
                    let url = targetId ? `#${targetId}` : window.location.pathname;

                    dynamicResults.push({
                        title: text.substring(0, 50) + (text.length > 50 ? '...' : ''),
                        description: 'محتوى من الصفحة الحالية',
                        url: url,
                        icon: 'fa-file-alt',
                        relevance: text.toLowerCase().indexOf(queryLower)
                    });
                    seenTexts.add(text.toLowerCase());
                }
            }
        });

        // ترتيب حسب الصلة ودمج النتائج
        dynamicResults.sort((a, b) => a.relevance - b.relevance);
        results = [...results, ...dynamicResults];
    }

    return results.slice(0, 8); // زيادة الحد الأقصى للنتائج قليلاً لتوفير خيارات أكثر
}

// دالة Debounce للتحكم في سرعة البحث
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

/* ============================================
   الوضع الليلي
   ============================================ */
function initDarkMode() {
    const themeToggle = document.getElementById('themeToggle');
    const body = document.body;
    const icon = themeToggle ? themeToggle.querySelector('i') : null;

    // التحقق من الوضع المحفوظ
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme === 'dark') {
        body.classList.add('dark-mode');
        if (icon) {
            icon.classList.remove('fa-moon');
            icon.classList.add('fa-sun');
        }
    }

    if (themeToggle) {
        themeToggle.addEventListener('click', function () {
            body.classList.toggle('dark-mode');
            const isDark = body.classList.contains('dark-mode');

            // تغيير الأيقونة
            if (icon) {
                if (isDark) {
                    icon.classList.remove('fa-moon');
                    icon.classList.add('fa-sun');
                } else {
                    icon.classList.remove('fa-sun');
                    icon.classList.add('fa-moon');
                }
            }

            // حفظ التفضيل
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
        });
    }
}