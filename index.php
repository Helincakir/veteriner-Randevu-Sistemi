<?php
session_start();
require_once "IsMantigi.php";
$isMantigi = new IsMantigi();
$db_yardimci = new Veritabani(); 

$mesaj = "";
$modal_acik_kalsin = ""; 


if (isset($_POST['islem_kullanici_kayit'])) {
    $mesaj = $isMantigi->kullaniciKayitOl($_POST['tc_no'], $_POST['ad'], $_POST['soyad'], $_POST['telefon'], $_POST['eposta'], $_POST['sifre']);
    $modal_acik_kalsin = "kayit"; 
}

if (isset($_POST['islem_veteriner_kayit'])) {
    $mesaj = $isMantigi->veterinerKayitOl($_POST['klinik_id'], $_POST['ad'], $_POST['soyad'], $_POST['uzmanlik_alani'], $_POST['sifre']);
    $modal_acik_kalsin = "kayit";
}

if (isset($_POST['islem_giris'])) {
    $sonuc = $isMantigi->girisYap($_POST['input1'], $_POST['input2'], $_POST['rol']);
    if ($sonuc === true) {
        header("Location: index.php");
        exit();
    } else {
        $mesaj = $sonuc;
        $modal_acik_kalsin = "giris"; 
    }
}


if (isset($_POST['islem_randevu_al'])) {
    $sonuc = $isMantigi->randevuOlustur(
        $_SESSION['id'], 
        null, 
        $_POST['veteriner_id'], 
        $_POST['hayvan_turu'], 
        $_POST['randevu_tarihi'], 
        $_POST['randevu_saati'], 
        $_POST['notlar']
    );

    if ($sonuc === true || $sonuc == "1") {
        $mesaj = "Randevu başarıyla alındı!";
    } else {
        $mesaj = $sonuc;
    }
}

if (isset($_POST['islem_durum_guncelle'])) {
    $sonuc = $isMantigi->randevuDurumunuGuncelle($_POST['randevu_id'], $_POST['yeni_durum']);
    
    if ($sonuc === true || $sonuc == "1") {

        $durum_metni = $_POST['yeni_durum'];
        if (strtolower($durum_metni) == 'onaylandi' || strtolower($durum_metni) == 'onaylandı') {
            $mesaj = "Randevu başarıyla onaylandı.";
        } elseif (strtolower($durum_metni) == 'iptal' || strtolower($durum_metni) == 'iptal edildi') {
            $mesaj = "Randevu iptal edildi.";
        } else {
            $mesaj = "Randevu durumu başarıyla güncellendi: " . htmlspecialchars($durum_metni);
        }
    } else {
        $mesaj = "Hata: Durum güncellenirken bir sorun oluştu.";
    }
}

if (isset($_POST['islem_hesap_sil']) && $_SESSION['rol'] === 'kullanici') {
    if($isMantigi->kullaniciHesabiniSil($_SESSION['id'])) {
        session_destroy(); 
        header("Location: index.php?mesaj=hesapsilindi");
        exit();
    } else {
        $mesaj = "Hata: Hesap silinirken bir sorun oluştu.";
    }
}

