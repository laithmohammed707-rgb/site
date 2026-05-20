<?php
session_start();
session_destroy();
header('Location: index.php');
exit();
?>
```

---

📊 جدول توضيح مكان وضع كل ملف

الملف المجلد طريقة الإنشاء
database.sql money-transfer/ استيراد في phpMyAdmin
database.php money-transfer/config/ أنشئ مجلد config وضع فيه
auth_check.php money-transfer/includes/ أنشئ مجلد includes وضع فيه
header.php money-transfer/includes/ مع الملفات أعلاه
footer.php money-transfer/includes/ مع الملفات أعلاه
index.php money-transfer/ في المجلد الرئيسي
dashboard.php money-transfer/ في المجلد الرئيسي
process_transfer.php money-transfer/ في المجلد الرئيسي
admin.php money-transfer/ في المجلد الرئيسي
logout.php money-transfer/ في المجلد الرئيسي
style.css money-transfer/css/ أنشئ مجلد css وضع فيه
script.js money-transfer/js/ أنشئ مجلد js وضع فيه

---

🟢 خطوات التشغيل النهائية

1. افتح phpMyAdmin وأنشئ قاعدة بيانات باسم money_transfer
2. استورد ملف database.sql
3. عدل config/database.php بإعدادات السيرفر الخاص بك
4. ارفع جميع الملفات إلى مجلد mony-transfer في htdocs
5. افتح المتصفح: http://localhost/mony-transfer/
6. سجل دخول كمدير:
   · المستخدم: password
   · الكلمة: admin

