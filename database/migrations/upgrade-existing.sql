SET NAMES utf8mb4;

-- Bo sung cot TotalAmount
SET @ddl = IF(
    EXISTS(
        SELECT 1
        FROM information_schema.columns
        WHERE table_schema = DATABASE()
            AND table_name = 'orders'
            AND column_name = 'TotalAmount'
    ),
    'SELECT 1',
    'ALTER TABLE orders ADD COLUMN TotalAmount DECIMAL(12,2) NOT NULL DEFAULT 0'
);

PREPARE migration_stmt FROM @ddl;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

-- Bo sung cot Status
SET @ddl = IF(
    EXISTS(
        SELECT 1
        FROM information_schema.columns
        WHERE table_schema = DATABASE()
            AND table_name = 'orders'
            AND column_name = 'Status'
    ),
    'SELECT 1',
    'ALTER TABLE orders ADD COLUMN Status VARCHAR(30) NOT NULL DEFAULT ''Pending'''
);

PREPARE migration_stmt FROM @ddl;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

-- Bo sung cot Phone
SET @ddl = IF(
    EXISTS(
        SELECT 1
        FROM information_schema.columns
        WHERE table_schema = DATABASE()
            AND table_name = 'customers'
            AND column_name = 'Phone'
    ),
    'SELECT 1',
    'ALTER TABLE customers ADD COLUMN Phone VARCHAR(20) NULL'
);

PREPARE migration_stmt FROM @ddl;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

-- Bo sung cot Email
SET @ddl = IF(
    EXISTS(
        SELECT 1
        FROM information_schema.columns
        WHERE table_schema = DATABASE()
            AND table_name = 'customers'
            AND column_name = 'Email'
    ),
    'SELECT 1',
    'ALTER TABLE customers ADD COLUMN Email VARCHAR(255) NULL'
);

PREPARE migration_stmt FROM @ddl;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

-- Bo sung cot PasswordHash
SET @ddl = IF(
    EXISTS(
        SELECT 1
        FROM information_schema.columns
        WHERE table_schema = DATABASE()
            AND table_name = 'customers'
            AND column_name = 'PasswordHash'
    ),
    'SELECT 1',
    'ALTER TABLE customers ADD COLUMN PasswordHash VARCHAR(255) NULL'
);

PREPARE migration_stmt FROM @ddl;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

-- Tao rang buoc Email duy nhat
SET @ddl = IF(
    EXISTS(
        SELECT 1
        FROM information_schema.statistics
        WHERE table_schema = DATABASE()
            AND table_name = 'customers'
            AND column_name = 'Email'
            AND non_unique = 0
    ),
    'SELECT 1',
    'ALTER TABLE customers ADD UNIQUE KEY uq_customers_email (Email)'
);

PREPARE migration_stmt FROM @ddl;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

-- 3.1. Bang quan tri vien
CREATE TABLE IF NOT EXISTS admins (
    AdminID INT AUTO_INCREMENT PRIMARY KEY,
    FullName VARCHAR(120) NOT NULL,
    Email VARCHAR(190) NOT NULL UNIQUE,
    PasswordHash VARCHAR(255) NOT NULL,
    IsActive TINYINT(1) NOT NULL DEFAULT 1,
    CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
)
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

-- 3.2. Bang danh gia san pham
CREATE TABLE IF NOT EXISTS reviews (
    ReviewID INT AUTO_INCREMENT PRIMARY KEY,
    ProductID INT NOT NULL,
    CustomerID INT NOT NULL,
    Rating TINYINT UNSIGNED NOT NULL,
    ReviewTitle VARCHAR(160) NULL,
    ReviewContent TEXT NULL,
    IsApproved TINYINT(1) NOT NULL DEFAULT 1,
    CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uq_review_customer_product (
        ProductID,
        CustomerID
    ),

    CONSTRAINT chk_review_rating
        CHECK (Rating BETWEEN 1 AND 5),

    FOREIGN KEY (ProductID)
        REFERENCES products(ProductID)
        ON DELETE CASCADE,

    FOREIGN KEY (CustomerID)
        REFERENCES customers(CustomerID)
        ON DELETE CASCADE
)
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

-- 3.3. Bang san pham yeu thich
CREATE TABLE IF NOT EXISTS wishlists (
    WishlistID INT AUTO_INCREMENT PRIMARY KEY,
    CustomerID INT NOT NULL,
    ProductID INT NOT NULL,
    CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uq_wishlist_customer_product (
        CustomerID,
        ProductID
    ),

    FOREIGN KEY (CustomerID)
        REFERENCES customers(CustomerID)
        ON DELETE CASCADE,

    FOREIGN KEY (ProductID)
        REFERENCES products(ProductID)
        ON DELETE CASCADE
)
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

