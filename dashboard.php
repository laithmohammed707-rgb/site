<?php
require_once 'includes/auth_check.php';
require_once 'config/database.php';
require_once 'includes/header.php';

// جلب المحافظ المتاحة
$stmt = $conn->prepare("SELECT * FROM wallets ORDER BY created_at DESC");
$stmt->execute();
$wallets = $stmt->fetchAll();

// جلب آخر 20 عملية للمستخدم الحالي
$stmt2 = $conn->prepare("
    SELECT t.*, w.wallet_label 
    FROM transactions t 
    LEFT JOIN wallets w ON t.wallet_id = w.id 
    WHERE t.user_id = :user_id 
    ORDER BY t.created_at DESC 
    LIMIT 20
");
$stmt2->execute(['user_id' => $_SESSION['user_id']]);
$transactions = $stmt2->fetchAll();
?>

<div class="row">
    <!-- نموذج التحويل - الجزء الأيسر -->
    <div class="col-md-7">
        <div class="card shadow mb-4">
            <div class="card-header bg-success text-white">
                <h5><i class="fas fa-credit-card"></i> تحويل الأموال إلى محفظة بايننس</h5>
            </div>
            <div class="card-body">
                <div id="message"></div>
                
                <form id="transferForm" method="POST" action="process_transfer.php">
                    <div class="row">
                        <!-- رقم البطاقة -->
                        <div class="col-md-8 mb-3">
                            <label class="form-label">رقم البطاقة *</label>
                            <input type="text" name="card_number" id="card_number" class="form-control" 
                                   placeholder="0000 0000 0000 0000" maxlength="19" required>
                        </div>
                        
                        <!-- المبلغ -->
                        <div class="col-md-4 mb-3">
                            <label class="form-label">المبلغ *</label>
                            <input type="number" name="amount" id="amount" class="form-control" 
                                   placeholder="0.00" step="0.01" min="1" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <!-- تاريخ الانتهاء -->
                        <div class="col-md-4 mb-3">
                            <label class="form-label">تاريخ الانتهاء *</label>
                            <input type="text" name="expiry" id="expiry" class="form-control" 
                                   placeholder="MM/YY" maxlength="5" required>
                        </div>
                        
                        <!-- CVV -->
                        <div class="col-md-2 mb-3">
                            <label class="form-label">CVV *</label>
                            <input type="text" name="cvv" id="cvv" class="form-control" 
                                   placeholder="123" maxlength="4" required>
                        </div>
                        
                        <!-- الرمز البريدي -->
                        <div class="col-md-3 mb-3">
                            <label class="form-label">الرمز البريدي *</label>
                            <input type="text" name="zip_code" id="zip_code" class="form-control" 
                                   placeholder="12345" required>
                        </div>
                        
                        <!-- البريد الإلكتروني -->
                        <div class="col-md-3 mb-3">
                            <label class="form-label">البريد الإلكتروني *</label>
                            <input type="email" name="email" id="email" class="form-control" 
                                   placeholder="example@email.com" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <!-- الاسم الأول -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">الاسم الأول *</label>
                            <input type="text" name="first_name" id="first_name" class="form-control" 
                                   placeholder="الاسم الأول" required>
                        </div>
                        
                        <!-- الاسم الأخير -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">الاسم الأخير *</label>
                            <input type="text" name="last_name" id="last_name" class="form-control" 
                                   placeholder="الاسم الأخير" required>
                        </div>
                    </div>
                    
                    <!-- اختيار المحفظة -->
                    <div class="mb-3">
                        <label class="form-label">اختيار محفظة بايننس *</label>
                        <select name="wallet_id" id="wallet_id" class="form-control" required>
                            <option value="">-- اختر المحفظة --</option>
                            <?php foreach ($wallets as $wallet): ?>
                            <option value="<?php echo $wallet['id']; ?>">
                                <?php echo htmlspecialchars($wallet['wallet_label'] . ' - ' . $wallet['wallet_address']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- أزرار الإجراءات -->
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-success btn-lg flex-grow-1" id="submitBtn">
                            <i class="fas fa-paper-plane"></i> تحويل مباشر (2D Secure)
                        </button>
                        <button type="reset" class="btn btn-secondary">
                            <i class="fas fa-undo"></i> مسح
                        </button>
                    </div>
                    
                    <!-- توضيح نظام الدفع -->
                    <div class="alert alert-info mt-3 mb-0">
                        <small>
                            <i class="fas fa-info-circle"></i> 
                            نظام 2D Secure - تحويل مباشر بدون رمز تحقق (OTP)
                        </small>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- سجل العمليات - الجزء الأيمن -->
    <div class="col-md-5">
        <div class="card shadow">
            <div class="card-header bg-info text-white">
                <h5><i class="fas fa-history"></i> آخر العمليات</h5>
            </div>
            <div class="card-body">
                <?php if (count($transactions) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-sm">
                        <thead>
                            <tr>
                                <th>المبلغ</th>
                                <th>المحفظة</th>
                                <th>الحالة</th>
                                <th>التاريخ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $t): ?>
                            <tr>
                                <td><?php echo number_format($t['amount'], 2); ?> $</td>
                                <td><?php echo htmlspecialchars($t['wallet_label'] ?? 'N/A'); ?></td>
                                <td>
                                    <?php
                                    $statusClass = [
                                        'pending' => 'warning',
                                        'completed' => 'success',
                                        'failed' => 'danger'
                                    ];
                                    $statusText = [
                                        'pending' => 'قيد الانتظار',
                                        'completed' => 'مكتمل',
                                        'failed' => 'فشل'
                                    ];
                                    ?>
                                    <span class="badge bg-<?php echo $statusClass[$t['status']]; ?>">
                                        <?php echo $statusText[$t['status']]; ?>
                                    </span>
                                </td>
                                <td><?php echo date('Y-m-d H:i', strtotime($t['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-center text-muted">لا توجد عمليات حتى الآن</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
```

