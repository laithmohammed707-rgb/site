CREATE DATABASE IF NOT EXISTS mony_transfer CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mony_transfer;

-- جدول المستخدمين
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    full_name VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- جدول محافظ بايننس
CREATE TABLE wallets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    wallet_address VARCHAR(255) NOT NULL,
    wallet_label VARCHAR(100),
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- جدول العمليات (التحويلات)
CREATE TABLE transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    wallet_id INT,
    card_number VARCHAR(19),
    card_holder_first VARCHAR(50),
    card_holder_last VARCHAR(50),
    amount DECIMAL(10,2),
    email VARCHAR(100),
    zip_code VARCHAR(20),
    status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (wallet_id) REFERENCES wallets(id)
);

-- إدخال مستخدم رئيسي افتراضي (admin / admin123)
INSERT INTO users (username, password, role, full_name) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'المدير الرئيسي');
-- كلمة المرور: password
```

