-- Add dummy data for John Doe (assuming John Doe is the test user)
-- First ensure John Doe exists in users table with premium data
INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `role`, `created_at`) 
VALUES (NULL, 'John Doe', 'john@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '9876543210', 'user', CURRENT_TIMESTAMP)
ON DUPLICATE KEY UPDATE name='John Doe', email='john@example.com';

-- Update John Doe with extra profile data if columns exist or just use session data
-- For the redesign, we'll assume the system has orders for John Doe.

-- Insert some premium orders for John Doe
INSERT INTO `orders` (`user_name`, `user_phone`, `delivery_address`, `total_amount`, `order_status`, `payment_method`, `payment_status`, `items_json`, `customer_notes`, `rider_assigned`, `order_date`) VALUES
('John Doe', '9876543210', 'Apt 502, Sky View Towers, Cyber City', 1249.00, 'Delivered', 'Card', 'Paid', '[{"name":"Premium Mutton Biryani","quantity":2,"total":800},{"name":"Chicken Tikka","quantity":1,"total":449}]', 'Make it spicy', 'Rider - Mukesh', '2026-04-20 12:30:00'),
('John Doe', '9876543210', 'Apt 502, Sky View Towers, Cyber City', 450.00, 'Preparing', 'UPI', 'Paid', '[{"name":"Cheese Burst Pizza","quantity":1,"total":450}]', 'Extra cheese please', NULL, CURRENT_TIMESTAMP),
('John Doe', '9876543210', 'Apt 502, Sky View Towers, Cyber City', 320.00, 'Out for Delivery', 'COD', 'Pending', '[{"name":"Veg Hakka Noodles","quantity":1,"total":180},{"name":"Veg Momos","quantity":1,"total":140}]', '', 'Rider - Sanjay', CURRENT_TIMESTAMP),
('John Doe', '9876543210', 'Apt 502, Sky View Towers, Cyber City', 150.00, 'Cancelled', 'UPI', 'Refunded', '[{"name":"Iced Latte","quantity":1,"total":150}]', 'No sugar', NULL, '2026-04-21 16:45:00'),
('John Doe', '9876543210', 'Apt 502, Sky View Towers, Cyber City', 890.00, 'Delivered', 'Card', 'Paid', '[{"name":"Family Thali","quantity":1,"total":890}]', '', 'Rider - Mukesh', '2026-04-15 13:00:00');
