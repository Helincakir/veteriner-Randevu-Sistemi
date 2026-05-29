<?php
class Veritabani {
    private $host = "localhost";
    private $db_name = "veteriner_randevu";
    private $username = "root";
    private $password = "Mhndshnm.21"; 
    public $baglanti;

    public function __construct() {
        try {
            $this->baglanti = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8", $this->username, $this->password);
            $this->baglanti->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $e) {
            die("Veritabanı bağlantı hatası: " . $e->getMessage());
        }
    }

    public function kullaniciGirisSorgu($tc) {
        $s = $this->baglanti->prepare("CALL sp_KullaniciGiris(?)");
        $s->execute([$tc]);
        $sonuc = $s->fetch(PDO::FETCH_ASSOC);
        $s->closeCursor(); 
        return $sonuc;
    }

    public function veterinerGirisSorgu($id) {
        $s = $this->baglanti->prepare("CALL sp_VeterinerGirisSorgu(?)");
        $s->execute([$id]);
        $sonuc = $s->fetch(PDO::FETCH_ASSOC);
        $s->closeCursor();
        return $sonuc;
    }

    public function kullaniciKaydet($tc, $ad, $soyad, $tel, $mail, $sifre) {
        $s = $this->baglanti->prepare("CALL sp_KullaniciKayit(?, ?, ?, ?, ?, ?)");
        $sonuc = $s->execute([$tc, $ad, $soyad, $tel, $mail, $sifre]);
        $s->closeCursor();
        return $sonuc;
    }

    public function veterinerKaydet($klinik_id, $ad, $soyad, $uzmanlik, $sifre) {
        $s = $this->baglanti->prepare("INSERT INTO Veterinerler (klinik_id, ad, soyad, uzmanlik_alani, sifre) VALUES (?, ?, ?, ?, ?)");
        $sonuc = $s->execute([$klinik_id, $ad, $soyad, $uzmanlik, $sifre]);
        if ($sonuc) {
            return $this->baglanti->lastInsertId(); 
        }
        return false;
    }

    public function kullaniciHayvanlariniGetir($tc) {
        $s = $this->baglanti->prepare("CALL sp_KullaniciHayvanlariniGetir(?)");
        $s->execute([$tc]);
        $sonuc = $s->fetchAll(PDO::FETCH_ASSOC);
        $s->closeCursor(); 
        return $sonuc;
    }

    public function kullaniciSil($tc) {
        $s = $this->baglanti->prepare("CALL sp_KullaniciSil(?)");
        return $s->execute([$tc]);
    }

    public function klinikleriGetir() {
        $s = $this->baglanti->prepare("CALL sp_KlinikleriGetir()");
        $s->execute();
        $sonuc = $s->fetchAll(PDO::FETCH_ASSOC);
        $s->closeCursor();
        return $sonuc;
    }

    public function veterinerleriListele() {
        $s = $this->baglanti->prepare("CALL sp_VeterinerleriListele()");
        $s->execute();
        $sonuc = $s->fetchAll(PDO::FETCH_ASSOC);
        $s->closeCursor(); 
        return $sonuc;
    }

    public function günlükRandevuSayisi($vet_id, $tarih) {
        $this->baglanti->exec("SET @toplam = 0;");
        $s = $this->baglanti->prepare("CALL sp_GunlukRandevuSayisiGetir(?, ?, @toplam)");
        $s->execute([$vet_id, $tarih]);
        $s->closeCursor();

        $sonuc = $this->baglanti->query("SELECT @toplam AS toplam")->fetch(PDO::FETCH_ASSOC);
        return (int)$sonuc['toplam'];
    }

    public function randevuEkle($kullanici_tc, $hayvan_id, $veteriner_id, $hayvan_turu, $tarih, $saat, $notlar) {
        try {
            $s = $this->baglanti->prepare("CALL RandevuOlustur(?, ?, ?, ?, ?, ?, ?)");
            $sonuc = $s->execute([$kullanici_tc, $hayvan_id, $veteriner_id, $hayvan_turu, $tarih, $saat, $notlar]);
            $s->closeCursor(); 
            return $sonuc;
        } catch (PDOException $e) {
            echo "<script>alert('" . $e->getMessage() . "');</script>";
            return false;
        }
    }

    public function kullaniciRandevulari($tc) {
        $s = $this->baglanti->prepare("CALL KullaniciRandevulariniGetir(?)");
        $s->execute([$tc]);
        $sonuc = $s->fetchAll(PDO::FETCH_ASSOC);
        $s->closeCursor();
        return $sonuc;
    }

    public function veterinerRandevularini($vet_id) {
        $s = $this->baglanti->prepare("CALL VeterinerRandevulariniGetir(?)");
        $s->execute([$vet_id]);
        $sonuc = $s->fetchAll(PDO::FETCH_ASSOC);
        $s->closeCursor();
        return $sonuc;
    }

    public function randevuDurumGuncelle($randevu_id, $durum) {
        $s = $this->baglanti->prepare("CALL sp_RandevuDurumGuncelle(?, ?)");
        $sonuc = $s->execute([$randevu_id, $durum]);
        $s->closeCursor();
        return $sonuc;
    }
}
?>