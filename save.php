<?php
session_start(); // Start the session to access user ID
require_once 'db.php'; // Use the same database connection as view_calories.php

if (!isset($_SESSION['user_id'])) {
    // Redirect to login page if the user is not authenticated
    http_response_code(401);
    echo "User not authenticated";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $user_id = $_SESSION['user_id']; // Get the logged-in user's ID
        $food_name = $_POST['food_name'];
        $calories = $_POST['calories'];
        $protein = $_POST['protein'];
        $carbs = $_POST['carbs'];
        $fat = $_POST['fat'];
        $image_url = $_POST['image_url'] ?? ''; // Get the image URL

        // Insert record with user_id using PDO
        $stmt = $conn->prepare("INSERT INTO nutrition_data (user_id, food_name, calories, protein, carbs, fat, image_url) VALUES (:user_id, :food_name, :calories, :protein, :carbs, :fat, :image_url)");
        $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindValue(':food_name', $food_name, PDO::PARAM_STR);
        $stmt->bindValue(':calories', $calories, PDO::PARAM_STR);
        $stmt->bindValue(':protein', $protein, PDO::PARAM_STR);
        $stmt->bindValue(':carbs', $carbs, PDO::PARAM_STR);
        $stmt->bindValue(':fat', $fat, PDO::PARAM_STR);
        $stmt->bindValue(':image_url', $image_url, PDO::PARAM_STR);

        if ($stmt->execute()) {
            echo "Record saved successfully";
        } else {
            echo "Error saving record";
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo "Error: " . $e->getMessage();
    }
}
?>
