# دليل النشر على Railway (الإصدار المحدث)

هذا الدليل يوضح كيفية نشر مشروع CreativeSaudi المحدث على منصة Railway، مع الأخذ في الاعتبار الميزات الجديدة مثل نظام الرسائل والتقييمات والإشعارات.

## 1. المتطلبات الأساسية

*   حساب GitHub.
*   حساب Railway.
*   تثبيت Git محلياً.

## 2. إعداد المشروع محلياً

### 2.1. تهيئة Git

انتقل إلى مجلد المشروع وقم بتهيئته:

```bash
cd /path/to/creativesaudi-php
git init
git add .
git commit -m "Feature: Full system with chat, ratings, and notifications"
```

### 2.2. إنشاء مستودع GitHub

*   اذهب إلى GitHub وقم بإنشاء مستودع جديد (Repository).
*   قم بربط المستودع المحلي بالبعيد وارفعه:

```bash
git remote add origin https://github.com/YOUR_USERNAME/creativesaudi-php.git
git push -u origin main
```

## 3. النشر على Railway

### 3.1. إنشاء مشروع جديد

1.  اذهب إلى [Railway.app](https://railway.app) وسجل الدخول.
2.  انقر على **"New Project"** ثم **"Deploy from GitHub repo"**.
3.  اختر المستودع الذي قمت برفعه للتو (`creativesaudi-php`).

### 3.2. إضافة قاعدة بيانات MySQL

1.  في لوحة تحكم المشروع الجديد، انقر على **"New"** ثم **"Database"** ثم **"Add MySQL"**.
2.  انتظر حتى يتم نشر قاعدة البيانات.

### 3.3. تكوين متغيرات البيئة (Variables)

انتقل إلى تبويب **"Variables"** في مشروعك وأضف المتغيرات التالية:

| المتغير | القيمة | الوصف |
| :--- | :--- | :--- |
| `DB_HOST` | `mysql.railway.internal` (أو قيمة `MYSQL_HOST` من خدمة MySQL) | اسم مضيف قاعدة البيانات |
| `DB_NAME` | `railway` (أو قيمة `MYSQL_DATABASE` من خدمة MySQL) | اسم قاعدة البيانات |
| `DB_USER` | `root` (أو قيمة `MYSQL_USER` من خدمة MySQL) | اسم مستخدم قاعدة البيانات |
| `DB_PASS` | (قيمة `MYSQL_ROOT_PASSWORD` من خدمة MySQL) | كلمة مرور قاعدة البيانات |
| `SITE_URL` | `https://YOUR-RAILWAY-DOMAIN.up.railway.app` | رابط موقعك المنشور (مهم للتحويلات) |

**ملاحظة:** يمكنك الحصول على قيم `MYSQL_HOST`, `MYSQL_DATABASE`, `MYSQL_USER`, `MYSQL_ROOT_PASSWORD` من صفحة خدمة MySQL التي أنشأتها.

### 3.4. تكوين Nixpacks (تم التكوين مسبقاً)

تم تضمين ملف `nixpacks.toml` في المشروع، والذي يخبر Railway بما يلي:

*   **البناء:** استخدم PHP.
*   **التشغيل:** ابدأ خادم Apache/PHP المدمج.

**محتوى `nixpacks.toml`:**

```toml
[start]
cmd = "php -S 0.0.0.0:$PORT -t ."
```

## 4. استيراد قاعدة البيانات (الخطوة الأهم)

بعد نشر المشروع وقاعدة البيانات، يجب استيراد هيكل الجداول والبيانات الأولية.

### 4.1. الحصول على بيانات الاتصال

من صفحة خدمة MySQL، احصل على:

*   `MYSQL_HOST`
*   `MYSQL_PORT`
*   `MYSQL_USER`
*   `MYSQL_ROOT_PASSWORD`
*   `MYSQL_DATABASE`

### 4.2. الاستيراد عبر سطر الأوامر

استخدم أي أداة اتصال بقاعدة بيانات (مثل MySQL CLI أو DBeaver أو HeidiSQL) وقم بتنفيذ ملف `database.sql`.

**مثال باستخدام MySQL CLI (من جهازك المحلي):**

```bash
# تأكد من أنك في مجلد المشروع الذي يحتوي على database.sql
mysql -h <MYSQL_HOST> -P <MYSQL_PORT> -u <MYSQL_USER> -p<MYSQL_ROOT_PASSWORD> <MYSQL_DATABASE> < database.sql
```

**ملاحظة:** ستحتاج إلى استبدال `<...>` بالقيم الحقيقية من Railway.

## 5. الانتهاء

بعد اكتمال النشر واستيراد قاعدة البيانات، سيكون موقعك جاهزاً للعمل على الرابط الذي تم تعيينه في متغير `SITE_URL`.

**تذكر:** هذا المشروع يستخدم نظام ملفات وهمي لـ "إرفاق الملفات". في بيئة الإنتاج الحقيقية، يجب عليك استخدام خدمة تخزين سحابية مثل AWS S3 أو Railway Volumes.
