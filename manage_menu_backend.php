<?php
session_start();
include 'db.php';

// Check if user is authenticated admin
if (!isset($_SESSION['admin_auth']) || $_SESSION['admin_auth'] !== true) {
    header("Location: admin-login.php");
    exit();
}

// Check if the form button was clicked
if (isset($_POST['add_menu_btn'])) {
    // Escape string values to protect against SQL injections
    $pizza_name = mysqli_real_escape_string($conn, $_POST['pizza_name']);
$pizza_category = mysqli_real_escape_string($conn, $_POST['pizza_category']);
$pizza_price = mysqli_real_escape_string($conn, $_POST['pizza_price']);

// Include category column mapping in your SQL query execution
$insert_query = "INSERT INTO products (name, category, price) VALUES ('$pizza_name', '$pizza_category', '$pizza_price')";
    
    if (mysqli_query($conn, $insert_query)) {
        // Successfully added! Redirect back to the dashboard panel
        header("Location: admin-dashboard.php?success=Product added successfully");
        exit();
    } else {
        // Database execution error fallback handling
        echo "Database Error: " . mysqli_error($conn);
    }
} else {
    // Redirect if someone tries to access this script URL directly
    header("Location: admin-dashboard.php");
    exit();
}
?>