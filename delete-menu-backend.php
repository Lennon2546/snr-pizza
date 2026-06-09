<?php
session_start();
include 'db.php';

// Gatekeeper check: Only logged-in admins can delete items
if (!isset($_SESSION['admin_auth']) || $_SESSION['admin_auth'] !== true) {
    header("Location: admin-login.php");
    exit();
}

if (isset($_GET['id'])) {
    $product_id = intval($_GET['id']);
    
    // 1. NEW: Fetch the image file path from the database so we can delete it from the server folder
    $img_query = "SELECT image FROM products WHERE id = $product_id LIMIT 1";
    $img_result = mysqli_query($conn, $img_query);
    
    if ($img_result && mysqli_num_rows($img_result) > 0) {
        $row = mysqli_fetch_assoc($img_result);
        $image_path = $row['image'];
        
        // Check if the file path isn't empty and actually exists on your hard drive, then delete it
        if (!empty($image_path) && file_exists($image_path)) {
            unlink($image_path); // This removes the physical image file from the uploads/ directory!
        }
    }

    // 2. Delete the item row the admin clicked on
    $delete_query = "DELETE FROM products WHERE id = $product_id";
    
    if (mysqli_query($conn, $delete_query)) {
        
        // 3. AUTOMATION: Instantly re-index every remaining item to fill gaps sequentially
        mysqli_query($conn, "SET @num := 0;");
        mysqli_query($conn, "UPDATE products SET id = (@num := @num + 1);");
        
        // Reset the auto-increment threshold dynamically based on the new highest ID row
        $max_id_res = mysqli_query($conn, "SELECT MAX(id) as max_id FROM products");
        $max_id_row = mysqli_fetch_assoc($max_id_res);
        $next_id = isset($max_id_row['max_id']) ? intval($max_id_row['max_id']) + 1 : 1;
        mysqli_query($conn, "ALTER TABLE products AUTO_INCREMENT = $next_id;");
        
        // Success! Redirect back smoothly
        header("Location: admin-dashboard.php?success=Product removed and IDs re-indexed");
        exit();
    } else {
        echo "Database Error: " . mysqli_error($conn);
    }
} else {
    header("Location: admin-dashboard.php");
    exit();
}
?>