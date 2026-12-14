SET @ddl = IF(EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='orders' AND column_name='TotalAmount'), 'SELECT 1', 'ALTER TABLE orders ADD COLUMN TotalAmount DECIMAL(12,2) NOT NULL DEFAULT 0');
PREPARE migration_stmt FROM @ddl; EXECUTE migration_stmt; DEALLOCATE PREPARE migration_stmt;
SET @ddl = IF(EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='orders' AND column_name='Status'), 'SELECT 1', 'ALTER TABLE orders ADD COLUMN Status VARCHAR(30) NOT NULL DEFAULT ''Pending''');
PREPARE migration_stmt FROM @ddl; EXECUTE migration_stmt; DEALLOCATE PREPARE migration_stmt;
SET @ddl = IF(EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='customers' AND column_name='Phone'), 'SELECT 1', 'ALTER TABLE customers ADD COLUMN Phone VARCHAR(20) NULL');
PREPARE migration_stmt FROM @ddl; EXECUTE migration_stmt; DEALLOCATE PREPARE migration_stmt;
SET @ddl = IF(EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='customers' AND column_name='Email'), 'SELECT 1', 'ALTER TABLE customers ADD COLUMN Email VARCHAR(255) NULL');
PREPARE migration_stmt FROM @ddl; EXECUTE migration_stmt; DEALLOCATE PREPARE migration_stmt;
SET @ddl = IF(EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='customers' AND column_name='PasswordHash'), 'SELECT 1', 'ALTER TABLE customers ADD COLUMN PasswordHash VARCHAR(255) NULL');
PREPARE migration_stmt FROM @ddl; EXECUTE migration_stmt; DEALLOCATE PREPARE migration_stmt;
SET @ddl = IF(EXISTS(SELECT 1 FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='customers' AND column_name='Email' AND non_unique=0), 'SELECT 1', 'ALTER TABLE customers ADD UNIQUE KEY uq_customers_email (Email)');
PREPARE migration_stmt FROM @ddl; EXECUTE migration_stmt; DEALLOCATE PREPARE migration_stmt;
CREATE TABLE IF NOT EXISTS admins (
 AdminID INT AUTO_INCREMENT PRIMARY KEY, FullName VARCHAR(120) NOT NULL, Email VARCHAR(190) NOT NULL UNIQUE,
 PasswordHash VARCHAR(255) NOT NULL, IsActive TINYINT(1) NOT NULL DEFAULT 1, CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS reviews (
 ReviewID INT AUTO_INCREMENT PRIMARY KEY, ProductID INT NOT NULL, CustomerID INT NOT NULL, Rating TINYINT UNSIGNED NOT NULL,
 ReviewTitle VARCHAR(160) NULL, ReviewContent TEXT NULL, IsApproved TINYINT(1) NOT NULL DEFAULT 1, CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_review_customer_product(ProductID,CustomerID), CONSTRAINT chk_review_rating CHECK(Rating BETWEEN 1 AND 5),
 FOREIGN KEY(ProductID) REFERENCES products(ProductID) ON DELETE CASCADE,
 FOREIGN KEY(CustomerID) REFERENCES customers(CustomerID) ON DELETE CASCADE
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS wishlists (
 WishlistID INT AUTO_INCREMENT PRIMARY KEY, CustomerID INT NOT NULL, ProductID INT NOT NULL, CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_wishlist_customer_product(CustomerID,ProductID),
 FOREIGN KEY(CustomerID) REFERENCES customers(CustomerID) ON DELETE CASCADE,
 FOREIGN KEY(ProductID) REFERENCES products(ProductID) ON DELETE CASCADE
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS coupons (
 CouponID INT AUTO_INCREMENT PRIMARY KEY, Code VARCHAR(40) NOT NULL UNIQUE, Description VARCHAR(255) NULL,
 DiscountType ENUM('percent','fixed') NOT NULL DEFAULT 'percent', DiscountValue DECIMAL(12,2) NOT NULL,
 MinOrderAmount DECIMAL(12,2) NOT NULL DEFAULT 0, MaxDiscount DECIMAL(12,2) NULL, StartsAt DATETIME NULL,
 ExpiresAt DATETIME NULL, UsageLimit INT NULL, UsedCount INT NOT NULL DEFAULT 0, IsActive TINYINT(1) NOT NULL DEFAULT 1,
 CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, CONSTRAINT chk_coupon_discount CHECK(DiscountValue>0)
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS order_returns (
 ReturnID INT AUTO_INCREMENT PRIMARY KEY, OrderID INT NOT NULL, CustomerID INT NOT NULL, Reason VARCHAR(255) NOT NULL,
 Details TEXT NULL, Status ENUM('Requested','Approved','Rejected','Refunded') NOT NULL DEFAULT 'Requested',
 CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, UpdatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(OrderID) REFERENCES orders(OrderID) ON DELETE CASCADE,
 FOREIGN KEY(CustomerID) REFERENCES customers(CustomerID) ON DELETE CASCADE
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS coupon_usages (
 CouponUsageID INT AUTO_INCREMENT PRIMARY KEY, CouponID INT NOT NULL, OrderID INT NOT NULL, CustomerID INT NOT NULL,
 DiscountAmount DECIMAL(12,2) NOT NULL, CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_coupon_order(CouponID,OrderID),
 FOREIGN KEY(CouponID) REFERENCES coupons(CouponID),
 FOREIGN KEY(OrderID) REFERENCES orders(OrderID) ON DELETE CASCADE,
 FOREIGN KEY(CustomerID) REFERENCES customers(CustomerID)
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
INSERT INTO coupons(Code,Description,DiscountType,DiscountValue,MinOrderAmount,MaxDiscount,ExpiresAt,UsageLimit,IsActive)
VALUES('WELCOME10','Giảm 10% cho đơn hàng từ 500.000đ','percent',10,500000,150000,'2027-12-31 23:59:59',1000,1)
ON DUPLICATE KEY UPDATE Code=VALUES(Code);


INSERT INTO admins(FullName,Email,PasswordHash,IsActive) VALUES('Quản trị viên','admin@applecommerce.local','$2y$12$mvw3jNTLCO4V/fxNol7kQuNDQz1ME.of89qARtP9g/rpFb02g103W',1) ON DUPLICATE KEY UPDATE Email=VALUES(Email);
