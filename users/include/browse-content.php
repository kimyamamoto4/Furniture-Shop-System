<?php
// Static browse-content fragment: products grid + current order summary
?>
<div class="row" style="margin-top:-90px">
    <div class="col-md-12">
    <div class="card" style="border:0;background:transparent;max-width:none;width:100%">
            <div class="card-body" style="padding:0 4px 4px 4px;margin-top:0;">

                <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:12px">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <h5 style="margin:0">Products</h5>
                        <div style="display:flex;gap:8px;align-items:center">
                            <input id="product-search" class="form-control form-control-sm" placeholder="Search..." style="width:220px">
                        </div>
                    </div>
                    <!-- Category buttons -->
                    <div id="category-toolbar" style="display:flex;gap:8px;flex-wrap:wrap">
                        <button class="btn btn-sm btn-outline-secondary cat-btn active" data-cat="all">All</button>
                        <?php foreach ($categories as $cat): ?>
                            <button class="btn btn-sm btn-outline-secondary cat-btn" data-cat="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></button>
                        <?php endforeach; ?>
                        <!-- Open customization modal instead of filtering -->
                        <button class="btn btn-sm btn-outline-secondary customize-btn" type="button">Customization</button>
                    </div>
                </div>

                <div id="products-grid" class="row" style="margin-top:6px">
                    <style>
                    /* Prevent product cards from shifting on hover (neutralize global card hover) */
                    .product-card { transition: none !important; }
                    .product-card:hover { transform: none !important; }
                    </style>
                    <?php
                    // Load products from database instead of file system
                    require_once __DIR__ . '/../../config/database.php';
                    
                    $products = [];
                    try {
                        $stmt = $pdo->prepare("SELECT id, title, category, price, description, filename, stock, status FROM products WHERE status = 'active' ORDER BY category, title");
                        $stmt->execute();
                        $dbProducts = $stmt->fetchAll();
                        
                        foreach ($dbProducts as $dbProduct) {
                            $products[] = [
                                'id' => $dbProduct['id'],
                                'title' => $dbProduct['title'],
                                'price' => floatval($dbProduct['price']),
                                'tag' => $dbProduct['category'],
                                'description' => $dbProduct['description'] ?? '',
                                'filename' => $dbProduct['filename'] ?? 'hero-placeholder.jpg',
                                'stock' => $dbProduct['stock']
                            ];
                        }
                    } catch (Exception $e) {
                        error_log("Error loading products: " . $e->getMessage());
                        // fallback to sample data
                        $products = [
                            ['id'=>1,'title'=>'Sample Item','price'=>2500.00,'tag'=>'Furniture','filename'=>'hero-placeholder.jpg','stock'=>10],
                        ];
                    }
                    
                    // Categories should be passed from parent file (browse-furniture.php)
                    // If not set, get from products as fallback
                    if (!isset($categories) || empty($categories)) {
                        $categories = array_unique(array_column($products, 'tag'));
                    }
                    
                    foreach ($products as $p):
                        $price_fmt = '₱' . number_format($p['price'],2); 
                        $stock_status = isset($p['stock']) && $p['stock'] > 0 ? '' : ' (Out of Stock)';
                        $stock_class = isset($p['stock']) && $p['stock'] > 0 ? '' : ' opacity-50';
                        ?>
                        <div class="col-sm-6 col-lg-3" style="margin-bottom:18px">
                            <div class="product-card<?php echo $stock_class; ?>" data-id="<?php echo $p['id']; ?>" data-title="<?php echo htmlspecialchars($p['title']); ?>" data-price="<?php echo $p['price']; ?>" data-category="<?php echo htmlspecialchars($p['tag']); ?>" data-stock="<?php echo $p['stock'] ?? 0; ?>" style="height:320px;display:flex;flex-direction:column;justify-content:space-between;border-radius:10px;background:#fff;padding:14px;box-shadow:0 6px 18px rgba(16,24,40,0.06);border:1px solid rgba(0,0,0,0.04)">
                                <div style="border-radius:8px;height:180px;display:flex;align-items:center;justify-content:center;margin-bottom:10px;overflow:hidden">
                                        <?php
                                        $imageFile = $p['filename'] ?? 'hero-placeholder.jpg';
                                        ?>
                                        <img src="../assets/images/<?php echo rawurlencode($imageFile); ?>" alt="<?php echo htmlspecialchars($p['title']); ?>" style="width:100%;height:180px;object-fit:cover;display:block">
                                </div>
                                <div style="text-align:center">
                                    <div class="product-title" style="font-weight:600;margin-bottom:6px;color:#333;font-size:15px"><?php echo htmlspecialchars($p['title']); ?></div>
                                    <div class="product-price" style="color:#27ae60;font-weight:700;margin-bottom:6px;font-size:16px"><?php echo $price_fmt; ?></div>
                                    <div style="color:#9b8f86;margin-bottom:6px;font-size:13px"><?php echo htmlspecialchars($p['tag']); ?></div>
                                    <?php if (isset($p['stock']) && $p['stock'] > 0): ?>
                                        <div style="color:#777;margin-bottom:6px;font-size:12px">Stock: <?php echo $p['stock']; ?> available</div>
                                        <?php if (!empty($p['description'])): ?>
                                        <div style="color:#666;margin-bottom:8px;font-size:12px;line-height:1.4;max-height:40px;overflow:hidden;text-overflow:ellipsis"><?php echo htmlspecialchars(mb_substr($p['description'], 0, 60)) . (mb_strlen($p['description']) > 60 ? '...' : ''); ?></div>
                                        <?php endif; ?>
                                        <button class="btn btn-sm add-to-order" style="background:#2ecc71;color:#fff;border-radius:6px;padding:6px 12px" type="button">+ Add</button>
                                    <?php else: ?>
                                        <div style="color:#e74c3c;margin-bottom:6px;font-size:12px">Out of Stock</div>
                                        <?php if (!empty($p['description'])): ?>
                                        <div style="color:#666;margin-bottom:8px;font-size:12px;line-height:1.4;max-height:40px;overflow:hidden;text-overflow:ellipsis"><?php echo htmlspecialchars(mb_substr($p['description'], 0, 60)) . (mb_strlen($p['description']) > 60 ? '...' : ''); ?></div>
                                        <?php endif; ?>
                                        <button class="btn btn-sm" style="background:#ccc;color:#666;border-radius:6px;padding:6px 12px" type="button" disabled>Unavailable</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Customization modal (simple lightweight modal) -->
