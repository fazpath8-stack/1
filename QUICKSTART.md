# دليل البدء السريع

## نظرة عامة

تم إعادة بناء موقع CreativeSaudi بالكامل باستخدام **PHP/HTML/CSS** ليكون جاهزاً للنشر على Railway.

## ما تم إنجازه

### ✅ الصفحات المكتملة

1. **index.php** - الصفحة الرئيسية
   - عرض المميزات
   - عرض الخدمات
   - دعم اللغتين (عربي/إنجليزي)
   - وضع النهار/الليل

2. **register.php** - صفحة التسجيل
   - تسجيل العملاء
   - تسجيل المصممين
   - التحقق من البيانات
   - تشفير كلمات المرور

3. **login.php** - صفحة تسجيل الدخول
   - مصادقة آمنة
   - إدارة الجلسات

4. **dashboard.php** - لوحة التحكم
   - عرض الخدمات للعملاء
   - عرض الطلبات
   - واجهة مختلفة للمصممين

5. **order.php** - إنشاء طلب جديد
   - اختيار الخدمة
   - إدخال التفاصيل
   - حفظ الطلب

### ✅ قاعدة البيانات

تم إنشاء قاعدة بيانات كاملة مع:
- جدول المستخدمين (users)
- جدول الخدمات (services) مع 8 خدمات جاهزة
- جدول الطلبات (orders)
- جدول البرامج (designSoftware) مع 16 برنامج
- جداول إضافية للرسائل والملفات

### ✅ المميزات

- 🎨 تصميم عصري وجذاب
- 🌐 دعم كامل للغة العربية والإنجليزية
- 🌙 وضع النهار والليل
- 📱 تصميم متجاوب (Responsive)
- 🔒 أمان عالي (Password Hashing, Prepared Statements)
- ⚡ أداء سريع
- 🚀 جاهز للنشر على Railway

## الملفات الرئيسية

```
creativesaudi-php/
├── config.php              # إعدادات قاعدة البيانات والجلسات
├── translations.php        # ملف الترجمات (عربي/إنجليزي)
├── database.sql           # ملف إنشاء قاعدة البيانات
├── style.css              # ملف التنسيقات الرئيسي
├── index.php              # الصفحة الرئيسية
├── login.php              # صفحة تسجيل الدخول
├── register.php           # صفحة التسجيل
├── dashboard.php          # لوحة التحكم
├── order.php              # صفحة إنشاء طلب
├── logout.php             # تسجيل الخروج
├── .htaccess              # إعدادات Apache
├── nixpacks.toml          # تكوين Railway
├── .gitignore             # ملفات Git المستبعدة
├── README.md              # الوثائق الرئيسية
├── DEPLOYMENT.md          # دليل النشر المفصل
└── QUICKSTART.md          # هذا الملف
```

## التشغيل المحلي (للاختبار)

### 1. متطلبات التشغيل

- PHP 8.0+
- MySQL 5.7+
- Git

### 2. خطوات التشغيل

```bash
# استنساخ المشروع
git clone <repository-url>
cd creativesaudi-php

# إنشاء قاعدة البيانات
mysql -u root -p < database.sql

# تشغيل الخادم
php -S localhost:8000

# افتح المتصفح على
http://localhost:8000
```

## النشر على Railway (3 خطوات فقط!)

### الخطوة 1: رفع على GitHub

```bash
git init
git add .
git commit -m "Initial commit"
git branch -M main
git remote add origin https://github.com/YOUR_USERNAME/creativesaudi-php.git
git push -u origin main
```

### الخطوة 2: إنشاء مشروع على Railway

1. اذهب إلى [Railway.app](https://railway.app)
2. سجل دخول بـ GitHub
3. "New Project" → "Deploy from GitHub repo"
4. اختر المستودع
5. أضف MySQL من "New" → "Database" → "Add MySQL"

### الخطوة 3: إعداد المتغيرات

في Railway، اذهب إلى Variables وأضف:

```
DB_HOST=<من بيانات MySQL>
DB_NAME=<من بيانات MySQL>
DB_USER=<من بيانات MySQL>
DB_PASS=<من بيانات MySQL>
SITE_URL=<رابط موقعك على Railway>
```

ثم استورد قاعدة البيانات:

```bash
mysql -h <HOST> -u <USER> -p<PASSWORD> -P <PORT> <DATABASE> < database.sql
```

**انتهى!** موقعك الآن جاهز على Railway 🚀

## الخدمات المتاحة

الموقع يحتوي على 8 خدمات جاهزة:

1. تصميم شعار - 500 ريال
2. تصميم بطاقة عمل - 150 ريال
3. تصميم منشور لوسائل التواصل - 80 ريال
4. مونتاج فيديو - 300 ريال
5. موشن جرافيك - 450 ريال
6. تصميم واجهة المستخدم - 800 ريال
7. نمذجة ثلاثية الأبعاد - 1000 ريال
8. تصميم بانر - 120 ريال

## اختبار الموقع

### حسابات تجريبية

بعد التسجيل، يمكنك إنشاء حسابات تجريبية:

**عميل:**
- البريد: client@test.com
- كلمة المرور: 123456

**مصمم:**
- البريد: designer@test.com
- كلمة المرور: 123456

### سيناريو الاختبار

1. افتح الصفحة الرئيسية
2. سجل حساب جديد كعميل
3. تصفح الخدمات
4. اطلب خدمة
5. تحقق من الطلب في لوحة التحكم
6. سجل خروج وسجل كمصمم
7. تحقق من الطلبات المعلقة

## التخصيص

### تغيير الألوان

عدل ملف `style.css` في قسم `:root`:

```css
:root {
    --primary: #6366f1;      /* اللون الأساسي */
    --secondary: #ec4899;    /* اللون الثانوي */
    --accent: #8b5cf6;       /* لون التمييز */
}
```

### إضافة خدمات جديدة

أضف في قاعدة البيانات:

```sql
INSERT INTO services (name, nameAr, description, descriptionAr, price, category, isActive)
VALUES ('Service Name', 'اسم الخدمة', 'Description', 'الوصف', 10000, 'photo', TRUE);
```

### تعديل الترجمات

عدل ملف `translations.php` وأضف/عدل الترجمات.

## الأمان

✅ تم تطبيق:
- تشفير كلمات المرور (password_hash)
- Prepared Statements (منع SQL Injection)
- htmlspecialchars (منع XSS)
- Session security
- Input validation

## الدعم الفني

للمساعدة:
- راجع ملف `README.md` للتفاصيل الكاملة
- راجع ملف `DEPLOYMENT.md` لدليل النشر المفصل
- افتح Issue على GitHub

## الترخيص

MIT License - استخدم المشروع بحرية!

---

**ملاحظة:** هذا المشروع جاهز 100% للنشر على Railway. جميع الملفات والإعدادات موجودة ومختبرة.

تم التطوير بواسطة Manus AI 🤖