-- 3.4. Bang ma giam gia
CREATE TABLE IF NOT EXISTS coupons (
    CouponID INT AUTO_INCREMENT PRIMARY KEY,
    Code VARCHAR(40) NOT NULL UNIQUE,
    Description VARCHAR(255) NULL,
    DiscountType ENUM('percent', 'fixed') NOT NULL DEFAULT 'percent',
    DiscountValue DECIMAL(12,2) NOT NULL,
    MinOrderAmount DECIMAL(12,2) NOT NULL DEFAULT 0,
    MaxDiscount DECIMAL(12,2) NULL,
    StartsAt DATETIME NULL,
    ExpiresAt DATETIME NULL,
    UsageLimit INT NULL,
    UsedCount INT NOT NULL DEFAULT 0,
    IsActive TINYINT(1) NOT NULL DEFAULT 1,
    CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT chk_coupon_discount
        CHECK (DiscountValue > 0)
)
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

-- 3.5. Bang yeu cau tra hang
CREATE TABLE IF NOT EXISTS order_returns (
    ReturnID INT AUTO_INCREMENT PRIMARY KEY,
    OrderID INT NOT NULL,
    CustomerID INT NOT NULL,
    Reason VARCHAR(255) NOT NULL,
    Details TEXT NULL,

    Status ENUM(
        'Requested',
        'Approved',
        'Rejected',
        'Refunded'
    ) NOT NULL DEFAULT 'Requested',

    CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (OrderID)
        REFERENCES orders(OrderID)
        ON DELETE CASCADE,

    FOREIGN KEY (CustomerID)
        REFERENCES customers(CustomerID)
        ON DELETE CASCADE
)
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

-- 3.6. Bang lich su su dung ma giam gia
CREATE TABLE IF NOT EXISTS coupon_usages (
    CouponUsageID INT AUTO_INCREMENT PRIMARY KEY,
    CouponID INT NOT NULL,
    OrderID INT NOT NULL,
    CustomerID INT NOT NULL,
    DiscountAmount DECIMAL(12,2) NOT NULL,
    CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uq_coupon_order (
        CouponID,
        OrderID
    ),

    FOREIGN KEY (CouponID)
        REFERENCES coupons(CouponID),

    FOREIGN KEY (OrderID)
        REFERENCES orders(OrderID)
        ON DELETE CASCADE,

    FOREIGN KEY (CustomerID)
        REFERENCES customers(CustomerID)
)
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

-- 3.7. Bang tai khoan nhan vien
CREATE TABLE IF NOT EXISTS staff_accounts (
    StaffID INT AUTO_INCREMENT PRIMARY KEY,
    FullName VARCHAR(120) NOT NULL,
    Email VARCHAR(190) NOT NULL UNIQUE,
    PasswordHash VARCHAR(255) NOT NULL,

    Role ENUM(
        'sales',
        'warehouse'
    ) NOT NULL,

    IsActive TINYINT NOT NULL DEFAULT 1
)
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

-- 3.8. Bang lich su nhap xuat kho
CREATE TABLE IF NOT EXISTS stock_movements (
    MovementID BIGINT AUTO_INCREMENT PRIMARY KEY,
    ProductID INT NOT NULL,

    MovementType ENUM(
        'in',
        'out',
        'adjust'
    ) NOT NULL,

    QuantityDelta INT NOT NULL,
    BeforeQty INT NOT NULL,
    AfterQty INT NOT NULL,
    ReferenceCode VARCHAR(100) NOT NULL,
    Note VARCHAR(500) NOT NULL,
    Actor VARCHAR(190) NOT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX (
        ProductID,
        CreatedAt
    )
)
CHARACTER SET utf8mb4;

-- 4.1. Chi muc ngay va trang thai don hang
SET @ddl = IF(
    EXISTS(
        SELECT 1
        FROM information_schema.statistics
        WHERE table_schema = DATABASE()
            AND table_name = 'orders'
            AND index_name = 'idx_orders_date_status'
    ),
    'SELECT 1',
    'CREATE INDEX idx_orders_date_status ON orders (OrderDate, Status)'
);

PREPARE migration_stmt FROM @ddl;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

