-- Migration 001: Chuẩn hóa cấu trúc CSDL theo Bộ Luật Nghiệp Vụ (Splitwise & Money Lover)
-- Hỗ trợ chạy an toàn trên MariaDB 10.4+ (idempotent)

-- 1. Bảng wallets: thêm initial_balance (số dư ban đầu) để kiểm toán bất biến số dư
ALTER TABLE wallets
    ADD COLUMN IF NOT EXISTS initial_balance DECIMAL(15,0) NOT NULL DEFAULT 0 AFTER balance;

-- 2. Bảng categories: thêm budget_group (NEEDS / WANTS / SAVINGS) cho quy tắc 50/30/20 động
ALTER TABLE categories
    ADD COLUMN IF NOT EXISTS budget_group ENUM('NEEDS','WANTS','SAVINGS') NOT NULL DEFAULT 'WANTS' AFTER category_type;

UPDATE categories SET budget_group = 'NEEDS' WHERE category_id IN (1, 2, 4, 6, 7, 8);
UPDATE categories SET budget_group = 'WANTS' WHERE category_id IN (3, 5, 13);
UPDATE categories SET budget_group = 'SAVINGS' WHERE category_id IN (9, 10, 11, 12);

-- 3. Bảng budgets: lưu trạng thái cảnh báo đã gửi theo ngưỡng chuyển bậc
ALTER TABLE budgets
    ADD COLUMN IF NOT EXISTS last_alert_level ENUM('NONE','YELLOW','RED') NOT NULL DEFAULT 'NONE' AFTER budget_year,
    ADD COLUMN IF NOT EXISTS alert_updated_at DATETIME NULL AFTER last_alert_level;

-- 4. Bảng transactions: hỗ trợ TRANSFER / SETTLEMENT và liên kết đồng bộ nhóm-cá nhân
ALTER TABLE transactions
    MODIFY COLUMN transaction_type ENUM('INCOME','EXPENSE','TRANSFER','SETTLEMENT') NOT NULL,
    ADD COLUMN IF NOT EXISTS transfer_group_id VARCHAR(36) NULL AFTER transaction_type,
    ADD COLUMN IF NOT EXISTS transfer_direction ENUM('OUT','IN') NULL AFTER transfer_group_id,
    ADD COLUMN IF NOT EXISTS related_wallet_id INT(11) NULL AFTER transfer_direction,
    ADD COLUMN IF NOT EXISTS group_expense_id INT(11) NULL AFTER related_wallet_id,
    ADD COLUMN IF NOT EXISTS group_settlement_id INT(11) NULL AFTER group_expense_id;

-- 5. Bảng group_expenses: thêm người tạo và thời điểm cập nhật
ALTER TABLE group_expenses
    ADD COLUMN IF NOT EXISTS created_by INT(11) NULL AFTER paid_by,
    ADD COLUMN IF NOT EXISTS updated_at DATETIME NULL AFTER expense_date;

UPDATE group_expenses SET created_by = paid_by WHERE created_by IS NULL;

-- 6. Bảng settlements: hỗ trợ quy trình xác nhận 2 bước (PENDING -> COMPLETED / REJECTED)
ALTER TABLE settlements
    MODIFY COLUMN status ENUM('PENDING','COMPLETED','REJECTED') NOT NULL DEFAULT 'PENDING',
    ADD COLUMN IF NOT EXISTS confirmed_by INT(11) NULL AFTER status,
    ADD COLUMN IF NOT EXISTS confirmed_at DATETIME NULL AFTER confirmed_by,
    ADD COLUMN IF NOT EXISTS note VARCHAR(255) NULL AFTER confirmed_at;

UPDATE settlements SET confirmed_by = to_user_id, confirmed_at = settled_at WHERE status = 'COMPLETED' AND confirmed_by IS NULL;

-- 7. Bảng admin_logs: nhật ký thao tác khóa / mở khóa người dùng
CREATE TABLE IF NOT EXISTS admin_logs (
    log_id INT(11) NOT NULL AUTO_INCREMENT,
    admin_id INT(11) NOT NULL,
    target_user_id INT(11) NOT NULL,
    action ENUM('BLOCK_USER','UNBLOCK_USER') NOT NULL,
    reason VARCHAR(255) DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP(),
    PRIMARY KEY (log_id),
    KEY fk_alog_admin (admin_id),
    KEY fk_alog_user (target_user_id),
    CONSTRAINT fk_alog_admin FOREIGN KEY (admin_id) REFERENCES admin_table(admin_id) ON DELETE CASCADE,
    CONSTRAINT fk_alog_user FOREIGN KEY (target_user_id) REFERENCES user_table(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
