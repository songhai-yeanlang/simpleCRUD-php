-- 1. Create Database
CREATE DATABASE IF NOT EXISTS Group06DB
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE Group06DB;

-- 2. Create Table TblProducts
CREATE TABLE IF NOT EXISTS TblProducts (
    ProductID INT AUTO_INCREMENT PRIMARY KEY,
    ProductName VARCHAR(100) NOT NULL UNIQUE,
    Qty INT NOT NULL,
    Price DECIMAL(10, 2) NOT NULL CHECK (Price > 0),
    Amount DECIMAL(12, 2) GENERATED ALWAYS AS (Qty * Price) STORED, 
    Description VARCHAR(255) NULL,
    create_date DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 3. Create View (Formatted columns)
CREATE OR REPLACE VIEW view_list_product AS
SELECT 
    LPAD(ProductID, 3, '0') AS ProductID,                      
    ProductName,
    Qty,
    Price,
    CONCAT('$', FORMAT(Amount, 2)) AS Amount,                   
    CONCAT(FORMAT(Amount * 4100, 0), ' ៛') AS Amount_Riel,      
    UPPER(Description) AS Description,                         
    DATE_FORMAT(create_date, '%d-%M-%Y %h:%i:%s %p') AS create_date
FROM TblProducts;

-- 4. Create Stored Procedures
DROP PROCEDURE IF EXISTS pro_getProductByID;
DROP PROCEDURE IF EXISTS pro_getProductByName;
DROP PROCEDURE IF EXISTS pro_insertProduct;

DELIMITER $$

-- Get product by ID
CREATE PROCEDURE pro_getProductByID(IN p_id INT)
BEGIN
    SELECT * FROM TblProducts WHERE ProductID = p_id;
END $$

-- Search product by Name
CREATE PROCEDURE pro_getProductByName(IN p_name VARCHAR(100))
BEGIN
    SELECT * FROM TblProducts WHERE ProductName LIKE CONCAT('%', p_name, '%');
END $$

-- Insert new product
CREATE PROCEDURE pro_insertProduct(
    IN p_name VARCHAR(100),
    IN p_qty INT,
    IN p_price DECIMAL(10, 2),
    IN p_desc VARCHAR(255)
)
BEGIN
    INSERT INTO TblProducts (ProductName, Qty, Price, Description)
    VALUES (p_name, p_qty, p_price, p_desc);
END $$

DELIMITER ;

