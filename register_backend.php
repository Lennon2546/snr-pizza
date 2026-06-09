<?php
session_start();
include 'db.php'; 

if (isset($_POST['register_btn'])) {
    
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // NEW CHECK: Ensure username is at least 5 characters long
    if (strlen($username) < 5) {
        header("Location: admin-login.php?error=Username must be at least 5 characters long&mode=register");
        exit();
    }

    // 1. Check if passwords match
    if ($password !== $confirm_password) {
        header("Location: admin-login.php?error=Passwords do not match&mode=register");
        exit();
    }

    // 2. Check if username exists inside the ADMINS table
    $check_user_query = "SELECT username FROM admins WHERE username = '$username' LIMIT 1";
    $check_user_run = mysqli_query($conn, $check_user_query);

    if (mysqli_num_rows($check_user_run) > 0) {
        header("Location: admin-login.php?error=Username is already taken&mode=register");
        exit();
    }

    // 3. Hash password and insert data straight into the ADMINS table
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $insert_query = "INSERT INTO admins (username, password) VALUES ('$username', '$hashed_password')";
    $insert_run = mysqli_query($conn, $insert_query);

    if ($insert_run) {
        header("Location: admin-login.php?success=Admin registered successfully! Please log in.");
        exit();
    } else {
        header("Location: admin-login.php?error=Registration failed. Please try again.&mode=register");
        exit();
    }

} else {
    header("Location: admin-login.php");
    exit();
}
?>