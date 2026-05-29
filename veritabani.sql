DROP DATABASE IF EXISTS veteriner_randevu;
CREATE DATABASE veteriner_randevu
CHARACTER SET utf8mb4
COLLATE utf8mb4_turkish_ci;

USE veteriner_randevu;

CREATE TABLE IF NOT EXISTS Klinikler (
    klinik_id INT AUTO_INCREMENT PRIMARY KEY,
    klinik_adi VARCHAR(100) NOT NULL,
    sehir VARCHAR(50)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS Kullanicilar (
    tc_no VARCHAR(11) PRIMARY KEY,
    ad VARCHAR(50) NOT NULL,
    soyad VARCHAR(50) NOT NULL,
    telefon VARCHAR(20),
    eposta VARCHAR(100),
    sifre VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS Veterinerler (
    veteriner_id INT AUTO_INCREMENT PRIMARY KEY,
    klinik_id INT,
    ad VARCHAR(50) NOT NULL,
    soyad VARCHAR(50) NOT NULL,
    uzmanlik_alani VARCHAR(100),
    sifre VARCHAR(255) NOT NULL,
    FOREIGN KEY (klinik_id) REFERENCES Klinikler(klinik_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS Hayvanlar (
    hayvan_id INT AUTO_INCREMENT PRIMARY KEY,
    kullanici_tc VARCHAR(11), 
    isim VARCHAR(100) NULL,
    tur VARCHAR(50) NOT NULL,
    cins VARCHAR(50),
    dogum_tarihi DATE,
    FOREIGN KEY (kullanici_tc) REFERENCES Kullanicilar(tc_no) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS Randevular (
    randevu_id INT AUTO_INCREMENT PRIMARY KEY,
    kullanici_tc VARCHAR(11),
    hayvan_id INT,
    veteriner_id INT,
    hayvan_turu VARCHAR(50) NOT NULL,
    randevu_tarihi DATE NOT NULL,
    randevu_saati TIME NOT NULL,
    durum ENUM('Beklemede', 'Onaylandı', 'İptal Edildi') DEFAULT 'Beklemede',
    notlar TEXT,
    FOREIGN KEY (kullanici_tc) REFERENCES Kullanicilar(tc_no) ON DELETE CASCADE,
    FOREIGN KEY (hayvan_id) REFERENCES Hayvanlar(hayvan_id) ON DELETE CASCADE,
    FOREIGN KEY (veteriner_id) REFERENCES Veterinerler(veteriner_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS RandevuLog (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    randevu_id INT,
    eski_durum VARCHAR(20),
    yeni_durum VARCHAR(20),
    islem_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

DELIMITER //

CREATE FUNCTION YasHesapla(dogum_tarihi DATE) 
RETURNS INT DETERMINISTIC
BEGIN
    RETURN FLOOR(DATEDIFF(CURDATE(), dogum_tarihi) / 365);
END //

CREATE FUNCTION VetGunlukRandevuSayisi(p_veteriner_id INT, p_tarih DATE)
RETURNS INT DETERMINISTIC
BEGIN
    DECLARE toplam INT;
    SELECT COUNT(*) INTO toplam FROM Randevular 
    WHERE veteriner_id = p_veteriner_id AND randevu_tarihi = p_tarih AND durum != 'İptal Edildi';
    RETURN toplam;
END //

DELIMITER ;

DELIMITER //

CREATE TRIGGER trg_RandevuCakismaKontrol
BEFORE INSERT ON Randevular
FOR EACH ROW
BEGIN
    IF (SELECT COUNT(*) FROM Randevular WHERE veteriner_id = NEW.veteriner_id AND randevu_tarihi = NEW.randevu_tarihi AND randevu_saati = NEW.randevu_saati AND durum = 'Beklemede') > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hata: Seçilen veterinerin bu saatte başka bir randevusu bulunmaktadır!';
    END IF;
END //

CREATE TRIGGER trg_GunlukMaksimumRandevu
BEFORE INSERT ON Randevular
FOR EACH ROW
BEGIN
    DECLARE gunluk_sayi INT;
    SET gunluk_sayi = VetGunlukRandevuSayisi(NEW.veteriner_id, NEW.randevu_tarihi);
    
    IF gunluk_sayi >= 10 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hata: Bu veteriner hekim için günlük maksimum hasta sınırına (10/10) ulaşılmıştır!';
    END IF;
END //

CREATE TRIGGER trg_RandevuDurumLog
AFTER UPDATE ON Randevular
FOR EACH ROW
BEGIN
    IF OLD.durum != NEW.durum THEN
        INSERT INTO RandevuLog (randevu_id, eski_durum, yeni_durum) VALUES (OLD.randevu_id, OLD.durum, NEW.durum);
    END IF;
END //

DELIMITER ;

DELIMITER //

CREATE PROCEDURE sp_KullaniciKayit(
    IN p_tc VARCHAR(11), IN p_ad VARCHAR(50), IN p_soyad VARCHAR(50), IN p_tel VARCHAR(20), IN p_eposta VARCHAR(100), IN p_sifre VARCHAR(255)
)
BEGIN
    INSERT INTO Kullanicilar(tc_no, ad, soyad, telefon, eposta, sifre) VALUES (p_tc, p_ad, p_soyad, p_tel, p_eposta, p_sifre);
END //

CREATE PROCEDURE sp_KullaniciGiris(IN p_tc VARCHAR(11))
BEGIN
    SELECT * FROM Kullanicilar WHERE tc_no = p_tc;
END //

CREATE PROCEDURE sp_HayvanEkle(
    IN p_kullanici_tc VARCHAR(11), IN p_isim VARCHAR(100), IN p_tur VARCHAR(50), IN p_cins VARCHAR(50), IN p_dogum DATE
)
BEGIN
    INSERT INTO Hayvanlar(kullanici_tc, isim, tur, cins, dogum_tarihi) VALUES (p_kullanici_tc, p_isim, p_tur, p_cins, p_dogum);
END //

CREATE PROCEDURE sp_HayvanGuncelle(
    IN p_hayvan_id INT, IN p_isim VARCHAR(100), IN p_cins VARCHAR(50)
)
BEGIN
    UPDATE Hayvanlar SET isim = p_isim, cins = p_cins WHERE hayvan_id = p_hayvan_id;
END //

CREATE PROCEDURE sp_HayvanSil(IN p_hayvan_id INT)
BEGIN
    DELETE FROM Hayvanlar WHERE hayvan_id = p_hayvan_id;
END //

CREATE PROCEDURE sp_KullaniciHayvanlariniGetir(IN p_kullanici_tc VARCHAR(11))
BEGIN
    SELECT hayvan_id, isim, tur, cins, dogum_tarihi, YasHesapla(dogum_tarihi) AS yas 
    FROM Hayvanlar WHERE kullanici_tc = p_kullanici_tc;
END //


CREATE PROCEDURE sp_VeterinerGiris(IN p_ad VARCHAR(50))
BEGIN
    SELECT * FROM Veterinerler WHERE ad = p_ad;
END //

CREATE PROCEDURE sp_VeterinerleriListele()
BEGIN
    SELECT v.veteriner_id, CONCAT(v.ad, ' ', v.soyad) AS veteriner_ad_soyad, k.klinik_adi 
    FROM Veterinerler v
    JOIN Klinikler k ON v.klinik_id = k.klinik_id;
END //


CREATE PROCEDURE RandevuOlustur(
    IN p_kullanici_tc VARCHAR(11), IN p_hayvan_id INT, IN p_veteriner_id INT, IN p_hayvan_turu VARCHAR(50), IN p_tarih DATE, IN p_saat TIME, IN p_notlar TEXT
)
BEGIN
    IF p_tarih < CURDATE() THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hata: Geçmiş bir tarihe randevu oluşturulamaz!';
    ELSE
        INSERT INTO Randevular (kullanici_tc, hayvan_id, veteriner_id, hayvan_turu, randevu_tarihi, randevu_saati, notlar, durum)
        VALUES (p_kullanici_tc, p_hayvan_id, p_veteriner_id, p_hayvan_turu, p_tarih, p_saat, p_notlar, 'Beklemede');
    END IF;
END //

CREATE PROCEDURE sp_RandevuDurumGuncelle(
    IN p_randevu_id INT, IN p_yeni_durum ENUM('Beklemede', 'Onaylandı', 'İptal Edildi')
)
BEGIN
    UPDATE Randevular SET durum = p_yeni_durum WHERE randevu_id = p_randevu_id;
END //

CREATE PROCEDURE KullaniciRandevulariniGetir(IN p_kullanici_tc VARCHAR(11))
BEGIN
    SELECT r.randevu_id, h.isim AS hayvan_ad, r.hayvan_turu, CONCAT(v.ad, ' ', v.soyad) AS veteriner_ad_soyad, k.klinik_adi, r.randevu_tarihi, r.randevu_saati, r.durum, r.notlar
    FROM Randevular r
    LEFT JOIN Hayvanlar h ON r.hayvan_id = h.hayvan_id
    JOIN Veterinerler v ON r.veteriner_id = v.veteriner_id
    JOIN Klinikler k ON v.klinik_id = k.klinik_id
    WHERE r.kullanici_tc = p_kullanici_tc
    ORDER BY r.randevu_tarihi DESC, r.randevu_saati DESC;
END //

CREATE PROCEDURE VeterinerRandevulariniGetir(IN p_veteriner_id INT)
BEGIN
    SELECT r.randevu_id, CONCAT(k.ad, ' ', k.soyad) AS kullanici_ad_soyad, k.telefon AS kullanici_telefon, h.isim AS hayvan_ad, r.hayvan_turu, r.randevu_tarihi, r.randevu_saati, r.durum, r.notlar
    FROM Randevular r
    LEFT JOIN Hayvanlar h ON r.hayvan_id = h.hayvan_id
    JOIN Kullanicilar k ON r.kullanici_tc = k.tc_no
    WHERE r.veteriner_id = p_veteriner_id
    ORDER BY r.randevu_tarihi ASC, r.randevu_saati ASC;
END //

DELIMITER ;
DELIMITER //

CREATE PROCEDURE sp_KlinikleriGetir()
BEGIN
    SELECT * FROM Klinikler;
END //

CREATE PROCEDURE sp_KullaniciSil(IN p_tc VARCHAR(11))
BEGIN
    DELETE FROM Kullanicilar WHERE tc_no = p_tc;
END //

CREATE PROCEDURE sp_VeterinerGirisSorgu(IN p_id INT)
BEGIN
    SELECT * FROM Veterinerler WHERE veteriner_id = p_id;
END //

CREATE PROCEDURE sp_GunlukRandevuSayisiGetir(IN p_vet_id INT, IN p_tarih DATE, OUT p_toplam INT)
BEGIN
    SET p_toplam = VetGunlukRandevuSayisi(p_vet_id, p_tarih);
END //

DELIMITER ;

INSERT INTO Klinikler (klinik_adi, sehir) VALUES ('Merkez Pati Kliniği', 'İstanbul'), ('Mavi Veteriner Kliniği', 'Ankara'),('Patis Veteriner Kliniği','Bartın'),('Bartın Veteriner Kliniği','Bartın');