<?php
// logout.php - destroy session and redirect to login
if (session_status() === PHP_SESSION_NONE) session_start();

// Store user ID for cart cleanup message
$loggedOutUserId = $_SESSION['user_id'] ?? null;

// clear session array
$_SESSION = array();
// destroy session cookie if set
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'], $params['secure'], $params['httponly']
    );
}
// destroy session
session_destroy();

// redirect to login page
// redirect to login with a flash message
?>
<!DOCTYPE html>
<html>
<head>
    <title>Logging out...</title>
    <script>
    // Clear user-specific cart data on logout
    (function(){
        var userId = '<?php echo $loggedOutUserId; ?>';
        if (userId && userId !== '') {
            // Note: We keep the cart data but user won't see it after logout
            // because next user will have different userId
            console.log('Logged out user: ' + userId);
        }
        // Redirect to login
        window.location.href = 'login.php?msg=logged_out';
    })();
    </script>
</head>
<body>
    <p>Logging out...</p>
</body>
</html>
<?php
exit;
