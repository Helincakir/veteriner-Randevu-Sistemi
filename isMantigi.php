<?php
require_once "Veritabani.php";

class IsMantigi {
    private $db;

    public function __construct() {
        $this->db = new Veritabani();
    }

    public function kullaniciKayitOl($tc, $ad, $soyad, $tel, $mail, $sifre) {
        if(strlen($tc) != 11) return "Hata: TC Kimlik No 11 haneli olmalıdır.";
        $sifre_hash = password_hash($sifre, PASSWORD_BCRYPT);
        try {
            $this->db->kullaniciKaydet($tc, $ad, $soyad, $tel, $mail, $sifre_hash);
            return "Kullanıcı kaydı başarıyla oluşturuldu.";
        } catch (Exception $e) {
            return "Hata: Kayıt yapılamadı. (TC zaten mevcut olabilir)";
        }
    }

    public function veterinerKayitOl($klinik_id, $ad, $soyad, $uzmanlik, $sifre) {
        $sonuc_id = $this->db->veterinerKaydet($klinik_id, $ad, $soyad, $uzmanlik, $sifre);
        if ($sonuc_id) {
            return "Veteriner hekim kaydı başarıyla yapıldı! Giriş için Hekim ID'niz: " . $sonuc_id . " (Lütfen bu ID'yi not ediniz)";
        }
        return "Hata: Kayıt sırasında teknik bir sorun oluştu.";
    }

    public function girisYap($id_veya_tc, $sifre, $rol) {
        if ($rol === 'kullanici') {
            $user = $this->db->kullaniciGirisSorgu($id_veya_tc);
            if ($user && ($sifre === $user['sifre'] || password_verify($sifre, $user['sifre']))) {
                $_SESSION['giris_yapti'] = true;
                $_SESSION['id'] = $user['tc_no'];
                $_SESSION['ad_soyad'] = $user['ad'] . " " . $user['soyad'];
                $_SESSION['rol'] = 'kullanici';
                return true;
            }
        } else {
            $vet = $this->db->veterinerGirisSorgu($id_veya_tc);
            if ($vet && ($sifre === $vet['sifre'] || password_verify($sifre, $vet['sifre']))) {
                $_SESSION['giris_yapti'] = true;
                $_SESSION['id'] = $vet['veteriner_id'];
                $_SESSION['ad_soyad'] = "Vet. " . $vet['ad'] . " " . $vet['soyad'];
                $_SESSION['rol'] = 'veteriner';
                return true;
            }
        }
        return "Hata: Giriş bilgileri eşleşmedi!";
    }

    public function randevuOlustur($tc, $hayvan_id, $vet_id, $tur, $tarih, $saat, $notlar) {
        try {
            return $this->db->randevuEkle($tc, $hayvan_id, $vet_id, $tur, $tarih, $saat, $notlar);
        } catch (PDOException $e) {
            return "Hata: " . $e->getMessage();
        }
    }

    public function randevuDurumunuGuncelle($randevu_id, $yeni_durum) {
        return $this->db->randevuDurumGuncelle($randevu_id, $yeni_durum);
    }

    public function kullaniciHesabiniSil($tc) {
        if($this->db->kullaniciSil($tc)) {
            session_destroy();
            return true;
        }
        return false;
    }

    public function kullaniciRandevulariniListele($tc) { 
        return $this->db->kullaniciRandevulari($tc); 
    }
    
    public function veterinerRandevulariniListele($vet_id) { 
        return $this->db->veterinerRandevularini($vet_id); 
    }
    
    public function hayvanlariListele($tc) { 
        return $this->db->kullaniciHayvanlariniGetir($tc); 
    }

    public function veterinerleriListele() {
        if (method_exists($this->db, 'veterinerleriListele')) {
            return $this->db->veterinerleriListele();
        }
        return [];
    }

    public function klinikleriGetir() {
        if (method_exists($this->db, 'klinikleriGetir')) {
            return $this->db->klinikleriGetir();
        }
        return [];
    }
}
?>