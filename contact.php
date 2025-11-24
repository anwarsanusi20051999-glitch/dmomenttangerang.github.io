<?php
session_start();
require_once 'includes/functions.php';

$site_title = getSetting('site_title') ?: 'DMoment Tangerang';
$whatsapp_number = getSetting('whatsapp_number') ?: '6281234567890';
$social_media = getSocialMedia();

// Handle form submission
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $message = sanitize($_POST['message'] ?? '');
    $category = sanitize($_POST['category'] ?? '');

    if (empty($name) || empty($email) || empty($message)) {
        $error_message = 'Mohon lengkapi semua field yang wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Format email tidak valid.';
    } else {
        // Here you would typically send an email or save to database
        // For demo purposes, we'll just show success message
        $success_message = 'Pesan Anda telah terkirim! Kami akan segera menghubungi Anda.';
        
        // Optionally send WhatsApp message
        $whatsapp_msg = urlencode("Halo DMoment, saya $name ($email) - $phone. Pesan: $message. Kategori: $category");
        $whatsapp_url = "https://wa.me/" . formatPhoneNumber($whatsapp_number) . "?text=" . $whatsapp_msg;
        
        // You could redirect to WhatsApp or store the message
    }
}

$categories = getCategories();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kontak - <?php echo $site_title; ?></title>
    <meta name="description" content="Hubungi DMoment Tangerang untuk kebutuhan acara spesial Anda">
    
    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@300;400;700&family=Georgia:wght@300;400;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo fade-in" style="display: flex; align-items: center; gap: 15px;">
                <?php 
                $site_logo = getSetting('site_logo');
                $navbar_title = getSetting('navbar_title') ?: $site_title;
                if ($site_logo): 
                ?>
                    <img src="<?php echo htmlspecialchars($site_logo); ?>" alt="Logo" style="height: 45px; object-fit: contain;">
                <?php endif; ?>
                <span><?php echo $navbar_title; ?></span>
            </a>
            <ul class="nav-links slide-in-right">
                <li><a href="index.php">Home</a></li>
                <li><a href="category.php">Kategori</a></li>
                <li><a href="contact.php">Kontak</a></li>
            </ul>
        </div>
    </nav>

    <!-- Contact Header -->
    <section class="hero" style="height: 50vh; margin-top: 80px;">
        <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(135deg, rgba(212, 175, 55, 0.8) 0%, rgba(0, 0, 0, 0.6) 100%);"></div>
        <div class="hero-content">
            <div class="fade-in">
                <h1 class="hero-title">Hubungi Kami</h1>
                <p class="hero-subtitle">Kami siap membantu membuat acara Anda lebih berkesan</p>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="contact-section">
        <div class="container">
            <div class="row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 3rem; align-items: start;">
                
                <!-- Contact Form -->
                <div class="contact-form fade-in">
                    <h2 style="color: var(--primary-gold); margin-bottom: 2rem; text-align: center;">Kirim Pesan</h2>
                    
                    <?php if ($success_message): ?>
                        <div style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                            <?php echo $success_message; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error_message): ?>
                        <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                            <?php echo $error_message; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="name">Nama Lengkap *</label>
                            <input type="text" id="name" name="name" required value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email *</label>
                            <input type="email" id="email" name="email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Nomor WhatsApp</label>
                            <input type="tel" id="phone" name="phone" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="category">Kategori yang Diminati</label>
                            <select id="category" name="category" style="width: 100%; padding: 12px; border: 2px solid var(--light-gold); border-radius: 8px; font-family: inherit;">
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo htmlspecialchars($category['title']); ?>" <?php echo (isset($_POST['category']) && $_POST['category'] == $category['title']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['title']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="message">Pesan *</label>
                            <textarea id="message" name="message" rows="5" required><?php echo isset($_POST['message']) ? htmlspecialchars($_POST['message']) : ''; ?></textarea>
                        </div>
                        
                        <button type="submit" class="submit-btn">Kirim Pesan</button>
                    </form>
                </div>
                
                <!-- Contact Info -->
                <div class="contact-info slide-in-right">
                    <h2 style="color: var(--primary-gold); margin-bottom: 2rem;">Informasi Kontak</h2>
                    
                    <div style="background: var(--white); padding: 2rem; border-radius: 15px; box-shadow: var(--shadow); margin-bottom: 2rem;">
                        <div style="margin-bottom: 1.5rem;">
                            <h4 style="color: var(--primary-gold); margin-bottom: 0.5rem;">📧 Email</h4>
                            <p><?php echo getSetting('email') ?: 'info@dmomenttangerang.com'; ?></p>
                        </div>
                        
                        <div style="margin-bottom: 1.5rem;">
                            <h4 style="color: var(--primary-gold); margin-bottom: 0.5rem;">💬 WhatsApp</h4>
                            <p><a href="https://wa.me/<?php echo formatPhoneNumber($whatsapp_number); ?>" target="_blank" style="color: var(--primary-gold); text-decoration: none;"><?php echo $whatsapp_number; ?></a></p>
                        </div>
                        
                        <div style="margin-bottom: 1.5rem;">
                            <h4 style="color: var(--primary-gold); margin-bottom: 0.5rem;">📍 Alamat</h4>
                            <p><?php echo getSetting('address') ?: 'Tangerang, Indonesia'; ?></p>
                        </div>
                        
                        <div>
                            <h4 style="color: var(--primary-gold); margin-bottom: 0.5rem;">🕐 Jam Operasional</h4>
                            <p>Senin - Sabtu: 09:00 - 20:00<br>Minggu: 10:00 - 18:00</p>
                        </div>
                    </div>
                    
                    <!-- Quick Contact Buttons -->
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <a href="https://wa.me/<?php echo formatPhoneNumber($whatsapp_number); ?>" target="_blank" class="gallery-btn" style="text-align: center; text-decoration: none;">
                            WhatsApp
                        </a>
                        <a href="mailto:<?php echo getSetting('email') ?: 'info@dmomenttangerang.com'; ?>" class="gallery-btn" style="text-align: center; text-decoration: none; background: transparent; color: var(--primary-gold); border: 2px solid var(--primary-gold);">
                            Email
                        </a>
                    </div>
                    
                    <!-- Social Media -->
                    <?php if (!empty($social_media)): ?>
                        <div style="margin-top: 2rem; text-align: center;">
                            <h4 style="color: var(--primary-gold); margin-bottom: 1rem;">Ikuti Kami</h4>
                            <div class="social-links" style="justify-content: center;">
                                <?php foreach ($social_media as $social): ?>
                                    <a href="<?php echo htmlspecialchars($social['url']); ?>" target="_blank" class="social-link" title="<?php echo htmlspecialchars($social['platform']); ?>">
                                        <?php if ($social['icon'] && file_exists('assets/uploads/' . $social['icon'])): ?>
                                            <img src="assets/uploads/<?php echo $social['icon']; ?>" alt="<?php echo htmlspecialchars($social['platform']); ?>">
                                        <?php else: ?>
                                            <span style="color: white; font-size: 12px;"><?php echo strtoupper(substr($social['platform'], 0, 2)); ?></span>
                                        <?php endif; ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Map Section (Optional) -->
    <section class="categories">
        <div class="container">
            <h2 class="section-title text-center fade-in">Lokasi Kami</h2>
            <div style="background: var(--light-gold); height: 400px; border-radius: 15px; display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow);">
                <div style="text-align: center; color: var(--dark-gray);">
                    <h3 style="color: var(--primary-gold); margin-bottom: 1rem;">DMoment Tangerang</h3>
                    <p><?php echo getSetting('address') ?: 'Tangerang, Indonesia'; ?></p>
                    <p style="margin-top: 1rem;"><em>Peta akan ditampilkan di sini</em></p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>DMoment Tangerang</h3>
                    <p><?php echo getSetting('site_description') ?: 'Solusi lengkap untuk kebutuhan acara spesial Anda'; ?></p>
                </div>
                
                <div class="footer-section">
                    <h3>Kontak</h3>
                    <p>Email: <?php echo getSetting('email') ?: 'info@dmomenttangerang.com'; ?></p>
                    <p>Alamat: <?php echo getSetting('address') ?: 'Tangerang, Indonesia'; ?></p>
                </div>
                
                <div class="footer-section">
                    <h3>Sosial Media</h3>
                    <div class="social-links">
                        <?php foreach ($social_media as $social): ?>
                            <a href="<?php echo htmlspecialchars($social['url']); ?>" target="_blank" class="social-link" title="<?php echo htmlspecialchars($social['platform']); ?>">
                                <?php if ($social['icon'] && file_exists('assets/uploads/' . $social['icon'])): ?>
                                    <img src="assets/uploads/<?php echo $social['icon']; ?>" alt="<?php echo htmlspecialchars($social['platform']); ?>">
                                <?php else: ?>
                                    <span style="color: white; font-size: 12px;"><?php echo strtoupper(substr($social['platform'], 0, 2)); ?></span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <span class="copyright-year"><?php echo date('Y'); ?></span> <?php echo $site_title; ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- WhatsApp Button -->
    <a href="https://wa.me/<?php echo formatPhoneNumber($whatsapp_number); ?>" target="_blank" class="whatsapp-float" title="Hubungi kami via WhatsApp">
        <i>💬</i>
    </a>

    <!-- JavaScript -->
    <script src="assets/js/script.js"></script>
</body>
</html>

<?php
function formatPhoneNumber($number) {
    $cleaned = preg_replace('/\D/', '', $number);
    if (strpos($cleaned, '62') === 0) {
        return $cleaned;
    } elseif (strpos($cleaned, '0') === 0) {
        return '62' . substr($cleaned, 1);
    }
    return $cleaned;
}
?>