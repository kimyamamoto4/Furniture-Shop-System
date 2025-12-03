<?php
// Modern landing page for Romero Furniture Shop
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Handcrafted furniture for modern homes — Romero Furniture Shop">
  <title>Romero Furniture Shop</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/css/style.css" rel="stylesheet">
  <style>
    /* Ensure header brand stays left and nav/buttons align right */
    .site-header .container { display:flex; align-items:center; justify-content:space-between; }
    .site-header .navbar-brand { display:flex; align-items:center; gap:10px; }
    .site-header .navbar-nav { margin-left:auto; }
    /* Make hero image responsive and keep it visually prominent */
    .hero-media img { max-width:100%; height:auto; display:block; }
  </style>
  
</head>
<body>
<header class="site-header navbar navbar-expand-lg navbar-dark">
  <div class="container-fluid px-4 d-flex align-items-center">
    <a class="navbar-brand d-flex align-items-center" href="index.php" style="margin-right:1rem;">
      <img src="assets/images/logo.png" alt="Romero Furniture Shop logo" style="height:40px;">
      <span class="logo-text ms-2">Romero Furniture</span>
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
      <i class="bi bi-list" style="font-size:1.25rem;color:#fff"></i>
    </button>

    <div class="collapse navbar-collapse justify-content-center" id="mainNav">
      <ul class="navbar-nav align-items-lg-center">
        <li class="nav-item"><a class="nav-link text-white" href="#products">Products</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="#about">About</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="#contact">Contact</a></li>
      </ul>
    </div>

    <div class="d-flex align-items-center ms-auto">
      <a class="btn btn-outline-light" href="login.php">Login / Register</a>
    </div>
  </div>
</header>

<main>
  <section class="hero">
    <div class="container hero-inner">
      <div class="row align-items-center">
        <div class="col-lg-6 hero-copy">
          <h1>Handcrafted furniture for modern homes</h1>
          <p>Timeless designs. Quality materials. Built to last. Browse our curated collection of sofas, tables, chairs and storage solutions.</p>
          <a class="btn primary" href="#products">Shop Collection</a>
          <a class="btn ghost" href="#about">Learn More</a>
        </div>
        <div class="col-lg-6 hero-media text-lg-end">
          <div class="hero-image-wrap" style="border-radius:12px;overflow:hidden;display:inline-block;box-shadow:0 8px 24px rgba(16,24,40,0.08)">
            <img src="assets/images/bed.jpg" alt="Wooden chair and table" style="width:100%;height:420px;object-fit:cover;display:block">
          </div>
        </div>

        <style>
        /* responsive hero image height caps */
        @media (max-width: 991px) { .hero-image-wrap img { height:320px !important; } }
        @media (max-width: 575px) { .hero-image-wrap img { height:200px !important; } }
        </style>
      </div>
    </div>
  </section>

  <section id="products" class="section">
    <div class="section-inner">
      <h2>Featured Products</h2>
      <div class="row g-4 justify-content-center">
      <?php
        // Load products from database
        require_once __DIR__ . '/config/database.php';
        $products = [];
        try {
            $stmt = $pdo->query("SELECT id, title, category, price, filename, stock 
                                FROM products 
                                WHERE status = 'active' AND stock > 0
                                ORDER BY created_at DESC 
                                LIMIT 6");
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error loading products: " . $e->getMessage());
        }

    if (empty($products)){
      ?>
      <div class="col-12 text-center">
        <p class="text-muted">No products available at the moment. Please check back later!</p>
      </div>
      <?php } else {
      foreach ($products as $p){
        $title = htmlspecialchars($p['title'] ?? 'Product');
        $price = number_format(floatval($p['price'] ?? 0), 2);
        $fn = trim(strval($p['filename'] ?? ''));
        
        // Build image path
        $img = 'assets/images/hero-placeholder.jpg';
        if ($fn !== '') {
            // Check if file exists in assets/images
            if (file_exists(__DIR__ . '/assets/images/' . $fn)) {
                $img = 'assets/images/' . rawurlencode($fn);
            }
        }
      ?>
      <div class="col-md-6 col-lg-4">
        <div class="card h-100">
          <div style="border-radius:8px;height:180px;display:flex;align-items:center;justify-content:center;overflow:hidden">
            <img src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo $title; ?>" style="width:100%;height:180px;object-fit:cover;display:block">
          </div>
          <div class="card-body text-center">
            <h3><?php echo $title; ?></h3>
            <p class="price">₱<?php echo $price; ?></p>
          </div>
        </div>
      </div>
      <?php    }
        }
      ?>
      </div>
    </div>
  </section>

  <section id="about" class="section alt">
    <div class="section-inner">
      <h2>About Romero Furniture</h2>
      <p class="text-center">We design and craft furniture with care. Each piece is finished by hand and inspected for durability and comfort.</p>
      <div class="about-banner">
      <p><i class="bi bi-geo-alt"></i><strong>Address:</strong> Molino - Paliparan Road, Brgy. Paliparan 3, Dasmariñas, Cavite</p>
      <p><i class="bi bi-tools"></i><strong>We accept made-to-order furniture:</strong></p>
      <ul>
        <li>Kitchen Cabinet</li>
        <li>Closet</li>
        <li>Beds / Double Deck</li>
        <li>Dining Set</li>
        <li>Sala Set</li>
        <li>Door Jamb, Railing, and more</li>
      </ul>
      </div>
    </div>
  </section>

  <section id="contact" class="section">
    <div class="section-inner">
      <h2>Contact</h2>
      <div class="contact-details text-center">
      <p><i class="bi bi-envelope"></i>Email: <a href="mailto:info@romerofurniture.example">info@romerofurniture.example</a></p>
      <p><i class="bi bi-person"></i>Contact: Jerry Romero</p>
      <p><i class="bi bi-phone"></i>Mobile: <a href="tel:09554560382">0955 456 0382</a></p>
      <p><i class="bi bi-telephone"></i>Telephone: <a href="tel:0464047125">(046) 404-7125</a></p>
      <p><i class="bi bi-facebook"></i>Facebook: <a href="https://www.facebook.com/romerosashfurniture" target="_blank">facebook.com/romerosashfurniture</a></p>
      </div>
    </div>
  </section>
</main>

<footer class="site-footer">
  <p>&copy; <?php echo date('Y'); ?> Romero Furniture Shop</p>
  <p><small>Crafted with care</small></p>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
