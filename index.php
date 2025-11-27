<?php
// DOSYA: index.php
session_start();
require 'db.php';

// --- KONTENJAN KONTROLÜ (EN BAŞTA) ---
// 14 ve üzeri puan alan kaç kişi var?
$limit = 30;
$stmt = $pdo->query("SELECT COUNT(*) FROM user_sessions WHERE score >= 14");
$basariliSayisi = $stmt->fetchColumn();

if ($basariliSayisi >= $limit) {
    // KONTENJAN DOLU İSE BU EKRANI GÖSTER VE DUR
    ?>
    <!DOCTYPE html>
    <html lang="tr">
    <head>
        <meta charset="UTF-8">
        <title>Kontenjan Doldu</title>
        <style>
            body { font-family: sans-serif; background: #f4f4f9; display: flex; justify-content: center; align-items: center; height: 100vh; text-align: center; }
            .kutu { background: white; padding: 50px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); max-width: 500px; }
            h1 { color: #d63031; }
            p { color: #555; font-size: 1.1rem; }
        </style>
    </head>
    <body>
        <div class="kutu">
            <h1>⚠️ Kontenjan Dolmuştur</h1>
            <p>Üzgünüz, başarılı aday kontenjanımız (<?php echo $limit; ?> kişi) dolmuştur.</p>
            <p>İlginiz için teşekkür ederiz.</p>
        </div>
    </body>
    </html>
    <?php
    exit(); // Kodun geri kalanını çalıştırma
}
// -------------------------------------

// KONTENJAN DOLMADIYSA GİRİŞ İŞLEMLERİ DEVAM EDER...
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']); 
    $tc_kimlik = trim($_POST['tc_no']);

    // 1. Aday Doğrulama
    $stmtAday = $pdo->prepare("SELECT ad_soyad FROM basvurular WHERE tc_kimlik = ? AND email = ?");
    $stmtAday->execute([$tc_kimlik, $email]);
    $aday = $stmtAday->fetch(PDO::FETCH_ASSOC);

    if (!$aday) {
        die("<script>alert('Bilgiler hatalı veya başvuru bulunamadı.'); window.location.href='index.php';</script>");
    }
    
    $ad_soyad = $aday['ad_soyad'];

    // 2. Oturum Kontrolü
    $stmt = $pdo->prepare("SELECT status FROM user_sessions WHERE tc_kimlik = ?");
    $stmt->execute([$tc_kimlik]);
    $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingUser && ($existingUser['status'] == 'COMPLETED')) {
        die("<script>alert('Sınavı zaten tamamladınız.'); window.location.href='index.php';</script>");
    }

    // 3. Soru Seçimi ve Kayıt
    if (!$existingUser) {
        $sorular = $pdo->query("SELECT id FROM questions ORDER BY RAND() LIMIT 20")->fetchAll(PDO::FETCH_COLUMN);
        $json_ids = json_encode($sorular);
        
        $insert = $pdo->prepare("INSERT INTO user_sessions (tc_kimlik, ad_soyad, email, start_time, status, selected_questions_json) VALUES (?, ?, ?, NOW(), 'IN_PROGRESS', ?)");
        $insert->execute([$tc_kimlik, $ad_soyad, $email, $json_ids]);
    }

    $_SESSION['user_tc'] = $tc_kimlik;
    $_SESSION['user_name'] = $ad_soyad;
    header("Location: exam.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Sınav Giriş</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="sinav-kutusu">
        <h2>İngilizce Seviye Testi</h2>
        <p class="aciklama">Kalan Kontenjan: <b><?php echo $limit - $basariliSayisi; ?></b> Kişi</p>
        <form method="POST">
            <div class="form-group">
                <label>E-posta Adresiniz</label>
                <input type="email" name="email" class="form-input" required>
            </div>
            <div class="form-group">
                <label>TC Kimlik No</label>
                <input type="text" name="tc_no" class="form-input" required maxlength="11">
            </div>
            <div class="btn-center-container">
                <button type="submit" class="custom-btn">Sınava Başla</button>
            </div>
        </form>
    </div>
</body>
</html>