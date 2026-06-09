<?php
session_start();
include 'db.php';

// Check if an entry ID was successfully passed in the URL parameter
if (!isset($_GET['id'])) {
    header("Location: admin-dashboard.php");
    exit();
}

$id = intval($_GET['id']);
$query = "SELECT * FROM products WHERE id = $id";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    header("Location: admin-dashboard.php?error=Product not found");
    exit();
}

$product = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Menu Item</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f8fafc; padding: 40px; display: flex; justify-content: center; }
        .edit-box { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); width: 100%; max-width: 500px; }
        h2 { color: #1e293b; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 6px; font-weight: 600; color: #475569; }
        input, select { width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; font-size: 14px; }
        .btn-container { display: flex; gap: 10px; margin-top: 20px; }
        .btn-save { background: #1e293b; color: white; border: none; padding: 12px; border-radius: 6px; font-weight: bold; cursor: pointer; flex: 2; }
        .btn-cancel { background: #e2e8f0; color: #475569; text-align: center; text-decoration: none; padding: 12px; border-radius: 6px; font-weight: bold; flex: 1; line-height: 1.2; }
    </style>
</head>
<body>

<div class="edit-box">
    <h2><i class="fa-solid fa-pen-to-square"></i> Edit Menu Item</h2>
    
    <form action="edit-menu-backend.php" method="POST">
        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">

        <div class="form-group">
            <label>Product Name</label>
            <input type="text" name="product_name" value="<?php echo htmlspecialchars($product['name']); ?>" required>
        </div>

        <div class="form-group">
            <label>Menu Category</label>
            <select name="product_category" required>
                <option value="pizza" <?php if($product['category'] == 'pizza') echo 'selected'; ?>>18" Pizzas</option>
                <option value="burger" <?php if($product['category'] == 'burger') echo 'selected'; ?>>Burgers & Sandwiches</option>
                <option value="drinks" <?php if($product['category'] == 'drinks') echo 'selected'; ?>>Drinks</option>
                <option value="chicken" <?php if($product['category'] == 'chicken') echo 'selected'; ?>>Chicken</option>
            </select>
        </div>

        <div class="form-group">
            <label>Price (₱)</label>
            <input type="number" step="0.01" name="product_price" value="<?php echo htmlspecialchars($product['price']); ?>" required>
        </div>

        <div class="btn-container">
            <a href="admin-dashboard.php" class="btn-cancel">Cancel</a>
            <button type="submit" class="btn-save">Save Updates</button>
        </div>
    </form>
</div>

</body>
</html>