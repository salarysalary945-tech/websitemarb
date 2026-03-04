(async function () {
    // Skip check for admin pages or maintenance page itself
    if (window.location.href.includes('/admin/') || window.location.href.includes('maintenance.html')) return;

    try {
        var timestamp = new Date().getTime();
        var checkUrl = 'api/settings.php?action=get&key=maintenance_mode&_t=' + timestamp;

        const res = await fetch(checkUrl);
        if (!res.ok) return;

        const data = await res.json();

        if (data.status === 'success' && data.data && data.data.setting &&
            (data.data.setting.value === '1' || data.data.setting.value === true)) {

            // Check if admin to bypass maintenance
            try {
                const authRes = await fetch('api/auth.php?action=check', { credentials: 'include' });

                if (authRes.ok) {
                    // User is admin, show banner
                    var banner = document.createElement('div');
                    banner.style.cssText = 'position:fixed;top:0;left:0;width:100%;background:#ff9800;color:white;text-align:center;padding:10px;z-index:99999;font-weight:bold;font-family:sans-serif;box-shadow:0 2px 5px rgba(0,0,0,0.2);';
                    banner.innerHTML = '<i class="fas fa-tools"></i> وضع الصيانة مفعل (أنت تشاهد الموقع بصلاحيات المشرف)';
                    document.body.prepend(banner);
                    document.body.style.paddingTop = '40px';
                } else {
                    // User is visitor, redirect
                    document.body.innerHTML = ''; // Clear content
                    window.location.href = 'maintenance.html';
                }
            } catch (authError) {
                // If auth check fails, assume visitor
                window.location.href = 'maintenance.html';
            }
        }
    } catch (e) {
        // Ignore errors
    }
})();
