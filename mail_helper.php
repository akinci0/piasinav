<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

// Dosya kontrolleri
if (file_exists('PHPMailer.php')) {
    require 'Exception.php';
    require 'PHPMailer.php';
    require 'SMTP.php';
}

// FONKSİYON GÜNCELLEMESİ: Varsayılan değerler atandı ($durum='davet', $puan=0)
// Böylece sadece 2 bilgi gönderirsen hata vermez, otomatik "Davet" modunda çalışır.
function mailGonder($aliciEmail, $aliciAd, $durum = 'davet', $puan = 0) {
    $mail = new PHPMailer(true);

    try {
        // --- SUNUCU AYARLARI (GMAIL) ---
        $mail->isSMTP();                                            
        $mail->Host       = 'smtp.gmail.com';                     
        $mail->SMTPAuth   = true;                                   
        $mail->Username   = 'yusuf.cskn163@gmail.com';      // <--- BURAYI DOLDUR
        $mail->Password   = 'yncx dncd wltd drsk';              // <--- BURAYI DOLDUR
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;            
        $mail->Port       = 587;                                    
        $mail->CharSet    = 'UTF-8'; 

        // SSL Hatası Önlemi (Localhost)
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );

        // --- GÖNDEREN VE ALICI ---
        $mail->setFrom('kariyer@pia-bootcamp.com', 'PiA İnsan Kaynakları');
        $mail->addAddress($aliciEmail, $aliciAd);     
        $mail->isHTML(true);

        // --- İÇERİK SENARYOLARI ---
        
        // SENARYO 1: Sınav Daveti (Başvuru Kayıt sonrası)
        if ($durum == 'davet') {
            $link = "http://localhost:8888/pia/sinav/index.php"; // Sınav giriş linki
            
            $mail->Subject = "Tebrikler! PiA Bootcamp İngilizce Sınav Daveti";
            $mail->Body    = "
                <div style='font-family: Arial, sans-serif; color: #333; padding: 20px; border: 1px solid #eee;'>
                    <h2 style='color: #463e66;'>Sayın $aliciAd,</h2>
                    <p>Yapay zeka destekli ön değerlendirme sürecimizi başarıyla geçtiniz.</p>
                    <p>Bir sonraki aşama olan <b>İngilizce Seviye Tespit Sınavı</b>'na katılmaya hak kazandınız.</p>
                    <br>
                    <a href='$link' style='background-color: #00ADB5; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; font-weight: bold;'>Sınavı Başlat</a>
                    <br><br>
                    <p style='font-size: 12px; color: #666;'>Giriş yapmak için E-posta ve TC Kimlik numaranızı kullanabilirsiniz.</p>
                </div>";
        }
        
        // SENARYO 2: Sınav Başarılı (Kabul)
        elseif ($durum == 'kabul') {
            $mail->Subject = "Tebrikler! PiA Staj Programına Kabul Edildiniz 🎉";
            $mail->Body    = "
                <div style='font-family: Arial, sans-serif; color: #333; padding: 20px; border: 1px solid #d4edda; background-color: #f0fff4;'>
                    <h2 style='color: #28a745;'>Tebrikler $aliciAd!</h2>
                    <p>İngilizce sınavından <b>$puan</b> puan alarak başarı kriterlerimizi sağladınız.</p>
                    <p>Başvurunuz <b>KABUL EDİLMİŞTİR</b>. İK ekibimiz en kısa sürede sizinle iletişime geçecektir.</p>
                </div>";
        }
        
        // SENARYO 3: Sınav Başarısız (Ret)
        else {
            $mail->Subject = "PiA Staj Başvurusu Hakkında";
            $mail->Body    = "
                <div style='font-family: Arial, sans-serif; color: #333; padding: 20px; border: 1px solid #f8d7da;'>
                    <h2>Sayın $aliciAd,</h2>
                    <p>İngilizce sınav sonucunuz: <b>$puan</b>.</p>
                    <p>Maalesef bu puan staj programımız için yeterli değildir. İlginiz için teşekkür ederiz.</p>
                </div>";
        }

        $mail->send();
        return true;

    } catch (Exception $e) {
        file_put_contents("mail_hata.txt", "Mail Hatası: " . $mail->ErrorInfo . "\n", FILE_APPEND);
        return false;
    }
}
?>