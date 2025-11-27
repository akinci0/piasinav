<?php
// DOSYA: exam.php (Final Sürüm)
session_start();

// Bağlantı dosyasını kontrol et ve dahil et
if (file_exists('db.php')) {
    require 'db.php';
} elseif (file_exists('baglanti.php')) {
    require 'baglanti.php';
} else {
    die("HATA: Veritabanı bağlantı dosyası bulunamadı!");
}

// Güvenlik: Giriş yapmamışsa anasayfaya at
if (!isset($_SESSION['user_tc'])) {
    header("Location: index.php");
    exit;
}

$tc_kimlik = $_SESSION['user_tc'];
$ad_soyad = $_SESSION['user_name'];

// --- KONTENJAN KONTROLÜ ---
$quotaLimit = 30;
$stmtQuota = $pdo->query("SELECT COUNT(*) FROM user_sessions WHERE score > 14");
$successfulCount = $stmtQuota->fetchColumn();

if ($successfulCount >= $quotaLimit) {
    session_destroy();
    die("
        <div style='font-family: sans-serif; text-align: center; padding: 50px;'>
            <h1 style='color: #d63031;'>⚠️ Kontenjan Doldu</h1>
            <p>Üzgünüz, başarılı aday kontenjanımız ($quotaLimit kişi) dolmuştur.</p>
            <a href='index.php'>Ana Sayfaya Dön</a>
        </div>
    ");
}

// Kullanıcının sorularını veritabanından çek
$stmt = $pdo->prepare("SELECT selected_questions_json, status FROM user_sessions WHERE tc_kimlik = ?");
$stmt->execute([$tc_kimlik]);
$userSession = $stmt->fetch(PDO::FETCH_ASSOC);

// Oturum geçerliliğini kontrol et
if (!$userSession || $userSession['status'] !== 'IN_PROGRESS') {
    session_destroy();
    die("Aktif sınav oturumu bulunamadı veya sınav tamamlandı. <a href='index.php'>Giriş</a>");
}

// JSON verisini diziye çevir
$question_ids = json_decode($userSession['selected_questions_json'], true);
if (empty($question_ids)) { $question_ids = []; }

$questions_data = [];
if (!empty($question_ids)) {
    $ids_string = implode(',', array_map('intval', $question_ids));
    $sql = "SELECT id, question_text, option_a, option_b, option_c, option_d 
            FROM questions 
            WHERE id IN ($ids_string) 
            ORDER BY FIELD(id, $ids_string)";
    $questions_stmt = $pdo->query($sql);
    $questions_data = $questions_stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Soruları JSON formatına çevir (Türkçe karakter desteği ile)
$js_questions = json_encode($questions_data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
if ($js_questions === false) { $js_questions = '[]'; }
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sınav - <?php echo htmlspecialchars($ad_soyad); ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="sinav-body" oncontextmenu="return false;" onselectstart="return false;" ondragstart="return false;">

    <div class="logo-container">
        <img src="pia-logo.png" alt="Logo" class="site-logo">
    </div>

    <div class="sinav-kutusu">
        <div id="zamanlayici">
            <span class="zaman-ikonu">⏱️</span> <span id="sure-metni">15:00</span>
        </div>

        <form id="sinav-formu" action="submit.php" method="POST">
            
            <div id="soru-kapsayici">
                <h2 id="soru-baslik">Yükleniyor...</h2>
                <div id="secenekler-kutusu"></div>
            </div>

            <div id="gizli-cevaplar"></div>

            <div class="btn-center-container">
                <button type="button" id="sonraki-btn" class="custom-btn">Sonraki Soru</button>
                <button type="submit" id="bitir-btn" class="custom-btn" style="display:none; background-color: #00b894;">Sınavı Tamamla</button>
            </div>
            
            <input type="hidden" name="security_violation" id="security_violation" value="0">
        </form>
    </div>

    <script>
        const sorular = <?php echo $js_questions; ?>;
        
        let mevcutIndex = 0;
        const toplamSoru = sorular.length;
        let formGonderiliyor = false;

        const baslikEl = document.getElementById('soru-baslik');
        const seceneklerEl = document.getElementById('secenekler-kutusu');
        const sonrakiBtn = document.getElementById('sonraki-btn');
        const bitirBtn = document.getElementById('bitir-btn');
        const gizliCevaplarEl = document.getElementById('gizli-cevaplar');
        const formEl = document.getElementById('sinav-formu');

        if (sorular && sorular.length > 0) {
            soruyuGoster(mevcutIndex);
        } else {
            baslikEl.innerHTML = "Soru listesi yüklenemedi.";
            sonrakiBtn.style.display = 'none';
        }

        function soruyuGoster(index) {
            if (!sorular[index]) return;

            const soru = sorular[index];
            
            let hamMetin = soru.question_text ? soru.question_text : "";
            let duzenliMetin = hamMetin
                .replace("|", "") 
                .replace("Question:", "<br><br><strong style='color:#d63031'>Question:</strong>");
            
            baslikEl.innerHTML = (index + 1) + ". " + duzenliMetin;

            seceneklerEl.innerHTML = ''; 

            const siklar = ['A', 'B', 'C', 'D'];
            const metinler = [soru.option_a, soru.option_b, soru.option_c, soru.option_d];

            metinler.forEach((metin, i) => {
                const btn = document.createElement('div');
                btn.className = 'secenek-btn';
                btn.innerHTML = `<b>${siklar[i]})</b> ${metin ? metin : ''}`;
                
                btn.onclick = () => cevapSec(soru.id, siklar[i], btn);

                const oncekiSecim = document.querySelector(`input[name="cevaplar[${soru.id}]"]`);
                if(oncekiSecim && oncekiSecim.value === siklar[i]) {
                    btn.classList.add('selected');
                }

                seceneklerEl.appendChild(btn);
            });
        }

        function cevapSec(soruId, cevap, btnElement) {
            const tumButonlar = document.querySelectorAll('.secenek-btn');
            tumButonlar.forEach(b => b.classList.remove('selected'));
            btnElement.classList.add('selected');

            let input = document.getElementById('input-' + soruId);
            if (!input) {
                input = document.createElement('input');
                input.type = 'hidden';
                input.name = `cevaplar[${soruId}]`;
                input.id = 'input-' + soruId;
                gizliCevaplarEl.appendChild(input);
            }
            input.value = cevap;
        }

        sonrakiBtn.addEventListener('click', () => {
            if (mevcutIndex < toplamSoru - 1) {
                mevcutIndex++;
                soruyuGoster(mevcutIndex);
                if (mevcutIndex === toplamSoru - 1) {
                    sonrakiBtn.style.display = 'none';
                    bitirBtn.style.display = 'inline-block';
                }
            }
        });

        formEl.addEventListener('submit', function() {
            formGonderiliyor = true;
        });

        // Zamanlayıcı
        let sure = 15 * 60; 
        const sureEl = document.getElementById('sure-metni');
        const timerInterval = setInterval(() => {
            sure--;
            let dk = Math.floor(sure / 60);
            let sn = sure % 60;
            sureEl.innerText = `${dk}:${sn < 10 ? '0' + sn : sn}`;
            
            if (sure <= 0) {
                clearInterval(timerInterval);
                alert("Süreniz doldu! Sınavınız otomatik olarak gönderiliyor.");
                formGonderiliyor = true;
                formEl.submit();
            }
        }, 1000);

        let ihlalSayisi = 0;
        const maxIhlal = 2; 

        document.addEventListener("visibilitychange", function() {
            if (formGonderiliyor) return;

            if (document.visibilityState === 'hidden') {
                ihlalSayisi++;
                if (ihlalSayisi < maxIhlal) {
                    alert(`UYARI: Sınav ekranından ayrılmayın! Kalan Hakkınız: ${maxIhlal - ihlalSayisi}`);
                } else {
                    document.getElementById('security_violation').value = "1";
                    alert("Çok fazla güvenlik ihlali yaptınız. Sınavınız sonlandırılıyor.");
                    formGonderiliyor = true;
                    formEl.submit();
                }
            }
        });

        document.onkeydown = function(e) {
            if(e.keyCode == 123) return false; 
        }
    </script>
</body>
</html>