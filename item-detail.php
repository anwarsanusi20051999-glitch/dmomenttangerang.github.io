<?php
/**
 * Item Detail Page (Public) - Premium Minimalist Design
 * Display item dengan galeri foto produk (zigzag layout)
 */

require_once 'includes/db.php';

$item_id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if (!$item_id) {
    header('Location: index.php');
    exit;
}

// Get item details
$stmt = $pdo->prepare("
    SELECT i.*, c.title as category_title, c.slug as category_slug
    FROM items i
    LEFT JOIN categories c ON i.category_id = c.id
    WHERE i.id = ? AND i.is_active = 1
");
$stmt->execute([$item_id]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    header('HTTP/1.0 404 Not Found');
    echo '<h1>404 - Item tidak ditemukan</h1>';
    exit;
}

// Get product images
$stmt = $pdo->prepare("
    SELECT id, filename, caption, display_order
    FROM item_product_images
    WHERE item_id = ?
    ORDER BY display_order ASC, created_at ASC
");
$stmt->execute([$item_id]);
$product_images = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get site settings
$stmt = $pdo->prepare("SELECT * FROM settings");
$stmt->execute();
$settings_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
$settings = [];
foreach ($settings_raw as $setting) {
    $settings[$setting['name']] = $setting['value'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($item['title']) ?> - <?= htmlspecialchars($settings['site_title'] ?? 'DMoment') ?></title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    
    <!-- AOS Library -->
    <link rel="stylesheet" href="https://unpkg.com/aos@next/dist/aos.css" />
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #F5EFE7;
            color: #3A3A3A;
        }

        /* ===== HEADER FIXED ===== */
        header {
            position: fixed;
            top: 0;
            width: 100%;
            background: #F8F5F1;
            z-index: 999;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.08);
        }

        .header-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            font-weight: 700;
            color: #2C2C2C;
            text-decoration: none;
            letter-spacing: -0.5px;
        }

        .nav-menu {
            display: flex;
            gap: 40px;
            align-items: center;
        }

        .nav-menu a {
            font-size: 14px;
            color: #3A3A3A;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .nav-menu a:hover {
            color: #D7B894;
        }

        .btn-back {
            background: #DABF93;
            color: white;
            padding: 12px 28px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .btn-back:hover {
            background: #C9A878;
            transform: translateY(-2px);
        }

        /* Hamburger Menu */
        .hamburger-menu {
            display: none;
            flex-direction: column;
            gap: 6px;
            cursor: pointer;
            background: none;
            border: none;
            padding: 0;
        }

        .hamburger-menu span {
            width: 24px;
            height: 3px;
            background: #3A3A3A;
            border-radius: 2px;
            transition: all 0.3s ease;
        }

        .hamburger-menu.active span:nth-child(1) {
            transform: rotate(45deg) translate(10px, 10px);
        }

        .hamburger-menu.active span:nth-child(2) {
            opacity: 0;
        }

        .hamburger-menu.active span:nth-child(3) {
            transform: rotate(-45deg) translate(7px, -7px);
        }

        .nav-menu.mobile-open {
            display: flex !important;
        }

        main {
            margin-top: 80px;
            padding: 40px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        /* ===== BREADCRUMB ===== */
        .breadcrumb {
            margin-bottom: 40px;
            font-size: 14px;
            color: #5A543E;
        }

        .breadcrumb a {
            color: #D7B894;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .breadcrumb a:hover {
            color: #C9A878;
        }

        /* ===== ITEM HEADER ===== */
        .item-header {
            background: white;
            border-radius: 30px;
            padding: 50px;
            margin-bottom: 60px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 50px;
            align-items: start;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }

        .wallpaper-section { }

        .wallpaper-image {
            width: 100%;
            height: 400px;
            border-radius: 30px;
            overflow: hidden;
            background: #F5EFE7;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
        }

        .wallpaper-image img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            padding: 20px;
        }

        .wallpaper-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #FFFAF5 0%, #F9F3EB 100%);
            color: #ccc;
            font-size: 14px;
        }

        .info-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 42px;
            font-weight: 700;
            color: #2C2C2C;
            margin-bottom: 20px;
            line-height: 1.2;
        }

        .description {
            color: #5A543E;
            line-height: 1.8;
            margin-bottom: 30px;
            font-size: 16px;
        }

        .meta-info {
            background: linear-gradient(135deg, #FFFAF5 0%, #F9F3EB 100%);
            padding: 30px;
            border-radius: 25px;
            margin-bottom: 30px;
        }

        .meta-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #F0E8DE;
        }

        .meta-item:last-child {
            border-bottom: none;
        }

        .meta-label {
            color: #5A543E;
            font-size: 14px;
            font-weight: 500;
        }

        .meta-value {
            font-weight: 600;
            color: #2C2C2C;
        }

        .meta-value a {
            color: #D7B894;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .meta-value a:hover {
            color: #C9A878;
        }

        /* ===== GALLERY SECTION ===== */
        .gallery-section {
            background: white;
            border-radius: 30px;
            padding: 50px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }

        .photo-gallery-title {
            font-family: 'Playfair Display', serif;
            font-size: 36px;
            font-weight: 700;
            color: #2C2C2C;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid #F0E8DE;
        }

        /* Grid Gallery */
        .zigzag-gallery {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 40px;
        }

        .gallery-item {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .gallery-image {
            position: relative;
            overflow: hidden;
            border-radius: 30px;
            background: #F5EFE7;
            cursor: pointer;
            height: 300px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .gallery-image:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
        }

        .gallery-image img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            padding: 20px;
            transition: transform 0.3s ease;
        }

        .gallery-image:hover img {
            transform: scale(1.05);
        }

        .gallery-caption {
            padding: 0;
        }

        .gallery-caption p {
            color: #5A543E;
            line-height: 1.6;
            font-size: 13px;
            text-align: center;
            font-style: italic;
            font-weight: 400;
            letter-spacing: 0.3px;
            word-spacing: 2px;
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid #f0e8de;
        }
        
        .gallery-caption p:empty {
            display: none;
        }

        /* Modal/Lightbox */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.9);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
            animation: fadeIn 0.3s;
        }

        .modal-content {
            max-width: 50%;
            max-height: 60vh;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-image {
            max-width: 100%;
            max-height: 100%;
            width: auto;
            height: auto;
            object-fit: scale-down;
        }

        .modal-close {
            position: absolute;
            top: 20px;
            right: 20px;
            background: white;
            border: none;
            padding: 10px 15px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 24px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .modal-close:hover {
            background: #F5EFE7;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        /* Empty Gallery */
        .empty-gallery {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-gallery h3 {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            font-weight: 700;
            color: #2C2C2C;
            margin-bottom: 15px;
        }

        .empty-gallery p {
            color: #5A543E;
            font-size: 16px;
        }

        /* ===== FOOTER ===== */
        footer {
            background: #2C2C2C;
            color: white;
            padding: 40px;
            text-align: center;
            margin-top: 60px;
        }

        footer p {
            font-size: 13px;
            color: #999;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1024px) {
            .header-content {
                padding: 15px 30px;
            }

            main {
                padding: 30px;
            }

            .item-header {
                gap: 30px;
                padding: 30px;
            }

            .gallery-section {
                padding: 30px;
            }

            .zigzag-gallery {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 30px;
            }

            .gallery-item {
                gap: 15px;
            }
        }

        @media (max-width: 768px) {
            * {
                -webkit-tap-highlight-color: transparent;
            }

            .header-content {
                flex-direction: row;
                gap: 10px;
                padding: 12px 15px;
                flex-wrap: wrap;
                align-items: center;
            }

            .logo {
                font-size: 18px;
                flex: 0 1 auto;
            }

            .hamburger-menu {
                display: flex;
                margin-left: auto;
            }

            .nav-menu {
                display: none;
                position: fixed;
                top: 60px;
                left: 0;
                right: 0;
                background: #F8F5F1;
                flex-direction: column;
                gap: 0;
                padding: 10px 0;
                box-shadow: 0 4px 15px rgba(0,0,0,0.1);
                z-index: 998;
                max-width: 100%;
            }

            .nav-menu a {
                font-size: 14px;
                padding: 12px 20px;
                border-bottom: 1px solid #E8E0D5;
                display: block;
            }

            .nav-menu a:last-child {
                border-bottom: none;
            }

            .btn-back {
                display: none;
            }

            main {
                margin-top: 140px;
                padding: 15px;
            }

            .breadcrumb {
                font-size: 11px;
                margin-bottom: 20px;
            }

            .item-header {
                grid-template-columns: 1fr;
                gap: 20px;
                padding: 20px;
                border-radius: 15px;
                margin-bottom: 30px;
            }

            .wallpaper-section {
                width: 100%;
            }

            .wallpaper-image {
                height: 250px;
                border-radius: 15px;
            }

            .info-section h2 {
                font-size: 22px;
                margin-bottom: 15px;
            }

            .description {
                font-size: 14px;
                line-height: 1.6;
                margin-bottom: 20px;
            }

            .meta-info {
                padding: 20px;
                margin-bottom: 20px;
                border-radius: 15px;
            }

            .meta-item {
                padding: 10px 0;
                font-size: 13px;
            }

            .meta-label {
                font-size: 12px;
            }

            .meta-value {
                font-size: 13px;
            }

            .gallery-section {
                padding: 20px;
                border-radius: 15px;
                margin-bottom: 20px;
            }

            .photo-gallery-title {
                font-size: 20px;
                margin-bottom: 20px;
                padding-bottom: 15px;
            }

            .zigzag-gallery {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
                gap: 15px;
            }

            .gallery-item {
                gap: 8px;
            }

            .gallery-image {
                height: 200px;
                border-radius: 15px;
            }

            .gallery-caption p {
                font-size: 12px;
                margin-top: 8px;
                padding-top: 8px;
                line-height: 1.4;
            }

            .empty-gallery {
                padding: 40px 15px;
            }

            .empty-gallery h3 {
                font-size: 20px;
                margin-bottom: 10px;
            }

            .empty-gallery p {
                font-size: 14px;
            }

            footer {
                padding: 20px;
                margin-top: 30px;
            }

            footer p {
                font-size: 12px;
            }

            .modal-content {
                max-width: 90%;
                max-height: 70vh;
            }

            .modal-close {
                top: 10px;
                right: 10px;
                padding: 8px 12px;
                font-size: 20px;
            }
        }

        @media (max-width: 480px) {
            main {
                margin-top: 120px;
                padding: 10px;
            }

            .breadcrumb {
                font-size: 10px;
                margin-bottom: 15px;
            }

            .item-header {
                padding: 15px;
                gap: 15px;
                margin-bottom: 20px;
            }

            .wallpaper-image {
                height: 200px;
                border-radius: 12px;
            }

            .info-section h2 {
                font-size: 18px;
                margin-bottom: 12px;
            }

            .description {
                font-size: 13px;
            }

            .meta-info {
                padding: 15px;
            }

            .meta-item {
                padding: 8px 0;
                font-size: 12px;
            }

            .gallery-section {
                padding: 15px;
            }

            .photo-gallery-title {
                font-size: 18px;
                margin-bottom: 15px;
                padding-bottom: 12px;
            }

            .zigzag-gallery {
                grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
                gap: 12px;
            }

            .gallery-image {
                height: 180px;
                border-radius: 12px;
            }

            .gallery-caption p {
                font-size: 11px;
                margin-top: 6px;
                padding-top: 6px;
            }
        }
    </style>
</head>
<body>
    <!-- Header Fixed -->
    <header>
        <div class="header-content">
            <a href="index.php" class="logo" style="display: flex; align-items: center; gap: 15px;">
                <?php if (isset($settings['site_logo']) && $settings['site_logo']): ?>
                    <img src="<?= htmlspecialchars($settings['site_logo']) ?>" alt="Logo" style="height: 45px; object-fit: contain;">
                <?php endif; ?>
                <span><?= htmlspecialchars($settings['navbar_title'] ?? $settings['site_title'] ?? 'DMoment') ?></span>
            </a>
            <nav class="nav-menu">
                <a href="index.php#categories">Kategori</a>
                <a href="index.php#products">Produk</a>
                <a href="index.php" class="btn-back">← Kembali ke Beranda</a>
            </nav>
        </div>
    </header>

    <main>
        <div class="container">
            <!-- Breadcrumb -->
            <div class="breadcrumb">
                <a href="index.php">Beranda</a> >
                <a href="category.php?slug=<?= htmlspecialchars($item['category_slug']) ?>">
                    <?= htmlspecialchars($item['category_title']) ?>
                </a>
                > <span><?= htmlspecialchars($item['title']) ?></span>
            </div>

            <!-- Item Header (Wallpaper + Info) -->
            <div class="item-header" data-aos="fade-up">
                <!-- Wallpaper Section -->
                <div class="wallpaper-section">
                    <div class="wallpaper-image">
                        <?php if ($item['wallpaper_item']): ?>
                            <img src="assets/uploads/wallpapers/<?= htmlspecialchars($item['wallpaper_item']) ?>" 
                                 alt="<?= htmlspecialchars($item['title']) ?>"
                                 loading="lazy">
                        <?php else: ?>
                            <div class="wallpaper-placeholder">Image Not Available</div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Info Section -->
                <div class="info-section">
                    <h2><?= htmlspecialchars($item['title']) ?></h2>
                    <p class="description"><?= nl2br(htmlspecialchars($item['description'])) ?></p>

                    <div class="meta-info">
                        <div class="meta-item">
                            <span class="meta-label">Kategori</span>
                            <span class="meta-value"><?= htmlspecialchars($item['category_title']) ?></span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Jumlah Foto</span>
                            <span class="meta-value"><?= count($product_images) ?> Foto</span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Dibuat</span>
                            <span class="meta-value"><?= date('d M Y', strtotime($item['created_at'])) ?></span>
                        </div>
                        <?php if ($item['video']): ?>
                        <div class="meta-item">
                            <span class="meta-label">Video</span>
                            <span class="meta-value"><a href="<?= htmlspecialchars($item['video']) ?>" target="_blank">Lihat Video →</a></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Product Images Gallery (Zigzag) -->
            <?php if (!empty($product_images)): ?>
                <div class="gallery-section" data-aos="fade-up">
                    <h3 class="photo-gallery-title">Galeri Foto (<?= count($product_images) ?> Foto)</h3>

                    <div class="zigzag-gallery">
                        <?php foreach($product_images as $index => $image): ?>
                            <div class="gallery-item">
                                <div class="gallery-image" onclick="openModal('assets/uploads/products/<?= htmlspecialchars($image['filename']) ?>')">
                                    <img src="assets/uploads/products/<?= htmlspecialchars($image['filename']) ?>" 
                                         alt="Foto <?= $index + 1 ?>"
                                         loading="lazy">
                                </div>
                                <?php if ($image['caption']): ?>
                                <div class="gallery-caption">
                                <p><?= htmlspecialchars($image['caption']) ?></p>
                                </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="gallery-section">
                    <div class="empty-gallery">
                        <h3>Belum ada galeri foto</h3>
                        <p>Foto produk akan ditampilkan di sini</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Footer -->
    <footer>
        <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($settings['site_title'] ?? 'DMoment') ?>. All Rights Reserved.</p>
    </footer>

    <!-- Modal Lightbox -->
    <div class="modal" id="imageModal" onclick="closeModal(event)">
        <div class="modal-content" onclick="event.stopPropagation()">
            <button class="modal-close" onclick="closeModal()">×</button>
            <img id="modalImage" src="" alt="Preview" class="modal-image">
        </div>
    </div>

    <!-- AOS Script -->
    <script src="https://unpkg.com/aos@next/dist/aos.js"></script>
    <script>
        AOS.init({
            duration: 800,
            once: false,
            offset: 100
        });

        function openModal(imgSrc) {
            document.getElementById('imageModal').classList.add('active');
            document.getElementById('modalImage').src = imgSrc;
            document.body.style.overflow = 'hidden';
        }

        function closeModal(event) {
            if (!event || event.target.id === 'imageModal') {
                document.getElementById('imageModal').classList.remove('active');
                document.body.style.overflow = 'auto';
            }
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });
    </script>
</body>
</html>
