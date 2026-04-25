-- Food Express Feedback Table Schema
-- This script will create the table or upgrade it if it already exists

CREATE TABLE IF NOT EXISTS `feedback` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `order_id` varchar(50) DEFAULT NULL,
  `food_item` varchar(100) DEFAULT NULL,
  `rating` int(1) NOT NULL,
  `feedback_type` varchar(50) NOT NULL,
  `message` text NOT NULL,
  `recommend` varchar(10) DEFAULT 'Yes',
  `reaction` varchar(10) DEFAULT '😊',
  `anonymous` tinyint(1) DEFAULT 0,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample reviews to populate the UI
INSERT INTO `feedback` (`name`, `email`, `phone`, `order_id`, `food_item`, `rating`, `feedback_type`, `message`, `recommend`, `anonymous`) VALUES
('Rahul Sharma', 'rahul@example.com', '9876543210', 'ORD-1001', 'Premium Mutton Biryani', 5, 'Food Quality', 'The biryani was absolutely amazing! Perfect crust and loaded with cheese. Delivery was super fast too.', 'Yes', 0),
('Priya Singh', 'priya@example.com', '9876543211', 'ORD-1023', 'Cheese Burst Pizza', 4, 'Delivery Service', 'Burger was warm but the delivery guy took a little longer than expected. Overall good experience.', 'Yes', 0),
('Anonymous Customer', 'anon@example.com', '', '', 'Platform Interface', 5, 'Website Experience', 'Had an issue with my coupon code but the support team resolved it within minutes. Highly recommend!', 'Yes', 1);
