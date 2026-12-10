CREATE DATABASE IF NOT EXISTS `Saint_Marc_25RP00721`
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_general_ci;

USE `Saint_Marc_25RP00721`;

DROP TABLE IF EXISTS `stock_out`;
DROP TABLE IF EXISTS `stock_in`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username`    VARCHAR(50)  NOT NULL,
    `password`    VARCHAR(255) NOT NULL,
    `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `products` (
    `ProductId`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `Product_Name` VARCHAR(100) NOT NULL,
    PRIMARY KEY (`ProductId`),
    UNIQUE KEY `uq_products_name` (`Product_Name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `stock_in` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `Product_Id`  INT UNSIGNED NOT NULL,
    `Date`        DATE           NOT NULL,
    `Quantity`    DECIMAL(12,2)  NOT NULL,
    `Unit_Price`  DECIMAL(12,2)  NOT NULL,
    `Total_Price` DECIMAL(14,2)  NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_stock_in_product` (`Product_Id`),
    KEY `idx_stock_in_date` (`Date`),
    CONSTRAINT `fk_stock_in_product`
        FOREIGN KEY (`Product_Id`) REFERENCES `products` (`ProductId`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `stock_out` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `Product_Id` INT UNSIGNED NOT NULL,
    `Date`       DATE           NOT NULL,
    `Quantity`   DECIMAL(12,2)  NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_stock_out_product` (`Product_Id`),
    KEY `idx_stock_out_date` (`Date`),
    CONSTRAINT `fk_stock_out_product`
        FOREIGN KEY (`Product_Id`) REFERENCES `products` (`ProductId`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `products` (`Product_Name`) VALUES
    ('Potatoes'),
    ('Maize'),
    ('Rice'),
    ('Beans'),
    ('Vegetables');

INSERT INTO `users` (`username`, `password`) VALUES
    ('25rp00721', '$2y$10$dwQcNUPEk0jKuhfshymr1epUwjGmaEU0KdFq8O6bBIKNCFP/D4oAG');