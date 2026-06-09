<?php
// 1. Hook up the database connection first!
include('db.php'); 

if (isset($_POST['add_menu_btn'])) {
    
    // 2. Safely grab text inputs now that $conn is defined
    $name = mysqli_real_escape_string($conn, $_POST['pizza_name']); 
    $price = mysqli_real_escape_string($conn, $_POST['pizza_price']);
    $category = mysqli_real_escape_string($conn, $_POST['category']); 

    // 3. Image Upload Handling
    $image_name = $_FILES['product_image']['name'];
    $temp_name = $_FILES['product_image']['tmp_name'];
    
    // Move the file into your main folder where menu.php can find it
    if (move_uploaded_file($temp_name, $image_name)) {
        
        // SQL query execution
        $query = "INSERT INTO products (name, price, image, category) VALUES ('$name', '$price', '$image_name', '$category')";
        
        if (mysqli_query($conn, $query)) {
            // Success! Send them back to the dashboard cleanly
            header("Location: admin-dashboard.php?success=1");
            exit();
        } else {
            echo "Database Error: " . mysqli_error($conn);
        }
    } else {
        echo "Failed to upload your image file. Please check if a file was selected.";
    }
}
?>