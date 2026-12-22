# Neka Blog Community 1.1.1

**Geliştirici:** LastTachibana  
**GitHub paketi:** Community Edition

## Gereksinimler
- PHP 8.2 önerilir; PHP 7.4+ taban uyumluluğu
- MySQL/MariaDB
- Zorunlu uzantılar: `PDO`, `pdo_mysql`, `mbstring`, `openssl`
- Apache/LiteSpeed ve `.htaccess` desteği
- HTTPS/SSL önerilir
- cPanel File Manager ile kurulum; SSH, Composer veya Node.js gerekmez

## Sürüm geçmişi
- **1.1.1 Community:** Yönetim paneline kategori ekleme/düzenleme/silme ve tüm blog yazılarını düzenleme özellikleri eklendi.
- **1.1.0 Community:** Kurulum öncesi dil seçimi ve Türkçe/İngilizce arayüz desteği.
- **1.0.1 Community:** Güvenlik sertleştirmeleri, anahtarlı parola ön-hash'i, deneme sınırları ve parola sıfırlamada oturum iptali.
- **1.0.0 Community:** Blog ve topluluk özelliklerinin ilk GitHub sürümü.

## Bu sürümde
Blog yazıları, yorumlar, kullanıcı profilleri, özel mesajlar, moderatör başvuruları, içerik bildirimleri, çevrim içi durum, SMTP e-postası ve yönetim paneli bulunur.

**Mağaza, kredi bakiyesi, sepet, ürün satın alma ve ödeme sistemi bu GitHub sürümüne dahil değildir.** Bu sürüm, Neka Blog’un mağaza/kredi özellikleri olmadan paylaşılan ayrı Community paketidir.

## Kurulum
Türkçe ve İngilizce adımlar için `kurulum.txt` dosyasına bakın. Dosyaları `public_html` içine çıkarın, cPanel MySQL Database Wizard ile boş veritabanı/kullanıcı oluşturup tüm izinleri verin, ardından `https://alanadiniz.com/install.php` sayfasını açın. Kurulum, önce Türkçe/İngilizce dil seçimi ekranını gösterir; seçiminiz site genelinde kullanılır.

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

---

# Neka Blog Community 1.1.1 — English

**Developer:** LastTachibana  
**GitHub package:** Community Edition

## Requirements
- PHP 8.2 recommended; basic compatibility with PHP 7.4+
- MySQL/MariaDB
- Required extensions: `PDO`, `pdo_mysql`, `mbstring`, `openssl`
- Apache/LiteSpeed with `.htaccess` support
- HTTPS/SSL recommended
- Installation through cPanel File Manager; no SSH, Composer, or Node.js required

## Release history
- **1.1.1 Community:** Added admin tools to add, edit, and delete categories and edit all blog posts.
- **1.1.0 Community:** Added a language selection step before setup and Turkish/English interface support.
- **1.0.1 Community:** Security hardening, keyed password pre-hashing, authentication rate limits, and session invalidation after password reset.
- **1.0.0 Community:** First GitHub release of the blog and community features.

## Included in this edition
Blog posts, comments, user profiles, private messages, moderator applications, content reports, online presence, SMTP email, and an administration panel.

**The store, credit balance, cart, product purchases, and payment system are not included in this GitHub edition.** This is a separate Community package shared without Neka Blog’s store and credit features.

## Installation
See `kurulum.txt` for instructions in Turkish and English. Extract the files into `public_html`, create an empty database and database user using cPanel’s MySQL Database Wizard and grant all privileges, then open `https://your-domain.com/install.php`. The installer first displays a Turkish/English language selection screen. The selected language is used throughout the site.

## Security
- Passwords are stored with PHP `password_hash()` and are not stored as plain SHA-256 digests.
- SMTP passwords are encrypted in the database using AES-256-GCM. Configure SMTP and HTTPS in the administration panel.
- New passwords are processed with keyed HMAC-SHA256 pre-hashing before PHP `password_hash()`; this is not plain SHA-256 password storage. Legacy hashes are upgraded after a successful login. Legacy bcrypt passwords longer than 72 bytes require an email password reset.
- Login, registration, and password reset endpoints have rate limits. Password resets invalidate existing sessions.
- Email addresses are stored in the database for login and mail features and are not shown on public profiles. Keep database backups access-controlled.
- Do not upload `app/config.php`, database dumps, email passwords, or user images to GitHub.
- Disable access to `install.php` or remove the file after installation.

## Updating an existing installation
Use cPanel File Manager to extract the Community release over the existing Community folder. Do not delete `app/config.php`, `assets/uploads`, or the MySQL database. Schema upgrades run automatically.
