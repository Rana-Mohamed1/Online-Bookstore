CREATE DATABASE IF NOT EXISTS online_bookstore_system;
USE online_bookstore_system;

CREATE TABLE Publishers (
    publisher_id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(100) NOT NULL,address VARCHAR(100),phone VARCHAR(20));

CREATE TABLE Authors (
    author_id INT AUTO_INCREMENT PRIMARY KEY,author_name VARCHAR(100) NOT NULL);

CREATE TABLE Books (
    ISBN VARCHAR(20) PRIMARY KEY,title VARCHAR(200) NOT NULL, publisher_id INT NOT NULL,publication_year INT NOT NULL,selling_price DECIMAL(10,2) NOT NULL,
    category ENUM('Science','Art','Religion','History','Geography') NOT NULL,stock_quantity INT NOT NULL DEFAULT 0,stock_threshold INT NOT NULL DEFAULT 5,
    CONSTRAINT fk_books_publisher FOREIGN KEY (publisher_id) REFERENCES Publishers(publisher_id),
    CONSTRAINT check_book_price CHECK (selling_price >= 0),
    CONSTRAINT check_book_stock CHECK (stock_quantity >= 0),
    CONSTRAINT check_book_threshold CHECK (stock_threshold >= 0));

CREATE TABLE Book_Authors (
    ISBN VARCHAR(20),author_id INT,
    PRIMARY KEY (ISBN, author_id),
    CONSTRAINT fk_book_authors_book FOREIGN KEY (ISBN) REFERENCES Books(ISBN),
    CONSTRAINT fk_book_authors_author FOREIGN KEY (author_id) REFERENCES Authors(author_id));

CREATE TABLE Publisher_Orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,publisher_id INT NOT NULL,order_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status ENUM('Pending', 'Confirmed') NOT NULL DEFAULT 'Pending',
    CONSTRAINT fk_publisher_orders_publisher FOREIGN KEY (publisher_id) REFERENCES Publishers(publisher_id));

CREATE TABLE Publisher_Order_Items (
    order_id INT,ISBN VARCHAR(20),quantity INT NOT NULL,
    PRIMARY KEY (order_id, ISBN),
    CONSTRAINT fk_publisher_items_order FOREIGN KEY (order_id) REFERENCES Publisher_Orders(order_id),
    CONSTRAINT fk_publisher_items_book FOREIGN KEY (ISBN) REFERENCES Books(ISBN),
    CONSTRAINT check_publisher_quantity CHECK (quantity > 0));

CREATE TABLE Users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,username VARCHAR(50) NOT NULL UNIQUE,password_hash VARCHAR(255) NOT NULL,first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,email VARCHAR(100) NOT NULL UNIQUE,phone VARCHAR(20),shipping_address VARCHAR(100),role ENUM('Admin', 'Customer') NOT NULL DEFAULT 'Customer');

CREATE TABLE Customer_Orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,customer_id INT NOT NULL,order_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,total_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    status ENUM('Pending','Paid','Shipped','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
    CONSTRAINT fk_customer_orders_user FOREIGN KEY (customer_id) REFERENCES Users(user_id),
    CONSTRAINT check_order_total CHECK (total_amount >= 0));

CREATE TABLE Customer_Order_Items (
    order_id INT,ISBN VARCHAR(20),quantity INT NOT NULL,unit_price DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (order_id, ISBN),
    CONSTRAINT fk_customer_items_order FOREIGN KEY (order_id) REFERENCES Customer_Orders(order_id),
    CONSTRAINT fk_customer_items_book FOREIGN KEY (ISBN) REFERENCES Books(ISBN),
    CONSTRAINT check_customer_quantity CHECK (quantity > 0),
    CONSTRAINT check_customer_unit_price CHECK (unit_price >= 0));

DELIMITER //

