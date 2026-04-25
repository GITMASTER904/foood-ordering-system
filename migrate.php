<?php
require_once 'config.php';

$sql = [
    "ALTER TABLE feedback ADD COLUMN IF NOT EXISTS user_id INT(11) AFTER id",
    "ALTER TABLE feedback ADD COLUMN IF NOT EXISTS order_id INT(11) AFTER name",
    "ALTER TABLE feedback ADD COLUMN IF NOT EXISTS feedback_type VARCHAR(100) AFTER order_id",
    "ALTER TABLE feedback ADD COLUMN IF NOT EXISTS rating INT(11) AFTER feedback_type",
    "ALTER TABLE feedback ADD COLUMN IF NOT EXISTS recommend VARCHAR(10) DEFAULT 'Yes' AFTER message",
    "ALTER TABLE feedback ADD COLUMN IF NOT EXISTS reaction VARCHAR(50) DEFAULT '😊' AFTER recommend",
    "ALTER TABLE feedback ADD COLUMN IF NOT EXISTS image VARCHAR(255) AFTER reaction"
];

foreach ($sql as $query) {
    try {
        $pdo->exec($query);
        echo "Success: $query\n";
    } catch (Exception $e) {
        echo "Failed: $query - " . $e->getMessage() . "\n";
    }
}
?>
