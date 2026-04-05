<?php
session_start();
session_unset(); // إزالة جميع متغيرات الجلسة
session_destroy(); // تدمير الجلسة
header('Location: admin_login.php'); // إعادة التوجيه إلى صفحة تسجيل الدخول
exit;
?>