CREATE TRIGGER check_book_stock_before_update BEFORE UPDATE ON Books FOR EACH ROW
BEGIN
    IF NEW.stock_quantity < 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Stock quantity cannot be negative';
    END IF;
    IF NEW.stock_threshold < 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Stock threshold cannot be negative';
    END IF;
END//

DROP TRIGGER IF EXISTS create_publisher_order_after_update;
CREATE TRIGGER create_publisher_order_after_update AFTER UPDATE ON Books FOR EACH ROW
BEGIN
    DECLARE new_order_id INT;
    IF OLD.stock_quantity > OLD.stock_threshold AND NEW.stock_quantity < NEW.stock_threshold THE
        INSERT INTO Publisher_Orders
            (publisher_id, order_date, status) VALUES (NEW.publisher_id, CURRENT_TIMESTAMP, 'Pending');
        SET new_order_id = LAST_INSERT_ID();
        INSERT INTO Publisher_Order_Items (order_id, ISBN, quantity) VALUES(new_order_id, NEW.ISBN, 10);
    END IF;
END//


CREATE TRIGGER add_stock_after_publisher_confirmation AFTER UPDATE ON Publisher_Orders FOR EACH ROW
BEGIN
    IF OLD.status = 'Pending' AND NEW.status = 'Confirmed' THEN
        UPDATE Books INNER JOIN Publisher_Order_Items ON Books.ISBN = Publisher_Order_Items.ISBN
        SET Books.stock_quantity = Books.stock_quantity + Publisher_Order_Items.quantity WHERE Publisher_Order_Items.order_id = NEW.order_id;
    END IF;
END//

CREATE TRIGGER prevent_publisher_order_reopen BEFORE UPDATE ON Publisher_Orders FOR EACH ROW
BEGIN
    IF OLD.status = 'Confirmed' AND NEW.status = 'Pending' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Confirmed orders cannot be reopened';
    END IF;
END//

DELIMITER ;


INSERT INTO Publishers (name, address, phone) VALUES
('Knowledge House', 'Alexandria, Egypt', '01012345678'),
('Future Publishing', 'Cairo, Egypt', '01123456789'),
('Science World', 'Giza, Egypt', '01234567890'),
('Modern Books', 'Alexandria, Egypt', '01512345678');

INSERT INTO Authors (author_name) VALUES
('Ahmed Khaled Tawfik'),
('Naguib Mahfouz'),
('Taha Hussein'),
('William Shakespeare'),
('Charles Dickens'),
('Agatha Christie'),
('George Orwell'),
('Paulo Coelho'),
('Stephen Hawking'),
('J.K. Rowling');

INSERT INTO Books (ISBN, title, publisher_id, publication_year, selling_price, category, stock_quantity, stock_threshold) VALUES
('9789770916738', 'The Blue Elephant', 1, 2012, 250.00, 'Science', 20, 5),
('9789770934565', 'Palace Walk', 2, 1956, 180.00, 'Art', 15, 5),
('9789771436789', 'The Days', 3, 1929, 150.00, 'History', 12, 4),
('9780141439600', 'Hamlet', 4, 1603, 200.00, 'Art', 18, 5),
('9780141439563', 'Oliver Twist', 4, 1838, 220.00, 'Art', 10, 3),
('9780062073488', 'Murder on the Orient Express', 2, 1934, 190.00, 'History', 14, 4),
('9780451524935', 'Animal Farm', 2, 1945, 160.00, 'Science', 25, 5),
('9780061122415', 'The Alchemist', 1, 1988, 175.00, 'Religion', 16, 4),
('9780553380163', 'A Brief History of Time', 3, 1988, 300.00, 'Science', 8, 3),
('9780439708180', 'Harry Potter and the Sorcerer''s Stone', 4, 1997, 280.00, 'Geography', 20, 5);

