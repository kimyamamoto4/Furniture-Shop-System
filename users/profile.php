<?php
session_start();

// set current page and page header for shared layout
$current = basename($_SERVER['PHP_SELF']);
$page_title = 'Profile Settings';
$page_subtitle = 'Update your account details and change your password.';

require_once __DIR__ . '/include/layout.php';
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in
if (empty($_SESSION['user_id'])) {
    echo '<div class="container"><div class="card-stub"><h5>Please login to view your profile.</h5></div></div>';
    layout_footer();
    exit;
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Get user data from database
$user = null;
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
} catch (Exception $e) {
    $error = "Error loading profile: " . $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        
        try {
            $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, phone = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$first_name, $last_name, $phone, $user_id]);
            
            // Update session data
            $_SESSION['first_name'] = $first_name;
            $_SESSION['last_name'] = $last_name;
            
            $message = "Profile updated successfully!";
            
            // Refresh user data
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            
        } catch (Exception $e) {
            $error = "Error updating profile: " . $e->getMessage();
        }
    } elseif ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (empty($current_password) || empty($new_password)) {
            $error = "All password fields are required.";
        } elseif ($new_password !== $confirm_password) {
            $error = "New passwords do not match.";
        } elseif (strlen($new_password) < 6) {
            $error = "New password must be at least 6 characters long.";
        } else {
            try {
                // Verify current password
                if (password_verify($current_password, $user['password'])) {
                    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$new_hash, $user_id]);
                    $message = "Password changed successfully!";
                } else {
                    $error = "Current password is incorrect.";
                }
            } catch (Exception $e) {
                $error = "Error changing password: " . $e->getMessage();
            }
        }
    }
}
?>

<div class="container">
  <div class="user-dashboard">
    <section class="ud-content">
      <div class="ud-hero">
        <div class="section-inner">
          
          <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
          <?php endif; ?>
          
          <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
          <?php endif; ?>

          <div class="row">
            <!-- Profile Information -->
            <div class="col-md-6">
              <div class="card-stub">
                <h5>Profile Information</h5>
                <form method="post">
                  <input type="hidden" name="action" value="update_profile">
                  <div class="form-group">
                    <label>Email</label>
                    <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" disabled>
                    <small class="text-muted">Email cannot be changed</small>
                  </div>
                  <div class="form-group">
                    <label>Username</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>" disabled>
                    <small class="text-muted">Username cannot be changed</small>
                  </div>
                  <div class="row">
                    <div class="col-md-6">
                      <div class="form-group">
                        <label>First Name</label>
                        <input type="text" name="first_name" class="form-control" value="<?php echo htmlspecialchars($user['first_name'] ?? ''); ?>" placeholder="Enter first name">
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="last_name" class="form-control" value="<?php echo htmlspecialchars($user['last_name'] ?? ''); ?>" placeholder="Enter last name">
                      </div>
                    </div>
                  </div>
                  <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="09XX XXX XXXX">
                  </div>
                  <button type="submit" class="btn btn-primary">Update Profile</button>
                </form>
              </div>
            </div>

            <!-- Change Password -->
            <div class="col-md-6">
              <div class="card-stub">
                <h5>Change Password</h5>
                <form method="post">
                  <input type="hidden" name="action" value="change_password">
                  <div class="form-group">
                    <label>Current Password</label>
                    <input type="password" name="current_password" class="form-control" required>
                  </div>
                  <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" class="form-control" required minlength="6">
                    <small class="text-muted">At least 6 characters</small>
                  </div>
                  <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                  </div>
                  <button type="submit" class="btn btn-warning">Change Password</button>
                </form>
              </div>
            </div>
          </div>

          <!-- Account Information -->
          <div class="row mt-4">
            <div class="col-12">
              <div class="card-stub">
                <h5>Account Information</h5>
                <div class="row">
                  <div class="col-md-6">
                    <p><strong>Member Since:</strong> <?php echo date('M j, Y', strtotime($user['created_at'] ?? 'now')); ?></p>
                    <p><strong>Role:</strong> <?php echo ucfirst($user['role'] ?? 'user'); ?></p>
                  </div>
                  <div class="col-md-6">
                    <p><strong>Last Updated:</strong> <?php echo date('M j, Y g:i A', strtotime($user['updated_at'] ?? 'now')); ?></p>
                    <?php if (!empty($user['last_login'])): ?>
                      <p><strong>Last Login:</strong> <?php echo date('M j, Y g:i A', strtotime($user['last_login'])); ?></p>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>
          </div>

        </div>
      </div>
    </section>
  </div>
</div>

<?php
if (function_exists('layout_footer')) {
    layout_footer();
}
?>
