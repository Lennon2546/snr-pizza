<?php
session_start();

// 1. Gatekeeper Protection Check
if (isset($_GET['reindex']) && $_GET['reindex'] === 'true') {
    // Automate sequential id updates
    mysqli_query($conn, "SET @num := 0;");
    mysqli_query($conn, "UPDATE products SET id = (@num := @num + 1);");
    
    // Reset the auto increment step threshold pointer safely
    $max_id_res = mysqli_query($conn, "SELECT MAX(id) as max_id FROM products");
    $max_id_row = mysqli_fetch_assoc($max_id_res);
    $next_id = isset($max_id_row['max_id']) ? intval($max_id_row['max_id']) + 1 : 1;
    mysqli_query($conn, "ALTER TABLE products AUTO_INCREMENT = $next_id;");
}
$display_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';
if (!isset($_SESSION['admin_auth']) || $_SESSION['admin_auth'] !== true) {
    header("Location: admin-login.php?error=Please login to access the dashboard");
    exit();
}

include 'db.php';

// Query A: Calculate Total Revenue Summary
$revenue_query = "SELECT SUM(total_amount) AS total_sales FROM orders";
$revenue_result = mysqli_query($conn, $revenue_query);
$revenue_data = mysqli_fetch_assoc($revenue_result);
$total_revenue = $revenue_data['total_sales'] ?? 0;

// Query B: Calculate Total Orders Ever Placed
$orders_count_query = "SELECT COUNT(id) AS total_orders FROM orders";
$orders_count_result = mysqli_query($conn, $orders_count_query);
$orders_count_data = mysqli_fetch_assoc($orders_count_result);
$total_orders = $orders_count_data['total_orders'] ?? 0;

// Query C: Grab the 5 most recent orders for the Analytics stream
$recent_orders_query = "SELECT * FROM orders ORDER BY id DESC LIMIT 5";
$recent_orders_result = mysqli_query($conn, $recent_orders_query);