INSERT INTO Book_Authors (ISBN, author_id) VALUES
('9789770916738', 1),
('9789770934565', 2),
('9789771436789', 3),
('9780141439600', 4),
('9780141439563', 5),
('9780062073488', 6),
('9780451524935', 7),
('9780061122415', 8),
('9780553380163', 9),
('9780439708180', 10);

INSERT INTO Users (username, password_hash, first_name, last_name, email, phone, shipping_address, role) VALUES
('admin', '$2y$12$5HDHrB/9FLouuY4jMm8e2uYZNDOmYcTKN4Wc7ulF1FB0DH.dNnpEy','System', 'Admin', 'admin@bookstore.com', '01000000000', 'Alexandria, Egypt', 'Admin'),
('rana', '$2y$12$5HDHrB/9FLouuY4jMm8e2uYZNDOmYcTKN4Wc7ulF1FB0DH.dNnpEy','Rana', 'Mohamed', 'rana@example.com', '01011111111', 'Alexandria, Egypt', 'Customer'),
('mona', '$2y$12$5HDHrB/9FLouuY4jMm8e2uYZNDOmYcTKN4Wc7ulF1FB0DH.dNnpEy','Mona', 'Ahmed', 'mona@example.com', '01022222222', 'Cairo, Egypt', 'Customer'),
('omar', '$2y$12$5HDHrB/9FLouuY4jMm8e2uYZNDOmYcTKN4Wc7ulF1FB0DH.dNnpEy','Omar', 'Ali', 'omar@example.com', '01033333333', 'Giza, Egypt', 'Customer'),
('sara', '$2y$12$5HDHrB/9FLouuY4jMm8e2uYZNDOmYcTKN4Wc7ulF1FB0DH.dNnpEy','Sara', 'Hassan', 'sara@example.com', '01044444444', 'Alexandria, Egypt', 'Customer'),
('ahmed', '$2y$12$5HDHrB/9FLouuY4jMm8e2uYZNDOmYcTKN4Wc7ulF1FB0DH.dNnpEy','Ahmed', 'Mahmoud', 'ahmed@example.com', '01055555555', 'Cairo, Egypt', 'Customer');

INSERT INTO Customer_Orders (order_id, customer_id, order_date, total_amount, status) VALUES
(1, 2, '2026-10-01 10:00:00', 680.00, 'Completed'),
(2, 3, '2026-10-15 12:30:00', 600.00, 'Paid'),
(3, 4, '2026-11-03 14:00:00', 440.00, 'Completed'),
(4, 5, '2026-11-12 16:00:00', 560.00, 'Paid'),
(5, 6, '2026-11-20 11:00:00', 750.00, 'Completed'),
(6, 2, '2026-12-02 13:00:00', 570.00, 'Completed'),
(7, 3, '2026-12-10 15:00:00', 480.00, 'Paid'),
(8, 4, '2026-12-15 18:00:00', 550.00, 'Completed');

INSERT INTO Customer_Order_Items (order_id, ISBN, quantity, unit_price) VALUES
(1, '9789770916738', 2, 250.00),-- Order 1
(1, '9789770934565', 1, 180.00),
(2, '9780553380163', 1, 300.00),-- Order 2
(2, '9789771436789', 2, 150.00),
(3, '9780141439563', 2, 220.00),-- Order 3
(4, '9780439708180', 2, 280.00),-- Order 4
(5, '9789770916738', 3, 250.00),-- Order 5
(6, '9780062073488', 3, 190.00),-- Order 6
(7, '9780451524935', 3, 160.00),-- Order 7
(8, '9780061122415', 2, 175.00),-- Order 8
(8, '9780141439600', 1, 200.00);

INSERT INTO Publisher_Orders (order_id, publisher_id, order_date, status) VALUES
(1, 1, '2026-10-05 10:00:00', 'Pending'),
(2, 2, '2026-10-20 12:00:00', 'Confirmed'),
(3, 3, '2026-11-15 14:00:00', 'Pending'),
(4, 4, '2026-12-01 11:00:00', 'Pending');

