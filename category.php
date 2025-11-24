<?php
/**
 * Category Page (Public) - Premium Minimalist Design
 * Display items dari kategori tertentu
 */

require_once 'includes/db.php';

$slug = isset($_GET['slug']) ? trim($_GET['slug']) : null;

if (!$slug) {
    header('Location: index.php');
    exit;
}

// Get category
$stmt = $pdo->prepare("SELECT * FROM categories WHERE slug = ?");
$stmt->execute([$slug]);
$category = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$category) {
    header('HTTP/1.0 404 Not Found');
    echo '<h1>404 - Kategori tidak ditemukan</h1>';
    exit;
}

// Get items dari kategori ini
$stmt = $pdo->prepare("
    SELECT i.id, i.title, i.description, i.wallpaper_item, i.video, i.is_active,
           (SELECT COUNT(*) FROM item_product_images WHERE item_id = i.id) as photo_count
    FROM items i
    WHERE i.category_id = ? AND i.is_active = 1
    ORDER BY i.created_at DESC
");
$stmt->execute([$category['id']]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
    <title><?= htmlspecialchars($category['title']) ?> - <?= htmlspecialchars($settings['site_title'] ?? 'DMoment') ?></title>
    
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
             cursor: pointer;
             gap: 6px;
             background: none;
             border: none;
             padding: 0;
         }

         .hamburger-menu span {
             width: 28px;
             height: 3px;
             background: #2C2C2C;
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
             transform: rotate(-45deg) translate(8px, -8px);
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

        /* ===== CATEGORY HEADER ===== */
        .category-header {
            background: white;
            border-radius: 30px;
            padding: 50px 40px;
            margin-bottom: 60px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }

        .category-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 52px;
            font-weight: 700;
            color: #2C2C2C;
            margin-bottom: 15px;
            line-height: 1.2;
        }

        .category-header p {
            font-size: 16px;
            color: #5A543E;
            line-height: 1.8;
        }

        /* ===== ITEMS GRID ===== */
        .items-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 40px;
            margin-bottom: 60px;
        }

        .item-card {
            background: white;
            border-radius: 30px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }

        .item-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.12);
        }

        .item-wallpaper {
            width: 100%;
            height: 250px;
            background: #F5EFE7;
            overflow: hidden;
            position: relative;
        }

        .item-wallpaper img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            padding: 20px;
            transition: transform 0.3s ease;
        }

        .item-card:hover .item-wallpaper img {
            transform: scale(1.05);
        }

        .item-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #FFFAF5 0%, #F9F3EB 100%);
            color: #ccc;
            font-size: 14px;
        }

        .item-content {
            padding: 30px;
        }

        .item-title {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            font-weight: 600;
            color: #2C2C2C;
            margin-bottom: 12px;
        }

        .item-description {
            font-size: 14px;
            color: #5A543E;
            margin-bottom: 20px;
            line-height: 1.6;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .item-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 20px;
            border-top: 1px solid #F0E8DE;
            font-size: 13px;
            color: #A89080;
        }

        .photo-count {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .btn-view {
            background: #DABF93;
            color: white;
            border: none;
            padding: 10px 24px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .btn-view:hover {
            background: #C9A878;
            transform: translateY(-2px);
        }

        .btn-view:active {
            transform: scale(0.97);
        }

        /* ===== EMPTY STATE ===== */
        .empty-state {
            text-align: center;
            padding: 100px 40px;
            background: white;
            border-radius: 30px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }

        .empty-state h2 {
            font-family: 'Playfair Display', serif;
            font-size: 36px;
            font-weight: 700;
            color: #2C2C2C;
            margin-bottom: 15px;
        }

        .empty-state p {
            font-size: 16px;
            color: #5A543E;
            margin-bottom: 30px;
        }

        .empty-state a {
            color: #D7B894;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .empty-state a:hover {
            color: #C9A878;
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

            .category-header {
                padding: 40px 30px;
            }

            .category-header h1 {
                font-size: 40px;
            }

            .items-grid {
                gap: 30px;
            }
        }

        @media (max-width: 768px) {
        .header-content {
        padding: 15px 20px;
        justify-content: space-between;
        }

             .logo span {
             font-size: 14px;
                 line-height: 1.1;
                 word-break: break-word;
                 max-width: 80px;
             }

        .hamburger-menu {
                 display: flex;
             }

             .nav-menu {
                 position: fixed;
                 top: 60px;
                 left: 0;
                 right: 0;
                 width: 100%;
                 background: #F8F5F1;
                 flex-direction: column;
                 gap: 0;
                 padding: 0;
                 margin: 0;
                 max-height: 0;
                 overflow: hidden;
                 transition: max-height 0.2s ease;
                 box-shadow: none;
                 z-index: 998;
                 border-top: 1px solid #eee;
             }

             .nav-menu.active {
                 max-height: 400px;
                 box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
             }

             .nav-menu a {
                 padding: 15px 20px;
                 font-size: 13px;
                 border-bottom: 1px solid #eee;
                 display: block;
                 color: #3A3A3A;
             }

             .nav-menu a:last-child {
                 border-bottom: none;
             }

             main {
                 margin-top: 60px;
                 padding: 20px;
             }

            .category-header {
                padding: 30px 20px;
            }

            .category-header h1 {
                font-size: 28px;
            }

            .category-header p {
                font-size: 14px;
            }

            .items-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            }

            .breadcrumb {
                font-size: 12px;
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
    <button class="hamburger-menu" id="hamburger-toggle">
    <span></span>
    <span></span>
    <span></span>
    </button>
        <nav class="nav-menu" id="nav-menu">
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
                <a href="index.php">Beranda</a> > <span><?= htmlspecialchars($category['title']) ?></span>
            </div>

            <!-- Category Header -->
            <div class="category-header" data-aos="fade-up">
                <h1><?= htmlspecialchars($category['title']) ?></h1>
                <p><?= htmlspecialchars($category['description']) ?></p>
            </div>

            <!-- Items Grid -->
            <?php if (!empty($items)): ?>
                <div class="items-grid">
                    <?php foreach($items as $item): ?>
                        <div class="item-card" data-aos="fade-up">
                            <!-- Wallpaper Section -->
                            <div class="item-wallpaper">
                                <?php if ($item['wallpaper_item']): ?>
                                    <img src="assets/uploads/wallpapers/<?= htmlspecialchars($item['wallpaper_item']) ?>" 
                                         alt="<?= htmlspecialchars($item['title']) ?>"
                                         loading="lazy">
                                <?php else: ?>
                                    <div class="item-placeholder">
                                        No Image
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Content Section -->
                            <div class="item-content">
                                <h3 class="item-title"><?= htmlspecialchars($item['title']) ?></h3>
                                <p class="item-description"><?= htmlspecialchars($item['description']) ?></p>
                                
                                <div class="item-meta">
                                    <div class="photo-count">
                                        <?= $item['photo_count'] ?> Foto
                                    </div>
                                    <a href="item-detail.php?id=<?= $item['id'] ?>" class="btn-view">Lihat Detail →</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <!-- Empty State -->
                <div class="empty-state">
                    <h2>Belum ada item</h2>
                    <p>Kategori ini belum memiliki item. Silakan kembali nanti atau jelajahi kategori lain.</p>
                    <a href="index.php">← Kembali ke Beranda</a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Footer -->
    <footer>
        <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($settings['site_title'] ?? 'DMoment') ?>. All Rights Reserved.</p>
    </footer>

    <!-- AOS Script -->
    <script src="https://unpkg.com/aos@next/dist/aos.js"></script>
    <script>
    // Initialize AOS
    AOS.init({
    duration: 800,
    once: false,
        offset: 100
        });

            // Hamburger Menu Toggle
         const hamburger = document.getElementById('hamburger-toggle');
         const navMenu = document.getElementById('nav-menu');
         const navLinks = navMenu.querySelectorAll('a');

         // Toggle menu on hamburger click
         hamburger.addEventListener('click', () => {
             hamburger.classList.toggle('active');
             navMenu.classList.toggle('active');
         });

         // Close menu when a link is clicked
         navLinks.forEach(link => {
             link.addEventListener('click', () => {
                 hamburger.classList.remove('active');
                 navMenu.classList.remove('active');
             });
         });

         // Close menu when clicking outside
         document.addEventListener('click', (e) => {
             if (!e.target.closest('header')) {
                 hamburger.classList.remove('active');
                 navMenu.classList.remove('active');
             }
         });
     </script>
 </body>
 </html>