// Query D: Fetch menu items for the Pricing list
$products_query = "SELECT * FROM products ORDER BY id ASC";
$products_result = mysqli_query($conn, $products_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Management Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="shortcut icon" href="earth.png" type="image/x-icon">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { display: flex; background-color: #f4f6f9; min-height: 100vh; }

        /* Sidebar Navigation Controls */
        .sidebar { width: 260px; background-color: #1e293b; color: #fff; display: flex; flex-direction: column; }
        .sidebar-brand { padding: 24px; font-size: 20px; font-weight: bold; text-align: center; border-bottom: 1px solid #334155; letter-spacing: 1px; }
        .sidebar-menu { list-style: none; padding: 15px 0; flex: 1; }
        .sidebar-menu li a { display: flex; align-items: center; gap: 15px; padding: 14px 25px; color: #cbd5e1; text-decoration: none; font-weight: 500; transition: all 0.2s; cursor: pointer; }
        .sidebar-menu li a:hover, .sidebar-menu li.active-nav a { background-color: #334155; color: #fff; }
        .logout-btn { background-color: #ef4444; color: white !important; margin-top: auto; }

        /* Main View Container Area */
        .main-content { flex: 1; display: flex; flex-direction: column; min-width: 0; }
        .top-navbar { background-color: #ffffff; padding: 18px 35px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 4px rgba(0,0,0,0.02); }
        .view-panel { padding: 35px; display: none; }
        .view-panel.active-panel { display: block; }

        /* Analytics Layout Cards */
        .metrics-grid { display: flex; gap: 25px; margin-bottom: 35px; }
        .metric-card { background: #fff; padding: 25px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); display: flex; align-items: center; gap: 20px; flex: 1; }
        .card-icon { width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 26px; }
        .card-info h3 { font-size: 28px; color: #1e293b; margin-bottom: 2px; }
        .card-info p { font-size: 14px; color: #64748b; font-weight: 600; }

        /* Dynamic Table Formatting Rules */
        .panel-card { background: #fff; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); padding: 25px; margin-bottom: 25px; }
        .panel-card h3 { color: #1e293b; margin-bottom: 20px; font-size: 18px; }
        .data-table { width: 100%; border-collapse: collapse; text-align: left; }
        .data-table th, .data-table td { padding: 14px 16px; border-bottom: 1px solid #e2e8f0; }
        .data-table th { background-color: #f8fafc; color: #475569; font-weight: 600; }
        .review-link { text-decoration: none; color: #3b82f6; font-weight: 600; }
        .review-link:hover { text-decoration: underline; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="sidebar-brand"><i class="fa-solid fa-pizza-slice"></i> S&R Admin</div>
        <ul class="sidebar-menu">
            <li id="nav-analytics" class="active-nav" onclick="switchView('analytics')">
                <a><i class="fa-solid fa-chart-line"></i> Store Analytics</a>
            </li>
            <li id="nav-menu" onclick="switchView('menu')">
                <a><i class="fa-solid fa-utensils"></i> Price & Menu Control</a>
            </li>
            <li>
                <a href="logout.php" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </li>
        </ul>
    </div>

    <div class="main-content">
        <div class="top-navbar">
            <h2 id="view-title">Store Analytics</h2>
           <div style="font-weight: 600; color: #475569;">
    Welcome, <?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Admin'; ?>!
</div>
        </div>

        <div id="panel-analytics" class="view-panel active-panel">
            <div class="metrics-grid">
                <div class="metric-card">
                    <div class="card-icon" style="background-color: #ecfdf5; color: #10b981;"><i class="fa-solid fa-money-bill-wave"></i></div>
                    <div class="card-info">
                        <h3>₱<?php echo number_format($total_revenue, 2); ?></h3>
                        <p>Gross Sales Revenue</p>
                    </div>
                </div>
                <div class="metric-card">
                    <div class="card-icon" style="background-color: #eff6ff; color: #3b82f6;"><i class="fa-solid fa-basket-shopping"></i></div>
                    <div class="card-info">
                        <h3><?php echo $total_orders; ?></h3>
                        <p>Total Orders Processed</p>
                    </div>
                </div>
            </div>

            <div class="panel-card">
                <h3>Recent Activity Stream</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Total Bill</th>
                            <th>Transaction Time</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if (mysqli_num_rows($recent_orders_result) > 0) {
                            while ($order = mysqli_fetch_assoc($recent_orders_result)) {
                                $date_value = isset($order['created_at']) ? $order['created_at'] : null;
                                $formatted_time = ($date_value) ? date('M d, Y - h:i A', strtotime($date_value)) : "No Date Recorded";
                                ?>
                                <tr>
                                    <td><strong>#<?php echo $order['id']; ?></strong></td>
                                    <td>₱<?php echo number_format($order['total_amount'], 2); ?></td>
                                    <td>
                                  <?php 
                            if (!empty($order['order_date'])) {
                                echo date("M d, Y - h:i A", strtotime($order['order_date']));
                            } else {
                                echo "No Date Recorded";
                            }
                            ?>
</td>
                                    <td><a href="view-order.php?id=<?php echo $order['id']; ?>" class="review-link">Review</a></td>
                                </tr>
                                <?php
                            }
                        } else {
                            echo "<tr><td colspan='4' style='text-align:center; padding: 20px; color:#64748b;'>No orders logged yet.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="panel-menu" class="view-panel">
            <div class="panel-card">
    <h3>Add New Menu Item</h3>
    
    <form action="edit-menu-backend.php" method="POST" enctype="multipart/form-data">
        <div>
            <label style="display:block; margin-bottom:5px; font-weight:600; color:#475569;">Product Name</label>
            <input type="text" name="pizza_name" placeholder="e.g., Rice Chicken" style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:6px;" required>
        </div>
        
        <div>
            <label style="display:block; margin-bottom:5px; font-weight:600;">Category</label>
<select name="category" style="width:100%; padding:8px; margin-bottom:15px;">
    <option value="pizza">Pizza</option>
    <option value="burgers">Burgers & Sandwiches</option>
    <option value="drinks">Drinks</option>
    <option value="chicken">Chicken</option>
</select>
        </div>
        
        <div>
            <label style="display:block; margin-bottom:5px; font-weight:600; color:#475569;">Price (₱)</label>
            <input type="number" step="0.01" name="pizza_price" placeholder="0.00" style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:6px;" required>
        </div>

        <div>
            <label style="display:block; margin-bottom:5px; font-weight:600; color:#475569;">Product Display Image</label>
            <input type="file" name="product_image" accept="image/*" style="width:100%; padding:8px; border:1px solid #cbd5e1; border-radius:6px; background: white;" required>
        </div>
        
        <button type="submit" name="add_menu_btn" style="background-color:#1e293b; color:white; padding:12px; border:none; border-radius:6px; font-weight:bold; cursor:pointer;">
            <i class="fa-solid fa-plus"></i> Add New Product
        </button>
    </form>
</div>
            
            <div class="panel-card">
                <h3><i class="fa-solid fa-list-ul"></i> Current Pricing Lists</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Product ID</th>
                            <th>Item Description Name</th>
                            <th>Category</th>
                            <th>Base Price</th>
                            <th style="text-align: center;">Action Controls</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if (mysqli_num_rows($products_result) > 0) {
                            while ($row = mysqli_fetch_assoc($products_result)) {
                                ?>
                                <tr>
                                    <td style="color: #64748b;">#<?php echo $row['id']; ?></td>
                                    <td style="font-weight: 600; color: #1e293b;"><?php echo htmlspecialchars($row['name']); ?></td>
                                    <td style="color: #475569; font-weight: 500;"><?php echo ucfirst(htmlspecialchars($row['category'])); ?></td>
                                    <td style="font-weight: 600; color: #0f172a;">₱<?php echo number_format($row['price'], 2); ?></td>
                                    <td style="text-align: center;">
                                        <a href="edit-menu.php?id=<?php echo $row['id']; ?>" style="margin-right: 15px; color: #2563eb; text-decoration: none; font-weight: 600;"><i class="fa-solid fa-pen-to-square"></i> Edit</a>
                                        <a href="delete-menu-backend.php?id=<?php echo $row['id']; ?>" onclick="return confirm('Are you sure you want to remove this item?')" style="color: #dc2626; text-decoration: none; font-weight: 600;"><i class="fa-solid fa-trash"></i> Delete</a>
                                    </td>
                                </tr>
                                <?php
                            }
                        } else {
                            echo "<tr><td colspan='5' style='text-align:center; padding: 25px; color:#64748b;'>No items found inside the menu database.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function switchView(viewName) {
            // Hide all active tab views
            document.querySelectorAll('.view-panel').forEach(panel => {
                panel.classList.remove('active-panel');
            });
            // Remove highlighting indicators from sidebar items
            document.querySelectorAll('.sidebar-menu li').forEach(li => {
                li.classList.remove('active-nav');
            });

            // Show selected view panel layout and highlight the navbar selector
            if(viewName === 'analytics') {
                document.getElementById('panel-analytics').classList.add('active-panel');
                document.getElementById('nav-analytics').classList.add('active-nav');
                document.getElementById('view-title').innerText = "Store Analytics";
            } else if(viewName === 'menu') {
                document.getElementById('panel-menu').classList.add('active-panel');
                document.getElementById('nav-menu').classList.add('active-nav');
                document.getElementById('view-title').innerText = "Price & Menu Control";
            }
        }
    </script>
</body>
</html>