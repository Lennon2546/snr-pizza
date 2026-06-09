<?php
session_start();
include 'db.php';

$error = '';

// Check if the form was submitted
if (isset($_POST['login_btn'])) {
    // Escape string values to protect against SQL injections
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $password = trim($_POST['password']);

    if (!empty($username) && !empty($password)) {
        // Query to find the admin user account
        $query = "SELECT * FROM admins WHERE username = '$username' LIMIT 1";
        $result = mysqli_query($conn, $query);

        if ($result && mysqli_num_rows($result) > 0) {
            $admin_data = mysqli_fetch_assoc($result);
            
            // Verify the encrypted database hash against the typed plain text password
            if (password_verify($password, $admin_data['password'])) {
                
                // CRITICAL AUTHENTICATION KEYS SET HERE:
                $_SESSION['admin_auth'] = true;
                $_SESSION['username'] = $admin_data['username']; // Saves username for the dashboard welcome msg!
                
                header("Location: admin-dashboard.php");
                exit();
            } else {
                $error = "Invalid password entry. Please try again.";
            }
        } else {
            $error = "Admin account username does not exist.";
        }
    } else {
        $error = "Please fill out all login fields.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>S&R Pizza - Admin Portal</title>
    <link rel="icon" type="image/png" href="earth.png">
    
    <link rel="stylesheet" href="menu.css">
    <link rel="stylesheet" href="admin-login.css">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Castoro+Titling&display=swap" rel="stylesheet">
    
    <style>
        /* Hidden class to smoothly toggle the forms */
        .hidden-form {
            display: none !important;
        }
        .toggle-link {
            color: #4057E2;
            text-decoration: none;
            font-weight: bold;
            cursor: pointer;
        }
        .toggle-link:hover {
            text-decoration: underline;
        }
        .form-footer {
            text-align: center;
            font-family: Arial, sans-serif;
            font-size: 13px;
            margin-top: 20px;
            color: #555;
        }
        .error {
            background-color: #ffe0e3;
            color: #dc2626;
            padding: 10px;
            border-radius: 6px;
            text-align: center;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 15px;
            border: 1px solid #fca5a5;
        }
    </style>
</head>
<body>

<section class="header">
    <nav>
        <a href="index.html" class="logo"><img src="slogos.png" alt="S&R Logo"></a>
        <div class="nav-links" id="navLinks">
            <ul>
                <li><a href="menu.php">MENU</a></li> 
                <li><a href="contact.html#about">CONTACT</a></li> 
                <li><a href="admin-login.php">ADMIN</a></li>
            </ul>
        </div>
    </nav>

    <div class="login-box">
        <h2 id="form-title">Admin Login</h2>
        
        <?php if (!empty($error)): ?>
            <p class="error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
        <?php if (isset($_GET['error'])): ?>
            <p class="error"><?php echo htmlspecialchars($_GET['error']); ?></p>
        <?php endif; ?>
        <?php if (isset($_GET['success'])): ?>
            <p class="error" style="color: #15803d; background-color: #dcfce7; border-color: #bbf7d0;"><?php echo htmlspecialchars($_GET['success']); ?></p>
        <?php endif; ?>

        <form id="loginForm" action="admin-login.php" method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" name="login_btn">LOGIN</button>
            
            <p class="form-footer">
                Don't have an account? <span class="toggle-link" onclick="toggleForm('register')">Register here</span>
            </p>
        </form>

        <form id="registerForm" class="hidden-form" action="register_backend.php" method="POST">
            <input type="text" name="username" placeholder="Choose Username" minlength="5" required>
            <input type="password" name="password" placeholder="Create Password" required>
            <input type="password" name="confirm_password" placeholder="Confirm Password" required>
            <button type="submit" name="register_btn">REGISTER</button>
            
            <p class="form-footer">
                Already have an account? <span class="toggle-link" onclick="toggleForm('login')">Login here</span>
            </p>
        </form>
    </div>
</section>

<script>
function toggleForm(formType) {
    const loginForm = document.getElementById('loginForm');
    const registerForm = document.getElementById('registerForm');
    const formTitle = document.getElementById('form-title');

    if (formType === 'register') {
        loginForm.classList.add('hidden-form');
        registerForm.classList.remove('hidden-form');
        formTitle.innerText = "Register Admin";
        localStorage.setItem('activeForm', 'register');
    } else {
        registerForm.classList.add('hidden-form');
        loginForm.classList.remove('hidden-form');
        formTitle.innerText = "Admin Login";
        localStorage.setItem('activeForm', 'login');
    }
}

// ==========================================
// PAGE INITIALIZATION RUN-TIME LOGIC
// ==========================================

const urlParams = new URLSearchParams(window.location.search);
if (urlParams.get('mode') === 'register') {
    toggleForm('register');
} else {
    const savedForm = localStorage.getItem('activeForm');
    if (savedForm === 'register') {
        toggleForm('register');
    } else {
        toggleForm('login');
    }
}

// URL Sweeper (Leaves URL parameters available to JS before execution, then cleans it)
if (window.history.replaceState && window.location.search.length > 0) {
    setTimeout(() => {
        const baseUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
        window.history.replaceState(null, '', baseUrl);
    }, 100);
}
</script>

</body>
</html>