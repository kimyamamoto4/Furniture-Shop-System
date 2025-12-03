<?php
// Modern login page
session_start();

// If already logged in, send to the appropriate dashboard based on role
if (!empty($_SESSION['user_id'])) {
  if (!empty($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'staff'])) {
    header('Location: admin/dashboard.php');
  } else {
    header('Location: users/dashboard.php');
  }
  exit;
}

// include database connection
require_once __DIR__ . '/config/database.php';

$errors = [];
// handle POSTed credentials
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';

  if ($email === '' || $password === '') {
    $errors[] = 'Email and password are required.';
  } else {
    try {
      $stmt = $pdo->prepare('SELECT id, username, email, password, role, first_name, last_name FROM users WHERE email = :email LIMIT 1');
      $stmt->execute(['email' => $email]);
      $user = $stmt->fetch();

      if ($user && password_verify($password, $user['password'])) {
        // Authentication success. Store minimal session data including role
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'] ?? 'user';
        // store names for personalization if available
        $_SESSION['first_name'] = $user['first_name'] ?? '';
        $_SESSION['last_name'] = $user['last_name'] ?? '';

        // Redirect based on role
        if (in_array($_SESSION['role'], ['admin', 'staff'])) {
            header('Location: admin/dashboard.php');
        } else {
            header('Location: users/dashboard.php');
        }
        exit;
      } else {
        $errors[] = 'Invalid email or password.';
      }
    } catch (Exception $e) {
      $errors[] = 'Login failed: ' . $e->getMessage();
    }
  }
}

// show optional flash messages from query params or session
$flash = '';
if (!empty($_GET['msg']) && $_GET['msg'] === 'logged_out') {
  $flash = 'You have been logged out.';
}
if (!empty($_SESSION['flash_success'])) {
  $flash = $_SESSION['flash_success'];
  unset($_SESSION['flash_success']);
}

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login — Romero Furniture</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <!-- Bootstrap CSS -->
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
    }

    .auth-left {
      background: linear-gradient(135deg, #7a4b24, #b77b50);
      color: #fff;
      padding: 3rem;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }

    .auth-left h2 {
      font-weight: 700;
      font-size: 2rem;
    }

    .auth-left p {
      opacity: 0.9;
      margin-top: 0.5rem;
    }

    .auth-right {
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

    .left-features li {
      margin-bottom: 1rem;
      font-weight: 500;
    }

    .left-features li svg {
      vertical-align: -3px;
      margin-right: 0.6rem;
      color: rgba(255,255,255,0.95);
    }

    .left-features .bi {
      vertical-align: -3px;
      margin-right: 0.6rem;
      font-size: 1.05rem;
      color: rgba(255,255,255,0.95);
    }

    .input-group-text svg {
      color: #7a4b24;
    }

    .input-group-text .bi {
      font-size: 1rem;
      color: #7a4b24;
      vertical-align: middle;
    }

    .input-group-text {
      border-radius: 0.75rem 0 0 0.75rem;
      border: 1px solid #ddd;
      background: #fff;
      padding: 0.6rem 0.75rem;
    }

    a {
      color: #7a4b24;
      text-decoration: none;
    }

    a:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-12 col-lg-10">
        <div class="row g-0 auth-card">
          <!-- Left panel -->
          <div class="col-md-6 auth-left">
            <h2>Romero Furniture</h2>
          <p class="lead">Welcome back! Ready to order furniture?</p>
            <ul class="list-unstyled left-features mt-4">
            <li class="mb-3"><i class="bi bi-box-seam" aria-hidden="true" style="margin-right:.55rem;color:rgba(255,255,255,0.95)"></i> Browse our catalog and featured collections</li>
            <li class="mb-3"><i class="bi bi-pencil-square" aria-hidden="true" style="margin-right:.55rem;color:rgba(255,255,255,0.95)"></i> Place a custom or made-to-order piece</li>
            </ul>
          </div>
          <!-- Right panel -->
          <div class="col-md-6 auth-right">
            <?php if (!empty($flash)): ?>
              <div class="alert alert-success" role="alert"><?php echo htmlspecialchars($flash); ?></div>
            <?php endif; ?>
            <?php if (!empty($errors)): ?>
              <?php foreach ($errors as $err): ?>
                <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($err); ?></div>
              <?php endforeach; ?>
            <?php endif; ?>
            <h3 class="fw-bold mb-2">Welcome Back</h3>
            <p class="text-muted mb-4">Sign in to continue</p>
            <p class="text-muted mb-4">Sign in to place orders and view order history</p>
            <form action="login.php" method="post">
              <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <div class="input-group">
                  <span class="input-group-text" id="email-addon" aria-hidden="true"><i class="bi bi-envelope"></i></span>
                  <input id="email" name="email" type="email" class="form-control" placeholder="Enter email" aria-describedby="email-addon" required>
                </div>
              </div>
              <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <div class="input-group">
                  <span class="input-group-text" id="password-addon" aria-hidden="true"><i class="bi bi-lock"></i></span>
                  <input id="password" name="password" type="password" class="form-control" placeholder="Enter password" aria-describedby="password-addon" required>
                </div>
                <div class="text-end mt-2">
                  <a href="forgot_password.php" class="small">Forgot Password?</a>
                </div>
              </div>
              <div class="d-grid mb-3">
                <button type="submit" class="btn btn-brown btn-lg">Sign In</button>
              </div>
            </form>
            <p class="small text-muted">Don’t have an account? <a href="register.php">Create one here</a></p>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
