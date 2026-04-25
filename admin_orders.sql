-- `orders` table structure update (if needed) with advanced fields
CREATE TABLE IF NOT EXISTS `orders` (
  `order_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_name` varchar(100) NOT NULL,
  `user_phone` varchar(20) DEFAULT NULL,
  `delivery_address` text DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `order_status` varchar(50) DEFAULT 'Placed',
  `payment_method` varchar(50) DEFAULT 'COD',
  `payment_status` varchar(50) DEFAULT 'Pending',
  `items_json` text DEFAULT NULL,
  `customer_notes` text DEFAULT NULL,
  `rider_assigned` varchar(100) DEFAULT NULL,
  `order_date` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert some dummy advanced orders
INSERT INTO `orders` (`user_name`, `user_phone`, `delivery_address`, `total_amount`, `order_status`, `payment_method`, `payment_status`, `customer_notes`, `rider_assigned`) VALUES
('Nishant Ambadkar', '9876543210', '123 Tech Park, Phase 1', 1250.00, 'Delivered', 'Card', 'Paid', 'Please include extra ketchup and oregano.', 'Rider - Mukesh'),
('Priya Singh', '9876543211', 'Apt 4B, Sunrise Towers', 450.00, 'Preparing', 'UPI', 'Paid', 'Make the biryani extra spicy.', NULL),
('Rahul Sharma', '9876543212', '55/A, Lotus Colony', 890.00, 'Out for Delivery', 'COD', 'Pending', '', 'Rider - Sanjay'),
('Anjali Desai', '9876543213', 'Sector 4, New City', 320.00, 'Placed', 'Wallet', 'Paid', 'Leave at the front desk.', NULL),
('Vikram Joshi', '9876543214', 'Old Town Road, #22', 150.00, 'Cancelled', 'UPI', 'Refunded', '', NULL);
