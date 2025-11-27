<?php
// DOSYA: submit.php
session_start();
require 'db.php'; // Veritabanı (PDO)
require 'mail_helper.php'; // Mail Gönderici

if (!isset($_SESSION['user_tc']) || $_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: index.php");
    exit;
}

$tc = $_SESSION['user_tc'];
$ad = $_SESSION['user_name'];
$cevaplar = $_POST['cevaplar'] ?? [];
$ihlal = $_POST['security_violation'] ?? 0;

// --- PUAN HESAPLAMA ---
$dogru = 0;
$toplam = 0;

// Soruları tekrar çekip karşılaştır
$stmt = $pdo->prepare("SELECT selected_questions_json FROM user_sessions WHERE tc_kimlik = ?");
$stmt->execute([$tc]);
$sessionData = $stmt->fetch(PDO::FETCH_ASSOC);
$soru_idleri = json_decode($sessionData['selected_questions_json'], true);

if (!empty($soru_idleri)) {
    $ids_str = implode(',', array_map('intval', $soru_idleri));
    $sql = "SELECT id, correct_answer FROM questions WHERE id IN ($ids_str)";
    $result = $pdo->query($sql);

    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        if (isset($cevaplar[$row['id']]) && $cevaplar[$row['id']] === $row['correct_answer']) {
            $dogru++;
        }
        $toplam++;
    }
}

$puan = ($ihlal == 1) ? 0 : $dogru; // İhlal varsa 0
$durum = ($puan >= 14) ? 'kabul' : 'ret'; // Baraj: 14 Doğru

// --- VERİTABANI GÜNCELLE ---
$upd = $pdo->prepare("UPDATE user_sessions SET score = ?, status = 'COMPLETED', finish_time = NOW() WHERE tc_kimlik = ?");
$upd->execute([$puan, $tc]);

$updMain = $pdo->prepare("UPDATE basvurular SET durum = ? WHERE tc_kimlik = ?");
$updMain->execute([$durum, $tc]);

// --- MAİL GÖNDERME (KRİTİK NOKTA) ---
// Adayın e-postasını bul
$stmtEmail = $pdo->prepare("SELECT email FROM basvurular WHERE tc_kimlik = ?");
$stmtEmail->execute([$tc]);
$email = $stmtEmail->fetchColumn();

$mailSonucu = "Mail gönderilmedi.";
if ($email) {
    $sonuc = mailGonder($email, $ad, $durum, $puan);
    if ($sonuc === true) {
        $mailSonucu = "<span style='color:green'>✅ Sonuç E-postası Gönderildi!</span>";
    } else {
        $mailSonucu = "<span style='color:red'>❌ Mail Hatası: $sonuc</span>";
    }
}

// --- SONUÇ EKRANI ---
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Sınav Sonucu</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { background: #f4f4f9; display: flex; justify-content: center; align-items: center; height: 100vh; font-family: sans-serif; }
        .sonuc-kutu { background: white; padding: 40px; border-radius: 15px; text-align: center; width: 400px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .puan { font-size: 3rem; font-weight: bold; color: <?php echo ($durum=='kabul')?'#28a745':'#dc3545'; ?>; }
    </style>
</head>
<body>
    <div class="sonuc-kutu">
        <h1>Sınav Tamamlandı</h1>
        <div class="puan"><?php echo $puan; ?> / 20</div>
        <h3><?php echo ($durum=='kabul') ? "Tebrikler! Kabul Edildiniz." : "Üzgünüz, Puan Yetersiz."; ?></h3>
        <p><?php echo $mailSonucu; ?></p>
        <a href="index.php" style="display:inline-block; margin-top:20px; padding:10px 20px; background:#463e66; color:white; text-decoration:none; border-radius:5px;">Çıkış</a>
    </div>
</body>
</html>
<?php session_destroy(); ?>