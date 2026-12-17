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