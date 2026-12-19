CREATE DATABASE IF NOT EXISTS phone_accessories_shop CHARACTER SET utf8mb4;
USE phone_accessories_shop;

CREATE TABLE IF NOT EXISTS inventory (
    item_id       INT AUTO_INCREMENT PRIMARY KEY,
    item_name     VARCHAR(150)  NOT NULL,
    category      VARCHAR(100)  NOT NULL,
    quantity      INT           NOT NULL,
    unit_price    DECIMAL(10,2) NOT NULL,
    date_received DATE          NOT NULL,
    image_path    VARCHAR(255)  NOT NULL
);

INSERT INTO `inventory` (`item_id`, `item_name`, `category`, `quantity`, `unit_price`, `date_received`, `image_path`) VALUES
(1, 'Fish Phone Case', 'Phone Case', 10, 15.00, '2026-12-15', 'uploads/d81e879ff2b0263b96870e93de11fdda.jpg'),
(2, 'Polka Dot Phone Case', 'Phone Case', 25, 12.00, '2026-12-17', 'uploads/35d66b2827a67df415c151365b6b91c3.jpg'),
(3, 'Privacy Screen Protector IPhone 12', 'Screen Protector', 50, 12.60, '2026-12-02', 'uploads/ce1eff1e074e70b4e893c3fd0f8a20bf.jpg'),
(4, 'Screen Protector IPhone 12', 'Screen Protector', 2, 10.00, '2026-12-10', 'uploads/960ea7660320f31b121ab855b179f590.jpg'),
(5, 'Paperlike IPad Screen Protector', 'Screen Protector', 18, 15.00, '2026-12-14', 'uploads/2ff2889ff204858a5e28b4b2d305ac5f.jpg'),
(6, 'USB to Type C Cable', 'Cable', 120, 6.50, '2026-12-14', 'uploads/35d20eede7ef5bc56181c1e58084b601.jpg'),
(7, 'Type C to Type C Cable', 'Cable', 5, 6.00, '2026-12-03', 'uploads/cd75e752a65ac8bde6b67f4b79976d5b.jpg'),
(8, 'Black Phone Holder', 'Phone Holder', 15, 17.00, '2026-12-09', 'uploads/8afaa03c034fca7218900786402ed4c8.jpg'),
(9, 'Airpods', 'Earphones', 20, 599.00, '2026-12-08', 'uploads/d4a8b8eff76b4c4b6846c84889dcc717.jpg'),
(10, 'Charger Type C', 'Charger', 23, 25.00, '2026-12-20', 'uploads/0fd6c6959be472a76d7819287a2bebf8.jpg'),
(11, 'Mini Power Bank', 'Power Bank', 45, 26.00, '2026-12-08', 'uploads/f11777dd7083482ca0efdc12de49111b.jpg'),
(12, 'Type C to Lightning Cable', 'Cable', 56, 12.00, '2026-12-14', 'uploads/ebf855dc33779fb3e7868aacaf0adb5a.jpg'),
(13, 'Dual Port Charger', 'Charger', 0, 30.00, '2026-11-03', 'uploads/3ef7ac79c3e2c52fb29f6601f133a4f2.jpg'),
(14, 'Earphones', 'Earphones', 66, 10.50, '2026-12-10', 'uploads/45c2817e3ed3589b6715aa4fad068c1a.jpg'),
(15, 'Pink Power Bank', 'Power Bank', 0, 50.00, '2026-12-05', 'uploads/c263ae11a0f8019df1c2e328581822bf.jpg'),
(16, 'Black Wireless Power Bank', 'Power Bank', 16, 90.00, '2026-12-20', 'uploads/7a9bb4ba959f87a20ce5d587b0662213.jpg'),
(17, 'Jellyfish Phone Charm', 'Other', 8, 16.80, '2026-12-09', 'uploads/a5d5622b828873a47d82ce7974e65d59.jpg'),
(18, 'Miffy Pop Socket', 'Other', 21, 16.00, '2026-12-17', 'uploads/b232b4bffaea7e2e8e71c260be2ad2f8.jpg'),
(19, 'Beaded Phone Charm', 'Other', 11, 14.60, '2026-12-04', 'uploads/6b5f51aaf2d760997b6e1e9f22df7961.jpg'),
(20, 'Mint Earbud Case', 'Other', 42, 17.00, '2026-12-12', 'uploads/a52a1677a915c629e25ab969fb229d5e.jpg');