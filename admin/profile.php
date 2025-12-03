<?php
// admin/profile.php - edit admin profile
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'staff'])) {
    header('Location: ../users/dashboard.php'); exit;
}

$page_title = 'Profile Settings';
$page_subtitle = 'Edit your account details';
require_once __DIR__ . '/../users/include/layout.php';
require_once __DIR__ . '/../config/database.php';

$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $first = trim($_POST['first_name'] ?? '');
        $last = trim($_POST['last_name'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $confirm_password = trim($_POST['confirm_password'] ?? '');

        // Validate required fields
        if (empty($username) || empty($email)) {
            throw new Exception('Username and email are required.');
        }

        // Validate password if provided
        if (!empty($password)) {
            if (strlen($password) < 6) {
                throw new Exception('Password must be at least 6 characters long.');
            }
            if ($password !== $confirm_password) {
                throw new Exception('Passwords do not match.');
            }
        }

        // Update user in database
        if (!empty($password)) {
            // Update with new password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, first_name = ?, last_name = ?, password = ? WHERE id = ?");
            $stmt->execute([$username, $email, $first, $last, $hashedPassword, $_SESSION['user_id']]);
        } else {
            // Update without changing password
            $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, first_name = ?, last_name = ? WHERE id = ?");
            $stmt->execute([$username, $email, $first, $last, $_SESSION['user_id']]);
        }

        // Update session
        $_SESSION['username'] = $username;
        $_SESSION['email'] = $email;
        $_SESSION['first_name'] = $first;
        $_SESSION['last_name'] = $last;

        // Handle avatar upload
        if (!empty($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $tmp = $_FILES['avatar']['tmp_name'];
            $orig = basename($_FILES['avatar']['name']);
            $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (!in_array($ext, $allowed)) {
                throw new Exception('Invalid image format. Only JPG, PNG, and GIF are allowed.');
            }
            
            $safe = preg_replace('/[^a-z0-9\-_.]/i','-', pathinfo($orig, PATHINFO_FILENAME));
            $newName = $safe . '-' . time() . '.' . $ext;
            $destDir = __DIR__ . '/../assets/images/';
            if (!is_dir($destDir)) mkdir($destDir, 0755, true);
            
            if (move_uploaded_file($tmp, $destDir . $newName)) {
                // Update avatar in database
                $stmt = $pdo->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
                $stmt->execute([$newName, $_SESSION['user_id']]);
                $_SESSION['avatar'] = $newName;
                $msg = 'Profile and avatar updated successfully!';
            } else {
                $msg = 'Profile updated, but avatar upload failed.';
            }
        } else {
            $msg = 'Profile updated successfully!';
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Load user data from database
$username = '';
$email = '';
$first = '';
$last = '';
$avatar = '';

try {
    $stmt = $pdo->prepare("SELECT username, email, first_name, last_name, profile_image FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if ($user) {
        $username = $user['username'];
        $email = $user['email'];
        $first = $user['first_name'] ?? '';
        $last = $user['last_name'] ?? '';
        $avatar = $user['profile_image'] ?? '';
    }
} catch (Exception $e) {
    error_log("Error loading user profile: " . $e->getMessage());
}

?>
<div class="container-fluid">
    <div class="card-stub">
        <?php if ($msg): ?>
            <div class="alert alert-success" role="alert"><?php echo htmlspecialchars($msg); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" id="adminProfileForm">
            <div class="form-row" style="display:flex;gap:12px;flex-wrap:wrap">
                <div style="flex:1;min-width:260px">
                    <label>Username</label>
                    <input class="form-control" name="username" value="<?php echo htmlspecialchars($username); ?>">
                </div>
                <div style="width:180px">
                    <label>First Name</label>
                    <input class="form-control" name="first_name" value="<?php echo htmlspecialchars($first); ?>">
                </div>
                <div style="width:180px">
                    <label>Last Name</label>
                    <input class="form-control" name="last_name" value="<?php echo htmlspecialchars($last); ?>">
                </div>
                <div style="width:260px">
                    <label>Email</label>
                    <input class="form-control" name="email" value="<?php echo htmlspecialchars($email); ?>">
                </div>
            </div>

            <div style="margin-top:12px;display:flex;gap:12px;align-items:flex-start">
                <div style="width:140px;flex:0 0 140px">
                    <label class="d-block">Avatar</label>
                    <div style="width:120px;height:120px;border:1px solid #eee;border-radius:6px;overflow:hidden;display:flex;align-items:center;justify-content:center;background:#fff">
                        <?php if ($avatar): ?>
                            <img id="avatarPreview" src="<?php echo htmlspecialchars($basePath . '/../assets/images/' . $avatar); ?>" style="max-width:100%;max-height:100%">
                        <?php else: ?>
                            <div id="avatarPreviewPlaceholder" class="text-muted small">No avatar</div>
                        <?php endif; ?>
                    </div>
                </div>
                <div style="flex:1">
                    <label>Change Avatar</label>
                    <input type="file" name="avatar" id="avatarInput" accept="image/*" class="form-control">
                    <small class="form-text text-muted">PNG/JPG preferred. Max 2MB recommended.</small>

                    <div style="margin-top:16px">
                        <h5 class="mb-3">Change Password</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <label>New Password (optional)</label>
                                <input class="form-control" type="password" name="password" id="password" placeholder="Leave blank to keep current">
                                <small class="form-text text-muted">At least 6 characters</small>
                            </div>
                            <div class="col-md-6">
                                <label>Confirm New Password</label>
                                <input class="form-control" type="password" name="confirm_password" id="confirm_password" placeholder="Re-enter new password">
                            </div>
                        </div>
                    </div>

                    <div style="margin-top:16px;text-align:right">
                        <button class="btn btn-secondary" type="reset">Reset</button>
                        <button class="btn btn-primary" type="submit">Save Changes</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
// preview avatar
(function(){
    var inp = document.getElementById('avatarInput');
    var prev = document.getElementById('avatarPreview');
    var placeholder = document.getElementById('avatarPreviewPlaceholder');
    if (inp) inp.addEventListener('change', function(){
        var f = this.files && this.files[0];
        if (f) {
            var r = new FileReader();
            r.onload = function(e){
                if (!prev) {
                    var img = document.createElement('img'); img.id='avatarPreview'; img.style.maxWidth='100%'; img.style.maxHeight='100%';
                    var cont = placeholder ? placeholder.parentNode : null;
                    if (cont) cont.innerHTML=''; cont && cont.appendChild(img);
                    prev = document.getElementById('avatarPreview');
                }
                prev.src = e.target.result; if (placeholder) placeholder.style.display='none';
            };
            r.readAsDataURL(f);
        }
    });
})();

// Validate password match
document.getElementById('adminProfileForm').addEventListener('submit', function(e) {
    var password = document.getElementById('password').value;
    var confirmPassword = document.getElementById('confirm_password').value;
    
    // Only validate if user entered a password
    if (password || confirmPassword) {
        if (password.length < 6) {
            e.preventDefault();
            alert('Password must be at least 6 characters long.');
            return false;
        }
        
        if (password !== confirmPassword) {
            e.preventDefault();
            alert('Passwords do not match. Please make sure both password fields are identical.');
            document.getElementById('confirm_password').focus();
            return false;
        }
    }
});

// Clear confirm password when password is cleared
document.getElementById('password').addEventListener('input', function() {
    if (this.value === '') {
        document.getElementById('confirm_password').value = '';
    }
});
</script>

<?php layout_footer();

?>
