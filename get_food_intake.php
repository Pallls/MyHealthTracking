<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["error" => "Unauthorized"]);
    exit();
}

if (isset($_GET['id'])) {
    $user_id = $_SESSION['user_id'];
    $id = $_GET['id'];

    try {
        $query = "SELECT * FROM nutrition_data WHERE id = :id AND user_id = :user_id";
        $stmt = $conn->prepare($query);
        $stmt->execute([':id' => $id, ':user_id' => $user_id]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($record) {
            echo json_encode($record);
        } else {
            http_response_code(404);
            echo json_encode(["error" => "Record not found"]);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["error" => $e->getMessage()]);
    }
}
?>
