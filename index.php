<?php
// =============================================
// نظام تحويل الأموال - النسخة الكاملة (SQLite)
// =============================================

session_start();

// ========== إعدادات الموقع ==========
$site_name = "شركة تحويل الأموال - Money Transfer"; // 👈 غيّر هذا إلى اسم موقعك

// ========== قاعدة البيانات (SQLite) ==========
$db_file = __DIR__ . '/database.sqlite';

try {
    $conn = new PDO("sqlite:" . $db_file);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $conn->exec("PRAGMA foreign_keys = ON;");

    // إنشاء الجداول تلقائياً
    $conn->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            role TEXT DEFAULT 'user',
            full_name TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    $conn->exec("
        CREATE TABLE IF NOT EXISTS wallets (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            wallet_address TEXT NOT NULL,
            wallet_label TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    $conn->exec("
        CREATE TABLE IF NOT EXISTS transactions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER,
            wallet_id INTEGER,
            card_number TEXT,
            card_holder_first TEXT,
            card_holder_last TEXT,
            amount REAL,
            email TEXT,
            zip_code TEXT,
            status TEXT DEFAULT 'completed',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // إضافة مستخدم admin إذا لم يكن موجود (فقط في أول مرة)
    $stmt = $conn->query("SELECT COUNT(*) as count FROM users");
    $result = $stmt->fetch();
    if ($result['count'] == 0) {
        $hashed = password_hash('admin123', PASSWORD_DEFAULT);
        $conn->exec("INSERT INTO users (username, password, role, full_name) 
                     VALUES ('admin', '$hashed', 'admin', 'المدير الرئيسي')");
        $conn->exec("INSERT INTO wallets (wallet_address, wallet_label) 
                     VALUES ('0x742d35Cc6634C0532925a3b844Bc9e7595f0bEb5', 'المحفظة الرئيسية - Binance')");
        $conn->exec("INSERT INTO wallets (wallet_address, wallet_label) 
                     VALUES ('0xAb5801a7D398351b8bE11C439e05C5B3259aeC9B', 'المحفظة الثانوية - Binance')");
    }
} catch(Exception $e) {
    die("خطأ في قاعدة البيانات: " . $e->getMessage());
}

// ========== معالجة تسجيل الدخول ==========
if (isset($_POST['login']) && !isset($_SESSION['user_id'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = :username");
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        header('Location: ?page=dashboard');
        exit();
    } else {
        $error = "اسم المستخدم أو كلمة المرور غير صحيحة";
    }
}

// ========== معالجة تسجيل الخروج ==========
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ?page=login');
    exit();
}

// ========== معالجة التحويل ==========
if (isset($_POST['transfer']) && isset($_SESSION['user_id'])) {
    $amount = $_POST['amount'];
    $wallet_id = $_POST['wallet_id'];
    $card_number = '****' . substr(preg_replace('/[^0-9]/', '', $_POST['card_number']), -4);
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $zip_code = $_POST['zip_code'];
    $stmt = $conn->prepare("INSERT INTO transactions (user_id, wallet_id, card_number, card_holder_first, card_holder_last, amount, email, zip_code, status) 
                            VALUES (:user_id, :wallet_id, :card_number, :first_name, :last_name, :amount, :email, :zip_code, 'completed')");
    $stmt->execute([
        'user_id' => $_SESSION['user_id'],
        'wallet_id' => $wallet_id,
        'card_number' => $card_number,
        'first_name' => $first_name,
        'last_name' => $last_name,
        'amount' => $amount,
        'email' => $email,
        'zip_code' => $zip_code
    ]);
    $success = "✅ تم التحويل بنجاح! المبلغ: $" . number_format($amount, 2);
}

// ========== إدارة المستخدمين والمحافظ (للمدير فقط) ==========
if (isset($_POST['add_user']) && isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];
    $full_name = $_POST['full_name'];
    try {
        $stmt = $conn->prepare("INSERT INTO users (username, password, role, full_name) VALUES (:username, :password, :role, :full_name)");
        $stmt->execute(['username' => $username, 'password' => $password, 'role' => $role, 'full_name' => $full_name]);
        $user_success = "✅ تم إضافة المستخدم بنجاح";
    } catch(PDOException $e) {
        $user_error = "❌ اسم المستخدم موجود مسبقاً";
    }
}
if (isset($_POST['add_wallet']) && isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
    $wallet_address = $_POST['wallet_address'];
    $wallet_label = $_POST['wallet_label'];
    $stmt = $conn->prepare("INSERT INTO wallets (wallet_address, wallet_label) VALUES (:address, :label)");
    $stmt->execute(['address' => $wallet_address, 'label' => $wallet_label]);
    $wallet_success = "✅ تم إضافة المحفظة بنجاح";
}

// ========== جلب البيانات للعرض ==========
$wallets = $conn->query("SELECT * FROM wallets ORDER BY created_at DESC")->fetchAll();
if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT t.*, w.wallet_label FROM transactions t LEFT JOIN wallets w ON t.wallet_id = w.id WHERE t.user_id = :user_id ORDER BY t.created_at DESC LIMIT 20");
    $stmt->execute(['user_id' => $_SESSION['user_id']]);
    $transactions = $stmt->fetchAll();
}
if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
    $all_users = $conn->query("SELECT id, username, role, full_name, created_at FROM users ORDER BY created_at DESC")->fetchAll();
    $all_wallets = $conn->query("SELECT * FROM wallets ORDER BY created_at DESC")->fetchAll();
    $all_transactions = $conn->query("SELECT t.*, u.username, w.wallet_label FROM transactions t LEFT JOIN users u ON t.user_id = u.id LEFT JOIN wallets w ON t.wallet_id = w.id ORDER BY t.created_at DESC LIMIT 50")->fetchAll();
}

$page = isset($_GET['page']) ? $_GET['page'] : (isset($_SESSION['user_id']) ? 'dashboard' : 'login');
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $site_name; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .card { border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); margin-bottom: 20px; }
        .navbar { background: #2d3748 !important; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .btn-success { background: #28a745; border: none; padding: 12px; font-weight: bold; }
        .btn-success:hover { background: #218838; }
        input:focus, select:focus { border-color: #28a745; box-shadow: 0 0 0 0.2rem rgba(40,167,69,0.25); }
        .table th { white-space: nowrap; }
        .status-badge { padding: 5px 10px; border-radius: 20px; font-size: 12px; }
        .status-completed { background: #28a745; color: white; }
    </style>
</head>
<body>

<?php if (isset($_SESSION['user_id'])): ?>
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
        <a class="navbar-brand" href="?page=dashboard"><i class="fas fa-exchange-alt"></i> <?php echo $site_name; ?></a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="?page=dashboard"><i class="fas fa-home"></i> الرئيسية</a></li>
                <?php if ($_SESSION['role'] == 'admin'): ?>
                <li class="nav-item"><a class="nav-link" href="?page=admin"><i class="fas fa-cog"></i> الإدارة</a></li>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item"><span class="nav-link text-light"><i class="fas fa-user"></i> مرحباً <?= htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']) ?> (<?= $_SESSION['role'] == 'admin' ? 'مدير' : 'موظف' ?>)</span></li>
                <li class="nav-item"><a class="nav-link text-danger" href="?logout=1"><i class="fas fa-sign-out-alt"></i> تسجيل خروج</a></li>
            </ul>
        </div>
    </div>
</nav>
<?php endif; ?>

<div class="container mt-4">
    <?php if (isset($success)): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $success ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $error ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if ($page == 'login' || !isset($_SESSION['user_id'])): ?>
    <!-- صفحة تسجيل الدخول (بدون عرض بيانات تجريبية) -->
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card">
                <div class="card-header bg-primary text-white text-center">
                    <h4><i class="fas fa-lock"></i> تسجيل الدخول إلى <?php echo $site_name; ?></h4>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">اسم المستخدم</label>
                            <input type="text" name="username" class="form-control" required autocomplete="off">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">كلمة المرور</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" name="login" class="btn btn-primary w-100">
                            <i class="fas fa-sign-in-alt"></i> دخول
                        </button>
                    </form>
                    <!-- تم إزالة مربع بيانات الدخول التجريبية -->
                </div>
            </div>
        </div>
    </div>

    <?php elseif ($page == 'dashboard'): ?>
    <div class="row">
        <div class="col-md-7">
            <div class="card">
                <div class="card-header bg-success text-white"><h5><i class="fas fa-credit-card"></i> تحويل الأموال إلى محفظة بايننس</h5></div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-8 mb-3"><label class="form-label">رقم البطاقة *</label><input type="text" name="card_number" class="form-control" placeholder="0000 0000 0000 0000" maxlength="19" required></div>
                            <div class="col-md-4 mb-3"><label class="form-label">المبلغ *</label><input type="number" name="amount" class="form-control" placeholder="0.00" step="0.01" min="1" required></div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3"><label class="form-label">تاريخ الانتهاء *</label><input type="text" name="expiry" class="form-control" placeholder="MM/YY" maxlength="5" required></div>
                            <div class="col-md-2 mb-3"><label class="form-label">CVV *</label><input type="text" name="cvv" class="form-control" placeholder="123" maxlength="4" required></div>
                            <div class="col-md-3 mb-3"><label class="form-label">الرمز البريدي *</label><input type="text" name="zip_code" class="form-control" placeholder="12345" required></div>
                            <div class="col-md-3 mb-3"><label class="form-label">البريد الإلكتروني *</label><input type="email" name="email" class="form-control" placeholder="example@email.com" required></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3"><label class="form-label">الاسم الأول *</label><input type="text" name="first_name" class="form-control" placeholder="الاسم الأول" required></div>
                            <div class="col-md-6 mb-3"><label class="form-label">الاسم الأخير *</label><input type="text" name="last_name" class="form-control" placeholder="الاسم الأخير" required></div>
                        </div>
                        <div class="mb-3"><label class="form-label">اختيار محفظة بايننس *</label><select name="wallet_id" class="form-control" required><option value="">-- اختر المحفظة --</option><?php foreach ($wallets as $w): ?><option value="<?= $w['id'] ?>"><?= htmlspecialchars($w['wallet_label'] . ' - ' . $w['wallet_address']) ?></option><?php endforeach; ?></select></div>
                        <button type="submit" name="transfer" class="btn btn-success w-100"><i class="fas fa-paper-plane"></i> تحويل مباشر (2D Secure)</button>
                        <div class="alert alert-info mt-3 mb-0 small"><i class="fas fa-info-circle"></i> نظام 2D Secure - تحويل مباشر بدون رمز تحقق (OTP)</div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-5">
            <div class="card">
                <div class="card-header bg-info text-white"><h5><i class="fas fa-history"></i> آخر العمليات</h5></div>
                <div class="card-body">
                    <?php if (count($transactions) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-sm">
                            <thead><tr><th>المبلغ</th><th>المحفظة</th><th>الحالة</th><th>التاريخ</th></tr></thead>
                            <tbody><?php foreach ($transactions as $t): ?><tr><td><?= number_format($t['amount'], 2) ?> $</td><td><?= htmlspecialchars($t['wallet_label'] ?? 'N/A') ?></td><td><span class="status-badge status-completed">مكتمل</span></span></td><td><?= date('Y-m-d H:i', strtotime($t['created_at'])) ?></td></tr><?php endforeach; ?></tbody>
                        </table>
                    </div>
                    <?php else: ?><p class="text-center text-muted">لا توجد عمليات حتى الآن</p><?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php elseif ($page == 'admin' && $_SESSION['role'] == 'admin'): ?>
    <h2 class="mb-4"><i class="fas fa-cog"></i> لوحة الإدارة</h2>
    <div class="row">
        <div class="col-md-6 mb-4">
            <div class="card"><div class="card-header bg-primary text-white"><h5><i class="fas fa-wallet"></i> إضافة محفظة بايننس</h5></div>
            <div class="card-body">
                <?php if (isset($wallet_success)): ?><div class="alert alert-success"><?= $wallet_success ?></div><?php endif; ?>
                <form method="POST"><div class="mb-3"><label class="form-label">اسم المحفظة</label><input type="text" name="wallet_label" class="form-control" required></div><div class="mb-3"><label class="form-label">عنوان المحفظة</label><input type="text" name="wallet_address" class="form-control" required></div><button type="submit" name="add_wallet" class="btn btn-primary"><i class="fas fa-plus"></i> إضافة</button></form>
            </div></div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card"><div class="card-header bg-warning"><h5><i class="fas fa-user-plus"></i> إضافة مستخدم</h5></div>
            <div class="card-body">
                <?php if (isset($user_success)): ?><div class="alert alert-success"><?= $user_success ?></div><?php endif; ?>
                <?php if (isset($user_error)): ?><div class="alert alert-danger"><?= $user_error ?></div><?php endif; ?>
                <form method="POST"><div class="mb-3"><label class="form-label">اسم المستخدم</label><input type="text" name="username" class="form-control" required></div><div class="mb-3"><label class="form-label">الاسم الكامل</label><input type="text" name="full_name" class="form-control"></div><div class="mb-3"><label class="form-label">كلمة المرور</label><input type="password" name="password" class="form-control" required></div><div class="mb-3"><label class="form-label">الصلاحية</label><select name="role" class="form-control"><option value="user">مستخدم عادي</option><option value="admin">مدير</option></select></div><button type="submit" name="add_user" class="btn btn-warning"><i class="fas fa-plus"></i> إضافة مستخدم</button></form>
            </div></div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-6 mb-4"><div class="card"><div class="card-header bg-secondary text-white"><h5><i class="fas fa-users"></i> المستخدمين</h5></div><div class="card-body"><table class="table table-striped"><thead><tr><th>المستخدم</th><th>الصلاحية</th><th>تاريخ الإنشاء</th></tr></thead><tbody><?php foreach ($all_users as $u): ?><tr><td><?= htmlspecialchars($u['username']) ?></td><td><?= $u['role'] == 'admin' ? 'مدير' : 'مستخدم' ?></td><td><?= $u['created_at'] ?></td></tr><?php endforeach; ?></tbody></table></div></div></div>
        <div class="col-md-6 mb-4"><div class="card"><div class="card-header bg-success text-white"><h5><i class="fas fa-list"></i> المحافظ</h5></div><div class="card-body"><table class="table table-striped"><thead><tr><th>التسمية</th><th>العنوان</th></tr></thead><tbody><?php foreach ($all_wallets as $w): ?><tr><td><?= htmlspecialchars($w['wallet_label']) ?></td><td><small><?= htmlspecialchars($w['wallet_address']) ?></small></td></tr><?php endforeach; ?></tbody></table></div></div></div>
    </div>
    <div class="card mb-4"><div class="card-header bg-info text-white"><h5><i class="fas fa-list-alt"></i> جميع العمليات</h5></div><div class="card-body"><table class="table table-striped"><thead><tr><th>#</th><th>المستخدم</th><th>المبلغ</th><th>المحفظة</th><th>الحالة</th><th>التاريخ</th></tr></thead><tbody><?php foreach ($all_transactions as $t): ?><tr><td><?= $t['id'] ?></td><td><?= htmlspecialchars($t['username'] ?? '') ?></td><td><?= number_format($t['amount'], 2) ?> $</span> $</span></td><td><?= htmlspecialchars($t['wallet_label'] ?? '') ?></span>\(t) ?> <span class="status-badge status-completed">مكتمل</span> <span class="status-badge status-completed">مكتمل</span> <td><?= $t['created_at'] ?><span class="status-badge status-completed">مكتمل</span> <td><?= $t['created_at'] ?> </tr><?php endforeach; ?> </tbody> </table> </div> </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
