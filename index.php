<?php
/**
 * Home Page (Public) - Premium Minimalist Design
 * Beige-Brown Aesthetic with Card Layout
 */

require_once 'includes/db.php';

// Get all categories
$stmt = $pdo->prepare("
    SELECT c.*, COUNT(i.id) as item_count
    FROM categories c
    LEFT JOIN items i ON c.id = i.category_id AND i.is_active = 1
    GROUP BY c.id
    ORDER BY c.created_at DESC
");
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get site settings
$stmt = $pdo->prepare("SELECT * FROM settings");
$stmt->execute();
$settings_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
$settings = [];
foreach ($settings_raw as $setting) {
    $settings[$setting['name']] = $setting['value'];
}

// Get featured items
$featured_items = [];
foreach ($categories as $cat) {
    $stmt = $pdo->prepare("
        SELECT id, title, description, wallpaper_item 
        FROM items 
        WHERE category_id = ? AND is_active = 1 
        LIMIT 1
    ");
    $stmt->execute([$cat['id']]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($item) {
        $item['category_slug'] = $cat['slug'];
        $featured_items[] = $item;
    }
}

// Get social media
$stmt = $pdo->prepare("SELECT * FROM social_media WHERE active = 1 ORDER BY id");
$stmt->execute();
$social_media = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title><?= htmlspecialchars($settings['site_title'] ?? 'DMoment Tangerang') ?></title>
    <meta name="description" content="<?= htmlspecialchars($settings['site_description'] ?? '') ?>">
    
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
    background: linear-gradient(180deg, #FEFBF7 0%, #FAF6F0 50%, #F5EFE8 100%);
    color: #3A3A3A;
    line-height: 1.6;
    min-height: 100vh;
    }

         /* Loading Splash Screen */
         .loading-splash {
             position: fixed;
             top: 0;
             left: 0;
             width: 100%;
             height: 100%;
             background: #F8F5F1;
             display: flex;
             align-items: center;
             justify-content: center;
             z-index: 9999;
             opacity: 1;
             transition: opacity 0.6s ease;
         }

         .loading-splash.fade-out {
             opacity: 0;
             pointer-events: none;
         }

         .loading-content {
         text-align: center;
         }

         .loading-content h1 {
         font-family: 'Playfair Display', serif;
         font-size: 42px;
         font-weight: 700;
         color: #2C2C2C;
         margin-bottom: 20px;
         line-height: 1.2;
         }

         .loading-title-container {
         display: flex;
         flex-direction: column;
         align-items: center;
         gap: 0;
         margin-bottom: 30px;
         }

         .loading-title-top {
              font-family: 'Playfair Display', serif;
             font-size: 48px;
         font-weight: 700;
         color: #2C2C2C;
         }

          .loading-title-bottom {
              font-family: 'Playfair Display', serif;
              font-size: 36px;
              font-weight: 600;
              color: #D7B894;
          }

          .loading-spinner {
              width: 50px;
              height: 50px;
              border: 4px solid #f3f3f3;
              border-top: 4px solid #D7B894;
              border-radius: 50%;
              animation: spin 1s linear infinite;
              margin: 20px auto;
          }

          .loading-text {
              color: #5A543E;
              margin-top: 15px;
              font-size: 14px;
              animation: blink 1.5s infinite;
          }

          @keyframes spin {
              0% { transform: rotate(0deg); }
              100% { transform: rotate(360deg); }
          }

          @keyframes blink {
              0%, 49%, 100% { opacity: 1; }
              50%, 99% { opacity: 0.3; }
          }

        /* ===== HEADER FIXED ===== */
        header {
            position: fixed;
            top: 0;
            width: 100%;
            background: linear-gradient(180deg, #F8F5F1 0%, #F5F1EA 100%);
            z-index: 999;
            box-shadow: 0 6px 25px rgba(139, 111, 78, 0.08);
            border-bottom: 1px solid rgba(215, 184, 148, 0.1);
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
        letter-spacing: -1px;
        display: flex;
        align-items: center;
        gap: 15px;
        transition: all 0.3s ease;
        }
        
        .logo:hover {
            color: #D7B894;
        }
        
        .logo span {
        font-size: 28px;
        font-weight: 700;
        white-space: nowrap;
        color: #2C2C2C;
        display: inline-block;
            line-height: 1.2;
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

        .btn-contact {
            background: linear-gradient(135deg, #D7B894 0%, #C9A878 100%);
            color: white;
            padding: 12px 28px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 1px solid rgba(215, 184, 148, 0.3);
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(215, 184, 148, 0.2);
        }

        .btn-contact:hover {
            background: linear-gradient(135deg, #C9A878 0%, #B89560 100%);
            transform: translateY(-3px);
            box-shadow: 0 6px 18px rgba(215, 184, 148, 0.3);
            border-color: rgba(215, 184, 148, 0.5);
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
            padding: 0 40px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        /* ===== HERO SECTION ===== */
        .hero {
            margin: 60px 0 80px;
            border-radius: 35px;
            overflow: hidden;
            position: relative;
            height: 500px;
            display: flex;
            align-items: center;
            box-shadow: 0 12px 40px rgba(139, 111, 78, 0.15);
        }

        .hero-image {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: 1;
        }

        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.35);
            z-index: 2;
        }

        .hero-content {
            position: relative;
            z-index: 3;
            color: white;
            padding: 60px 80px;
            max-width: 600px;
        }

        .hero-content h1 {
            font-family: 'Playfair Display', serif;
            font-size: 48px;
            font-weight: 700;
            margin-bottom: 30px;
            line-height: 1.2;
            letter-spacing: -1px;
            font-weight: 700;
        }

        .hero-content p {
            font-size: 16px;
            margin-bottom: 40px;
            opacity: 0.95;
            line-height: 1.85;
            font-weight: 400;
        }

        .btn-hero {
            display: inline-block;
            background: linear-gradient(135deg, #E7D6BF 0%, #D9CAAF 100%);
            color: #2C2C2C;
            padding: 16px 40px;
            border-radius: 25px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
        }

        .btn-hero:hover {
            background: linear-gradient(135deg, #D9CAAF 0%, #CBBC9C 100%);
            transform: translateY(-4px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25);
            border-color: rgba(255, 255, 255, 0.5);
        }

        /* ===== STATS SECTION ===== */
        .stats-section {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 40px;
            margin: 80px 0;
            padding: 80px 60px;
            background: linear-gradient(135deg, #F5EFE7 0%, #EDE5D8 50%, #F9F3EB 100%);
            border-radius: 40px;
        }

        .stat-card {
            background: linear-gradient(135deg, #FFFCFA 0%, #F8EFE5 100%);
            border-radius: 30px;
            padding: 50px 40px;
            display: flex;
            align-items: center;
            gap: 30px;
            box-shadow: 0 6px 25px rgba(139, 111, 78, 0.08);
            border: 1px solid rgba(215, 184, 148, 0.2);
            transition: all 0.4s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 35px rgba(139, 111, 78, 0.12);
        }

        .stat-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, #E8D9C8 0%, #D7B894 100%);
            border: 2px solid #D7B894;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            flex-shrink: 0;
            color: white;
        }

        .stat-content h3 {
            font-family: 'Playfair Display', serif;
            font-size: 42px;
            font-weight: 700;
            color: #2C2C2C;
            margin-bottom: 10px;
            letter-spacing: -0.5px;
        }

        .stat-content p {
            font-size: 16px;
            color: #6B6552;
            font-weight: 500;
        }

        /* ===== WHO WE ARE SECTION ===== */
        .who-we-are {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 50px;
            align-items: center;
            margin: 80px 0;
            background: linear-gradient(135deg, #FEF9F5 0%, #F9F1E8 50%, #F3EBE0 100%);
            border-radius: 32px;
            padding: 70px 60px;
            box-shadow: 0 8px 30px rgba(139, 111, 78, 0.1);
            border: 1px solid rgba(215, 184, 148, 0.15);
        }

        .who-we-are h2 {
            font-family: 'Playfair Display', serif;
            font-size: 52px;
            font-weight: 700;
            color: #2C2C2C;
            margin-bottom: 30px;
            line-height: 1.2;
            letter-spacing: -0.5px;
        }

        .who-we-are p {
            font-size: 16px;
            color: #6B6552;
            margin-bottom: 25px;
            line-height: 1.85;
            font-weight: 400;
        }

        .who-we-are-image {
            width: 100%;
            height: 400px;
            border-radius: 30px;
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
        }

        .who-we-are-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* ===== FEATURED PRODUCTS SECTION ===== */
        .products-section {
            margin: 80px 0;
            padding: 80px 60px;
            background: linear-gradient(135deg, #FFFAF5 0%, #F9F1E8 50%, #F3EBE0 100%);
            border-radius: 40px;
        }

        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 52px;
            font-weight: 700;
            color: #2C2C2C;
            text-align: center;
            margin-bottom: 60px;
            letter-spacing: -0.5px;
        }

        /* ===== CATEGORIES SECTION ===== */
        .categories-section {
            margin: 80px 0;
            padding: 80px 60px;
            background: linear-gradient(135deg, #F8F1E8 0%, #F0E8DC 50%, #FEF5ED 100%);
            border-radius: 40px;
        }

        .categories-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 35px;
            margin-bottom: 80px;
        }

        .categories-grid.has-odd .category-card:last-child {
            grid-column: 1 / -1;
            width: 100%;
            max-width: 350px;
            margin: 0 auto;
        }

        .category-card {
            border-radius: 25px;
            overflow: hidden;
            background: linear-gradient(135deg, #FFFBF8 0%, #FAF6F0 100%);
            box-shadow: 0 6px 25px rgba(139, 111, 78, 0.08);
            border: 1px solid rgba(215, 184, 148, 0.15);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            color: inherit;
            cursor: pointer;
            display: flex;
            flex-direction: column;
        }

        .category-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 14px 40px rgba(139, 111, 78, 0.15);
            border-color: rgba(215, 184, 148, 0.3);
        }

        .category-thumbnail {
            width: 100%;
            height: 250px;
            overflow: hidden;
            background: linear-gradient(135deg, #F5EFE7 0%, #EDE5D8 100%);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .category-thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .category-card:hover .category-thumbnail img {
            transform: scale(1.1);
        }

        .category-content {
            padding: 25px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .category-title {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            font-weight: 600;
            color: #2C2C2C;
            margin-bottom: 12px;
            letter-spacing: -0.3px;
        }

        .category-description {
            font-size: 14px;
            color: #7A7A6F;
            line-height: 1.6;
            flex: 1;
            font-weight: 400;
        }

        .category-count {
            font-size: 12px;
            color: #D7B894;
            font-weight: 600;
            margin-top: 18px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .products-grid {
            display: flex;
            overflow-x: scroll;
            gap: 30px;
            padding: 30px 20px;
            scroll-behavior: smooth;
            overflow-y: hidden;
        }

        .products-grid::-webkit-scrollbar {
            height: 8px;
        }

        .products-grid::-webkit-scrollbar-track {
            background: #f0f0f0;
            border-radius: 10px;
        }

        .products-grid::-webkit-scrollbar-thumb {
            background: #D7B894;
            border-radius: 10px;
        }

        .products-grid::-webkit-scrollbar-thumb:hover {
            background: #C9A878;
        }

        .product-card {
            flex: 0 0 280px;
            border-radius: 20px;
            overflow: hidden;
            background: linear-gradient(135deg, #FFFBF8 0%, #FAF6F0 100%);
            box-shadow: 0 6px 20px rgba(139, 111, 78, 0.08);
            border: 1px solid rgba(215, 184, 148, 0.1);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            color: inherit;
            cursor: pointer;
        }

        .product-card:hover {
            transform: scale(1.06) translateY(-8px);
            box-shadow: 0 14px 40px rgba(139, 111, 78, 0.15);
            border-color: rgba(215, 184, 148, 0.25);
        }

        .product-image {
            width: 100%;
            height: 280px;
            overflow: hidden;
            background: linear-gradient(135deg, #FFFAF5 0%, #F9F3EB 100%);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }

        .product-card:hover .product-image img {
            transform: scale(1.08);
        }

        .product-content {
            padding: 25px 20px;
            background: white;
        }

        .product-title {
            font-family: 'Playfair Display', serif;
            font-size: 20px;
            font-weight: 600;
            color: #2C2C2C;
            margin-bottom: 12px;
            line-height: 1.35;
            letter-spacing: -0.3px;
        }

        .product-description {
            font-size: 13px;
            color: #7A7A6F;
            line-height: 1.6;
            font-weight: 400;
        }

        /* Centered odd items */
        .products-grid {
            margin: 0 auto;
            max-width: fit-content;
        }

        /* ===== HOW WE SIMPLIFY SECTION ===== */
        .how-we-simplify {
            margin: 80px 0;
            padding: 80px 60px;
            background: linear-gradient(135deg, #F3EBE0 0%, #EAE0D5 50%, #F5EFE7 100%);
            border-radius: 40px;
        }

        .how-we-simplify h2 {
            font-family: 'Playfair Display', serif;
            font-size: 52px;
            font-weight: 700;
            color: #2C2C2C;
            text-align: center;
            margin-bottom: 60px;
            letter-spacing: -0.5px;
        }

        .simplify-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            align-items: start;
        }

        /* ===== WHY CHOOSE US SECTION ===== */
        .why-choose-us {
            margin: 80px 0;
            padding: 80px 60px;
            background: linear-gradient(135deg, #FEF5ED 0%, #F8F0E8 50%, #F3EBE0 100%);
            border-radius: 40px;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 35px;
        }

        .feature-card {
            background: linear-gradient(135deg, #FFFBF8 0%, #FAF6F0 100%);
            border-radius: 25px;
            padding: 40px;
            box-shadow: 0 6px 25px rgba(139, 111, 78, 0.08);
            border: 1px solid rgba(215, 184, 148, 0.15);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 14px 40px rgba(139, 111, 78, 0.15);
            border-color: rgba(215, 184, 148, 0.3);
        }

        .feature-card h3 {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            font-weight: 600;
            color: #2C2C2C;
            margin-bottom: 18px;
            letter-spacing: -0.3px;
        }

        .feature-card p {
            font-size: 15px;
            color: #6B6552;
            line-height: 1.7;
            margin-bottom: 28px;
            font-weight: 400;
        }

        .feature-image {
            width: 100%;
            height: 200px;
            border-radius: 20px;
            overflow: hidden;
            background: linear-gradient(135deg, #F5EFE7 0%, #EDE5D8 100%);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .feature-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .feature-card:hover .feature-image img {
            transform: scale(1.1);
        }

        .stacked-cards {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .simplify-card {
            background: linear-gradient(135deg, #FFFBF8 0%, #FAF6F0 100%);
            border-radius: 25px;
            padding: 35px 40px;
            padding-top: 80px;
            box-shadow: 0 6px 20px rgba(139, 111, 78, 0.08);
            border: 1px solid rgba(215, 184, 148, 0.1);
            position: relative;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .simplify-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 35px rgba(139, 111, 78, 0.12);
            border-color: rgba(215, 184, 148, 0.2);
        }

        .step-number {
            position: absolute;
            top: -10px;
            left: 40px;
            font-family: 'Playfair Display', serif;
            font-size: 48px;
            font-weight: 700;
            color: #D7B894;
            letter-spacing: -1px;
        }

        .simplify-card h3 {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            font-weight: 600;
            color: #2C2C2C;
            margin-bottom: 18px;
            letter-spacing: -0.3px;
        }

        .simplify-card p {
            font-size: 16px;
            color: #6B6552;
            line-height: 1.85;
            font-weight: 400;
        }

        .simplify-image {
            width: 100%;
            height: 450px;
            border-radius: 25px;
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
        }

        .simplify-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* ===== WHY CHOOSE US SECTION ===== */
        .why-choose-us {
            margin: 80px 0;
        }

        .why-choose-us h2 {
            font-family: 'Playfair Display', serif;
            font-size: 52px;
            font-weight: 700;
            color: #2C2C2C;
            text-align: center;
            margin-bottom: 60px;
            letter-spacing: -0.5px;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 40px;
        }

        .feature-card {
            border-radius: 25px;
            padding: 40px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
        }

        .feature-card:nth-child(1) {
            background: linear-gradient(135deg, #FFFBF8 0%, #FAF6F0 100%);
        }

        .feature-card:nth-child(2) {
            background: linear-gradient(135deg, #F5EDE5 0%, #EFE3D5 100%);
        }

        .feature-card:nth-child(3) {
            background: linear-gradient(135deg, #F0E5D5 0%, #E8D9CB 100%);
        }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 14px 40px rgba(139, 111, 78, 0.15);
        }

        .feature-card h3 {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            font-weight: 600;
            color: #2C2C2C;
            margin-bottom: 18px;
            letter-spacing: -0.3px;
        }

        .feature-card p {
            font-size: 16px;
            color: #6B6552;
            line-height: 1.85;
            margin-bottom: 28px;
            flex: 1;
            font-weight: 400;
        }

        .feature-image {
            width: 100%;
            height: 200px;
            border-radius: 20px;
            overflow: hidden;
        }

        .feature-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* ===== CATEGORIES SECTION ===== */
        .categories-section {
            margin: 80px 0;
        }

        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 52px;
            font-weight: 700;
            color: #2C2C2C;
            text-align: center;
            margin-bottom: 60px;
        }

        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 40px;
        }

        .category-card {
            background: white;
            border-radius: 30px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
            display: flex;
            flex-direction: column;
        }

        .category-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.12);
        }

        .category-thumbnail {
            width: 100%;
            height: 250px;
            background: #F5EFE7;
            overflow: hidden;
            position: relative;
        }

        .category-thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            padding: 20px;
        }

        .category-content {
            padding: 30px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .category-title {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            font-weight: 600;
            color: #2C2C2C;
            margin-bottom: 10px;
        }

        .category-description {
            font-size: 14px;
            color: #5A543E;
            line-height: 1.6;
            margin-bottom: 15px;
            flex: 1;
        }

        .category-count {
            font-size: 13px;
            color: #A89080;
            font-weight: 500;
        }

        /* ===== PRODUCTS SECTION ===== */
        .products-section {
            margin: 80px 0 100px;
        }

        .products-grid {
            display: flex;
            gap: 30px;
            overflow-x: auto;
            scroll-behavior: smooth;
            padding: 20px 0;
            /* Hide scrollbar */
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        .products-grid::-webkit-scrollbar {
            display: none;
        }

        .product-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            text-decoration: none;
            color: inherit;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            width: 320px;
            transform-origin: center;
        }

        /* Efek fokus saat hover */
        .product-card:hover {
            transform: scale(1.08);
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.15);
        }

        /* Warna latar yang bervariasi namun harmonis */
        .product-card:nth-child(1) .product-image {
            background: linear-gradient(135deg, #F5EFE7 0%, #FFFBF5 100%);
        }

        .product-card:nth-child(2) .product-image {
            background: linear-gradient(135deg, #FFF8F3 0%, #FCF4ED 100%);
        }

        .product-card:nth-child(3) .product-image {
            background: linear-gradient(135deg, #FEF9F1 0%, #FDF5EA 100%);
        }

        .product-card:nth-child(4) .product-image {
            background: linear-gradient(135deg, #F9F3EC 0%, #F5EEE7 100%);
        }

        .product-card:nth-child(5) .product-image {
            background: linear-gradient(135deg, #FEF4E4 0%, #FAF0E6 100%);
        }

        .product-card:nth-child(6) .product-image {
            background: linear-gradient(135deg, #F8F3E8 0%, #F4EDE4 100%);
        }

        .product-card:nth-child(n+7) .product-image {
            background: linear-gradient(135deg, #FFFBF5 0%, #F5EFE7 100%);
        }

        .product-image {
            width: 100%;
            height: 280px;
            overflow: hidden;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            padding: 25px;
            transition: transform 0.4s ease;
        }

        .product-card:hover .product-image img {
            transform: scale(1.05);
        }

        .product-content {
            padding: 35px 30px;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .product-title {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            font-weight: 700;
            color: #2C2C2C;
            margin-bottom: 15px;
            line-height: 1.3;
        }

        .product-description {
            font-size: 14px;
            color: #5A543E;
            line-height: 1.6;
        }

        /* ===== FOOTER ===== */
        footer {
        background: linear-gradient(135deg, #352E27 0%, #2C2520 50%, #1F1A15 100%);
        color: white;
        padding: 80px 40px 20px;
        margin-top: 100px;
        }

        .footer-content {
            max-width: 1400px;
            margin: 0 auto;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 60px;
            margin-bottom: 50px;
        }

        .footer-section h3 {
            font-family: 'Playfair Display', serif;
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 25px;
            color: #D7B894;
            letter-spacing: -0.3px;
        }

        .footer-section p,
        .footer-section a {
            font-size: 14px;
            color: #C5C5C5;
            line-height: 1.9;
            text-decoration: none;
            transition: color 0.3s ease;
            font-weight: 400;
        }

        .footer-section a:hover {
            color: #D7B894;
        }

        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 15px;
        }

        .social-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 45px;
            height: 45px;
            background: rgba(215, 184, 148, 0.15);
            border-radius: 50%;
            color: #D7B894;
            text-decoration: none;
            font-size: 18px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid rgba(215, 184, 148, 0.2);
        }

        .social-link:hover {
            background: #D7B894;
            color: white;
            transform: translateY(-5px);
            border-color: #D7B894;
            box-shadow: 0 8px 20px rgba(215, 184, 148, 0.25);
        }

        .footer-bottom {
            text-align: center;
            padding-top: 40px;
            border-top: 1px solid rgba(215, 184, 148, 0.15);
            font-size: 13px;
            color: #999;
            font-weight: 400;
        }

        /* ===== WHATSAPP BUTTON ===== */
        .whatsapp-button {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 999;
            width: 60px;
            height: 60px;
            background: #25D366;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 28px;
            text-decoration: none;
            box-shadow: 0 4px 20px rgba(37, 211, 102, 0.3);
            transition: all 0.3s ease;
        }

        .whatsapp-button:hover {
            transform: scale(1.1);
            box-shadow: 0 8px 30px rgba(37, 211, 102, 0.4);
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1024px) {
        .header-content {
        padding: 15px 30px;
        }

        main {
        padding: 0 30px;
        }

        .hero-content {
        padding: 40px 60px;
        max-width: 500px;
        }

        .stats-section {
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
        padding: 60px 40px;
        }

        .who-we-are {
        grid-template-columns: 1fr;
        padding: 50px 40px;
        }

        .simplify-grid {
        grid-template-columns: 1fr;
        gap: 40px;
        }

        .features-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 25px;
        }

        .hero-content h1 {
        font-size: 36px;
        }

        .section-title {
        font-size: 40px;
        }

         .products-section {
             padding: 60px 40px;
         }

         .products-grid {
             gap: 25px;
             padding: 25px 15px;
         }

         .product-card {
             flex: 0 0 240px;
         }

         .product-image {
             height: 240px;
         }
        
        .categories-section {
            padding: 60px 40px;
        }

        .categories-grid {
            gap: 25px;
            grid-template-columns: repeat(2, 1fr);
        }
         }

        @media (max-width: 768px) {
            * {
                box-sizing: border-box;
            }

            html, body {
                font-size: 14px;
                overflow-x: hidden;
            }

            .header-content {
                padding: 12px 15px;
                justify-content: space-between;
            }

            header {
                box-shadow: 0 4px 15px rgba(139, 111, 78, 0.08);
            }

            .logo span {
                font-size: 16px;
                line-height: 1.2;
                word-break: break-word;
                max-width: 120px;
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
                background: linear-gradient(180deg, #F8F5F1 0%, #F5F1EA 100%);
                flex-direction: column;
                gap: 0;
                padding: 0;
                margin: 0;
                max-height: 0;
                overflow: hidden;
                transition: max-height 0.3s ease;
                box-shadow: none;
                z-index: 998;
                border-top: 1px solid rgba(215, 184, 148, 0.1);
            }

            .nav-menu.active {
                max-height: 400px;
                box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            }

            .nav-menu a {
                padding: 14px 15px;
                font-size: 13px;
                border-bottom: 1px solid rgba(215, 184, 148, 0.1);
                display: block;
                color: #3A3A3A;
                text-decoration: none;
                font-weight: 500;
            }

            .nav-menu a:last-child {
                border-bottom: none;
            }

            main {
                padding: 0 12px;
                margin-top: 60px;
            }

            /* Hero Subtitle Mobile */
            main > section[style*="padding: 40px"] {
                padding: 20px 12px !important;
                margin: -10px 12px 30px 12px !important;
            }

            main > section[style*="padding: 40px"] p {
                font-size: 14px !important;
                line-height: 1.5 !important;
            }

            .hero {
                height: 250px;
                margin: 25px 0 35px;
                border-radius: 15px;
                box-shadow: 0 6px 15px rgba(139, 111, 78, 0.1);
            }

            .hero-content {
                padding: 20px 20px;
                max-width: 100%;
            }

            .hero-content h1 {
                font-size: 22px;
                margin-bottom: 10px;
                letter-spacing: -0.5px;
                font-weight: 700;
            }

            .hero-content p {
                font-size: 13px;
                margin-bottom: 15px;
                line-height: 1.5;
            }

            .btn-hero {
                padding: 10px 24px;
                font-size: 12px;
            }

            .stat-card {
                flex-direction: column;
                text-align: center;
                gap: 12px;
                padding: 18px 15px;
                border-radius: 15px;
            }

            .stat-icon {
                width: 60px;
                height: 60px;
                font-size: 30px;
            }

            .stat-content h3 {
                font-size: 24px;
            }

            .stat-content p {
                font-size: 13px;
            }

            .stats-section {
                grid-template-columns: 1fr;
                gap: 15px;
                padding: 40px 15px;
                margin: 50px 0;
            }

            .who-we-are {
                grid-template-columns: 1fr;
                padding: 35px 15px;
                margin: 50px 0;
                gap: 30px;
            }

            .who-we-are h2 {
                font-size: 32px;
            }

            .who-we-are p {
                font-size: 14px;
            }

            .who-we-are-image {
                height: 250px;
                border-radius: 20px;
            }

            .simplify-grid {
                grid-template-columns: 1fr;
                gap: 30px;
                padding: 0;
            }

            .simplify-card {
                padding: 25px 20px;
                padding-top: 70px;
                border-radius: 20px;
            }

            .step-number {
                font-size: 36px;
            }

            .simplify-card h3 {
                font-size: 20px;
            }

            .simplify-card p {
                font-size: 14px;
            }

            .simplify-image {
                height: 300px;
                border-radius: 20px;
            }

            .features-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .feature-card {
                padding: 30px 20px;
                border-radius: 20px;
            }

            .feature-card h3 {
                font-size: 20px;
            }

            .feature-card p {
                font-size: 14px;
            }

            .feature-image {
                height: 180px;
                border-radius: 15px;
            }

            .how-we-simplify {
                padding: 40px 15px;
                margin: 50px 0;
            }

            .how-we-simplify h2 {
                font-size: 32px;
            }

            .why-choose-us {
                padding: 40px 15px;
                margin: 50px 0;
            }

            .why-choose-us h2 {
                font-size: 32px;
            }

            .section-title {
                font-size: 28px;
                margin-bottom: 30px;
                letter-spacing: -0.3px;
            }

            .categories-section {
            padding: 40px 15px;
            margin: 50px 0;
            }

            .categories-grid {
            grid-template-columns: 1fr;
            gap: 12px;
            margin-bottom: 40px;
            }

            .categories-grid.has-odd .category-card:last-child {
            grid-column: auto;
            max-width: none;
            margin: 0;
            width: 100%;
            }

            .category-card {
            border-radius: 15px;
                overflow: hidden;
             }

            /* Warna background kategori - berbeda tapi satu nada (biru telor asin theme) */
            .category-card:nth-child(1) {
                 background: linear-gradient(135deg, #FFF9F0 0%, #FEF4E8 100%);
            }

            .category-card:nth-child(2) {
                 background: linear-gradient(135deg, #FFFBF7 0%, #FCF5E9 100%);
            }

            .category-card:nth-child(3) {
                 background: linear-gradient(135deg, #FEF8F3 0%, #FAF2E6 100%);
            }

            .category-card:nth-child(4) {
                 background: linear-gradient(135deg, #FFF9F0 0%, #FDF4EA 100%);
             }

             .category-card:nth-child(5) {
                 background: linear-gradient(135deg, #FFFBF7 0%, #FBF3E3 100%);
             }

             .category-card:nth-child(n+6) {
                 background: linear-gradient(135deg, #FEF5ED 0%, #F9EDDD 100%);
             }

             .category-thumbnail {
                 height: 180px;
                 background: linear-gradient(135deg, #F5EFE7 0%, #EDE5D8 100%);
             }

             .category-content {
                 padding: 18px;
             }

             .category-title {
                 font-size: 16px;
             }

             .category-description {
                 font-size: 12px;
             }

            .products-section {
            padding: 30px 12px;
            margin: 35px 0;
            background: linear-gradient(135deg, #FFFAF5 0%, #F9F1E8 50%, #F3EBE0 100%);
            border-radius: 25px;
            }

            .products-grid {
            padding: 15px 0;
            gap: 10px;
            margin: 0 -12px;
            padding-left: 12px;
            padding-right: 12px;
            scroll-padding: 12px;
            -webkit-overflow-scrolling: touch;
            scroll-behavior: smooth;
            }

            .products-grid::-webkit-scrollbar {
            height: 4px;
            }

            .products-grid::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.05);
            border-radius: 2px;
            }

            .products-grid::-webkit-scrollbar-thumb {
            background: #D7B894;
            border-radius: 2px;
            }

            .product-card {
            flex: 0 0 140px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(139, 111, 78, 0.08);
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                transform-origin: center;
            }

            .product-card:active {
                transform: scale(0.98);
            }

            .product-image {
                height: 160px;
                border-radius: 15px 15px 0 0;
            }

            .product-image img {
                padding: 15px;
            }

            .product-content {
                padding: 12px 10px;
                min-height: 70px;
            }

            .product-title {
                font-family: 'Playfair Display', serif;
                font-size: 13px;
                font-weight: 600;
                margin-bottom: 5px;
                line-height: 1.3;
                color: #2C2C2C;
            }

            .product-description {
                font-size: 11px;
                color: #7A7A6F;
                line-height: 1.4;
            }

            .footer-grid {
                gap: 30px;
                margin-bottom: 30px;
            }

            .footer-section h3 {
                font-size: 16px;
            }

            .footer-section p,
            .footer-section a {
                font-size: 13px;
            }

            .social-link {
                width: 40px;
                height: 40px;
                font-size: 16px;
            }

            .footer-bottom {
                font-size: 12px;
                padding-top: 25px;
            }

            .whatsapp-button {
                width: 55px;
                height: 55px;
                bottom: 20px;
                right: 20px;
                font-size: 24px;
            }
        }

        @media (max-width: 480px) {
            .header-content {
                padding: 10px 12px;
            }

            .logo span {
                font-size: 14px;
                max-width: 100px;
            }

            main {
                padding: 0 12px;
            }

            .hero {
                height: 250px;
                margin: 25px 0 40px;
                border-radius: 18px;
            }

            .hero-content {
                padding: 20px 25px;
            }

            .hero-content h1 {
                font-size: 20px;
                margin-bottom: 10px;
            }

            .hero-content p {
                font-size: 13px;
                margin-bottom: 15px;
            }

            .btn-hero {
                padding: 10px 25px;
                font-size: 12px;
            }

            .stats-section {
                padding: 30px 12px;
                margin: 40px 0;
            }

            .stat-card {
                padding: 18px 12px;
            }

            .stat-content h3 {
                font-size: 20px;
            }

            .stat-content p {
                font-size: 12px;
            }

            .section-title {
                font-size: 24px;
                margin-bottom: 25px;
            }

            .who-we-are {
                padding: 30px 12px;
                margin: 40px 0;
            }

            .who-we-are h2 {
                font-size: 26px;
            }

            .who-we-are p {
                font-size: 13px;
            }

            .who-we-are-image {
                height: 200px;
            }

            .how-we-simplify {
                padding: 30px 12px;
                margin: 40px 0;
            }

            .simplify-grid {
                gap: 20px;
            }

            .simplify-card {
                padding: 20px 15px;
                padding-top: 60px;
            }

            .step-number {
                font-size: 30px;
                top: -5px;
                left: 15px;
            }

            .simplify-card h3 {
                font-size: 18px;
            }

            .simplify-card p {
                font-size: 13px;
            }

            .simplify-image {
                height: 250px;
            }

            .why-choose-us {
                padding: 30px 12px;
                margin: 40px 0;
            }

            .why-choose-us h2 {
                font-size: 26px;
            }

            .features-grid {
                gap: 15px;
            }

            .feature-card {
                padding: 25px 15px;
            }

            .feature-card h3 {
                font-size: 18px;
            }

            .feature-card p {
                font-size: 13px;
                margin-bottom: 20px;
            }

            .feature-image {
                height: 150px;
            }

            .categories-section {
                padding: 30px 12px;
                margin: 40px 0;
            }

            .categories-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .category-thumbnail {
                height: 160px;
            }

            .category-content {
                padding: 15px;
            }

            .category-title {
                font-size: 16px;
            }

            .category-description {
                font-size: 12px;
            }

            .products-section {
                padding: 25px 10px;
                margin: 30px 0;
                border-radius: 18px;
            }

            .products-grid {
                padding: 12px 0;
                gap: 10px;
                margin: 0 -10px;
                padding-left: 10px;
                padding-right: 10px;
                scroll-padding: 10px;
            }

            .products-grid::-webkit-scrollbar {
                height: 5px;
            }

            .product-card {
                flex: 0 0 140px;
                border-radius: 12px;
                box-shadow: 0 2px 8px rgba(139, 111, 78, 0.08);
            }

            .product-image {
                height: 140px;
                border-radius: 12px 12px 0 0;
            }

            .product-image img {
                padding: 12px;
            }

            .product-content {
                padding: 10px 8px;
                min-height: 55px;
            }

            .product-title {
                font-size: 12px;
                font-weight: 600;
                margin-bottom: 4px;
                line-height: 1.3;
            }

            .product-description {
                font-size: 10px;
                line-height: 1.3;
            }

            footer {
                padding: 50px 12px 15px;
            }

            .footer-grid {
                grid-template-columns: 1fr;
                gap: 25px;
                margin-bottom: 25px;
            }

            .footer-section h3 {
                font-size: 15px;
            }

            .footer-section p,
            .footer-section a {
                font-size: 12px;
            }

            .whatsapp-button {
                width: 50px;
                height: 50px;
                bottom: 15px;
                right: 15px;
                font-size: 22px;
            }
        }
    </style>
</head>
<body>
<!-- Loading Splash Screen -->
<div class="loading-splash" id="loading-splash">
         <div class="loading-content">
             <div class="loading-title-container">
                 <div class="loading-title-top">DMoment</div>
                 <div class="loading-title-bottom">Tangerang</div>
             </div>
             <div class="loading-spinner"></div>
             <p class="loading-text">Memuat...</p>
         </div>
     </div>

     <!-- Header Fixed -->
     <header>
    <div class="header-content">
    <div style="display: flex; align-items: center; gap: 20px;">
    <?php if (isset($settings['site_logo']) && $settings['site_logo']): ?>
    <img src="<?= htmlspecialchars($settings['site_logo']) ?>" alt="Logo" style="height: 50px; object-fit: contain;">
    <?php endif; ?>
    <a href="index.php" class="logo">
    <span><?= htmlspecialchars($settings['navbar_title'] ?? $settings['site_title'] ?? 'DMoment') ?></span>
    </a>
    </div>
    <button class="hamburger-menu" id="hamburger-toggle">
    <span></span>
    <span></span>
    <span></span>
    </button>
    <nav class="nav-menu" id="nav-menu">
            <a href="#categories">Kategori</a>
                <a href="#products">Produk</a>
                 <a href="contact.php" class="btn-contact">Hubungi Kami</a>
                 <a href="admin/" class="btn-contact">Admin</a>
             </nav>
         </div>
     </header>

    <main>
        <!-- Hero Section -->
        <section class="hero" data-aos="fade-up">
            <?php if (isset($settings['hero_video']) && !empty($settings['hero_video'])): ?>
            <video class="hero-image" autoplay muted loop playsinline preload="metadata" controls>
            <source src="assets/videos/<?= htmlspecialchars($settings['hero_video']) ?>" type="video/mp4">
            Your browser does not support the video tag.
            </video>
            <?php else: ?>
                <img src="https://via.placeholder.com/1920x900?text=Hero+Image" alt="Hero" class="hero-image">
             <?php endif; ?>
            <div class="hero-overlay"></div>
            <div class="hero-content">
            <h1><?= htmlspecialchars($settings['site_title'] ?? 'DMoment') ?></h1>
            <p><?= htmlspecialchars($settings['hero_tagline'] ?? 'Solusi lengkap untuk kebutuhan acara spesial Anda') ?></p>
            <a href="#categories" class="btn-hero">Jelajahi Koleksi →</a>
            </div>
            </section>

            <!-- Hero Subtitle Section -->
            <?php if (isset($settings['hero_subtitle']) && $settings['hero_subtitle']): ?>
            <section style="padding: 40px 40px; text-align: center; margin: -20px 40px 60px 40px;">
            <p style="font-family: 'Playfair Display', serif; font-size: 20px; font-style: italic; color: #5A543E; line-height: 1.8; max-width: 800px; margin: 0 auto; font-weight: 500;">
            <?= nl2br(htmlspecialchars($settings['hero_subtitle'])) ?>
            </p>
            </section>
            <?php endif; ?>

         <!-- Stats Section -->
        <?php
        $stmt = $pdo->prepare("SELECT COUNT(*) as total_items FROM items WHERE is_active = 1");
        $stmt->execute();
        $items_count = $stmt->fetch(PDO::FETCH_ASSOC)['total_items'];

        $stmt = $pdo->prepare("SELECT COUNT(*) as total_categories FROM categories");
        $stmt->execute();
        $categories_count = $stmt->fetch(PDO::FETCH_ASSOC)['total_categories'];
        ?>
        <section class="stats-section" data-aos="fade-up">
            <div class="stat-card">
                <div class="stat-icon"></div>
                <div class="stat-content">
                    <h3><?= $items_count ?></h3>
                    <p>Produk Pilihan</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"></div>
                <div class="stat-content">
                    <h3><?= $categories_count ?></h3>
                    <p>Kategori Lengkap</p>
                </div>
            </div>
        </section>

        <!-- Who We Are Section -->
        <section class="who-we-are" data-aos="fade-up">
        <div>
        <h2>Tentang Kami</h2>
        <p><?= htmlspecialchars($settings['site_description'] ?? 'Kami menyediakan solusi lengkap untuk kebutuhan acara spesial Anda.') ?></p>
        <p><?= htmlspecialchars($settings['site_description'] ?? '') ?></p>
        </div>
        <div class="who-we-are-image">
        <?php if (isset($settings['about_image']) && $settings['about_image']): ?>
                <img src="<?= htmlspecialchars($settings['about_image']) ?>" alt="About Us">
                <?php else: ?>
                     <img src="https://via.placeholder.com/500x500?text=About+Image" alt="About Us">
                 <?php endif; ?>
             </div>
         </section>

        <!-- How We Simplify Section -->
        <section class="how-we-simplify" data-aos="fade-up">
            <h2 class="section-title">Bagaimana Kami Membantu Anda</h2>
            <div class="simplify-grid">
                <div class="stacked-cards">
                    <div class="simplify-card">
                        <span class="step-number">01</span>
                        <h3>Konsultasi Gratis</h3>
                        <p>Dapatkan konsultasi gratis dari tim profesional kami untuk merencanakan acara impian Anda.</p>
                    </div>
                    <div class="simplify-card">
                        <span class="step-number">02</span>
                        <h3>Pilihan Beragam</h3>
                        <p>Jelajahi ribuan pilihan produk dan layanan dari kategori yang kami sediakan.</p>
                    </div>
                    <div class="simplify-card">
                        <span class="step-number">03</span>
                        <h3>Eksekusi Sempurna</h3>
                        <p>Tim berpengalaman kami siap mewujudkan acara Anda dengan detail yang sempurna.</p>
                    </div>
                </div>
                <div class="simplify-image">
                    <?php if (isset($settings['help_image']) && $settings['help_image']): ?>
                        <img src="<?= htmlspecialchars($settings['help_image']) ?>" alt="Process">
                    <?php else: ?>
                        <img src="https://via.placeholder.com/700x450?text=Process+Image" alt="Process">
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- Why Choose Us Section -->
        <section class="why-choose-us" data-aos="fade-up">
        <h2 class="section-title">Mengapa Memilih Kami</h2>
        <div class="features-grid">
        <div class="feature-card">
        <h3>Profesional Berpengalaman</h3>
        <p>Tim kami memiliki pengalaman bertahun-tahun dalam industri event dan dekorasi.</p>
        <div class="feature-image">
        <?php if (isset($settings['feature1_image']) && $settings['feature1_image']): ?>
                <img src="<?= htmlspecialchars($settings['feature1_image']) ?>" alt="Professional">
                <?php else: ?>
                    <img src="https://via.placeholder.com/300x200?text=Professional" alt="Professional">
            <?php endif; ?>
        </div>
        </div>
        <div class="feature-card">
        <h3>Kualitas Premium</h3>
            <p>Setiap produk dan layanan kami dipilih dengan standar kualitas tertinggi.</p>
            <div class="feature-image">
            <?php if (isset($settings['feature2_image']) && $settings['feature2_image']): ?>
                <img src="<?= htmlspecialchars($settings['feature2_image']) ?>" alt="Quality">
            <?php else: ?>
            <img src="https://via.placeholder.com/300x200?text=Quality" alt="Quality">
            <?php endif; ?>
            </div>
            </div>
                <div class="feature-card">
                     <h3>Harga Kompetitif</h3>
                     <p>Kami menawarkan harga terbaik dengan kualitas yang tidak pernah dikompromikan.</p>
                     <div class="feature-image">
                         <?php if (isset($settings['feature3_image']) && $settings['feature3_image']): ?>
                             <img src="<?= htmlspecialchars($settings['feature3_image']) ?>" alt="Price">
                         <?php else: ?>
                             <img src="https://via.placeholder.com/300x200?text=Price" alt="Price">
                         <?php endif; ?>
                     </div>
                 </div>
             </div>
         </section>

        <!-- Categories Section -->
        <?php if (!empty($categories)): ?>
            <section class="categories-section" id="categories" data-aos="fade-up">
                <h2 class="section-title">Kategori Pilihan</h2>
                <div class="categories-grid">
                    <?php foreach ($categories as $category): ?>
                        <a href="category.php?slug=<?= htmlspecialchars($category['slug']) ?>" class="category-card">
                            <div class="category-thumbnail">
                                <?php if ($category['thumbnail']): ?>
                                    <img src="assets/uploads/thumbnails/<?= htmlspecialchars($category['thumbnail']) ?>" 
                                         alt="<?= htmlspecialchars($category['title']) ?>">
                                <?php else: ?>
                                    <div style="display: flex; align-items: center; justify-content: center; height: 100%; font-size: 60px; color: #ddd;">Category</div>
                                <?php endif; ?>
                            </div>
                            <div class="category-content">
                                <h3 class="category-title"><?= htmlspecialchars($category['title']) ?></h3>
                                <p class="category-description"><?= htmlspecialchars(substr($category['description'], 0, 80)) ?>...</p>
                                <p class="category-count">
                                    <?= $category['item_count'] > 0 ? $category['item_count'] . " Item" : "Belum ada item" ?>
                                </p>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- Products Section -->
        <?php if (!empty($featured_items)): ?>
            <section class="products-section" id="products" data-aos="fade-up">
                <h2 class="section-title">Produk Unggulan</h2>
                <div class="products-grid">
                    <?php foreach (array_slice($featured_items, 0, 6) as $product): ?>
                        <a href="category.php?slug=<?= htmlspecialchars($product['category_slug']) ?>#<?= htmlspecialchars($product['id']) ?>" class="product-card">
                            <div class="product-image">
                                <?php if ($product['wallpaper_item']): ?>
                                    <img src="assets/uploads/wallpapers/<?= htmlspecialchars($product['wallpaper_item']) ?>" 
                                         alt="<?= htmlspecialchars($product['title']) ?>">
                                <?php else: ?>
                                    <div style="display: flex; align-items: center; justify-content: center; height: 100%; font-size: 60px; color: #ddd;">Product</div>
                                <?php endif; ?>
                            </div>
                            <div class="product-content">
                                <h3 class="product-title"><?= htmlspecialchars($product['title']) ?></h3>
                                <p class="product-description"><?= htmlspecialchars(substr($product['description'], 0, 100)) ?>...</p>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <!-- Footer -->
    <footer>
        <div class="footer-content">
            <div class="footer-grid">
                <div class="footer-section">
                    <h3>Tentang Kami</h3>
                    <p><?= htmlspecialchars($settings['site_description'] ?? '') ?></p>
                </div>
                <div class="footer-section">
                    <h3>Hubungi Kami</h3>
                    <p>
                        <?php if (isset($settings['address'])): ?>
                            <?= htmlspecialchars($settings['address']) ?><br>
                        <?php endif; ?>
                        <?php if (isset($settings['email'])): ?>
                            <a href="mailto:<?= htmlspecialchars($settings['email']) ?>">
                                <?= htmlspecialchars($settings['email']) ?>
                            </a><br>
                        <?php endif; ?>
                        <?php if (isset($settings['whatsapp_number'])): ?>
                            <?= htmlspecialchars($settings['whatsapp_number']) ?>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="footer-section">
                    <h3>Ikuti Kami</h3>
                    <div class="social-links">
                        <?php foreach ($social_media as $media): ?>
                            <a href="<?= htmlspecialchars($media['url']) ?>" target="_blank" class="social-link" title="<?= htmlspecialchars($media['platform']) ?>">
                                <?php
                                    $platform = strtolower($media['platform']);
                                    switch ($platform) {
                                        case 'instagram': echo 'IG'; break;
                                        case 'facebook': echo 'FB'; break;
                                        case 'tiktok': echo 'TK'; break;
                                        case 'youtube': echo 'YT'; break;
                                        case 'email': echo 'EMAIL'; break;
                                        default: echo 'Link';
                                    }
                                ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($settings['site_title'] ?? 'DMoment') ?>. All Rights Reserved.</p>
            </div>
        </div>
    </footer>

    <!-- WhatsApp Button -->
    <?php if (isset($settings['whatsapp_number'])): ?>
        <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $settings['whatsapp_number']) ?>" target="_blank" class="whatsapp-button" title="Chat via WhatsApp">
            <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M16 2C8.27 2 2 8.27 2 16C2 18.64 2.74 21.12 4 23.2L2.2 29.6C1.88 30.64 2.92 31.68 3.96 31.36L10.4 29.6C12.48 30.88 15.04 31.56 16 31.56C23.73 31.56 30 25.29 30 17.56C30 9.83 23.73 2 16 2ZM22.6 21.6C22.24 22.36 21.2 22.84 20.28 23C19.64 23.12 18.76 23.2 17.56 22.6C16.88 22.28 15.88 21.84 14.68 20.48C12.52 18.04 11.6 14.68 11.48 14.44C11.36 14.2 10.44 12.8 10.44 11.36C10.44 9.92 11.16 9.2 11.52 8.8C11.8 8.48 12.2 8.4 12.52 8.4C12.76 8.4 13 8.4 13.2 8.4C13.44 8.4 13.8 8.32 14.08 8.96C14.36 9.6 15.04 11.36 15.16 11.6C15.28 11.84 15.28 12.12 15.04 12.4C14.8 12.68 14.68 12.92 14.4 13.24C14.16 13.52 13.88 13.84 14.12 14.16C14.36 14.48 15.04 15.52 16.04 16.36C17.32 17.44 18.36 17.8 18.68 18.04C19 18.28 19.28 18.24 19.52 17.96C19.76 17.68 20.48 16.76 20.76 16.36C21.04 15.96 21.32 16.04 21.68 16.2C22.04 16.36 23.8 17.32 24.08 17.56C24.36 17.8 24.44 18.08 24.44 18.32C24.44 18.56 24.24 19.48 22.6 21.6Z" fill="white"/>
            </svg>
        </a>
    <?php endif; ?>

    <!-- AOS Script -->
    <script src="https://unpkg.com/aos@next/dist/aos.js"></script>
    <script>
        // Hide loading splash when page is ready
        window.addEventListener('load', () => {
            const splash = document.getElementById('loading-splash');
            if (splash) {
            setTimeout(() => {
                splash.classList.add('fade-out');
                 }, 800); // Show loading for 800ms
             }
         });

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

          // Handle odd category items centering
          const categoriesGrid = document.querySelector('.categories-grid');
          if (categoriesGrid) {
              const categoryCards = categoriesGrid.querySelectorAll('.category-card');
              if (categoryCards.length % 3 !== 0) {
                  categoriesGrid.classList.add('has-odd');
              }
          }

                 // Products Carousel - Infinite Loop Carousel (Stable Version)
                 const productsGrid = document.querySelector('.products-grid');
                 if (productsGrid) {
                 const originalCards = productsGrid.querySelectorAll('.product-card:not(.clone)');
                 
                 // Dynamic card width based on screen size
                 let cardWidth = window.innerWidth <= 768 ? 160 : 280;
                  let gap = window.innerWidth <= 768 ? 12 : 30;
                  const cardTotalWidth = cardWidth + gap; // Total width with gap

                 // Background colors harmonis untuk setiap card
                 const colors = [
                     'linear-gradient(135deg, #FFFAF5 0%, #F9F3EB 100%)',
                     'linear-gradient(135deg, #FEF8F3 0%, #FAF2E6 100%)',
                     'linear-gradient(135deg, #FFF9F0 0%, #F8EEDD 100%)',
                     'linear-gradient(135deg, #FFFBF7 0%, #FCF5E9 100%)',
                     'linear-gradient(135deg, #FEF5ED 0%, #F9EDDD 100%)',
                     'linear-gradient(135deg, #FFFEF9 0%, #FBF3E3 100%)'
                 ];

                 // Apply background colors
                 originalCards.forEach((card, index) => {
                     card.setAttribute('data-index', index);
                     const imageDiv = card.querySelector('.product-image');
                     if (imageDiv) {
                         imageDiv.style.background = colors[index % colors.length];
                     }
                 });

                 // Clone first 3 cards ONCE saja untuk infinite effect
                 if (document.querySelectorAll('.product-card.clone').length === 0) {
                     const cardsToClone = Array.from(originalCards).slice(0, 3);
                     cardsToClone.forEach((card, index) => {
                         const clone = card.cloneNode(true);
                         clone.classList.add('clone');
                         clone.setAttribute('data-clone', 'true');
                         const imageDiv = clone.querySelector('.product-image');
                         if (imageDiv) {
                             imageDiv.style.background = colors[index % colors.length];
                         }
                         productsGrid.appendChild(clone);
                     });
                 }

                 // Center focus effect dengan debounce (disabled on mobile)
                 let focusTimeout;
                 const isMobile = window.innerWidth <= 768;
                 const updateCardFocus = () => {
                 if (isMobile) return; // Skip focus effect on mobile for better performance
                 
                 clearTimeout(focusTimeout);
                      focusTimeout = setTimeout(() => {
                 const gridRect = productsGrid.getBoundingClientRect();
                 const gridCenter = gridRect.left + gridRect.width / 2;

                 const allCards = productsGrid.querySelectorAll('.product-card');
                 allCards.forEach(card => {
                 const cardRect = card.getBoundingClientRect();
                 const cardCenter = cardRect.left + cardRect.width / 2;
                 const distance = Math.abs(cardCenter - gridCenter);
                              const maxDistance = gridRect.width / 2;
                 const scale = Math.max(1, 1.15 - (distance / maxDistance) * 0.15);
                 const shadowIntensity = Math.max(0, 1 - (distance / maxDistance));

                         card.style.transform = `scale(${scale})`;
                             card.style.boxShadow = `0 ${8 + shadowIntensity * 12}px ${15 + shadowIntensity * 20}px rgba(0, 0, 0, ${0.08 + shadowIntensity * 0.08})`;
                          });
                      }, 10);
                  };

                 // Smooth infinite loop handler
                 let isLooping = false;
                 const handleInfiniteScroll = () => {
                 if (isLooping) return;
                 
                 const scrollLeft = productsGrid.scrollLeft;
                 const scrollWidth = productsGrid.scrollWidth;
                 const clientWidth = productsGrid.clientWidth;
                 const totalOriginalWidth = originalCards.length * cardTotalWidth;
                 
                 // Reset ke awal ketika mencapai clone section
                 if (scrollLeft >= totalOriginalWidth - gap) {
                 isLooping = true;
                 productsGrid.style.scrollBehavior = 'auto';
                 productsGrid.scrollLeft = 0;
                 setTimeout(() => {
                 isLooping = false;
                 }, 50);
                 }
                 
                 // Jump ke akhir ketika scroll ke belakang dari awal
                 if (scrollLeft < cardTotalWidth && scrollLeft > 0 && productsGrid.getAttribute('data-was-scrolling') === 'true') {
                     isLooping = true;
                 productsGrid.style.scrollBehavior = 'auto';
                 productsGrid.scrollLeft = totalOriginalWidth - clientWidth;
                 setTimeout(() => {
                     isLooping = false;
                 }, 50);
                 }
                 
                 // Track if we're scrolling
                 if (scrollLeft > cardTotalWidth) {
                     productsGrid.setAttribute('data-was-scrolling', 'true');
                 }
                 };

                 // Scroll event dengan fokus update
                 productsGrid.addEventListener('scroll', () => {
                     updateCardFocus();
                     handleInfiniteScroll();
                 });

                 // Wheel scroll smooth
                 productsGrid.addEventListener('wheel', (e) => {
                     if (e.deltaY === 0) return;
                     e.preventDefault();
                     
                     const scrollAmount = 320;
                     const newScrollLeft = productsGrid.scrollLeft + (e.deltaY > 0 ? scrollAmount : -scrollAmount);
                     
                     productsGrid.scrollLeft = newScrollLeft;
                 });

                 // Touch scroll untuk mobile dengan momentum scroll
                 let touchStartX = 0;
                 let touchStartY = 0;
                 let touchLastX = 0;
                 let isScrolling = false;
                 
                 productsGrid.addEventListener('touchstart', (e) => {
                 if (!e.touches.length) return;
                 isScrolling = true;
                 touchStartX = e.touches[0].clientX;
                     touchStartY = e.touches[0].clientY;
                      touchLastX = touchStartX;
                     productsGrid.style.scrollBehavior = 'auto';
                 }, false);

                 productsGrid.addEventListener('touchmove', (e) => {
                 if (!isScrolling || !touchStartX || !e.touches.length) return;
                 
                 const touchCurrentX = e.touches[0].clientX;
                 const touchCurrentY = e.touches[0].clientY;
                 const diffX = touchStartX - touchCurrentX;
                 const diffY = Math.abs(touchStartY - touchCurrentY);
                 
                 // Hanya scroll horizontal jika gerakan more horizontal (threshold 30 derajat)
                 if (Math.abs(diffX) > diffY && diffY < Math.abs(diffX) * 0.5) {
                 e.preventDefault();
                     const moveAmount = touchLastX - touchCurrentX;
                         productsGrid.scrollLeft += moveAmount * 0.8; // Smooth drag resistance
                          touchLastX = touchCurrentX;
                     }
                 }, false);

                 productsGrid.addEventListener('touchend', () => {
                     isScrolling = false;
                      touchStartX = 0;
                      touchStartY = 0;
                      touchLastX = 0;
                      productsGrid.style.scrollBehavior = 'smooth';
                  }, false);

                 // Initialize dengan smooth scroll
                 productsGrid.style.scrollBehavior = 'smooth';
                 
                 // Initialize focus on load
                 setTimeout(updateCardFocus, 100);
                 window.addEventListener('resize', updateCardFocus);
           }
      </script>
  </body>
  </html>
