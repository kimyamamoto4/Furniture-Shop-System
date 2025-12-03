<?php
// Registration page — matches login.php style

// Start session to store temporary messages if needed
session_start();

// Include database connection
require_once __DIR__ . '/config/database.php';

// Initialize variables for form values and errors
$errors = [];
$fullname = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Collect and trim inputs
  $fullname = trim($_POST['fullname'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $phone = trim($_POST['phone'] ?? '');
  $password = $_POST['password'] ?? '';
  $password2 = $_POST['password2'] ?? '';

  // Basic validation
  if ($fullname === '') {
    $errors[] = 'Full name is required.';
  }

  if ($email === '') {
    $errors[] = 'Email is required.';
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Invalid email address.';
  }

  if ($password === '') {
    $errors[] = 'Password is required.';
  } elseif (strlen($password) < 6) {
    $errors[] = 'Password must be at least 6 characters.';
  }

  if ($password !== $password2) {
    $errors[] = 'Passwords do not match.';
  }

  // If no validation errors, proceed to check uniqueness and insert
  if (empty($errors)) {
    try {
      // Derive a username from full name + random number to ensure uniqueness
      $baseUsername = preg_replace('/[^a-z0-9]+/i', '', strtolower(strtok($fullname, ' ')));
      if ($baseUsername === '') {
        $baseUsername = 'user';
      }

      // Ensure username/email are unique
      $stmt = $pdo->prepare('SELECT COUNT(*) AS cnt FROM users WHERE email = :email');
      $stmt->execute(['email' => $email]);
      $row = $stmt->fetch();
      if ($row && $row['cnt'] > 0) {
        $errors[] = 'An account with this email already exists.';
      }

      // Try candidate usernames until an unused one is found
      $username = $baseUsername;
      $i = 0;
      while (true) {
        $stmt = $pdo->prepare('SELECT COUNT(*) AS cnt FROM users WHERE username = :username');
        $stmt->execute(['username' => $username]);
        $r = $stmt->fetch();
        if ($r && $r['cnt'] == 0) {
          break;
        }
        $i++;
        $username = $baseUsername . $i;
        // safety: after many attempts, append random suffix
        if ($i > 50) {
          $username = $baseUsername . '_' . bin2hex(random_bytes(4));
          break;
        }
      }

      if (empty($errors)) {
        // Hash the password securely
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        // Optional: split fullname into first and last
        $names = preg_split('/\s+/', $fullname, 2);
        $first_name = $names[0] ?? null;
        $last_name = $names[1] ?? null;

        // Insert the new user
        $insert = $pdo->prepare('INSERT INTO users (username, email, password, role, first_name, last_name, phone) VALUES (:username, :email, :password, :role, :first_name, :last_name, :phone)');
        $insert->execute([
          'username' => $username,
          'email' => $email,
          'password' => $passwordHash,
          'role' => 'user',
          'first_name' => $first_name,
          'last_name' => $last_name,
          'phone' => $phone,
        ]);

        // On success, redirect to login page with optional message
        $_SESSION['flash_success'] = 'Account created successfully. Please sign in.';
        header('Location: login.php');
        exit;
      }
    } catch (Exception $e) {
      // Log error in production; show generic message here
      $errors[] = 'Registration failed: ' . $e->getMessage();
    }
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Register — Romero Furniture</title>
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
      padding: 3rem 0;
    }

    .auth-card {
      border-radius: 1.5rem;
      box-shadow: 0 20px 80px rgba(0, 0, 0, 0.12);
      overflow: hidden;
      background: #fff;
      max-width: 1200px;
      margin: 0 auto;
    }

    .auth-left {
      background: linear-gradient(135deg, #7a4b24, #b77b50);
      color: #fff;
      padding: 5.5rem 4rem;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }

    .auth-left h2 {
      font-weight: 800;
      font-size: 2.6rem;
      margin-bottom: 0.5rem;
    }

    .auth-left p {
      opacity: 0.95;
      margin-top: 0.6rem;
      font-size: 1.05rem;
    }

    .auth-right {
      padding: 4.5rem 4rem;
    }

    .form-control {
      border-radius: 1rem;
      padding: 1.2rem 1.2rem;
      border: 1px solid #eee;
      font-size: 1.02rem;
    }

    .btn-brown {
      background: linear-gradient(135deg, #7a4b24, #b77b50);
      border: none;
      border-radius: 1rem;
      font-weight: 700;
      padding: 1.15rem 1.25rem;
      transition: all 0.25s ease;
      color: #fff;
      font-size: 1.05rem;
    }

    .btn-brown:hover {
      background: linear-gradient(135deg, #b77b50, #7a4b24);
      transform: translateY(-3px);
    }

    .left-features li {
      margin-bottom: 1.2rem;
      font-weight: 600;
      font-size: 1rem;
    }

    .left-features li svg {
      vertical-align: -4px;
      margin-right: 0.8rem;
      color: rgba(255,255,255,0.95);
    }

    .left-features .bi {
      vertical-align: -4px;
      margin-right: 0.8rem;
      font-size: 1.15rem;
      color: rgba(255,255,255,0.95);
    }

    .input-group-text svg {
      color: #7a4b24;
    }

    .input-group-text .bi {
      font-size: 1.1rem;
      color: #7a4b24;
      vertical-align: middle;
    }

    .input-group-text {
      border-radius: 1rem 0 0 1rem;
      border: 1px solid #eee;
      background: #fff;
      padding: 0.9rem 1rem;
    }

    a {
      color: #7a4b24;
      text-decoration: none;
      font-weight: 600;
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
            <p class="lead">Create an account to order furniture</p>
            <ul class="list-unstyled left-features mt-4">
              <li class="mb-3"><i class="bi bi-box-seam" aria-hidden="true" style="margin-right:.55rem;color:rgba(255,255,255,0.95)"></i> Browse our catalog and featured collections</li>
              <li class="mb-3"><i class="bi bi-person-plus" aria-hidden="true" style="margin-right:.55rem;color:rgba(255,255,255,0.95)"></i> Create an account for faster checkout</li>
            </ul>
          </div>
          <!-- Right panel -->
          <div class="col-md-6 auth-right">
            <h3 class="fw-bold mb-2">Create Account</h3>
            <p class="text-muted mb-4">Fill in your details to get started</p>
            <?php if (!empty($errors)): ?>
              <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                  <?php foreach ($errors as $err): ?>
                    <li><?php echo htmlspecialchars($err); ?></li>
                  <?php endforeach; ?>
                </ul>
              </div>
            <?php endif; ?>

            <form action="register.php" method="post">
              <div class="row">
                <div class="col-12 mb-3">
                  <label for="fullname" class="form-label">Full Name</label>
                  <input id="fullname" name="fullname" type="text" class="form-control" placeholder="John Doe" required value="<?php echo htmlspecialchars($fullname); ?>">
                </div>
                <div class="col-12 mb-3">
                  <label for="email" class="form-label">Email</label>
                  <div class="input-group">
                    <span class="input-group-text" id="email-addon" aria-hidden="true"><i class="bi bi-envelope"></i></span>
                    <input id="email" name="email" type="email" class="form-control" placeholder="Enter email" aria-describedby="email-addon" required value="<?php echo htmlspecialchars($email); ?>">
                  </div>
                </div>
                <div class="col-12 mb-3">
                  <label for="phone" class="form-label">Phone</label>
                  <div class="input-group">
                    <span class="input-group-text" id="phone-addon" aria-hidden="true"><i class="bi bi-telephone"></i></span>
                    <input id="phone" name="phone" type="text" class="form-control" placeholder="0917xxxxxxx" aria-describedby="phone-addon" value="<?php echo htmlspecialchars($phone); ?>">
                  </div>
                </div>
                <div class="col-12 mb-3">
                  <label for="password" class="form-label">Password</label>
                  <div class="input-group">
                    <span class="input-group-text" id="password-addon" aria-hidden="true"><i class="bi bi-lock"></i></span>
                    <input id="password" name="password" type="password" class="form-control" placeholder="Create password" aria-describedby="password-addon" required>
                  </div>
                </div>
                <div class="col-12 mb-3">
                  <label for="password2" class="form-label">Confirm Password</label>
                  <div class="input-group">
                    <span class="input-group-text" id="password2-addon" aria-hidden="true"><i class="bi bi-lock-fill"></i></span>
                    <input id="password2" name="password2" type="password" class="form-control" placeholder="Confirm password" aria-describedby="password2-addon" required>
                  </div>
                </div>
              </div>
              <div class="d-grid mb-3">
                <button type="submit" class="btn btn-brown btn-lg">Create Account</button>
              </div>
            </form>
            <p class="small text-muted">Already have an account? <a href="login.php">Sign in here</a></p>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
