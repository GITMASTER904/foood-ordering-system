<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_feedback'])) {
    try {
        $name = $_POST['name'] ?? 'Anonymous';
        $email = $_POST['email'] ?? '';
        $phone = $_POST['phone'] ?? null;
        $order_id = $_POST['order_id'] ?? null;
        $food_item = $_POST['food_item'] ?? null;
        $rating = (int)($_POST['rating'] ?? 0);
        $category = $_POST['category'] ?? 'General';
        $message = $_POST['message'] ?? '';
        $recommend = isset($_POST['recommend']) ? 1 : 0;
        $anonymous = isset($_POST['anonymous']) ? 1 : 0;
        
        $user_id = null;
        if(isset($_SESSION['user'])) {
            $u_stmt = $pdo->prepare("SELECT id FROM users WHERE name = ?");
            $u_stmt->execute([$_SESSION['user']]);
            $u_data = $u_stmt->fetch();
            if($u_data) $user_id = $u_data['id'];
        }

        if($anonymous) {
            $name = "Anonymous Customer";
        }

        // Handle Image Upload
        $image_path = null;
        if (isset($_FILES['feedback_image']) && $_FILES['feedback_image']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['feedback_image']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                $new_filename = "fb_" . time() . "_" . uniqid() . "." . $ext;
                $target_dir = "assets/uploads/feedback/";
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }
                $target_file = $target_dir . $new_filename;
                if (move_uploaded_file($_FILES['feedback_image']['tmp_name'], $target_file)) {
                    $image_path = $target_file;
                }
            }
        }

        $sql = "INSERT INTO feedback (user_id, name, email, phone, order_id, food_item, rating, category, message, recommend, anonymous, image) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id, $name, $email, $phone, $order_id, $food_item, $rating, $category, $message, $recommend, $anonymous, $image_path]);

        echo json_encode(['success' => true, 'message' => 'Feedback submitted successfully!']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>