<div id="customization-modal" style="display:none;position:fixed;inset:0;z-index:1050;align-items:center;justify-content:center;">
    <div id="customization-backdrop" style="position:fixed;inset:0;background:rgba(0,0,0,0.5);"></div>
    <div style="position:relative;max-width:680px;margin:auto;background:#fff;border-radius:8px;padding:18px;z-index:1060;box-shadow:0 8px 24px rgba(0,0,0,0.2)">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px">
            <h5 style="margin:0">Custom Design</h5>
            <button type="button" id="custom-close" class="btn btn-sm btn-light">×</button>
        </div>
        <form id="custom-form">
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label>Size (dimensions)</label>
                    <input type="text" id="custom-size" class="form-control form-control-sm" placeholder="e.g. 200x150 cm">
                </div>
                <div class="form-group col-md-6">
                    <label>Type of Wood</label>
                    <select id="custom-wood" class="form-control form-control-sm">
                        <option value="Mahogany">Mahogany</option>
                        <option value="Narra">Narra</option>
                        <option value="Tanguile">Tanguile</option>
                        <option value="Pine">Pine</option>
                        <option value="Oak">Oak</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label>Category</label>
                    <select id="custom-category" class="form-control form-control-sm">
                        <option>Bed</option>
                        <option>Sofa</option>
                        <option>Table</option>
                        <option>Chair</option>
                        <option>Cabinet</option>
                        <option>Other</option>
                    </select>
                </div>
                <div class="form-group col-md-6">
                    <label>Attach image</label>
                    <input type="file" id="custom-image" accept="image/*" class="form-control form-control-sm">
                </div>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea id="custom-desc" class="form-control form-control-sm" rows="3" placeholder="Describe your custom design"></textarea>
            </div>
            <div style="display:flex;gap:12px;align-items:center;margin-bottom:12px">
                <div style="width:120px;height:80px;border:1px solid #e9e9e9;display:flex;align-items:center;justify-content:center;overflow:hidden;border-radius:6px">
                    <img id="custom-preview" src="" alt="Preview" style="max-width:100%;max-height:100%;display:none">
                    <span id="custom-preview-placeholder" style="color:#999;font-size:12px">No image</span>
                </div>
                <div style="flex:1">
                    <div class="text-muted" style="font-size:13px">Preview will appear here when you choose an image.</div>
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px">
                <button type="button" id="custom-cancel" class="btn btn-sm btn-outline-secondary">Cancel</button>
                <button type="submit" id="custom-add" class="btn btn-sm btn-primary">Add to Cart</button>
            </div>
        </form>
    </div>
