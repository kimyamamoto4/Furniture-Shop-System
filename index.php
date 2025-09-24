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
</head>
<body>
<header class="site-header navbar navbar-expand-lg navbar-dark">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center" href="index.php">
      <img src="assets/images/logo.png" alt="Romero Furniture Shop logo" style="height:40px;">
      <span class="logo-text ms-2">Romero Furniture</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
      <i class="bi bi-list" style="font-size:1.25rem;color:#fff"></i>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav ms-auto align-items-lg-center">
        <li class="nav-item"><a class="nav-link text-white" href="#products">Products</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="#about">About</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="#contact">Contact</a></li>
        <li class="nav-item"><a class="btn btn-outline-light ms-lg-3" href="login.php">Login / Register</a></li>
      </ul>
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
          <img src="assets/images/hero-placeholder.jpg" alt="Wooden chair and table">
        </div>
      </div>
    </div>
  </section>

  <section id="products" class="section">
    <h2>Featured Products</h2>
    <div class="row g-4 justify-content-center">
      <div class="col-md-6 col-lg-4">
        <div class="card h-100">
          <img src="assets/images/product-1.jpg" class="card-img-top" alt="Product 1">
          <div class="card-body">
            <h3>Oak Dining Table</h3>
            <p class="price">₱899</p>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-lg-4">
        <div class="card h-100">
          <img src="assets/images/product-2.jpg" class="card-img-top" alt="Product 2">
          <div class="card-body">
            <h3>Minimal Sofa</h3>
            <p class="price">₱1,299</p>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-lg-4">
        <div class="card h-100">
          <img src="assets/images/product-3.jpg" class="card-img-top" alt="Product 3">
          <div class="card-body">
            <h3>Accent Chair</h3>
            <p class="price">₱249</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section id="about" class="section alt">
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
  </section>

  <section id="contact" class="section">
    <h2>Contact</h2>
    <div class="contact-details text-center">
      <p><i class="bi bi-envelope"></i>Email: <a href="mailto:info@romerofurniture.example">info@romerofurniture.example</a></p>
      <p><i class="bi bi-person"></i>Contact: Jerry Romero</p>
      <p><i class="bi bi-phone"></i>Mobile: <a href="tel:09554560382">0955 456 0382</a></p>
      <p><i class="bi bi-telephone"></i>Telephone: <a href="tel:0464047125">(046) 404-7125</a></p>
      <p><i class="bi bi-facebook"></i>Facebook: <a href="https://www.facebook.com/romerosashfurniture" target="_blank">facebook.com/romerosashfurniture</a></p>
    </div>
  </section>
</main>

<footer class="site-footer">
  <p>&copy; <?php echo date('Y'); ?> Romero Furniture Shop</p>
  <p><small>Crafted with care</small></p>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/main.js"></script>
</body>
</html>
