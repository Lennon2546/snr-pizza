<?php
session_start();

// 1. Link your database configuration file
include 'db.php'; 

if (isset($_POST['login_btn'])) {
    
    // 2. Clean inputs to prevent basic SQL injections
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        header("Location: admin-login.php?error=Fields cannot be empty");
        exit();
    }
    if (strlen($username) < 5) {
    header("Location: admin-login.php?error=Admin not found");
    exit();
}

    // 3. Query your clean, consolidated 'admins' table
    $query = "SELECT * FROM admins WHERE username = '$username' LIMIT 1";
    $query_run = mysqli_query($conn, $query);

    if ($query_run && mysqli_num_rows($query_run) > 0) {
        $row = mysqli_fetch_assoc($query_run);
        
        // 4. Verify the password against the encrypted hash string
        if (password_verify($password, $row['password'])) {
            
            // Password is correct! Initialize admin session data
            $_SESSION['admin_auth'] = true;
            $_SESSION['admin_id'] = $row['id'];
            $_SESSION['admin_username'] = $row['username'];
            
            // Redirect straight to your admin dashboard panel
            header("Location: admin-dashboard.php");
            exit();
            
        } else {
            // Password mismatch error
            header("Location: admin-login.php?error=Incorrect password");
            exit();
        }
    } else {
        // 5. Username does not exist in your 'admins' table
        header("Location: admin-login.php?error=Admin not found");
        exit();
    }

} else {
    // Prevent unauthorized script execution direct link hits
    header("Location: admin-login.php");
    exit();
}
?>