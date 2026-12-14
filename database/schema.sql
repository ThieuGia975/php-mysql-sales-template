SET NAMES utf8mb4;
-- 1.1. Bang danh muc san pham
CREATE TABLE categories (
    CategoryID INT AUTO_INCREMENT PRIMARY KEY,
    CategoryName VARCHAR(200) NOT NULL,
    Description TEXT
)
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

-- 1.2. Bang nha cung cap
CREATE TABLE suppliers (
    SupplierID INT AUTO_INCREMENT PRIMARY KEY,
    SupplierName VARCHAR(200) NOT NULL,
    ContactName VARCHAR(100),
    Address VARCHAR(200),
    City VARCHAR(100),
    PostalCode VARCHAR(20),
    Country VARCHAR(100),
    Phone VARCHAR(20)
)
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

-- 2.1. Bang khach hang
CREATE TABLE customers (
    CustomerID INT AUTO_INCREMENT PRIMARY KEY,
    CustomerName VARCHAR(100) NOT NULL,
    ContactName VARCHAR(100),
    Address VARCHAR(200),
    City VARCHAR(100),
    PostalCode VARCHAR(20),
    Country VARCHAR(100),
    Phone VARCHAR(20),
    Email VARCHAR(255) NULL,
    PasswordHash VARCHAR(255) NULL,

    CONSTRAINT uq_customers_email
        UNIQUE (Email)
)
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

-- 2.2. Bang nhan vien
CREATE TABLE employees (
    EmployeeID INT AUTO_INCREMENT PRIMARY KEY,
    LastName VARCHAR(50) NOT NULL,
    FirstName VARCHAR(50) NOT NULL,
    BirthDate DATE,
    Photo VARCHAR(255),
    Notes TEXT
)
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

-- 2.3. Bang don vi van chuyen
CREATE TABLE shippers (
    ShipperID INT AUTO_INCREMENT PRIMARY KEY,
    ShipperName VARCHAR(100) NOT NULL,
    Phone VARCHAR(20)
)
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

-- 3.1. Bang san pham
CREATE TABLE products (
    ProductID INT AUTO_INCREMENT PRIMARY KEY,
    ProductCode VARCHAR(50) NOT NULL UNIQUE,
    ProductName VARCHAR(255) NOT NULL,
    Description TEXT,
    Unit VARCHAR(20),
    Price DECIMAL(12,2) NOT NULL DEFAULT 0,
    StockQuantity INT NOT NULL DEFAULT 0,
    IsActive BOOLEAN NOT NULL DEFAULT TRUE,
    SupplierID INT NOT NULL,
    CategoryID INT NOT NULL,

    CONSTRAINT chk_products_price
        CHECK (Price >= 0),

    CONSTRAINT chk_products_stock
        CHECK (StockQuantity >= 0),

    CONSTRAINT fk_products_supplier
        FOREIGN KEY (SupplierID)
        REFERENCES suppliers(SupplierID),

    CONSTRAINT fk_products_category
        FOREIGN KEY (CategoryID)
        REFERENCES categories(CategoryID)
)
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

-- 3.2. Bang hinh anh san pham
CREATE TABLE product_images (
    ProductImageID INT AUTO_INCREMENT PRIMARY KEY,
    ProductID INT NOT NULL,
    ImageFile VARCHAR(255) NOT NULL,
    AltText VARCHAR(255),
    IsPrimary BOOLEAN NOT NULL DEFAULT FALSE,
    SortOrder INT NOT NULL DEFAULT 0,

    CONSTRAINT uq_product_image
        UNIQUE (ProductID, ImageFile),

    CONSTRAINT chk_product_image_sort
        CHECK (SortOrder >= 0),

    CONSTRAINT fk_product_images_product
        FOREIGN KEY (ProductID)
        REFERENCES products(ProductID)
        ON DELETE CASCADE
)
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

-- 4.1. Bang don hang
CREATE TABLE orders (
    OrderID INT AUTO_INCREMENT PRIMARY KEY,
    OrderDate DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    TotalAmount DECIMAL(12,2) NOT NULL DEFAULT 0,
    Status VARCHAR(30) NOT NULL DEFAULT 'Pending',
    CustomerID INT NOT NULL,
    EmployeeID INT,
    ShipperID INT,

    CONSTRAINT chk_orders_total
        CHECK (TotalAmount >= 0),

    CONSTRAINT fk_orders_customer
        FOREIGN KEY (CustomerID)
        REFERENCES customers(CustomerID),

    CONSTRAINT fk_orders_employee
        FOREIGN KEY (EmployeeID)
        REFERENCES employees(EmployeeID),

    CONSTRAINT fk_orders_shipper
        FOREIGN KEY (ShipperID)
        REFERENCES shippers(ShipperID)
)
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

-- 4.2. Bang chi tiet don hang
CREATE TABLE orderdetail (
    OrderDetailID INT AUTO_INCREMENT PRIMARY KEY,
    Quantity INT NOT NULL,
    UnitPrice DECIMAL(12,2) NOT NULL,
    OrderID INT NOT NULL,
    ProductID INT NOT NULL,

    CONSTRAINT chk_orderdetail_quantity
        CHECK (Quantity > 0),

    CONSTRAINT chk_orderdetail_unitprice
        CHECK (UnitPrice >= 0),

    CONSTRAINT fk_orderdetail_order
        FOREIGN KEY (OrderID)
        REFERENCES orders(OrderID)
        ON DELETE CASCADE,

    CONSTRAINT fk_orderdetail_product
        FOREIGN KEY (ProductID)
        REFERENCES products(ProductID)
)
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

-- 5.1. Bang tai khoan quan tri vien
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

-- 5.2. Bang tai khoan nhan vien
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

-- 6.1. Bang danh gia san pham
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

-- 6.2. Bang danh sach san pham yeu thich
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

-- 7.1. Bang ma giam gia
CREATE TABLE IF NOT EXISTS coupons (
    CouponID INT AUTO_INCREMENT PRIMARY KEY,
    Code VARCHAR(40) NOT NULL UNIQUE,
    Description VARCHAR(255) NULL,

    DiscountType ENUM(
        'percent',
        'fixed'
    ) NOT NULL DEFAULT 'percent',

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

-- 7.2. Bang lich su su dung ma giam gia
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

-- 8.1. Bang yeu cau tra hang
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

-- 9.1. Bang lich su nhap xuat kho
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

-- 10.1. Chi muc ngay va trang thai don hang
CREATE INDEX idx_orders_date_status
    ON orders (
        OrderDate,
        Status
    );

-- 10.2. Chi muc trang thai va danh muc san pham
CREATE INDEX idx_products_active_category
    ON products (
        IsActive,
        CategoryID
    );

-- 10.3. Chi muc danh gia san pham
CREATE INDEX idx_reviews_product_approved
    ON reviews (
        ProductID,
        IsApproved,
        CreatedAt
    );
