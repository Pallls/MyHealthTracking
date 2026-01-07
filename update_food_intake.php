<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo "Unauthorized";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $id = $_POST['id'];
    $food_name = $_POST['food_name'];
    $calories = $_POST['calories'];
    $protein = $_POST['protein'];
    $carbs = $_POST['carbs'];
    $fat = $_POST['fat'];

    try {
        $query = "UPDATE nutrition_data 
                  SET food_name = :food_name, 
                      calories = :calories, 
                      protein = :protein, 
                      carbs = :carbs, 
                      fat = :fat 
                  WHERE id = :id AND user_id = :user_id";
        
        $stmt = $conn->prepare($query);
        $stmt->execute([
            ':food_name' => $food_name,
            ':calories' => $calories,
            ':protein' => $protein,
            ':carbs' => $carbs,
            ':fat' => $fat,
            ':id' => $id,
            ':user_id' => $user_id
        ]);
        
        echo "success";
    } catch (PDOException $e) {
        http_response_code(500);
        echo "Error: " . $e->getMessage();
    }
}
?>