if (isset($_GET['cikis'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

if(isset($_GET['mesaj']) && $_GET['mesaj'] == 'hesapsilindi') {
    $mesaj = "Hesabınız ve tüm randevu kayıtlarınız kalıcı olarak silinmiştir.";
}


$veterinerler_listesi = [];
$klinikler = [];
try {
    
    if (method_exists($isMantigi, 'veterinerleriListele')) {
        $veterinerler_listesi = $isMantigi->veterinerleriListele() ?? [];
    } else {
        $veterinerler_listesi = $db_yardimci->veterinerleriListele() ?? [];
    }
    
    $klinikler = $db_yardimci->klinikleriGetir() ?? [];
} catch (Exception $e) {
    $mesaj = "Veri yükleme hatası oluştu.";
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Veteriner Randevu Sistemi</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #6c5ce7;
            --primary-hover: #5b4bc4;
            --secondary-color: #00cec9;
            --secondary-hover: #00b894;
            --bg-color: #f8f9fa;
            --card-bg: #ffffff;
            --text-main: #2d3436;
            --text-muted: #636e72;
            --border-radius: 16px;
            --shadow: 0 10px 30px rgba(108, 92, 231, 0.06);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Poppins', sans-serif; }
        body { background-color: var(--bg-color); color: var(--text-main); min-height: 100vh; }
        
        .navbar { background: var(--card-bg); padding: 20px 40px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 15px rgba(0,0,0,0.02); position: sticky; top: 0; z-index: 100; }
        .logo { font-size: 1.5rem; font-weight: 700; color: var(--primary-color); cursor: pointer; text-decoration: none; }
        .nav-buttons { display: flex; gap: 15px; align-items: center; }
        .nav-btn { padding: 10px 24px; border-radius: 10px; font-weight: 600; font-size: 0.95rem; cursor: pointer; transition: all 0.3s ease; border: none; text-decoration: none; display: inline-block;}
        .nav-btn-outline { background: transparent; color: var(--primary-color); border: 2px solid var(--primary-color); }
        .nav-btn-outline:hover { background: var(--primary-color); color: white; }
        .nav-btn-fill { background: var(--primary-color); color: white; }
        .nav-btn-fill:hover { background: var(--primary-hover); }
        
        .hero-section { max-width: 1200px; margin: 60px auto; padding: 0 20px; display: grid; grid-template-columns: 1fr 1fr; align-items: center; gap: 40px; }
        @media (max-width: 768px) { .hero-section { grid-template-columns: 1fr; text-align: center; } }
        .hero-text h2 { font-size: 3rem; line-height: 1.2; margin-bottom: 20px; font-weight: 700; }
        .hero-text h2 span { color: var(--primary-color); }
        .hero-text p { font-size: 1.2rem; color: var(--text-muted); margin-bottom: 30px; }
        .hero-image { text-align: center; font-size: 8rem; animation: float 4s ease-in-out infinite; }
        @keyframes float { 0%, 100% { transform: translateY(0px); } 50% { transform: translateY(-15px); } }

        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(45, 52, 54, 0.5); backdrop-filter: blur(5px); display: none; justify-content: center; align-items: center; z-index: 1000; padding: 20px; }
        .modal-card { background: var(--card-bg); border-radius: var(--border-radius); padding: 35px; width: 100%; max-width: 480px; box-shadow: 0 20px 40px rgba(0,0,0,0.15); position: relative; max-height: 90vh; overflow-y: auto; }
        .close-modal { position: absolute; top: 20px; right: 20px; font-size: 1.5rem; cursor: pointer; color: var(--text-muted); }
        .close-modal:hover { color: #ff7675; }

        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 6px; font-size: 0.85rem; font-weight: 500; color: var(--text-muted); }
        input, select, textarea { width: 100%; padding: 12px 16px; background: #f1f3f5; border: 2px solid transparent; border-radius: 10px; font-size: 0.95rem; }
        input:focus, select:focus, textarea:focus { outline: none; background: #fff; border-color: var(--primary-color); }
        
        .btn { width: 100%; padding: 12px; border: none; border-radius: 10px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: all 0.3s ease; }
        .btn-primary { background: var(--primary-color); color: white; }
        .btn-primary:hover { background: var(--primary-hover); }
        .btn-secondary { background: var(--secondary-color); color: white; }
        .btn-danger { background: #ff7675; color: white; }
        .btn-danger:hover { background: #e15f5f; }

        .alert-box { background: #e8f0fe; color: #1a73e8; padding: 14px; border-radius: 10px; margin-bottom: 20px; font-size: 0.9rem; text-align: center; border-left: 4px solid var(--primary-color); }
        .panel-wrapper { max-width: 1200px; margin: 40px auto; padding: 0 20px; }
        .panel-container { background: var(--card-bg); border-radius: var(--border-radius); padding: 40px; box-shadow: var(--shadow); }
        .panel-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #f1f3f5; padding-bottom: 20px; margin-bottom: 30px; }
        
        .randevu-olusturma-blogu { background: #fdfdfd; border: 2px dashed #e2e8f0; border-radius: 12px; padding: 25px; margin-bottom: 35px; }
        .table-responsive { overflow-x: auto; margin-top: 15px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f1f3f5; color: var(--text-muted); padding: 14px; font-size: 0.85rem; text-transform: uppercase; text-align: left; }
        td { padding: 16px 14px; border-bottom: 1px solid #f1f3f5; font-size: 0.95rem; }
        
        .status-badge { padding: 4px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }
        .status-beklemede { background: #ffeaa7; color: #b7791f; }
        .status-onaylandi { background: #55efc4; color: #00b894; }
        .status-iptaledildi { background: #ff7675; color: #d63031; }

        .action-btn { padding: 5px 12px; border: none; border-radius: 6px; font-weight: 600; font-size: 0.8rem; cursor: pointer; color: white; margin-right: 5px; }
        .btn-approve { background: var(--secondary-hover); }
        .btn-cancel { background: #ff7675; }
        
        .filter-box { background: #f1f3f5; padding: 15px; border-radius: 10px; margin-bottom: 20px; display: flex; gap: 15px; align-items: center; }
    </style>
</head>
<body>

    <div class="navbar">
        <a href="index.php" class="logo">🐨 Veteriner Randevu Sistemi</a>
        <div class="nav-buttons">
            <?php if(!isset($_SESSION['giris_yapti'])): ?>
                <button class="nav-btn nav-btn-outline" onclick="modalAc('girisModal')">Giriş Yap</button>
                <button class="nav-btn nav-btn-fill" onclick="modalAc('kayitModal')">Kayıt Ol</button>
            <?php else: ?>
                <?php if($_SESSION['rol'] === 'kullanici'): ?>
                    <form action="index.php" method="POST" onsubmit="return confirm('Hesabınızı ve tüm randevularınızı kalıcı olarak silmek istediğinize emin misiniz?')" style="display:inline;">
                        <input type="hidden" name="islem_hesap_sil" value="1">
                        <button type="submit" class="nav-btn btn-danger" style="padding: 8px 15px; font-size:0.85rem; margin-right:10px;">Hesabımı Sil</button>
                    </form>
                <?php endif; ?>
                <a href="index.php?cikis=1" class="nav-btn nav-btn-fill" style="background:#ff7675;">Güvenli Çıkış</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="panel-wrapper">
        <?php if(!empty($mesaj)): ?>
            <div class="alert-box"><?php echo htmlspecialchars($mesaj); ?></div>
        <?php endif; ?>

        <?php if(!isset($_SESSION['giris_yapti'])): ?>
            <div class="hero-section">
                <div class="hero-text">
                    <h2>Patileriniz İçin En Güvenli <span>Randevu</span> Sistemi</h2>
                    <p>Uzman veteriner hekimlerimizden online randevu alın. Uzman eller, mutlu patiler🐾</p>
                    <button class="nav-btn nav-btn-fill" style="padding:14px 30px;" onclick="modalAc('kayitModal')">Hemen Hesap Oluştur</button>
                </div>
                <div class="hero-image">🐶 🐨 🐱 🐰</div>
            </div>

        <?php else: ?>
            <div class="panel-container">
                <div class="panel-header">
                    <h3>😊Hoş geldiniz, <?php echo htmlspecialchars($_SESSION['ad_soyad']); ?></h3>
                    <span class="status-badge status-onaylandi" style="text-transform:uppercase;"><?php echo $_SESSION['rol']; ?> Paneli</span>
                </div>

                <?php if($_SESSION['rol'] === 'kullanici'): ?>
                    <div class="randevu-olusturma-blogu">
                        <h3 style="margin-bottom:15px; color:var(--primary-color);">🗓️ Yeni Randevu Al</h3>
                        <form action="index.php" method="POST">
                            <input type="hidden" name="islem_randevu_al" value="1">
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px; margin-bottom:15px;">
                                <div class="form-group">
                                    <label>Veteriner Hekim</label>
                                    <select name="veteriner_id" class="form-control" required>
    <option value="">-- Seçiniz --</option>
    <?php 
    if (!empty($veterinerler_listesi) && is_array($veterinerler_listesi)) {
        foreach ($veterinerler_listesi as $vet) {
            
            $vet_id = '';
            foreach ($vet as $key => $val) {
                if (strpos(strtolower($key), 'id') !== false || is_numeric($val)) {
                    $vet_id = $val;
                    break; 
                }
            }
            if (empty($vet_id)) {
                $vet_id = current($vet);
            }

            $isim_parcalari = [];
            foreach ($vet as $key => $val) {
                $key_lower = strtolower($key);
                
                if (
                    strpos($key_lower, 'id') !== false || 
                    strpos($key_lower, 'klinik') !== false || 
                    strpos($key_lower, 'uzmanlik') !== false || 
                    strpos($key_lower, 'sifre') !== false ||
                    is_numeric($val)
                ) {
                    continue; 
                }
                
                if (!empty($val)) {
                    $isim_parcalari[] = $val;
                }
            }

            if (empty($isim_parcalari)) {
                $tum_degerler = array_values($vet);
                $vet_ad = isset($tum_degerler[1]) ? $tum_degerler[1] : 'Hekim';
                $vet_soyad = isset($tum_degerler[2]) ? $tum_degerler[2] : '';
                $gosterilecek_isim = $vet_ad . " " . $vet_soyad;
            } else {
                $gosterilecek_isim = implode(' ', $isim_parcalari);
            }

            echo '<option value="' . htmlspecialchars($vet_id) . '">Vet. ' . htmlspecialchars($gosterilecek_isim) . '</option>';
        }
    } else {
        echo '<option value="">Hekim listesi boş veya yüklenemedi</option>';
    }
    ?>
</select>
                                </div>
                                <div class="form-group">
                                    <label>Evcil Hayvan Türü</label>
                                    <select name="hayvan_turu" required>
                                        <option value="">-- Tür Seçiniz --</option>
                                        <option value="Kedi">Kedi 🐱</option>
                                        <option value="Köpek">Köpek 🐶</option>
                                        <option value="Kuş">Kuş 🦜</option>
                                        <option value="Tavşan">Tavşan 🐰</option>
                                        <option value="Diğer">Diğer</option>
                                    </select>
                                </div>
                            </div>
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px; margin-bottom:15px;">
                                <div class="form-group">
                                    <label>Tarih</label>
                                    <input type="date" name="randevu_tarihi" min="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Saat</label>
                                    <input type="time" name="randevu_saati" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Şikayet/ Notlar</label>
                                <textarea name="notlar" rows="2"></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary" style="width:auto; padding:10px 30px;">Randevu Talebi Gönder</button>
                        </form>
                    </div>

                    <h2>Randevularınız ve Durumları</h2>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Klinik / Hekim</th>
                                    <th>Tür</th>
                                    <th>Tarih / Saat</th>
                                    <th>Durum</th>
                                    <th>iptal etme</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $randevular = $isMantigi->kullaniciRandevulariniListele($_SESSION['id']);
                                foreach($randevular as $r): 
                                    $durum_class = strtolower(str_replace([' ', 'ı', 'İ'], ['', 'i', 'i'], $r['durum']));
                                ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($r['klinik_adi']); ?></strong><br>
                                            <span style="font-size:0.85rem; color:var(--text-muted);">Vet. <?php echo htmlspecialchars($r['veteriner_ad_soyad']); ?></span>
                                        </td>
                                        <td><?php echo htmlspecialchars($r['hayvan_turu']); ?></td>
                                        <td><?php echo $r['randevu_tarihi']." / ".$r['randevu_saati']; ?></td>
                                        <td><span class="status-badge status-<?php echo $durum_class; ?>"><?php echo $r['durum']; ?></span></td>
                                        <td>
                                            <?php if($r['durum'] === 'Beklemede' || $r['durum'] === 'Onaylandı'): ?>
                                                <form action="index.php" method="POST" style="margin:0;">
                                                    <input type="hidden" name="islem_durum_guncelle" value="1">
                                                    <input type="hidden" name="randevu_id" value="<?php echo $r['randevu_id']; ?>">
                                                    <input type="hidden" name="yeni_durum" value="İptal Edildi">
                                                    <button type="submit" class="action-btn btn-cancel">İptal Et</button>
                                                </form>
                                            <?php else: ?> - <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                <?php elseif($_SESSION['rol'] === 'veteriner'): ?>
                    <h2>Günlük Randevu Takvimi</h2>
                    <div class="filter-box">
                        <strong>📅Filtrele:</strong>
                        <input type="date" id="takvimFiltre" onchange="tabloyuFiltrele()" style="width:auto; padding:5px 10px;">
                        <button class="action-btn btn-approve" onclick="document.getElementById('takvimFiltre').value=''; tabloyuFiltrele();">Tümünü Göster</button>
                    </div>

                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Hasta Sahibi</th>
                                    <th>İletişim</th>
                                    <th>Hayvan</th>
                                    <th>Tarih/Saat</th>
                                    <th>Durum</th>
                                    <th>Yönetim</th>
                                    <th>Notlar</th> 
                                </tr>
                            </thead>
                            <tbody id="vetTabloGövde">
                                <?php 
                                $vet_randevular = $isMantigi->veterinerRandevulariniListele($_SESSION['id']);
                                foreach($vet_randevular as $vr): 
                                    $durum_class = strtolower(str_replace([' ', 'ı', 'İ'], ['', 'i', 'i'], $vr['durum']));
                                ?>
                                    <tr class="randevu-satir" data-tarih="<?php echo $vr['randevu_tarihi']; ?>">
                                        <td><strong><?php echo htmlspecialchars($vr['kullanici_ad_soyad']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($vr['kullanici_telefon']); ?></td>
                                        <td><?php echo htmlspecialchars($vr['hayvan_turu']); ?> dostumuz</td>
                                        <td><?php echo $vr['randevu_tarihi']; ?> <br> <strong><?php echo $vr['randevu_saati']; ?></strong></td>
                                        <td><span class="status-badge status-<?php echo $durum_class; ?>"><?php echo $vr['durum']; ?></span></td>
                                        <td>
                                            <?php if($vr['durum'] === 'Beklemede'): ?>
                                                <div style="display:flex; gap:5px;">
                                                    <form action="index.php" method="POST">
                                                        <input type="hidden" name="islem_durum_guncelle" value="1">
                                                        <input type="hidden" name="randevu_id" value="<?php echo $vr['randevu_id']; ?>">
                                                        <input type="hidden" name="yeni_durum" value="Onaylandı">
                                                        <button type="submit" class="action-btn btn-approve">Onayla</button>
                                                    </form>
                                                    <form action="index.php" method="POST">
                                                        <input type="hidden" name="islem_durum_guncelle" value="1">
                                                        <input type="hidden" name="randevu_id" value="<?php echo $vr['randevu_id']; ?>">
                                                        <input type="hidden" name="yeni_durum" value="İptal Edildi">
                                                        <button type="submit" class="action-btn btn-cancel">Reddet</button>
                                                    </form>
                                                </div>
                                            <?php else: ?>
                                                <span style="font-size:0.85rem; color:var(--text-muted);">İşlem Tamamlandı</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
    <?php 
    $bulunan_not = '';
    
    foreach ($vr as $anahtar => $deger) {
        $anahtar_kucuk = strtolower($anahtar);
        if (strpos($anahtar_kucuk, 'not') !== false) {
            $bulunan_not = $deger;
            break;
        }
    }
    
    if (!empty($bulunan_not) && trim($bulunan_not) != '') {
        echo htmlspecialchars($bulunan_not);
    } else {
        echo '<em class="text-muted" style="font-size: 0.9em;">Not bırakılmadı.</em>';
    }
    ?>
</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <div id="girisModal" class="modal-overlay" onclick="modalKapatDisari(event, 'girisModal')">
        <div class="modal-card">
            <span class="close-modal" onclick="modalKapat('girisModal')">&times;</span>
            <h2>🔐 Giriş Yap</h2>
            <form action="index.php" method="POST">
                <input type="hidden" name="islem_giris" value="1">
                <div class="form-group">
                    <label>Rolünüz</label>
                    <select name="rol" required>
                        <option value="kullanici">Hasta Sahibi (TC No)</option>
                        <option value="veteriner">Veteriner Hekim (Hekim ID)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Kimlik No / Hekim ID</label>
                    <input type="text" name="input1" required>
                </div>
                <div class="form-group">
                    <label>Şifre</label>
                    <input type="password" name="input2" required>
                </div>
                <button type="submit" class="btn btn-primary">Giriş Yap</button>
            </form>
        </div>
    </div>

    <div id="kayitModal" class="modal-overlay" onclick="modalKapatDisari(event, 'kayitModal')">
        <div class="modal-card" style="max-width:520px;">
            <span class="close-modal" onclick="modalKapat('kayitModal')">&times;</span>
            
            <h3 style="color:var(--secondary-color); margin-bottom:15px;">👤 Hasta Sahibi Kaydı</h3>
            <form action="index.php" method="POST" style="margin-bottom:25px; border-bottom:1px dashed #ccc; padding-bottom:20px;">
                <input type="hidden" name="islem_kullanici_kayit" value="1">
                <div class="form-group"><input type="text" name="tc_no" placeholder="TC Kimlik No (11 Hane)" maxlength="11" required></div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;" class="form-group">
                    <input type="text" name="ad" placeholder="Ad" required>
                    <input type="text" name="soyad" placeholder="Soyad" required>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;" class="form-group">
                    <input type="text" name="telefon" placeholder="Telefon">
                    <input type="email" name="eposta" placeholder="E-posta">
                </div>
                <div class="form-group"><input type="password" name="sifre" placeholder="Şifre" required></div>
                <button type="submit" class="btn btn-secondary">Hasta Sahibi Olarak Kaydol</button>
            </form>

            <h3 style="color:var(--primary-color); margin-bottom:15px;">🩺 Veteriner Hekim Kaydı</h3>
            <form action="index.php" method="POST">
                <input type="hidden" name="islem_veteriner_kayit" value="1">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;" class="form-group">
                    <input type="text" name="ad" placeholder="Hekim Adı" required>
                    <input type="text" name="soyad" placeholder="Hekim Soyadı" required>
                </div>
                <div class="form-group"><input type="text" name="uzmanlik_alani" placeholder="Uzmanlık Alanı"></div>
                <div class="form-group">
                    <select name="klinik_id" required>
                        <option value="">-- Klinik Seçiniz --</option>
                        <?php foreach($klinikler as $k): ?>
                            <option value="<?php echo $k['klinik_id']; ?>"><?php echo htmlspecialchars($k['klinik_adi']." (".$k['sehir'].")"); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><input type="password" name="sifre" placeholder="Hekim Şifresi" required></div>
                <button type="submit" class="btn btn-primary">Veteriner Hekim Olarak Kaydol</button>
            </form>
        </div>
    </div>

    <script>
        function modalAc(id) { document.getElementById(id).style.display = "flex"; }
        function modalKapat(id) { document.getElementById(id).style.display = "none"; }
        function modalKapatDisari(e, id) { if(e.target === document.getElementById(id)) modalKapat(id); }

        function tabloyuFiltrele() {
            var secilenTarih = document.getElementById('takvimFiltre').value;
            var satirlar = document.getElementsByClassName('randevu-satir');
            for(var i=0; i<satirlar.length; i++) {
                var satirTarihi = satirlar[i].getAttribute('data-tarih');
                satirlar[i].style.display = (secilenTarih === "" || satirTarihi === secilenTarih) ? "" : "none";
            }
        }

        <?php if($modal_acik_kalsin === "giris"): ?> modalAc('girisModal'); <?php endif; ?>
        <?php if($modal_acik_kalsin === "kayit"): ?> modalAc('kayitModal'); <?php endif; ?>
    </script>
</body>
</html>