-- 4.2. Chi muc trang thai va danh muc san pham
SET @ddl = IF(
    EXISTS(
        SELECT 1
        FROM information_schema.statistics
        WHERE table_schema = DATABASE()
            AND table_name = 'products'
            AND index_name = 'idx_products_active_category'
    ),
    'SELECT 1',
    'CREATE INDEX idx_products_active_category ON products (IsActive, CategoryID)'
);

PREPARE migration_stmt FROM @ddl;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

-- 4.3. Chi muc danh gia san pham
SET @ddl = IF(
    EXISTS(
        SELECT 1
        FROM information_schema.statistics
        WHERE table_schema = DATABASE()
            AND table_name = 'reviews'
            AND index_name = 'idx_reviews_product_approved'
    ),
    'SELECT 1',
    'CREATE INDEX idx_reviews_product_approved ON reviews (ProductID, IsApproved, CreatedAt)'
);

PREPARE migration_stmt FROM @ddl;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

-- 5.1. Khoi tao ma giam gia
INSERT INTO coupons (
    Code,
    Description,
    DiscountType,
    DiscountValue,
    MinOrderAmount,
    MaxDiscount,
    ExpiresAt,
    UsageLimit,
    IsActive
)
VALUES (
    'WELCOME10',
    'Giảm 10% cho đơn hàng từ 500.000₫',
    'percent',
    10,
    500000,
    150000,
    '2027-12-31 23:59:59',
    1000,
    1
)
ON DUPLICATE KEY UPDATE
    Code = VALUES(Code);


-- 5.2. Khoi tao tai khoan quan tri vien
INSERT INTO admins (
    FullName,
    Email,
    PasswordHash,
    IsActive
)
VALUES (
    'Quản trị viên',
    'admin@applecommerce.local',
    '$2y$12$mvw3jNTLCO4V/fxNol7kQuNDQz1ME.of89qARtP9g/rpFb02g103W',
    1
)
ON DUPLICATE KEY UPDATE
    Email = VALUES(Email);


-- 5.3. Khoi tao tai khoan nhan vien ban hang
INSERT INTO staff_accounts (
    FullName,
    Email,
    PasswordHash,
    Role
)
VALUES (
    'Nhân viên bán hàng',
    'staff@applecommerce.local',
    '$2y$12$DDaZOvO8ywvElmNX4LQzGOzb9sVgmLfhDIEV4IZCYqoDq9eUaURo6',
    'sales'
)
ON DUPLICATE KEY UPDATE
    Email = VALUES(Email);


-- 5.4. Khoi tao tai khoan nhan vien kho
INSERT INTO staff_accounts (
    FullName,
    Email,
    PasswordHash,
    Role
)
VALUES (
    'Nhân viên kho',
    'warehouse@applecommerce.local',
    '$2y$12$ooJYPpsTikvXrw6tZyaiQOJH/VUj3grgFF6mPsHE7vn75ZXgylR3u',
    'warehouse'
)
ON DUPLICATE KEY UPDATE
    Email = VALUES(Email);


-- 5.5. Khoi tao tai khoan khach hang
INSERT INTO customers (
    CustomerName,
    Email,
    PasswordHash,
    Phone
)
VALUES (
    'Trần Văn An',
    'customer@applecommerce.local',
    '$2y$12$ERroASgkqVrKLHwpWrYkSuGD4vPWkJFkuzvvzQdHBogo3mGyZrLSq',
    '0901234567'
)
ON DUPLICATE KEY UPDATE
    Email = VALUES(Email);

UPDATE orders AS o

JOIN (
    SELECT
        OrderID,
        SUM(Quantity * UnitPrice) AS subtotal
    FROM orderdetail
    GROUP BY OrderID
) AS d
    ON d.OrderID = o.OrderID

LEFT JOIN (
    SELECT
        OrderID,
        SUM(DiscountAmount) AS discount
    FROM coupon_usages
    GROUP BY OrderID
) AS c
    ON c.OrderID = o.OrderID

SET
    o.TotalAmount = GREATEST(
        0,
        d.subtotal - COALESCE(c.discount, 0)
    )

WHERE
    o.TotalAmount = 0
    AND d.subtotal > COALESCE(c.discount, 0);

-- Cap nhat ten nhan vien ban hang
UPDATE staff_accounts
SET
    FullName = 'Nhân viên bán hàng'
WHERE
    Email = 'staff@applecommerce.local'
    AND FullName LIKE '%Ã%';

-- Cap nhat ten nhan vien kho
UPDATE staff_accounts
SET
    FullName = 'Nhân viên kho'
WHERE
    Email = 'warehouse@applecommerce.local'
    AND FullName LIKE '%Ã%';
