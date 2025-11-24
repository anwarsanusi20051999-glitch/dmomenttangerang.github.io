<?php
/**
 * Admin - Site Settings Management
 */

session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Get current settings
$stmt = $pdo->prepare("SELECT * FROM settings");
$stmt->execute();
$settings_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
$settings = [];
foreach ($settings_raw as $setting) {
    $settings[$setting['name']] = $setting['value'];
}

// Get social media
$stmt = $pdo->prepare("SELECT * FROM social_media ORDER BY id");
$stmt->execute();
$social_media = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan - Admin DMoment</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 900px; margin: 0 auto; }
        
        header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        h1 { color: #333; font-size: 28px; }
        .back-link { color: #2196F3; text-decoration: none; font-size: 14px; }
        .back-link:hover { text-decoration: underline; }
        
        .tabs { display: flex; gap: 10px; margin-bottom: 20px; border-bottom: 2px solid #eee; }
        .tab-btn {
            padding: 12px 20px;
            border: none;
            background: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            color: #666;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
        }
        
        .tab-btn.active {
            color: #e91e63;
            border-bottom-color: #e91e63;
        }
        
        .tab-content {
            display: none;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .tab-content.active {
            display: block;
        }
        
        .form-section { margin-bottom: 30px; }
        .form-section h3 { color: #333; font-size: 18px; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #f0f0f0; }
        
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; color: #333; font-weight: 600; font-size: 14px; }
        input[type="text"], textarea, input[type="email"] { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; font-family: inherit; }
        input:focus, textarea:focus { outline: none; border-color: #e91e63; box-shadow: 0 0 5px rgba(233,30,99,0.3); }
        textarea { min-height: 100px; resize: vertical; }
        small { color: #666; font-size: 12px; }
        
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; text-decoration: none; display: inline-block; transition: all 0.3s; }
        .btn-primary { background: #e91e63; color: white; }
        .btn-primary:hover { background: #c2185b; }
        .btn-secondary { background: #2196F3; color: white; }
        .btn-secondary:hover { background: #1976D2; }
        .btn-danger { background: #f44336; color: white; }
        .btn-danger:hover { background: #da190b; }
        .btn-sm { padding: 6px 12px; font-size: 12px; }
        .btn-group { display: flex; gap: 10px; }
        
        .alert { padding: 12px 15px; border-radius: 5px; margin-bottom: 20px; }
        .alert-success { background: #4caf50; color: white; }
        .alert-warning { background: #ff9800; color: white; }
        
        .social-item {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr auto;
            gap: 10px;
            padding: 15px;
            background: #f9f9f9;
            border-radius: 5px;
            margin-bottom: 10px;
            align-items: end;
        }
        
        .social-item input { margin-bottom: 0; }
        
        .checkbox-group { display: flex; align-items: center; gap: 10px; }
        .checkbox-group input { margin: 0; }
        
        .add-social-btn { margin-top: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>Pengaturan Site</h1>
            <a href="dashboard.php" class="back-link">Kembali</a>
        </header>
        
        <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-success">
                Pengaturan berhasil disimpan
            </div>
        <?php endif; ?>
        
        <!-- Tabs -->
        <div class="tabs">
        <button class="tab-btn active" onclick="openTab(event, 'site')">Site</button>
        <button class="tab-btn" onclick="openTab(event, 'contact')">Kontak</button>
        <button class="tab-btn" onclick="openTab(event, 'social')">Social Media</button>
        </div>
        
        <!-- Tab: Site Settings -->
        <div id="site" class="tab-content active">
            <form method="POST" action="process-settings.php" enctype="multipart/form-data">
                <input type="hidden" name="tab" value="site">
                
                <div class="form-section">
                    <h3>Informasi Site</h3>
                    
                    <div class="form-group">
                        <label for="site_title">Nama Website</label>
                        <input type="text" name="site_title" id="site_title" value="<?= htmlspecialchars($settings['site_title'] ?? '') ?>" required>
                        <small>Nama yang ditampilkan di header dan footer</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="navbar_title">Nama Navbar/Logo</label>
                        <input type="text" name="navbar_title" id="navbar_title" value="<?= htmlspecialchars($settings['navbar_title'] ?? $settings['site_title'] ?? '') ?>" placeholder="Contoh: DMoment Tangerang">
                        <small>Nama yang ditampilkan di navbar (jika kosong, gunakan nama website)</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="site_logo">Path Logo Navbar</label>
                        <input type="text" name="site_logo" id="site_logo" value="<?= htmlspecialchars($settings['site_logo'] ?? '') ?>" placeholder="Contoh: assets/uploads/logo.png">
                        <small>Path relatif file logo (misal: assets/uploads/logo.png atau assets/images/logo.png)</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="site_description">Deskripsi Site</label>
                        <textarea name="site_description" id="site_description"><?= htmlspecialchars($settings['site_description'] ?? '') ?></textarea>
                        <small>Deskripsi singkat untuk meta description</small>
                    </div>
                </div>
                
                <div class="form-section">
                <h3>Hero Section</h3>
                
                <div class="form-group">
                <label for="hero_tagline">Hero Tagline</label>
                <input type="text" name="hero_tagline" id="hero_tagline" value="<?= htmlspecialchars($settings['hero_tagline'] ?? '') ?>" placeholder="Contoh: Setiap momen istimewa layak diabadikan">
                <small>Teks yang ditampilkan di bagian atas homepage</small>
                </div>
                
                <div class="form-group">
                <label for="hero_subtitle">Deskripsi Hero (Di bawah Video)</label>
                 <textarea name="hero_subtitle" id="hero_subtitle" style="min-height: 80px;"><?= htmlspecialchars($settings['hero_subtitle'] ?? '') ?></textarea>
                 <small>Teks yang ditampilkan di bawah video hero (bisa berisi deskripsi, tagline, atau ajakan aksi)</small>
                 </div>
                 
                 <div class="form-group">
                 <label for="hero_video">Upload Video Hero (opsional)</label>
                <input type="file" name="hero_video" id="hero_video" accept="video/mp4,video/webm,video/ogg" style="padding: 8px;">
                <small>Format: MP4, WebM, atau OGG (Max 100MB)</small>
                <?php if (isset($settings['hero_video']) && $settings['hero_video']): ?>
                <div style="margin-top: 10px; padding: 10px; background: #f0f0f0; border-radius: 5px;">
                <p style="font-size: 13px; color: #666; margin: 0 0 8px 0;"><strong>Video saat ini:</strong> <?= htmlspecialchars($settings['hero_video']) ?></p>
                <label style="display: flex; align-items: center; gap: 8px; font-size: 13px;">
                <input type="checkbox" name="delete_hero_video" value="1">
                Hapus video ini
                </label>
                </div>
                <?php endif; ?>
                </div>
                </div>
                 
                 <div class="form-section">
                     <h3>Tentang Kami</h3>
                     
                     <div class="form-group">
                         <label for="about_image">Upload Foto Tentang Kami</label>
                         <input type="file" name="about_image" id="about_image" accept="image/jpeg,image/png,image/gif,image/webp" style="padding: 8px;">
                         <small>Format: JPG, PNG, GIF, atau WEBP (Max 5MB)</small>
                         <?php if (isset($settings['about_image']) && $settings['about_image']): ?>
                              <div style="margin-top: 10px; padding: 10px; background: #f0f0f0; border-radius: 5px;">
                                  <p style="font-size: 13px; color: #666; margin: 0 0 8px 0;"><strong>Foto saat ini:</strong></p>
                                  <img src="<?= htmlspecialchars($settings['about_image']) ?>" alt="About Image" style="max-width: 200px; max-height: 150px; border-radius: 5px; margin-bottom: 8px;">
                                  <br>
                                  <label style="display: flex; align-items: center; gap: 8px; font-size: 13px;">
                                      <input type="checkbox" name="delete_about_image" value="1">
                                      Hapus foto ini
                                  </label>
                              </div>
                          <?php endif; ?>
                      </div>
                 </div>
                 
                 <div class="form-section">
                     <h3>Bagaimana Kami Membantu Anda</h3>
                     
                     <div class="form-group">
                         <label for="help_image">Upload Foto Proses</label>
                         <input type="file" name="help_image" id="help_image" accept="image/jpeg,image/png,image/gif,image/webp" style="padding: 8px;">
                         <small>Format: JPG, PNG, GIF, atau WEBP (Max 5MB)</small>
                         <?php if (isset($settings['help_image']) && $settings['help_image']): ?>
                              <div style="margin-top: 10px; padding: 10px; background: #f0f0f0; border-radius: 5px;">
                                  <p style="font-size: 13px; color: #666; margin: 0 0 8px 0;"><strong>Foto saat ini:</strong></p>
                                  <img src="<?= htmlspecialchars($settings['help_image']) ?>" alt="Help Image" style="max-width: 200px; max-height: 150px; border-radius: 5px; margin-bottom: 8px;">
                                  <br>
                                  <label style="display: flex; align-items: center; gap: 8px; font-size: 13px;">
                                      <input type="checkbox" name="delete_help_image" value="1">
                                      Hapus foto ini
                                  </label>
                              </div>
                          <?php endif; ?>
                      </div>
                 </div>
                 
                 <div class="form-section">
                     <h3>Mengapa Memilih Kami</h3>
                     
                     <div class="form-group">
                         <label for="feature1_image">Upload Foto - Profesional Berpengalaman</label>
                         <input type="file" name="feature1_image" id="feature1_image" accept="image/jpeg,image/png,image/gif,image/webp" style="padding: 8px;">
                         <small>Format: JPG, PNG, GIF, atau WEBP (Max 5MB)</small>
                         <?php if (isset($settings['feature1_image']) && $settings['feature1_image']): ?>
                              <div style="margin-top: 10px; padding: 10px; background: #f0f0f0; border-radius: 5px;">
                                  <p style="font-size: 13px; color: #666; margin: 0 0 8px 0;"><strong>Foto saat ini:</strong></p>
                                  <img src="<?= htmlspecialchars($settings['feature1_image']) ?>" alt="Feature 1" style="max-width: 200px; max-height: 150px; border-radius: 5px; margin-bottom: 8px;">
                                  <br>
                                  <label style="display: flex; align-items: center; gap: 8px; font-size: 13px;">
                                      <input type="checkbox" name="delete_feature1_image" value="1">
                                      Hapus foto ini
                                  </label>
                              </div>
                          <?php endif; ?>
                      </div>
                      
                      <div class="form-group">
                         <label for="feature2_image">Upload Foto - Kualitas Premium</label>
                         <input type="file" name="feature2_image" id="feature2_image" accept="image/jpeg,image/png,image/gif,image/webp" style="padding: 8px;">
                         <small>Format: JPG, PNG, GIF, atau WEBP (Max 5MB)</small>
                         <?php if (isset($settings['feature2_image']) && $settings['feature2_image']): ?>
                              <div style="margin-top: 10px; padding: 10px; background: #f0f0f0; border-radius: 5px;">
                                  <p style="font-size: 13px; color: #666; margin: 0 0 8px 0;"><strong>Foto saat ini:</strong></p>
                                  <img src="<?= htmlspecialchars($settings['feature2_image']) ?>" alt="Feature 2" style="max-width: 200px; max-height: 150px; border-radius: 5px; margin-bottom: 8px;">
                                  <br>
                                  <label style="display: flex; align-items: center; gap: 8px; font-size: 13px;">
                                      <input type="checkbox" name="delete_feature2_image" value="1">
                                      Hapus foto ini
                                  </label>
                              </div>
                          <?php endif; ?>
                      </div>
                      
                      <div class="form-group">
                         <label for="feature3_image">Upload Foto - Harga Kompetitif</label>
                         <input type="file" name="feature3_image" id="feature3_image" accept="image/jpeg,image/png,image/gif,image/webp" style="padding: 8px;">
                         <small>Format: JPG, PNG, GIF, atau WEBP (Max 5MB)</small>
                         <?php if (isset($settings['feature3_image']) && $settings['feature3_image']): ?>
                              <div style="margin-top: 10px; padding: 10px; background: #f0f0f0; border-radius: 5px;">
                                  <p style="font-size: 13px; color: #666; margin: 0 0 8px 0;"><strong>Foto saat ini:</strong></p>
                                  <img src="<?= htmlspecialchars($settings['feature3_image']) ?>" alt="Feature 3" style="max-width: 200px; max-height: 150px; border-radius: 5px; margin-bottom: 8px;">
                                  <br>
                                  <label style="display: flex; align-items: center; gap: 8px; font-size: 13px;">
                                      <input type="checkbox" name="delete_feature3_image" value="1">
                                      Hapus foto ini
                                  </label>
                              </div>
                          <?php endif; ?>
                      </div>
                 </div>
                
                <div class="form-group">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
                </form>
                </div>
                
                <!-- Tab: Contact Settings -->
                <div id="contact" class="tab-content">
                <form method="POST" action="process-settings.php">
                <input type="hidden" name="tab" value="contact">
                
                <div class="form-section">
                <h3>Informasi Kontak</h3>
                
                <div class="form-group">
                <label for="address">Alamat</label>
                <textarea name="address" id="address"><?= htmlspecialchars($settings['address'] ?? '') ?></textarea>
                <small>Alamat lengkap kantor/lokasi bisnis</small>
                </div>
                
                <div class="form-group">
                <label for="email">Email</label>
                <input type="email" name="email" id="email" value="<?= htmlspecialchars($settings['email'] ?? '') ?>">
                <small>Email untuk kontak pelanggan</small>
                </div>
                
                <div class="form-group">
                <label for="whatsapp_number">Nomor WhatsApp</label>
                <input type="text" name="whatsapp_number" id="whatsapp_number" value="<?= htmlspecialchars($settings['whatsapp_number'] ?? '') ?>" placeholder="Contoh: 6281234567890">
                <small>Nomor WhatsApp untuk customer service (gunakan format internasional tanpa +)</small>
                </div>
                </div>
                
                <div class="form-group">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
                </form>
                </div>
                
                <!-- Tab: Social Media Settings -->
                <div id="social" class="tab-content">
                <form method="POST" action="process-settings.php">
                <input type="hidden" name="tab" value="social">
                
                <div class="form-section">
                <h3>Social Media Links</h3>
                <p style="margin-bottom: 20px; color: #666;">Kelola link social media yang ditampilkan di footer</p>
                
                <?php foreach($social_media as $sm): ?>
                <div class="social-item">
                <div>
                <label style="margin-bottom: 0;">Platform</label>
                <input type="text" value="<?= htmlspecialchars($sm['platform']) ?>" readonly style="background: #eee;">
                </div>
                <div>
                <label style="margin-bottom: 0;">URL</label>
                <input type="text" name="social_url[<?= $sm['id'] ?>]" value="<?= htmlspecialchars($sm['url']) ?>" required>
                </div>
                <div>
                <label style="margin-bottom: 0;">Icon</label>
                <input type="text" name="social_icon[<?= $sm['id'] ?>]" value="<?= htmlspecialchars($sm['icon'] ?? '') ?>" placeholder="Emoji atau nama icon">
                </div>
                <div class="checkbox-group">
                <label>
                <input type="checkbox" name="social_active[<?= $sm['id'] ?>]" value="1" <?= $sm['active'] ? 'checked' : '' ?>>
                Aktif
                </label>
                </div>
                </div>
                <?php endforeach; ?>
                
                <div style="padding: 15px; background: #f0f0f0; border-radius: 5px; margin-bottom: 20px;">
                <p style="color: #666; font-size: 13px; margin-bottom: 10px;">
                <strong>Catatan:</strong> Untuk menambah social media baru, hubungi admin database atau update langsung di tabel <code>social_media</code>
                </p>
                </div>
                </div>
                
                <div class="form-group">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openTab(evt, tabName) {
            // Hide all tab contents
            var i, tabcontent = document.getElementsByClassName("tab-content");
            for (i = 0; i < tabcontent.length; i++) {
                tabcontent[i].classList.remove("active");
            }
            
            // Remove active class from all tabs
            var tabs = document.getElementsByClassName("tab-btn");
            for (i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove("active");
            }
            
            // Show the current tab and mark the button as active
            document.getElementById(tabName).classList.add("active");
            evt.currentTarget.classList.add("active");
        }
    </script>
</body>
</html>
