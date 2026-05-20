<?php
require_once 'includes/auth_check.php';
require_once 'config/database.php';

// منع دخول المستخدمين العاديين
if (!isAdmin()) {
    header('Location: dashboard.php');
    exit();
}

require_once 'includes/header.php';

// معالجة إضافة محفظة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_wallet'])) {
    $wallet_address = trim($_POST['wallet_address']);
    $wallet_label = trim($_POST['wallet_label']);
    
    if (!empty($wallet_address) && !empty($wallet_label)) {
        $stmt = $conn->prepare("
            INSERT INTO wallets (wallet_address, wallet_label, created_by) 
            VALUES (:address, :label, :user_id)
        ");
        $stmt->execute([
            'address' => $wallet_address,
            'label' => $wallet_label,
            'user_id' => $_SESSION['user_id']
        ]);
        $success = 'تمت إضافة المحفظة بنجاح';
    } else {
        $error = 'جميع الحقول مطلوبة';
    }
}

// معالجة إضافة مستخدم
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    $full_name = trim($_POST['full_name']);
    
    if (!empty($username) && !empty($password) && !empty($role)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        try {
            $stmt = $conn->prepare("
                INSERT INTO users (username, password, role, full_name) 
                VALUES (:username, :password, :role, :full_name)
            ");
            $stmt->execute([
                'username' => $username,
                'password' => $hashed_password,
                'role' => $role,
                'full_name' => $full_name
            ]);
            $user_success = 'تم إضافة المستخدم بنجاح';
        } catch (PDOException $e) {
            $user_error = 'اسم المستخدم موجود مسبقاً';
        }
    } else {
        $user_error = 'جميع الحقول مطلوبة';
    }
}

// جلب جميع المستخدمين
$stmt = $conn->prepare("SELECT id, username, role, full_name, created_at FROM users ORDER BY created_at DESC");
$stmt->execute();
$users = $stmt->fetchAll();

// جلب جميع المحافظ
$stmt2 = $conn->prepare("
    SELECT w.*, u.username as created_by_name 
    FROM wallets w 
    LEFT JOIN users u ON w.created_by = u.id 
    ORDER BY w.created_at DESC
");
$stmt2->execute();
$wallets = $stmt2->fetchAll();

// جلب جميع العمليات
$stmt3 = $conn->prepare("
    SELECT t.*, w.wallet_label, u.username 
    FROM transactions t 
    LEFT JOIN wallets w ON t.wallet_id = w.id 
    LEFT JOIN users u ON t.user_id = u.id 
    ORDER BY t.created_at DESC 
    LIMIT 50
");
$stmt3->execute();
$transactions = $stmt3->fetchAll();
?>

<h2 class="mb-4"><i class="fas fa-cog"></i> لوحة الإدارة</h2>

<!-- عرض الرسائل -->
<?php if (isset($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>
<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<div class="row">
    <!-- نموذج إضافة محفظة -->
    <div class="col-md-6 mb-4">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h5><i class="fas fa-wallet"></i> إضافة محفظة بايننس</h5>
            </div>
            <div class="card-body">
                <?php if (isset($user_success)): ?>
                    <div class="alert alert-success"><?php echo $user_success; ?></div>
                <?php endif; ?>
                <?php if (isset($user_error)): ?>
                    <div class="alert alert-danger"><?php echo $user_error; ?></div>
                <?php endif; ?>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">اسم تسمية المحفظة</label>
                        <input type="text" name="wallet_label" class="form-control" 
                               placeholder="مثال: المحفظة الرئيسية" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">عنوان المحفظة</label>
                        <input type="text" name="wallet_address" class="form-control" 
                               placeholder="0x... أو عنوان بايننس" required>
                    </div>
                    <button type="submit" name="add_wallet" class="btn btn-primary">
                        <i class="fas fa-plus"></i> إضافة
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- نموذج إضافة مستخدم -->
    <div class="col-md-6 mb-4">
        <div class="card shadow">
            <div class="card-header bg-warning">
                <h5><i class="fas fa-user-plus"></i> إضافة مستخدم</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">اسم المستخدم</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الاسم الكامل</label>
                        <input type="text" name="full_name" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">كلمة المرور</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الصلاحية</label>
                        <select name="role" class="form-control" required>
                            <option value="user">مستخدم ثانوي (تحويل فقط)</option>
                            <option value="admin">مستخدم رئيسي (صلاحية كاملة)</option>
                        </select>
                    </div>
                    <button type="submit" name="add_user" class="btn btn-warning">
                        <i class="fas fa-plus"></i> إضافة مستخدم
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- جداول العرض -->
<div class="row">
    <!-- قائمة المستخدمين -->
    <div class="col-md-6 mb-4">
        <div class="card shadow">
            <div class="card-header bg-secondary text-white">
                <h5><i class="fas fa-users"></i> المستخدمين</h5>
            </div>
            <div class="card-body">
                <table class="table table-striped">
                    <thead>
                        <tr><th>المستخدم</th><th>الصلاحية</th><th>تاريخ الإنشاء</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($u['username']); ?></td>
                            <td><?php echo $u['role'] === 'admin' ? 'رئيسي' : 'ثانوي'; ?></td>
                            <td><?php echo $u['created_at']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- قائمة المحافظ -->
    <div class="col-md-6 mb-4">
        <div class="card shadow">
            <div class="card-header bg-success text-white">
                <h5><i class="fas fa-list"></i> المحافظ المضافة</h5>
            </div>
            <div class="card-body">
                <table class="table table-striped">
                    <thead>
                        <tr><th>التسمية</th><th>العنوان</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($wallets as $w): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($w['wallet_label']); ?></td>
                            <td><small><?php echo htmlspecialchars($w['wallet_address']); ?></small></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- جميع العمليات -->
<div class="card shadow mb-4">
    <div class="card-header bg-info text-white">
        <h5><i class="fas fa-list-alt"></i> جميع العمليات</h5>
    </div>
    <div class="card-body">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>#</th><th>المستخدم</th><th>المبلغ</th><th>المحفظة</th><th>الحالة</th><th>التاريخ</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $t): ?>
                <tr>
                    <td><?php echo $t['id']; ?></td>
                    <td><?php echo htmlspecialchars($t['username']); ?></td>
                    <td><?php echo number_format($t['amount'], 2); ?> $</td>
                    <td><?php echo htmlspecialchars($t['wallet_label'] ?? ''); ?></td>
                    <td><?php echo $t['status']; ?></td>
                    <td><?php echo $t['created_at']; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
```

