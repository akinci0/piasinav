<?php
// DOSYA: login.php (E-posta Kayıtlı Sürüm)
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 1. Kullanıcıdan gelen veriler
    $email = trim($_POST['email']); 
    $tc_kimlik = trim($_POST['tc_no']);

    // 2. KONTROL: Adayın bilgilerini ve ismini çek
    $stmtAday = $pdo->prepare("SELECT ad_soyad FROM basvurular WHERE tc_kimlik = ? AND email = ?");
    $stmtAday->execute([$tc_kimlik, $email]);
    $adayBilgisi = $stmtAday->fetch(PDO::FETCH_ASSOC);

    if (!$adayBilgisi) {
        die("<div style='text-align:center; margin-top:50px; font-family:sans-serif;'><h1>Hata</h1><p>Girilen bilgilerle eşleşen bir başvuru bulunamadı.</p><a href='index.php'>Geri Dön</a></div>");
    }

    $ad_soyad = $adayBilgisi['ad_soyad'];

    // 3. KONTROL: Daha önce sınava girdi mi?
    $stmt = $pdo->prepare("SELECT status FROM user_sessions WHERE tc_kimlik = ?");
    $stmt->execute([$tc_kimlik]);
    $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingUser) {
        if ($existingUser['status'] == 'COMPLETED' || $existingUser['status'] == 'VIOLATION') {
            die("<div style='text-align:center; margin-top:50px; font-family:sans-serif;'><h1>Sınav Tamamlandı</h1><p>Bu TC Kimlik numarası ile sınav daha önce tamamlanmış.</p><a href='index.php'>Giriş Sayfası</a></div>");
        }
        // Yarım kalan oturum varsa devam et
        $_SESSION['user_tc'] = $tc_kimlik;
        $_SESSION['user_name'] = $ad_soyad;
        header("Location: exam.php");
        exit;
    }

    // 4. SORU SEÇİMİ (Rastgele)
    $exam_rules = [
        ['topic' => 'Vocabulary (IT)', 'level' => 'B1',  'amount' => 3],
        ['topic' => 'Vocabulary (IT)', 'level' => 'B1+', 'amount' => 3],
        ['topic' => 'Vocabulary (IT)', 'level' => 'B2',  'amount' => 3],
        ['topic' => 'Grammar',    'level' => 'B1',  'amount' => 2],
        ['topic' => 'Grammar',    'level' => 'B1+', 'amount' => 2],
        ['topic' => 'Grammar',    'level' => 'B2',  'amount' => 2],
        ['topic' => 'Reading',    'level' => 'B1',  'amount' => 2],
        ['topic' => 'Reading',    'level' => 'B1+', 'amount' => 2],
        ['topic' => 'Reading',    'level' => 'B2',  'amount' => 2],
    ];

    $selected_ids = [];

    foreach ($exam_rules as $rule) {
        $limitSayisi = (int)$rule['amount']; 
        
        $sql = "SELECT id FROM questions WHERE topic = :topic AND level = :lvl ORDER BY RAND() LIMIT $limitSayisi";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':topic', $rule['topic']);
        $stmt->bindValue(':lvl',   $rule['level']);
        $stmt->execute();
        
        $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $selected_ids = array_merge($selected_ids, $ids);
    }

    shuffle($selected_ids);
    $json_ids = json_encode($selected_ids);

    // 5. OTURUM VE E-POSTA KAYDI
    // DÜZELTME: Email kolonu eklendi
    $insertSql = "INSERT INTO user_sessions (tc_kimlik, ad_soyad, email, start_time, status, selected_questions_json) 
                  VALUES (?, ?, ?, NOW(), 'IN_PROGRESS', ?)";
    $stmt = $pdo->prepare($insertSql);
    
    try {
        // DÜZELTME: Email değişkeni de gönderiliyor
        $stmt->execute([$tc_kimlik, $ad_soyad, $email, $json_ids]);
        
        $_SESSION['user_tc'] = $tc_kimlik;
        $_SESSION['user_name'] = $ad_soyad;
        
        header("Location: exam.php");
        exit;
    } catch (PDOException $e) {
        die("Kayıt hatası: " . $e->getMessage());
    }

} else {
    header("Location: index.php");
    exit;
}
?>