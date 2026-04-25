CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `orders` (
  `order_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_name` varchar(100) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `order_status` varchar(50) DEFAULT 'Placed',
  `payment_method` varchar(50) DEFAULT 'COD',
  `items_json` text DEFAULT NULL,
  `order_date` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `coupons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(20) NOT NULL,
  `discount_pct` int(11) NOT NULL,
  `expiry` date NOT NULL,
  `usage_limit` int(11) DEFAULT 100,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `site_name` varchar(100) DEFAULT 'FoodExpress',
  `tax_pct` int(11) DEFAULT 5,
  `delivery_fee` int(11) DEFAULT 40,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert Mock Data
INSERT INTO `users` (`username`, `email`, `password`) VALUES ('John Doe', 'john@example.com', '123456');
INSERT INTO `orders` (`user_name`, `total_amount`, `order_status`, `payment_method`) VALUES 
('John Doe', 450.00, 'Delivered', 'Card'),
('Priya Singh', 250.00, 'Preparing', 'UPI'),
('Rahul S', 890.00, 'Out for Delivery', 'COD'),
('Anita', 300.00, 'Placed', 'UPI');
INSERT INTO `coupons` (`code`, `discount_pct`, `expiry`) VALUES ('WELCOME50', 50, '2026-12-31');
INSERT INTO `settings` (`site_name`) VALUES ('FoodExpress');
