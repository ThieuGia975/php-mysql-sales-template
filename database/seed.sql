SET NAMES utf8mb4;

INSERT INTO categories (CategoryName, Description)
VALUES
    ('Điện thoại', 'Các sản phẩm điện thoại di động'),
    ('Máy tính', 'Máy tính xách tay và máy tính để bàn'),
    ('Phụ kiện', 'Phụ kiện dành cho thiết bị công nghệ');

INSERT INTO suppliers
    (SupplierName, ContactName, Address, City, PostalCode, Country, Phone)
VALUES
    ('Công ty Công nghệ ABC', 'Nguyễn Văn An',
     '01 Nguyễn Huệ', 'TP. Hồ Chí Minh', '700000', 'Việt Nam', '0901234567'),
    ('Công ty Thiết bị XYZ', 'Trần Minh Bình',
     '25 Lê Lợi', 'Đà Nẵng', '550000', 'Việt Nam', '0912345678');

INSERT INTO customers
    (CustomerName, ContactName, Address, City, PostalCode, Country)
VALUES
    ('Nguyễn Minh Anh', 'Nguyễn Minh Anh',
     '12 Nguyễn Trãi', 'TP. Hồ Chí Minh', '700000', 'Việt Nam'),
    ('Trần Thanh Hà', 'Trần Thanh Hà',
     '35 Hùng Vương', 'Cần Thơ', '900000', 'Việt Nam'),
    ('Lê Quốc Bảo', 'Lê Quốc Bảo',
     '18 Lê Lợi', 'Trà Vinh', '870000', 'Việt Nam');

INSERT INTO employees
    (LastName, FirstName, BirthDate, Photo, Notes)
VALUES
    ('Nguyễn', 'Hoàng Nam', '1995-05-15', NULL, 'Nhân viên bán hàng'),
    ('Trần', 'Thúy An', '1997-09-20', NULL, 'Nhân viên chăm sóc khách hàng');

INSERT INTO shippers (ShipperName, Phone)
VALUES
    ('Giao hàng nhanh', '19001001'),
    ('Giao hàng tiết kiệm', '19001002');

INSERT INTO products
    (ProductCode, ProductName, Description, Unit, Price,
     StockQuantity, IsActive, SupplierID, CategoryID)
VALUES
    ('SP001', 'Điện thoại Smartphone A',
     'Điện thoại thông minh màn hình lớn, phù hợp nhu cầu sử dụng hằng ngày.',
     'Chiếc', 8500000.00, 20, TRUE, 1, 1),
    ('SP002', 'Laptop B',
     'Máy tính xách tay phục vụ học tập và làm việc.',
     'Chiếc', 18500000.00, 10, TRUE, 2, 2),
    ('SP003', 'Chuột không dây C',
     'Chuột không dây nhỏ gọn, kết nối ổn định.',
     'Chiếc', 450000.00, 50, TRUE, 2, 3);

INSERT INTO product_images
    (ProductID, ImageFile, AltText, IsPrimary, SortOrder)
VALUES
    (1, 'ip_18prm512.webp', 'Điện thoại Smartphone A - ảnh chính', TRUE, 1),
    (1, 'ip_18pro2T.webp', 'Điện thoại Smartphone A - mặt sau', FALSE, 2),
    (2, 'laptop_hp_gaming_victus.webp', 'Laptop B - ảnh chính', TRUE, 1),
    (3, 'chuot_logitech.webp', 'Chuột không dây C - ảnh chính', TRUE, 1);

INSERT INTO orders (OrderDate, CustomerID, EmployeeID, ShipperID)
VALUES
    ('2026-08-10', 1, 1, 1),
    ('2026-08-11', 2, 2, 2),
    ('2026-08-12', 3, 1, 1);

INSERT INTO orderdetail (Quantity, UnitPrice, OrderID, ProductID)
VALUES
    (1, 8500000.00, 1, 1),
    (2, 450000.00, 1, 3),
    (1, 18500000.00, 2, 2),
    (2, 450000.00, 3, 3);

-- Demo accounts and coupon
INSERT INTO coupons(Code,Description,DiscountType,DiscountValue,MinOrderAmount,MaxDiscount,ExpiresAt,UsageLimit,IsActive)
VALUES('WELCOME10','Giảm 10% cho đơn hàng từ 500.000₫','percent',10,500000,150000,'2027-12-31 23:59:59',1000,1)
ON DUPLICATE KEY UPDATE Code=VALUES(Code);

INSERT INTO admins(FullName,Email,PasswordHash,IsActive) VALUES('Quản trị viên','admin@applecommerce.local','$2y$12$mvw3jNTLCO4V/fxNol7kQuNDQz1ME.of89qARtP9g/rpFb02g103W',1) ON DUPLICATE KEY UPDATE Email=VALUES(Email);
INSERT INTO staff_accounts(FullName,Email,PasswordHash,Role) VALUES('Nhân viên bán hàng','staff@applecommerce.local','$2y$12$DDaZOvO8ywvElmNX4LQzGOzb9sVgmLfhDIEV4IZCYqoDq9eUaURo6','sales') ON DUPLICATE KEY UPDATE Email=VALUES(Email);
INSERT INTO staff_accounts(FullName,Email,PasswordHash,Role) VALUES('Nhân viên kho','warehouse@applecommerce.local','$2y$12$ooJYPpsTikvXrw6tZyaiQOJH/VUj3grgFF6mPsHE7vn75ZXgylR3u','warehouse') ON DUPLICATE KEY UPDATE Email=VALUES(Email);
INSERT INTO customers(CustomerName,Email,PasswordHash,Phone) VALUES('Khách hàng Demo','customer@applecommerce.local','$2y$12$ERroASgkqVrKLHwpWrYkSuGD4vPWkJFkuzvvzQdHBogo3mGyZrLSq','0901234567') ON DUPLICATE KEY UPDATE Email=VALUES(Email);

-- Calculate sample order totals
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
