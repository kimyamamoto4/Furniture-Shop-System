<?php
// admin/inventory.php - SIMPLE Product Inventory Management
session_start();
if (empty($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'staff'])) {
    header('Location: ../users/dashboard.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';

$page_title = 'Inventory Management';
$page_subtitle = 'Manage products - Create, Read, Update, Delete';
$page_actions = '<button id="addBtn" class="btn btn-primary btn-sm"><i class="fa fa-plus"></i> Add Product</button>';
$current = 'inventory.php';
require_once __DIR__ . '/../users/include/layout.php';

// Load products from database
$products = [];
$categories = [];
try {
    // Only show products that are not archived (status != 'inactive')
    $stmt = $pdo->query("SELECT * FROM products WHERE status <> 'inactive' ORDER BY created_at DESC");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->query("SELECT DISTINCT category FROM products WHERE status <> 'inactive' ORDER BY category");
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    error_log("Error: " . $e->getMessage());
}
?>

<div class="container-fluid">
    <div class="card-stub">
        <div id="msg" class="alert" style="display:none"></div>

        <!-- Filters -->
        <div class="mb-3 p-3" style="background:#f8fafb;border-radius:6px">
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <input id="search" class="form-control" placeholder="Search..." style="flex:1;min-width:200px">
                <select id="catFilter" class="form-control" style="width:180px">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Table -->
        <table class="table table-striped table-hover">
            <thead class="thead-dark">
                <tr>
                    <th style="width:70px">Image</th>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <th style="width:120px">Actions</th>
                </tr>
            </thead>
            <tbody id="tbody">
                <?php foreach ($products as $p):
                    $stock = (int)$p['stock'];
                    $min = (int)$p['min_stock'];
                    $badge = $stock <= 0 ? 'danger' : ($stock <= $min ? 'warning' : 'success');
                    $status = $stock <= 0 ? 'OUT' : ($stock <= $min ? 'LOW' : 'OK');
                ?>
                <tr data-cat="<?php echo htmlspecialchars($p['category']); ?>">
                    <td>
                        <?php if ($p['filename']): ?>
                            <img src="<?php echo htmlspecialchars($basePath . '/../assets/images/' . $p['filename']); ?>" 
                                 style="width:60px;height:60px;object-fit:cover;border-radius:4px">
                        <?php else: ?>
                            <div style="width:60px;height:60px;background:#eee;border-radius:4px"></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <strong><?php echo htmlspecialchars($p['title']); ?></strong><br>
                        <small class="text-muted"><?php echo htmlspecialchars(substr($p['description'] ?? '', 0, 40)); ?></small>
                    </td>
                    <td><span class="badge badge-info"><?php echo htmlspecialchars($p['category']); ?></span></td>
                    <td><strong>₱<?php echo number_format($p['price'], 2); ?></strong></td>
                    <td><strong><?php echo $stock; ?></strong> / <?php echo $min; ?></td>
                    <td>
                        <span class="badge badge-<?php echo $badge; ?>"><?php echo $status; ?></span>
                        <br><small class="badge badge-<?php echo $p['status']==='active'?'primary':'secondary'; ?>"><?php echo strtoupper($p['status']); ?></small>
                    </td>
                    <td>
                        <button class="btn btn-sm btn-info editBtn" data-id="<?php echo $p['id']; ?>"><i class="fa fa-edit"></i></button>
                        <button class="btn btn-sm btn-warning archiveBtn" data-id="<?php echo $p['id']; ?>" title="Archive"><i class="fa fa-archive"></i></button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($products)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No products. Click "Add Product" to create one.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="modal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 id="modalTitle">Add Product</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="form" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" id="product_id" name="product_id">
                    
                    <div class="form-row">
                        <div class="form-group col-md-8">
                            <label>Product Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label>Category <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="category" name="category" list="catList" required>
                            <datalist id="catList">
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat); ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Description</label>
                        <textarea class="form-control" id="description" name="description" rows="2"></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label>Price (₱) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="price" name="price" step="0.01" min="0" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label>Stock <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="stock" name="stock" min="0" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label>Min Stock</label>
                            <input type="number" class="form-control" id="min_stock" name="min_stock" min="0" value="5">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Barcode</label>
                            <input type="text" class="form-control" id="barcode" name="barcode">
                        </div>
                        <div class="form-group col-md-6">
                            <label>Status</label>
                            <select class="form-control" id="status" name="status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="out">Out of Stock</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Product Image</label>
                        <input type="file" class="form-control-file" id="product_image" name="product_image" accept="image/*">
                        <small class="text-muted">Current: <span id="currentFile">None</span></small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveBtn">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php layout_footer(); ?>

<script>
$(document).ready(function() {
    console.log('Inventory page loaded');
    
    // Search & Filter
    $('#search, #catFilter').on('keyup change', function() {
        var search = $('#search').val().toLowerCase();
        var cat = $('#catFilter').val();
        
        $('#tbody tr').each(function() {
            var text = $(this).text().toLowerCase();
            var rowCat = $(this).data('cat');
            var matchSearch = !search || text.includes(search);
            var matchCat = !cat || rowCat == cat;
            $(this).toggle(matchSearch && matchCat);
        });
    });

    // Add Button
    $('#addBtn').on('click', function() {
        console.log('Add button clicked');
        $('#form')[0].reset();
        $('#product_id').val('');
        $('#modalTitle').text('Add New Product');
        $('#currentFile').text('None');
        $('#modal').modal('show');
    });

    // Edit Button
    $(document).on('click', '.editBtn', function() {
        var id = $(this).data('id');
        console.log('Edit button clicked, ID:', id);
        
        $.post('save_product.php', { action: 'get', id: id }, function(res) {
            if (res.success) {
                var p = res.product;
                $('#product_id').val(p.id);
                $('#title').val(p.title);
                $('#category').val(p.category);
                $('#description').val(p.description || '');
                $('#price').val(p.price);
                $('#stock').val(p.stock);
                $('#min_stock').val(p.min_stock);
                $('#barcode').val(p.barcode || '');
                $('#status').val(p.status);
                $('#currentFile').text(p.filename || 'None');
                $('#modalTitle').text('Edit Product');
                $('#modal').modal('show');
            } else {
                showMsg(res.message, 'danger');
            }
        }, 'json').fail(function(xhr) {
            console.error('Failed to load product:', xhr.responseText);
            showMsg('Failed to load product', 'danger');
        });
    });

    // Archive Button (hide product instead of deleting)
    $(document).on('click', '.archiveBtn', function() {
        if (!confirm('Archive this product? It will be hidden from the public listing.')) return;
        
        var id = $(this).data('id');
        console.log('Archive button clicked, ID:', id);
        
        $.post('save_product.php', { action: 'archive', id: id }, function(res) {
            if (res.success) {
                showMsg(res.message, 'success');
                setTimeout(function() { location.reload(); }, 1000);
            } else {
                showMsg(res.message, 'danger');
            }
        }, 'json').fail(function(xhr) {
            console.error('Archive failed:', xhr.responseText);
            showMsg('Failed to archive product', 'danger');
        });
    });

    // Form Submit
    $('#form').on('submit', function(e) {
        e.preventDefault();
        console.log('Form submitted');
        
        var formData = new FormData(this);
        var id = $('#product_id').val();
        formData.append('action', id ? 'update' : 'create');
        
        console.log('Action:', id ? 'update' : 'create');
        
        $('#saveBtn').prop('disabled', true).text('Saving...');
        
        $.ajax({
            url: 'save_product.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res) {
                console.log('Response:', res);
                if (res.success) {
                    $('#modal').modal('hide');
                    showMsg(res.message, 'success');
                    setTimeout(function() { location.reload(); }, 1000);
                } else {
                    showMsg(res.message, 'danger');
                    $('#saveBtn').prop('disabled', false).text('Save');
                }
            },
            error: function(xhr) {
                console.error('AJAX Error:', xhr.status, xhr.responseText);
                showMsg('Failed to save product', 'danger');
                $('#saveBtn').prop('disabled', false).text('Save');
            }
        });
    });

    function showMsg(msg, type) {
        $('#msg').removeClass('alert-success alert-danger alert-warning')
               .addClass('alert-' + type)
               .text(msg)
               .show();
        $('html, body').animate({ scrollTop: 0 }, 'fast');
        setTimeout(function() { $('#msg').fadeOut(); }, 4000);
    }
});
</script>
