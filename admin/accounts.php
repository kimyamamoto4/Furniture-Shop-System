<?php
// admin/accounts.php - list user accounts for admin ONLY (staff cannot access)
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    // Staff and regular users cannot access accounts page
    if (($_SESSION['role'] ?? '') === 'staff') {
        header('Location: dashboard.php'); // Redirect staff to admin dashboard
    } else {
        header('Location: ../users/dashboard.php'); // Redirect regular users
    }
    exit;
}

$page_title = 'Accounts';
$page_subtitle = 'Manage user accounts';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../users/include/layout.php';

// Load users from database
$users = [];
try {
    $stmt = $pdo->query("SELECT id, username, email, first_name, last_name, role, created_at, profile_image 
                         FROM users 
                         WHERE role IN ('user', 'staff') 
                         ORDER BY created_at DESC");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log("Error loading users: " . $e->getMessage());
}

?>
<div class="container-fluid">
    <div class="card-stub">
        <div style="display:flex;justify-content:flex-start;align-items:center;margin-bottom:12px">
            <h3 style="margin:0">User Accounts</h3>
        </div>

        <div style="overflow:auto">
            <table class="table table-striped table-hover table-bordered">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="7" class="text-center" style="padding:40px">
                            <div style="opacity:.9">
                                <h5 style="margin-bottom:8px">No customer accounts</h5>
                                <p class="text-muted" style="margin:0">There are no user accounts yet.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($u['id']); ?></strong></td>
                            <td><?php echo htmlspecialchars($u['username'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars(trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''))); ?></td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $u['role'] === 'staff' ? 'info' : 'secondary'; ?>">
                                    <?php echo strtoupper($u['role'] ?? 'user'); ?>
                                </span>
                            </td>
                            <td>
                                <small><?php echo date('M d, Y', strtotime($u['created_at'])); ?></small>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-warning js-archive-user" 
                                        data-id="<?php echo htmlspecialchars($u['id']); ?>"
                                        data-username="<?php echo htmlspecialchars($u['username']); ?>"
                                        title="Archive User">
                                    <i class="fa fa-archive"></i> Archive
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php layout_footer(); ?>

<script>
$(document).ready(function() {
    // Archive user
    $(document).on('click', '.js-archive-user', function() {
        var userId = $(this).data('id');
        var username = $(this).data('username');
        
        if (!confirm('Archive user "' + username + '"?\n\nThis will disable their account and hide them from the accounts list.')) return;
        
        var row = $(this).closest('tr');
        
        $.post('archive_user.php', {
            user_id: userId
        }, function(res) {
            if (res.success) {
                row.fadeOut(400, function() {
                    $(this).remove();
                });
                alert('User archived successfully');
            } else {
                alert('Failed to archive user: ' + (res.message || res.error || 'Unknown error'));
            }
        }, 'json').fail(function() {
            alert('Network error while archiving user.');
        });
    });
});
</script>
