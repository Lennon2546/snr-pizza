<?php
session_start();

// Destroy all active session logs completely
unset($_SESSION['admin_auth']);
unset($_SESSION['admin_id']);
unset($_SESSION['admin_username']);
session_destroy();

// Redirect back cleanly to the login landing grid
header("Location: admin-login.php?success=Logged out successfully");
exit();
?>