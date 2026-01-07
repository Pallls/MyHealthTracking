<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo "Unauthorized";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $user_id = $_SESSION['user_id'];
    $id = $_POST['id'];

    try {
        $query = "DELETE FROM nutrition_data WHERE id = :id AND user_id = :user_id";
        $stmt = $conn->prepare($query);
        $stmt->execute([':id' => $id, ':user_id' => $user_id]);
        
        echo "success";
    } catch (PDOException $e) {
        http_response_code(500);
        echo "Error: " . $e->getMessage();
    }
}
?>