</div>

<script>
// Vanilla JS: Interactive add-to-order and category filtering.
// Run after DOM content is loaded to avoid depending on external jQuery load order.
document.addEventListener('DOMContentLoaded', function(){
    var userId = '<?php echo $_SESSION['user_id'] ?? 'guest'; ?>';
    var cartKey = 'cart_' + userId;
    
    function fmt(v){ return '₱' + Number(v).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
    // load cart from localStorage so added items persist across pages
    var cart = {};
    try { cart = JSON.parse(localStorage.getItem(cartKey) || '{}'); } catch(e) { cart = {}; }

    function renderCart(){
        var itemsEl = document.getElementById('order-items');
        if (!itemsEl) return; // no POS on page
        itemsEl.innerHTML = '';
        Object.keys(cart).forEach(function(k){
            var it = cart[k];
            var row = document.createElement('div');
            row.style.cssText = 'display:flex;align-items:center;justify-content:space-between;padding:6px 0;border-bottom:1px solid rgba(0,0,0,0.03)';
            var left = document.createElement('div');
            var title = document.createElement('div'); title.style.fontWeight = '600'; title.textContent = it.title;
            var meta = document.createElement('div'); meta.style.color = '#777'; meta.style.fontSize = '13px'; meta.textContent = fmt(it.price) + ' x ' + it.qty;
            left.appendChild(title); left.appendChild(meta);
            var right = document.createElement('div'); right.style.display='flex'; right.style.alignItems='center'; right.style.gap='8px';
            var total = document.createElement('div'); total.style.fontWeight='700'; total.textContent = fmt(it.price * it.qty);
            var remove = document.createElement('button'); remove.className = 'btn btn-sm btn-outline-danger'; remove.innerHTML = '&times;';
            remove.addEventListener('click', function(){ delete cart[k]; persistCart(); renderCart(); });
            right.appendChild(total); right.appendChild(remove);
            row.appendChild(left); row.appendChild(right);
            itemsEl.appendChild(row);
        });
        // persist cart to localStorage so other pages can read it
        persistCart();
    }

    function persistCart(){
        try { localStorage.setItem(cartKey, JSON.stringify(cart)); } catch(e) {}
        // if header cart renderer exists, call it to refresh the dropdown/count
        try { if (typeof renderHeaderCart === 'function') renderHeaderCart(); } catch(e) {}
    }

    // Render a custom product card in the products grid so users can re-add custom designs
    function appendCustomCard(item){
        try {
            if (!item || !item.id) return;
            var grid = document.getElementById('products-grid');
            if (!grid) return;
            // avoid duplicating card if already present
            if (document.querySelector('[data-id="'+item.id+'"]')) return;
            var col = document.createElement('div'); col.className = 'col-sm-6 col-lg-3'; col.style.marginBottom = '18px';
            var card = document.createElement('div'); card.className = 'product-card';
            card.setAttribute('data-id', item.id);
            card.setAttribute('data-title', item.title || 'Custom');
            card.setAttribute('data-price', item.price || 0);
            card.setAttribute('data-category', item.custom_meta && item.custom_meta.category ? item.custom_meta.category : 'Customization');
            card.style.cssText = 'height:320px;display:flex;flex-direction:column;justify-content:space-between;border-radius:10px;background:#fff;padding:14px;box-shadow:0 6px 18px rgba(16,24,40,0.06);border:1px solid rgba(0,0,0,0.04)';
            var imgWrap = document.createElement('div'); imgWrap.style.cssText = 'border-radius:8px;height:180px;display:flex;align-items:center;justify-content:center;margin-bottom:10px;overflow:hidden';
            var img = document.createElement('img'); img.style.cssText = 'width:100%;height:180px;object-fit:cover;display:block';
            if (item.custom_meta && item.custom_meta.image) { img.src = item.custom_meta.image; } else { img.src = '../assets/images/hero-placeholder.jpg'; }
            img.alt = item.title || 'Custom Product';
            imgWrap.appendChild(img);
            var body = document.createElement('div'); body.style.textAlign='center';
            var title = document.createElement('div'); title.className='product-title'; title.style.cssText='font-weight:600;margin-bottom:6px;color:#333;font-size:15px'; title.textContent = item.title || 'Custom';
            var price = document.createElement('div'); price.className='product-price'; price.style.cssText='color:#27ae60;font-weight:700;margin-bottom:6px;font-size:16px'; price.textContent = '₱' + Number(item.price || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            var tag = document.createElement('div'); tag.style.cssText='color:#9b8f86;margin-bottom:10px;font-size:13px'; tag.textContent = item.custom_meta && item.custom_meta.category ? item.custom_meta.category : 'Customization';
            var btn = document.createElement('button'); btn.className='btn btn-sm add-to-order'; btn.style.cssText='background:#2ecc71;color:#fff;border-radius:6px;padding:6px 12px'; btn.type='button'; btn.textContent = '+ Add';
            // clicking re-adds the custom item to cart (or increments qty)
            btn.addEventListener('click', function(){
                var id = item.id;
                if (!cart[id]) cart[id] = { id:id, title:item.title, price:item.price, qty:0, filename: '' };
                cart[id].qty += 1;
                persistCart(); renderCart();
            });
            body.appendChild(title); body.appendChild(price); body.appendChild(tag); body.appendChild(btn);
            card.appendChild(imgWrap); card.appendChild(body); col.appendChild(card); grid.appendChild(col);
        } catch(e){ console.error('appendCustomCard error', e); }
    }

    // add to order buttons
    Array.prototype.slice.call(document.querySelectorAll('.add-to-order')).forEach(function(btn){
        btn.addEventListener('click', function(){
            var card = btn.closest('.product-card');
            if (!card) return;
            var id = card.dataset.id;
            var title = card.dataset.title;
            var price = Number(card.dataset.price) || 0;
            if (!cart[id]) cart[id] = { id:id, title:title, price:price, qty:0, filename: card.querySelector('img') ? card.querySelector('img').getAttribute('src').split('/').pop() : '' };
            cart[id].qty += 1;
            renderCart();
            persistCart();
        });
    });

    // clear cart button if present
    var clearBtn = document.getElementById('clear-cart');
    if (clearBtn) clearBtn.addEventListener('click', function(){ cart = {}; persistCart(); renderCart(); });

    // Category buttons: toggle active style and filter product columns
    Array.prototype.slice.call(document.querySelectorAll('.cat-btn')).forEach(function(b){
        b.addEventListener('click', function(){
            // reset all buttons to outline state
            document.querySelectorAll('.cat-btn').forEach(function(x){ x.classList.remove('active','btn-secondary'); x.classList.add('btn-outline-secondary'); });

            // set clicked button to active/secondary (gray)
            b.classList.add('active','btn-secondary'); b.classList.remove('btn-outline-secondary');

            var cat = (b.dataset.cat || '').toLowerCase();
            var productCards = document.querySelectorAll('.product-card');
            if (cat === 'all'){
                productCards.forEach(function(pc){ var col = pc.closest('[class*="col-"]'); if (col) col.style.display = ''; });
                return;
            }
            var wanted = cat.split(',').map(function(s){ return s.trim().toLowerCase(); });
            productCards.forEach(function(pc){
                var col = pc.closest('[class*="col-"]');
                if (!col) return;
                var c = (pc.dataset.category || '').toLowerCase();
                var t = (pc.dataset.title || '').toLowerCase();
                var match = wanted.some(function(w){ return c === w || t.indexOf(w) !== -1; });
                col.style.display = match ? '' : 'none';
            });
        });
    });

    // Customization modal handlers
    var customizeBtn = document.querySelector('.customize-btn');
    var modal = document.getElementById('customization-modal');
    var backdrop = document.getElementById('customization-backdrop');
    var customClose = document.getElementById('custom-close');
    var customCancel = document.getElementById('custom-cancel');
    var customForm = document.getElementById('custom-form');
    var customImage = document.getElementById('custom-image');
    var previewImg = document.getElementById('custom-preview');
    var previewPlaceholder = document.getElementById('custom-preview-placeholder');

    function openCustomModal(){ modal.style.display = 'flex'; }
    function closeCustomModal(){ modal.style.display = 'none'; resetCustomForm(); }

    if (customizeBtn) customizeBtn.addEventListener('click', function(){ openCustomModal(); });
    if (customClose) customClose.addEventListener('click', closeCustomModal);
    if (customCancel) customCancel.addEventListener('click', closeCustomModal);
    if (backdrop) backdrop.addEventListener('click', closeCustomModal);

    customImage.addEventListener('change', function(e){
        var f = e.target.files && e.target.files[0];
        if (!f) { previewImg.style.display='none'; previewPlaceholder.style.display='block'; previewImg.src=''; return; }
        var reader = new FileReader();
        reader.onload = function(ev){ previewImg.src = ev.target.result; previewImg.style.display='block'; previewPlaceholder.style.display='none'; };
        reader.readAsDataURL(f);
    });

    function resetCustomForm(){ customForm.reset(); previewImg.src=''; previewImg.style.display='none'; previewPlaceholder.style.display='block'; }

    customForm.addEventListener('submit', function(ev){
        ev.preventDefault();
        // Collect form values
        var size = document.getElementById('custom-size').value || '';
        var wood = document.getElementById('custom-wood').value || '';
        var category = document.getElementById('custom-category').value || 'Customization';
        var desc = document.getElementById('custom-desc').value || '';

        // Build FormData and POST to server so admin receives the custom request directly
        var fd = new FormData();
        fd.append('size', size);
        fd.append('wood', wood);
        fd.append('category', category);
        fd.append('desc', desc);
        var file = customImage.files && customImage.files[0];
        if (file) fd.append('image', file);

        // Disable submit button briefly
        var submitBtn = document.getElementById('custom-add');
        if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Sending...'; }

        fetch('../users/scripts/save_custom_request.php', { method: 'POST', body: fd })
            .then(function(resp){ return resp.json(); })
            .then(function(json){
                if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Add to Cart'; }
                if (json && json.success) {
                    // Close modal and inform user that admin will review
                    closeCustomModal();
                    alert('Custom request submitted. Our admin will review and contact you.');
                } else {
                    alert('Failed to submit custom request: ' + (json && json.error ? json.error : 'Unknown error'));
                }
            })
            .catch(function(err){
                if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Add to Cart'; }
                console.error('submit custom request error', err);
                alert('Failed to submit custom request (network error).');
            });
    });
});
</script>

<?php
// Browse content fragment - used by both browse.php and browse-furniture.php
?>
<?php
// Browse content fragment - used by both browse.php and browse-furniture.php
?>

