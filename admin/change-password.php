<?php
/**
 * Admin - Change Password
 */

session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

requireLogin();

$error = '';
$success = '';
$admin_id = $_SESSION['admin_id'];
$admin_username = $_SESSION['admin_username'] ?? '';

// Get current admin data
try {
    $stmt = $pdo->prepare("SELECT username FROM admins WHERE id = ?");
    $stmt->execute([$admin_id]);
    $admin = $stmt->fetch();
    if (!$admin) {
        header('Location: login.php');
        exit;
    }
    $admin_username = $admin['username'];
} catch(PDOException $e) {
    $error = "Error database: " . $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validasi input
    if (empty($current_password)) {
        $error = "Password saat ini harus diisi";
    } elseif (empty($new_password)) {
        $error = "Password baru harus diisi";
    } elseif (empty($confirm_password)) {
        $error = "Konfirmasi password harus diisi";
    } elseif (strlen($new_password) < 8) {
        $error = "Password baru minimal 8 karakter";
    } elseif ($new_password !== $confirm_password) {
        $error = "Password baru dan konfirmasi tidak cocok";
    } else {
        // Verifikasi password saat ini
        try {
            $stmt = $pdo->prepare("SELECT password_hash FROM admins WHERE id = ?");
            $stmt->execute([$admin_id]);
            $admin = $stmt->fetch();
            
            if (!$admin || !password_verify($current_password, $admin['password_hash'])) {
                $error = "Password saat ini salah";
            } else {
                // Update password
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE admins SET password_hash = ? WHERE id = ?");
                $result = $stmt->execute([$new_hash, $admin_id]);
                
                if ($result) {
                    $success = "Password berhasil diubah. Silakan login kembali.";
                    // Redirect ke login setelah 2 detik
                    header("refresh:2; url=logout.php");
                } else {
                    $error = "Gagal mengubah password";
                }
            }
        } catch(PDOException $e) {
            $error = "Error database: " . substr($e->getMessage(), 0, 100);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ubah Password - Admin DMoment</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 450px;
            padding: 40px;
        }
        
        h1 {
            color: #333;
            font-size: 24px;
            margin-bottom: 10px;
            text-align: center;
        }
        
        .subtitle {
            color: #666;
            font-size: 14px;
            text-align: center;
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 14px;
        }
        
        input[type="password"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            font-family: inherit;
            transition: border-color 0.3s;
        }
        
        input[type="password"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
        }
        
        .password-strength {
            font-size: 12px;
            margin-top: 5px;
            color: #666;
        }
        
        .alert {
            padding: 12px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        
        .btn:active {
            transform: translateY(0);
        }
        
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .back-link a {
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
        }
        
        .back-link a:hover {
            text-decoration: underline;
        }
        
        .info {
            background: #e7f3ff;
            border: 1px solid #b3d9ff;
            color: #004085;
            padding: 12px;
            border-radius: 5px;
            font-size: 13px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Ubah Password</h1>
        <p class="subtitle">Akun: <strong><?php echo htmlspecialchars($admin_username); ?></strong></p>
        
        <?php if (!empty($error)): ?>
        <div class="alert alert-error">
            <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($success); ?>
        </div>
        <?php else: ?>
        <div class="info">
            Pastikan password baru minimal 8 karakter dan mudah diingat.
        </div>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="current_password">Password Saat Ini</label>
                <input 
                    type="password" 
                    id="current_password" 
                    name="current_password" 
                    required
                    autocomplete="current-password">
            </div>
            
            <div class="form-group">
                <label for="new_password">Password Baru</label>
                <input 
                    type="password" 
                    id="new_password" 
                    name="new_password" 
                    required
                    autocomplete="new-password"
                    onchange="checkPassword()">
                <div class="password-strength">
                    Minimal 8 karakter
                </div>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Konfirmasi Password Baru</label>
                <input 
                    type="password" 
                    id="confirm_password" 
                    name="confirm_password" 
                    required
                    autocomplete="new-password">
            </div>
            
            <button type="submit" class="btn">Ubah Password</button>
        </form>
        <?php endif; ?>
        
        <div class="back-link">
            <a href="index.php">← Kembali ke Dashboard</a>
        </div>
    </div>
    
    <script>
        function checkPassword() {
            const newPass = document.getElementById('new_password').value;
            const strength = document.querySelector('.password-strength');
            
            if (newPass.length < 8) {
                strength.textContent = '⚠️ Minimal 8 karakter';
                strength.style.color = '#d9534f';
            } else if (newPass.length < 12) {
                strength.textContent = '✓ Password cukup kuat';
                strength.style.color = '#5cb85c';
            } else {
                strength.textContent = '✓✓ Password sangat kuat';
                strength.style.color = '#5cb85c';
            }
        }
    </script>
</body>
</html>
