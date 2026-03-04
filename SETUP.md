# تشغيل مشروع أمان اليمن محليًا (XAMPP)

## 1) تشغيل Apache و MySQL
- افتح XAMPP Control Panel
- شغّل **Apache** و **MySQL**
- افتح phpMyAdmin: `http://localhost/phpmyadmin`

## 2) إنشاء قاعدة البيانات
- New → Database name: `aman_yemen_db`
- Collation: `utf8mb4_unicode_ci` (إن وُجد)
- Create

## 3) استيراد الجداول
- اختر `aman_yemen_db`
- Import
- اختر الملف: `database/schema.sql`
- Go

> الملف يقوم بإنشاء الجداول + إضافة مستخدم Admin افتراضي.

## 4) فتح الموقع
ضع المجلد داخل:
- `C:\xampp\htdocs\marb`

ثم افتح:
- `http://localhost/marb/index.html`

## 5) تسجيل دخول الأدمن
افتح:
- `http://localhost/marb/admin/login.php`

بيانات الدخول:
- Username: `admin`
- Password: `Admin@123`

## 6) إذا كنت قد استوردت قاعدة البيانات سابقًا ولم يظهر الأدمن
نفّذ ملف البذور:
- Import → `database/seed_admin.sql`



## إذا لم يعمل دخول الأدمن بعد الاستيراد
افتح مرة واحدة:
- http://localhost/marb/create_admin.php
ثم احذف الملف create_admin.php بعد نجاح العملية.
