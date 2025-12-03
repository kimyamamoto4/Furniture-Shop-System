<?php
// Forgot Password page
session_start();

require_once __DIR__ . '/config/database.php';

$message = '';
$error = '';
$newPassword = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = 'Please enter your email address.';
    } else {
        try {
            // Check if email exists
            $stmt = $pdo->prepare('SELECT id, username FROM users WHERE email = :email LIMIT 1');
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Generate a temporary password (8 characters)
                $newPassword = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 8);
                
                // Hash the new password
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                
                // Update the password in database
                $stmt = $pdo->prepare('UPDATE users SET password = :password WHERE id = :id');
                $stmt->execute([
                    'password' => $hashedPassword,
                    'id' => $user['id']
                ]);
                
                $message = 'Password reset successful! Your temporary password is: <strong>' . htmlspecialchars($newPassword) . '</strong><br>Please save this password and change it after logging in.';
                
                // In a production environment, you would send this via email instead of displaying it
                // For now, we'll display it on screen
                
            } else {
                $error = 'No account found with that email address.';
            }
        } catch (Exception $e) {
            $error = 'An error occurred. Please try again later.';
            error_log("Forgot password error: " . $e->getMessage());
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Forgot Password — Romero Furniture</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      font-family: 'Inter', sans-serif;
      background: linear-gradient(135deg, #f5f5f5, #e6e6e6);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .auth-card {
      border-radius: 1.5rem;
      box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
      overflow: hidden;
      background: #fff;
      max-width: 500px;
      width: 100%;
    }

    .auth-content {
      padding: 3rem;
    }

    .form-control {
      border-radius: 0.75rem;
      padding: 0.9rem 1rem;
      border: 1px solid #ddd;
    }

    .btn-brown {
      background: linear-gradient(135deg, #7a4b24, #b77b50);
      border: none;
      border-radius: 0.75rem;
      font-weight: 600;
      padding: 0.9rem;
      transition: all 0.3s ease;
      color: #fff;
    }

    .btn-brown:hover {
      background: linear-gradient(135deg, #b77b50, #7a4b24);
      transform: translateY(-2px);
    }

    .input-group-text {
      border-radius: 0.75rem 0 0 0.75rem;
      border: 1px solid #ddd;
      background: #fff;
      padding: 0.6rem 0.75rem;
    }

    .input-group-text .bi {
      font-size: 1rem;
      color: #7a4b24;
      vertical-align: middle;
    }

    a {
      color: #7a4b24;
      text-decoration: none;
    }

    a:hover {
      text-decoration: underline;
    }

    .password-box {
      background: #f8f9fa;
      border: 2px solid #28a745;
      border-radius: 0.75rem;
      padding: 1rem;
      margin: 1rem 0;
      text-align: center;
    }

    .password-box strong {
      font-size: 1.5rem;
      color: #28a745;
      font-family: monospace;
      letter-spacing: 2px;
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="row justify-content-center align-items-center min-vh-100">
      <div class="col-12 col-md-8 col-lg-6">
        <div class="auth-card">
          <div class="auth-content">
            <div class="text-center mb-4">
              <i class="bi bi-lock-fill" style="font-size: 3rem; color: #7a4b24;"></i>
              <h3 class="fw-bold mt-3 mb-2">Forgot Password?</h3>
              <p class="text-muted">Enter your email to reset your password</p>
            </div>

            <?php if (!empty($message)): ?>
              <div class="alert alert-success" role="alert">
                <?php echo $message; ?>
              </div>
              <?php if (!empty($newPassword)): ?>
                <div class="password-box">
                  <p class="mb-2">Your new temporary password:</p>
                  <strong><?php echo htmlspecialchars($newPassword); ?></strong>
                  <p class="small text-muted mt-2 mb-0">Please save this password and log in to change it.</p>
                </div>
              <?php endif; ?>
              <div class="d-grid mt-3">
                <a href="login.php" class="btn btn-brown btn-lg">Go to Login</a>
              </div>
            <?php else: ?>
              <?php if (!empty($error)): ?>
                <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error); ?></div>
              <?php endif; ?>

              <form action="forgot_password.php" method="post">
                <div class="mb-3">
                  <label for="email" class="form-label">Email Address</label>
                  <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input id="email" name="email" type="email" class="form-control" placeholder="Enter your email" required>
                  </div>
                  <small class="form-text text-muted">We'll generate a temporary password for you.</small>
                </div>

                <div class="d-grid mb-3">
                  <button type="submit" class="btn btn-brown btn-lg">Reset Password</button>
                </div>
              </form>

              <div class="text-center">
                <a href="login.php" class="small"><i class="bi bi-arrow-left"></i> Back to Login</a>
              </div>
            <?php endif; ?>

            <?php if (empty($message)): ?>
              <hr class="my-4">
              <p class="small text-muted text-center mb-0">
                <i class="bi bi-info-circle"></i> Don't have an account? <a href="register.php">Register here</a>
              </p>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
