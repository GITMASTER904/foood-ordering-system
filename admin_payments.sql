-- payments table schema
CREATE TABLE IF NOT EXISTS `payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `txn_id` varchar(100) NOT NULL,
  `user_name` varchar(100) NOT NULL,
  `user_phone` varchar(20) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `tax` decimal(10,2) DEFAULT '0.00',
  `discount` decimal(10,2) DEFAULT '0.00',
  `net_amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) DEFAULT 'COD',
  `payment_status` varchar(50) DEFAULT 'Pending',
  `refund_status` varchar(50) DEFAULT NULL,
  `refund_reason` text DEFAULT NULL,
  `gateway_response` text DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- dummy payment data
INSERT INTO `payments` (`order_id`, `txn_id`, `user_name`, `user_phone`, `amount`, `tax`, `discount`, `net_amount`, `payment_method`, `payment_status`, `refund_status`, `refund_reason`, `gateway_response`, `created_at`) VALUES
(1001, 'TXN1001A98', 'Nishant Ambadkar', '9876543210', 1250.00, 62.50, 0.00, 1312.50, 'Card', 'Paid', NULL, NULL, '{"status":"success","card_type":"Visa"}', '2026-04-20 10:15:00'),
(1002, 'TXN1002B45', 'Priya Singh', '9876543211', 450.00, 22.50, 50.00, 422.50, 'UPI', 'Paid', NULL, NULL, '{"status":"success","upi_id":"priya@ybl"}', '2026-04-21 14:20:00'),
(1003, 'TXN1003C12', 'Rahul Sharma', '9876543212', 890.00, 44.50, 0.00, 934.50, 'COD', 'Pending', NULL, NULL, NULL, '2026-04-22 18:05:00'),
(1004, 'TXN1004D76', 'Anjali Desai', '9876543213', 320.00, 16.00, 0.00, 336.00, 'Wallet', 'Paid', NULL, NULL, '{"status":"success","wallet":"Paytm"}', '2026-04-23 09:30:00'),
(1005, 'TXN1005E33', 'Vikram Joshi', '9876543214', 150.00, 7.50, 0.00, 157.50, 'UPI', 'Refunded', 'Approved', 'Order cancelled by restaurant due to item unavailability.', '{"status":"refunded","ref_id":"RFD998"}', '2026-04-23 11:45:00'),
(1006, 'TXN1006F90', 'Neha Patel', '9876543215', 600.00, 30.00, 100.00, 530.00, 'Card', 'Failed', NULL, NULL, '{"status":"failed","error":"Insufficient Funds"}', '2026-04-23 15:10:00'),
(1007, 'TXN1007G22', 'Rohan Gupta', '9876543216', 750.00, 37.50, 0.00, 787.50, 'UPI', 'Paid', 'Requested', 'Food was spilled during delivery.', '{"status":"success","upi_id":"rohan@okaxis"}', '2026-04-23 16:05:00');
