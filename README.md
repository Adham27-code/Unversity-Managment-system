# University Management System

نظام إدارة جامعية كامل (Full Stack) مبني بـ PHP + MySQL، بتصميم موحّد لثلاث لوحات تحكم: **Admin**, **Doctor**, **Student**.

## التثبيت (XAMPP)

1. انسخي فولدر `university_management` كامل إلى:
   ```
   C:\xampp\htdocs\university_management
   ```
2. شغّلي **Apache** و **MySQL** من لوحة تحكم XAMPP.
3. افتحي **phpMyAdmin**: `http://localhost/phpmyadmin`
4. اعملي Import لملف `database.sql` (ده هيعمل الداتابيز والجداول وبيانات تجريبية أوتوماتيك).
5. افتحي المتصفح على:
   ```
   http://localhost/university_management/
   ```

## حسابات تجريبية (Seed Data)

كلمة السر لكل الحسابات التالية: **123456**

| الدور | Email | Password |
|---|---|---|
| Admin | admin@university.com | 123456 |
| Doctor | ahmed.samir@university.com | 123456 |
| Student | mona.khaled@university.com | 123456 |

## هيكل المشروع

```
university_management/
├── config/
│   └── database.php          # اتصال قاعدة البيانات
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── admin/
│   ├── dashboard.php         # إحصائيات عامة
│   ├── students.php          # CRUD للطلاب
│   ├── doctors.php           # CRUD للدكاترة
│   ├── courses.php           # CRUD للكورسات + تعيين دكتور
│   └── departments.php       # CRUD للأقسام
├── doctor/
│   ├── dashboard.php
│   ├── courses.php           # الكورسات اللي بيدرّسها
│   ├── grades.php            # رصد درجات الطلاب
│   └── profile.php
├── student/
│   ├── dashboard.php
│   ├── courses.php           # تصفح والتسجيل في كورسات
│   ├── my_courses.php        # الكورسات المسجّل فيها
│   ├── grades.php            # الدرجات + GPA
│   └── profile.php
├── assets/css/style.css      # التصميم الموحّد لكل الصفحات
├── database.sql
└── index.php                 # يوجّه حسب الـ role تلقائيًا
```

## ملاحظات مهمة

- كل الصفحات بتستخدم **Prepared Statements** لمنع SQL Injection.
- الباسورد متخزن مشفّر بـ `password_hash()` (bcrypt).
- كل صفحة بتتحقق من الـ Session والـ Role قبل ما تسمح بالدخول.
- التصميم كله شيلته في ملف واحد (`assets/css/style.css`) عشان أي تعديل شكل يتطبق على كل الصفحات مرة واحدة، بدل ما تكرري نفس الـ CSS في كل ملف.
- في `courses.php` بتاع الأدمن، ممكن تسيبي حقل "Doctor" فاضي والكورس يفضل "Unassigned" لحد ما تحدديله دكتور.
