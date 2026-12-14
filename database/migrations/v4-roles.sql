SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS staff_accounts (
 StaffID INT AUTO_INCREMENT PRIMARY KEY, FullName VARCHAR(120) NOT NULL,
 Email VARCHAR(190) NOT NULL UNIQUE, PasswordHash VARCHAR(255) NOT NULL,
 Role ENUM('sales','warehouse') NOT NULL, IsActive TINYINT NOT NULL DEFAULT 1
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
INSERT INTO staff_accounts(FullName,Email,PasswordHash,Role) VALUES('Nhân viên bán hàng','staff@applecommerce.local','$2y$12$DDaZOvO8ywvElmNX4LQzGOzb9sVgmLfhDIEV4IZCYqoDq9eUaURo6','sales') ON DUPLICATE KEY UPDATE Email=VALUES(Email);
INSERT INTO staff_accounts(FullName,Email,PasswordHash,Role) VALUES('Nhân viên kho','warehouse@applecommerce.local','$2y$12$ooJYPpsTikvXrw6tZyaiQOJH/VUj3grgFF6mPsHE7vn75ZXgylR3u','warehouse') ON DUPLICATE KEY UPDATE Email=VALUES(Email);
INSERT INTO customers(CustomerName,Email,PasswordHash,Phone) VALUES('Khách hàng Demo','customer@applecommerce.local','$2y$12$ERroASgkqVrKLHwpWrYkSuGD4vPWkJFkuzvvzQdHBogo3mGyZrLSq','0901234567') ON DUPLICATE KEY UPDATE Email=VALUES(Email);
INSERT INTO admins(FullName,Email,PasswordHash) VALUES('Quản trị viên','admin@applecommerce.local','$2y$12$jhTq7WClj5HkF89Wiu5N8egupvN9J1C2qvD62Amcoi8ykGbxNvKa6') ON DUPLICATE KEY UPDATE Email=VALUES(Email);
