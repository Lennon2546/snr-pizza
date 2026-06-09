<?php
require_once 'db.php';

// Helper function to safely render elements from a specific database category
function renderCategoryItems($conn, $categoryName) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE category = ?");
    $stmt->bind_param("s", $categoryName);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            echo '<div class="food-box">';
                
                // 1. Image
                echo '<img src="' . htmlspecialchars($row['image']) . '" alt="' . htmlspecialchars($row['name']) . '" class="food-img">';
                
                // 2. Title
                echo '<h2 class="food-title">' . htmlspecialchars($row['name']) . '</h2>';
                
                // 3. Price Label
                echo '<span class="food-price">₱' . number_format($row['price'], 2) . '</span>';
                
                // 4. Cart Icon (UPDATED: Added hidden data attributes so menu.js doesn't break)
                echo '<i class="bx bx-shopping-bag add-cart" 
                         data-id="' . $row['id'] . '" 
                         data-name="' . htmlspecialchars($row['name']) . '" 
                         data-price="' . $row['price'] . '" 
                         data-image="' . htmlspecialchars($row['image']) . '"></i>';
                
            echo '</div>';
        }
    } else {
        echo '<p style="padding: 20px; color: #888;">No items available in this section.</p>';
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>S&R Pizza Menu</title>
    <link rel="shortcut icon" href="earth.png" type="image/x-icon">
    <link rel="stylesheet" href="menu.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Castoro+Titling&family=Cinzel&family=Poltawski+Nowy&family=Zeyada&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
</head>
<body>
     
<header>
    <nav>
        <div class="navs container">
            <a href="index.html" class="logo"><img src="slogos.png" alt="Logo"></a>
            <div class="nav-links" id="navLinks">
                <ul>
                    <li><a href="#pizza">18" Pizzas</a></li> 
                    <li><a href="#burger">Burgers & <br>Sandwiches</a></li> 
                    <li><a href="#drinks">Drinks</a></li>
                    <li><a href="#chicken">Chicken</a></li>
                    <i class='bx bxs-shopping-bags' id="cart-icon"></i>
                </ul>
            </div>
        </div>
    </nav>
    
    <div class="cart">
        <h2 class="cart-title">Your Order</h2>
        <div class="cart-content"></div>
        <div class="total">
            <div class="total-title">Total</div>
            <div class="total-price">₱0</div>
        </div>
        <button type="button" class="btn-buy">BUY NOW</button>
        <i class='bx bx-x' id="close-cart"></i>
    </div>
</header>

<section class="pizza container" id="pizza">
    <h2 class="section-title">Pizza!</h2>
    <div class="menu-food">
        <?php renderCategoryItems($conn, 'pizza'); ?>
    </div>
</section>

<section class="burger container" id="burger">
    <h2 class="section-title">Burgers & Sandwiches!</h2>
    <div class="menu-food">
        <?php renderCategoryItems($conn, 'burger'); ?>
    </div>
</section>

<section class="drinks container" id="drinks">
    <h2 class="section-title">Drinks!</h2>
    <div class="menu-food">
        <?php renderCategoryItems($conn, 'drinks'); ?>
    </div>
</section>

<section class="chicken container" id="chicken">
    <h2 class="section-title">Chicken!</h2>
    <div class="menu-food">
        <?php renderCategoryItems($conn, 'chicken'); ?>
    </div>
</section>

<section class="footer">
    <br>
    <h4>About us</h4>
    <p>S&R New York Style Pizza Restaurant is located inside the S&R Membership Shopping warehouse and now has branches in various malls throughout the Philippines...</p>
    <div class="icons">
        <a href="https://www.facebook.com/snrpizzaofficial" target="_blank" rel="noopener noreferrer" class="fa fa-facebook"></a>
        <a href="https://www.instagram.com/snrpizzaofficial/" target="_blank" rel="noopener noreferrer" class="fa fa-instagram"></a>
    </div>
    <p><i class='fa fa-copyright'></i> 2023 S&R New York Style Pizza, All rights reserved.</p>
    <br>
</section>

<script src="menu.js"></script>
<div id="payment-modal" class="payment-modal">
    <div class="modal-content">
        <span class="close-modal" id="close-payment-modal">&times;</span>
        <h2>Select Payment Method</h2>
        <p class="modal-sub">Please choose how you would like to pay for your order:</p>
        
        <div class="payment-options">
            <label class="payment-option-card">
                <input type="radio" name="payment_method" value="COD" checked>
                <div class="option-detail">
                    <i class='bx bx-money-withdraw'></i>
                    <span>Cash on Delivery (COD)</span>
                </div>
            </label>

            <label class="payment-option-card">
                <input type="radio" name="payment_method" value="GCash">
                <div class="option-detail">
                    <i class='bx bx-credit-card-front'></i>
                    <span>GCash / Digital Wallet</span>
                </div>
            </label>
        </div>

        <button type="button" id="confirm-payment-btn" class="btn-confirm-pay">CONFIRM ORDER</button>
    </div>
</div>
</body>
</html>