INSERT INTO Publisher_Order_Items (order_id, ISBN, quantity) VALUES
(1, '9789770916738', 10),
(2, '9789770934565', 8),
(3, '9780553380163', 12),
(4, '9780141439600', 6);

SET @search_term = 'Science';

SELECT Books.ISBN,Books.title,GROUP_CONCAT(DISTINCT Authors.author_name SEPARATOR ', ') AS authors,Publishers.name AS publisher,Books.publication_year,
Books.selling_price,Books.category,Books.stock_quantity,IF(Books.stock_quantity > 0, 'Available', 'Out of Stock') AS availability
FROM Books JOIN Publishers ON Books.publisher_id = Publishers.publisher_id
LEFT JOIN Book_Authors ON Books.ISBN = Book_Authors.ISBN
LEFT JOIN Authors ON Book_Authors.author_id = Authors.author_id
WHERE
    Books.ISBN LIKE CONCAT('%', @search_term, '%') OR Books.title LIKE CONCAT('%', @search_term, '%') OR Books.category = @search_term COLLATE utf8mb4_unicode_ci
    OR Authors.author_name LIKE CONCAT('%', @search_term, '%') OR Publishers.name LIKE CONCAT('%', @search_term, '%')
GROUP BY Books.ISBN;

SET @start_date = '2026-10-01';
SET @end_date = '2026-12-18';

SELECT SUM(Customer_Order_Items.quantity) AS total_books_sold, SUM(Customer_Order_Items.quantity * Customer_Order_Items.unit_price) AS total_sales
FROM Customer_Orders JOIN Customer_Order_Items ON Customer_Orders.order_id = Customer_Order_Items.order_id
WHERE Customer_Orders.order_date >= @start_date AND Customer_Orders.order_date < DATE_ADD(@end_date, INTERVAL 1 DAY) AND Customer_Orders.status IN ('Paid', 'Shipped', 'Completed');

SELECT Users.user_id,Users.first_name,Users.last_name,SUM(Customer_Orders.total_amount) AS total_purchase_amount
FROM Users JOIN Customer_Orders ON Users.user_id = Customer_Orders.customer_id 
WHERE Customer_Orders.order_date >= DATE_SUB(CURRENT_DATE, INTERVAL 3 MONTH) AND Customer_Orders.status IN ('Paid', 'Shipped', 'Completed')
GROUP BY Users.user_id ORDER BY total_purchase_amount DESC LIMIT 5;

SET @selected_category = 'Science';
SELECT Books.ISBN,Books.title,Books.category,SUM(Customer_Order_Items.quantity) AS total_copies_sold
FROM Books JOIN Customer_Order_Items ON Books.ISBN = Customer_Order_Items.ISBN
JOIN Customer_Orders ON Customer_Order_Items.order_id = Customer_Orders.order_id
WHERE Books.category = @selected_category COLLATE utf8mb4_unicode_ci AND Customer_Orders.status IN ('Paid', 'Shipped', 'Completed')
GROUP BY Books.ISBN ORDER BY total_copies_sold DESC LIMIT 3;

SET @selected_ISBN = '9789770916738';
SELECT Books.ISBN,Books.title,COUNT(Publisher_Order_Items.order_id) AS number_of_orders
FROM Books LEFT JOIN Publisher_Order_Items ON Books.ISBN = Publisher_Order_Items.ISBN
WHERE Books.ISBN = @selected_ISBN GROUP BY Books.ISBN;

SELECT Publisher_Orders.order_id,Publisher_Order_Items.ISBN,Publisher_Order_Items.quantity,Publisher_Orders.order_date
FROM Publisher_Orders JOIN Publisher_Order_Items ON Publisher_Orders.order_id = Publisher_Order_Items.order_id
WHERE Publisher_Orders.status = 'Pending' ORDER BY Publisher_Orders.order_date;
