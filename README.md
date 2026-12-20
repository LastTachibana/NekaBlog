# Neka Blog Community 1.0.1

**Geliştirici:** LastTachibana  
**GitHub paketi:** Community Edition

## Önemli Uyarı
- Bu proje yapay zeka ile yapılmıştır.
- Hata/Bug bulursanız bildirmekten çekinmeyin.
- Kullanırken yapay zeka ile yapıldığının bilincinde olun.

## Gereksinimler
- PHP 8.2 önerilir; PHP 7.4+ taban uyumluluğu
- MySQL/MariaDB
- Zorunlu uzantılar: `PDO`, `pdo_mysql`, `mbstring`, `openssl`
- Apache/LiteSpeed ve `.htaccess` desteği
- HTTPS/SSL önerilir
- cPanel File Manager ile kurulum; SSH, Composer veya Node.js gerekmez

## Sürüm geçmişi
- **1.0.1 Community:** Güvenlik sertleştirmeleri, anahtarlı parola ön-hash'i, deneme sınırları ve parola sıfırlamada oturum iptali.
- **1.0.0 Community:** Blog ve topluluk özelliklerinin ilk GitHub sürümü.

## Bu sürümde
Blog yazıları, yorumlar, kullanıcı profilleri, özel mesajlar, moderatör başvuruları, içerik bildirimleri, çevrim içi durum, SMTP e-postası ve yönetim paneli bulunur.

**Mağaza, kredi bakiyesi, sepet, ürün satın alma ve ödeme sistemi bu GitHub sürümüne dahil değildir.** Bu sürüm, Neka Blog’un mağaza/kredi özellikleri olmadan paylaşılan ayrı Community paketidir.

## Kurulum
Türkçe ve İngilizce adımlar için `kurulum.txt` dosyasına bakın. Dosyaları `public_html` içine çıkarın, cPanel MySQL Database Wizard ile boş veritabanı/kullanıcı oluşturup tüm izinleri verin, ardından `https://alanadiniz.com/install.php` sayfasını açın.

## Gereksinimler ve güvenlik
- Parolalar tuzlu PHP `password_hash()` ile saklanır; düz SHA-256 özeti olarak tutulmaz.
- SMTP parolası veritabanında AES-256-GCM ile şifrelenir. SMTP/HTTPS ayarlarını yönetim panelinden yapılandırın.
- Yeni parolalar anahtarlı HMAC-SHA256 ön-hash'in ardından PHP `password_hash()` ile saklanır; bu ham SHA-256 parola saklama değildir. Eski hash'ler başarılı girişte yenilenir. Eski bcrypt parolası 72 bayttan uzunsa e-posta ile sıfırlama gerekir.
- Giriş/kayıt/parola yenileme uçlarında hız sınırı uygulanır; parola sıfırlanınca eski oturumlar geçersiz kılınır.
- E-posta adresleri giriş ve posta işlemleri için veritabanında tutulur; profil sayfasında herkese gösterilmez. Veritabanı yedeklerini erişim kontrollü saklayın.
- GitHub'a `app/config.php`, veritabanı dökümü, e-posta parolası veya kullanıcı görselleri yüklemeyin.
- Kurulumdan sonra `install.php` erişimini kapatın ya da dosyayı silin.

## Mevcut kurulumu güncelleme
cPanel File Manager ile Community sürüm dosyalarını mevcut Community klasörünün üzerine çıkarın. `app/config.php`, `assets/uploads` ve MySQL veritabanını silmeyin. Şema yükseltmeleri otomatik çalışır.
