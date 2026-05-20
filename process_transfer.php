<?php
// ملف معالجة عملية التحويل
// هذا الملف لا يعرض واجهة، فقط يعالج البيانات ثم يعيد التوجيه

session_start();
require_once 'config/database.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    $_SESSION['message'] = ['type' => 'danger', 'text' => 'يجب تسجيل الدخول أولاً'];
    header('Location: index.php');
    exit();
}

// التحقق من أن الطلب POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit();
}

// استلام البيانات وتنظيفها
$card_number = trim($_POST['card_number'] ?? '');
$expiry = trim($_POST['expiry'] ?? '');
$cvv = trim($_POST['cvv'] ?? '');
$first_name = trim($_POST['first_name'] ?? '');
$last_name = trim($_POST['last_name'] ?? '');
$zip_code = trim($_POST['zip_code'] ?? '');
$email = trim($_POST['email'] ?? '');
$amount = floatval($_POST['amount'] ?? 0);
$wallet_id = intval($_POST['wallet_id'] ?? 0);

// مصفوفة الأخطاء
$errors = [];

// التحقق من صحة البيانات
if (empty($card_number) || strlen(str_replace(' ', '', $card_number)) < 13) {
    $errors[] = 'رقم البطاقة غير صالح';
}

if (empty($expiry) || !preg_match('/^(0[1-9]|1[0-2])\/([0-9]{2})$/', $expiry)) {
    $errors[] = 'تاريخ الانتهاء غير صالح (يجب أن يكون بصيغة MM/YY)';
}

if (empty($cvv) || strlen($cvv) < 3) {
    $errors[] = 'رمز CVV غير صالح';
}

if (empty($first_name)) {
    $errors[] = 'الاسم الأول مطلوب';
}

if (empty($last_name)) {
    $errors[] = 'الاسم الأخير مطلوب';
}

if (empty($zip_code)) {
    $errors[] = 'الرمز البريدي مطلوب';
}

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'البريد الإلكتروني غير صالح';
}

if ($amount <= 0) {
    $errors[] = 'المبلغ يجب أن يكون أكبر من صفر';
}

if ($wallet_id <= 0) {
    $errors[] = 'يجب اختيار محفظة بايننس';
} else {
    // التحقق من وجود المحفظة
    $stmt = $conn->prepare("SELECT id FROM wallets WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $wallet_id]);
    if (!$stmt->fetch()) {
        $errors[] = 'المحفظة المختارة غير موجودة';
    }
}

// إذا وجدت أخطاء، العودة للصفحة الرئيسية مع عرضها
if (count($errors) > 0) {
    $_SESSION['message'] = ['type' => 'danger', 'text' => implode('<br>', $errors)];
    header('Location: dashboard.php');
    exit();
}

// ═══════════════════════════════════════════
// هنا يتم تنفيذ عملية الدفع 2D Secure
// ═══════════════════════════════════════════

// محاكاة عملية دفع 2D (في الواقع هنا ستضع API بوابة الدفع)
// 2D Secure تعني أن العملية تتم مباشرة بدون تحويل لصفحة البنك

$masked_card = '****' . substr(str_replace(' ', '', $card_number), -4);

try {
    // بدء معاملة قاعدة البيانات
    $conn->beginTransaction();
    
    // حفظ العملية في قاعدة البيانات
    $stmt = $conn->prepare("
        INSERT INTO transactions (user_id, wallet_id, card_number, card_holder_first, card_holder_last, 
                                 amount, email, zip_code, status) 
        VALUES (:user_id, :wallet_id, :card_number, :first_name, :last_name, 
                :amount, :email, :zip_code, 'completed')
    ");
    
    $stmt->execute([
        'user_id' => $_SESSION['user_id'],
        'wallet_id' => $wallet_id,
        'card_number' => $masked_card, // حفظ آخر 4 أرقام فقط للأمان
        'first_name' => $first_name,
        'last_name' => $last_name,
        'amount' => $amount,
        'email' => $email,
        'zip_code' => $zip_code
    ]);
    
    $transaction_id = $conn->lastInsertId();
    
    // تأكيد المعاملة
    $conn->commit();
    
    // رسالة نجاح
    $_SESSION['message'] = [
        'type' => 'success', 
        'text' => "✅ تمت عملية التحويل بنجاح!<br>
                   💰 المبلغ: " . number_format($amount, 2) . " دولار<br>
                   🏦 رقم العملية: #" . $transaction_id . "<br>
                   🏷️ النظام: 2D Secure (تحويل مباشر)"
    ];
    
} catch (Exception $e) {
    // فشل المعاملة - التراجع
    $conn->rollBack();
    
    $_SESSION['message'] = [
        'type' => 'danger', 
        'text' => '❌ فشلت عملية التحويل. الرجاء المحاولة مرة أخرى.'
    ];
    
    // تسجيل الخطأ (في ملف log)
    error_log("Transfer Error: " . $e->getMessage());
}

// العودة للصفحة الرئيسية
header('Location: dashboard.php');
exit();
?>
```

---

