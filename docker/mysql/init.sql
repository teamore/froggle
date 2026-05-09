CREATE TABLE IF NOT EXISTS auctions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    starting_price DECIMAL(10, 2) NOT NULL,
    current_price DECIMAL(10, 2) NOT NULL,
    ends_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO auctions (title, description, starting_price, current_price, ends_at) VALUES
('Vintage Watch', 'A beautiful vintage watch from the 1960s', 100.00, 100.00, DATE_ADD(NOW(), INTERVAL 7 DAY)),
('Antique Vase', 'Rare ceramic vase from the 19th century', 250.00, 250.00, DATE_ADD(NOW(), INTERVAL 5 DAY)),
('Classic Car', 'Restored 1965 Mustang', 15000.00, 15000.00, DATE_ADD(NOW(), INTERVAL 14 DAY));