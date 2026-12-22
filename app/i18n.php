<?php
declare(strict_types=1);

function normalize_site_language($language): string {
    return in_array(strtolower((string)$language), ['en', 'tr'], true) ? strtolower((string)$language) : 'tr';
}

function site_language(): string {
    return normalize_site_language($GLOBALS['siteLanguage'] ?? ($_SESSION['site_language'] ?? 'tr'));
}

function english_translations(): array {
    static $translations = null;
    if ($translations !== null) return $translations;
    $translations = [
        'Neka Blog kurulumu' => 'Neka Blog setup', 'NEKA BLOG · KURULUM' => 'NEKA BLOG · SETUP',
        'Siteni hazırlayalım' => 'Let’s set up your site', 'MySQL bilgilerini cPanel’de oluşturduğun veritabanından al.' => 'Get your MySQL details from the database you created in cPanel.',
        'Site bilgileri' => 'Site information', 'Site adı' => 'Site name', 'Site açıklaması' => 'Site description',
        'Site logosu / görseli (isteğe bağlı, JPG/PNG/WEBP, en fazla 3 MB)' => 'Site logo / image (optional, JPG/PNG/WEBP, up to 3 MB)',
        'İstenen şifreleme türü' => 'Requested encryption type', 'Parolalar güvenlik için PHP password_hash() ile saklanır.' => 'Passwords are securely stored with PHP password_hash().',
        'MySQL veritabanı' => 'MySQL database', 'Sunucu' => 'Host', 'Veritabanı adı' => 'Database name',
        'Veritabanı kullanıcı adı' => 'Database username', 'Veritabanı parolası' => 'Database password',
        'Bağlantıyı test et' => 'Test connection', 'Yönetici hesabı' => 'Administrator account', 'Kullanıcı adı' => 'Username',
        'E-posta' => 'Email', 'Parola' => 'Password',
        'Kurulumu tamamla' => 'Complete setup', 'Bağlanılıyor…' => 'Connecting…', 'İstek başarısız oldu.' => 'The request failed.',
        'Veritabanı bağlantısı başarılı.' => 'Database connection successful.',
        'Bağlantı kurulamadı. Bilgileri ve cPanel veritabanı izinlerini kontrol edin.' => 'Could not connect. Check the details and cPanel database permissions.',
        'Oturum süresi doldu. Sayfayı yenileyin.' => 'Your session expired. Refresh the page.',
        'Geçerli bir e-posta adresi girin.' => 'Enter a valid email address.',
        'Kullanıcı adı 3–30 karakter olmalı; harf, sayı, nokta, tire ve alt çizgi kullanın.' => 'Username must be 3–30 characters. Use letters, numbers, dots, hyphens, and underscores.',
        'Yönetici parolası en az 8 karakter olmalıdır.' => 'Administrator password must be at least 8 characters.',
        'Yönetici parolası çok uzun.' => 'Administrator password is too long.', 'MySQL bağlantı alanlarını doldurun.' => 'Complete the MySQL connection fields.',
        'Site görseli en fazla 3 MB, JPG/PNG/WEBP olmalıdır.' => 'The site image must be JPG, PNG, or WEBP and no larger than 3 MB.',
        'Görsel klasörü oluşturulamadı.' => 'Could not create the image directory.', 'Görsel yüklenemedi.' => 'Could not upload the image.',
        'app/config.php yazılamadı. app klasörünün izinlerini kontrol edin.' => 'Could not write app/config.php. Check permissions on the app directory.',
        'Bu kullanıcı adı veya e-posta veritabanında zaten kayıtlı. Temiz kurulum için boş bir veritabanı kullanın.' => 'That username or email already exists in the database. Use an empty database for a fresh installation.',
        'MySQL tabloları kurulamadı (SQLSTATE ' => 'Could not create MySQL tables (SQLSTATE ',
        '). MySQL yetkilerini ve cPanel Error Log kaydını kontrol edin.' => '). Check MySQL permissions and the cPanel Error Log.',
        'Kurulum tamamlanamadı. cPanel Error Log bölümündeki Neka Blog installer kaydını kontrol edin.' => 'Setup could not be completed. Check the Neka Blog installer entry in the cPanel Error Log.',
        'Veritabanı bağlantısı kurulamadı. app/config.php ve cPanel veritabanı bilgilerini kontrol edin.' => 'Could not connect to the database. Check app/config.php and your cPanel database details.',
        'Oturum doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.' => 'Session validation failed. Refresh the page and try again.',
        'Bu sayfaya erişim yetkiniz yok.' => 'You do not have permission to access this page.',
        'Görsel yüklenemedi veya dosya boyutu sınırı aşıldı.' => 'Image upload failed or the file size limit was exceeded.',
        'Yalnızca geçerli JPG, PNG veya WEBP görselleri yükleyebilirsin.' => 'Only valid JPG, PNG, or WEBP images can be uploaded.',
        'Görsel sunucuya kaydedilemedi.' => 'The image could not be saved to the server.',

        'Keşfet' => 'Explore', 'Ana sayfa' => 'Home', 'Yazı yaz' => 'Write a post', 'Mesajlar' => 'Messages',
        'Durumun' => 'Your status', '🟢 Çevrim içi' => '🟢 Online', '⚪ Çevrim dışı' => '⚪ Offline', '🔴 Rahatsız etme' => '🔴 Do not disturb',
        'Uygula' => 'Apply', 'Moderatör ol' => 'Become a moderator', 'Denetim' => 'Moderation', 'Yönetim' => 'Admin',
        'Çıkış' => 'Log out', 'Giriş' => 'Log in', 'Kaydol' => 'Sign up', 'Kayıt ol' => 'Sign up',
        'Hesap menüsünü aç' => 'Open account menu', 'Profilim: ' => 'My profile: ',
        'NEKA BLOG COMMUNITY · YÖNETİM' => 'NEKA BLOG COMMUNITY · ADMIN', 'ÇALIŞMA ALANI' => 'WORKSPACE',
        'Genel bakış' => 'Overview', 'Üyeler ve roller' => 'Members and roles', 'İstatistik raporları' => 'Analytics reports',
        'Yazı denetimi' => 'Post management', 'Topluluk moderasyonu' => 'Community moderation', 'YAPILANDIRMA' => 'CONFIGURATION',
        'Site ayarları' => 'Site settings', 'E-posta / SMTP' => 'Email / SMTP', 'Siteyi görüntüle' => 'View site',
        'Toplam üye' => 'Total members', 'Toplam Üye' => 'Total members', 'Yazı' => 'Post', 'Yetkili' => 'Moderator', 'Okuma' => 'View',
        'HIZLI ERİŞİM' => 'QUICK LINKS', 'Topluluk yönetimi' => 'Community management', 'Üyeler, roller ve başvurular ↗' => 'Members, roles, and applications ↗',
        'Aylık ve yıllık raporlar ↗' => 'Monthly and yearly reports ↗', 'Site görünümü ve sosyal hesaplar ↗' => 'Site appearance and social accounts ↗',
        'Yazı denetimi ↗' => 'Post management ↗', 'SON YAZILAR' => 'RECENT POSTS', 'Topluluktan yeni' => 'New from the community',
        'Tümünü gör →' => 'View all →', 'Henüz yazı yok.' => 'No posts yet.', 'Son 200 yazı' => 'Latest 200 posts',
        'Başlık' => 'Title', 'Kategori' => 'Category', 'Yazar' => 'Author', 'Tarih' => 'Date', 'Durum' => 'Status', 'İşlem' => 'Action',
        'Yayından kaldır' => 'Unpublish', 'Yazı denetimi' => 'Post management', 'İçerik ve yazı denetimi' => 'Content and post management',
        'Yazı bulunamadı veya zaten yayında değil.' => 'Post not found or it is not currently published.', 'Bu yazı yayından kaldırılsın mı?' => 'Unpublish this post?',
        'GİDEN POSTA' => 'OUTGOING MAIL', 'SMTP bağlantısı' => 'SMTP connection',
        'cPanel → Email Accounts → Connect Devices bölümündeki giden posta bilgilerini gir. Port 465 için SSL, 587 için TLS kullan. SMTP parolası veritabanına AES-256-GCM ile şifreli kaydedilir.' => 'Enter the outgoing mail details from cPanel → Email Accounts → Connect Devices. Use SSL for port 465 or TLS for port 587. The SMTP password is encrypted in the database using AES-256-GCM.',
        'SMTP sunucusu' => 'SMTP host', 'SMTP portu' => 'SMTP port', 'Güvenlik' => 'Security', 'SSL (465)' => 'SSL (465)', 'TLS / STARTTLS (587)' => 'TLS / STARTTLS (587)',
        'Gönderen e-posta' => 'Sender email', 'SMTP kullanıcı adı' => 'SMTP username', 'Posta kutusu parolası' => 'Mailbox password',
        'Gönderen adı' => 'Sender name', 'SMTP ayarlarını kaydet' => 'Save SMTP settings', 'BAĞLANTI KONTROLÜ' => 'CONNECTION TEST',
        'Test e-postası gönder' => 'Send a test email', 'Test alıcısı' => 'Test recipient', 'Test gönder' => 'Send test',
        'SMTP sunucusu boşsa test, hostingin PHP mail() yöntemini dener. Başarısız gönderim ayrıntısı cPanel Error Log’a yazılır.' => 'If the SMTP host is empty, the test uses your hosting provider’s PHP mail() function. Failed delivery details are written to the cPanel Error Log.',
        'E-posta ayarları' => 'Email settings', 'SMTP sunucu adı geçersiz.' => 'Invalid SMTP host name.', 'Port veya SSL/TLS ayarı geçersiz.' => 'Invalid port or SSL/TLS setting.',
        'SMTP posta kutusu parolasını gir.' => 'Enter the SMTP mailbox password.', 'SMTP ayarları kaydedildi. Parola şifrelenerek saklanır.' => 'SMTP settings saved. The password is stored encrypted.',
        'SMTP kapatıldı; PHP mail() yedek yöntemi kullanılır.' => 'SMTP has been disabled; PHP mail() will be used as a fallback.',
        'Test e-postası gönderildi. Gelen kutusu ve Spam klasörünü kontrol et.' => 'Test email sent. Check your inbox and Spam folder.',
        'Test gönderilemedi. SMTP günlük ayrıntısı cPanel Error Log’da bulunur.' => 'The test could not be sent. Check the cPanel Error Log for SMTP details.',
        'Geçerli bir test alıcısı gir.' => 'Enter a valid test recipient.', 'E-posta hesabının parolası' => 'Email account password',

        'AYDAN AYA' => 'MONTH OVER MONTH', 'Bu ayın değişimi' => 'This month’s change',
        'Bu özet günlük ilk site ziyaretinde ve yönetim paneli açıldığında güncellenir. Trafiğin olmadığı günlerde cPanel Cron Jobs ile tetikleme yapılabilir.' => 'This summary updates on the first site visit of the day and whenever the admin panel is opened. For low-traffic sites, you can schedule it with cPanel Cron Jobs.',
        'Bu ay için henüz rapor verisi bulunmuyor.' => 'There is no report data for this month yet.', 'Önceki ay verisi yok' => 'No data for the previous month',
        'AYLIK KAYITLAR' => 'MONTHLY RECORDS', 'Son 24 ay' => 'Last 24 months', 'VIP üyeler' => 'VIP members', 'VIP Üyeler' => 'VIP members',
        'Beğeni' => 'Like', 'Beğeniler' => 'Likes', 'Yorum' => 'Comment', 'Yorumlar' => 'Comments', 'YIL SONU' => 'YEAR END',
        'Yıllık özet' => 'Yearly summary', 'Yıl' => 'Year', 'İstatistik raporları' => 'Analytics reports', 'Aylık ve yıllık raporlar' => 'Monthly and yearly reports',

        'SITE KİMLİĞİ' => 'SITE IDENTITY', 'Site adı ve görünümü' => 'Site name and appearance', 'HTTPS site adresi' => 'HTTPS site URL',
        'Logo yolu veya HTTPS adresi' => 'Logo path or HTTPS URL', 'Yeni logo yükle' => 'Upload a new logo', 'Ayarları kaydet' => 'Save settings',
        'SOSYAL MEDYA' => 'SOCIAL MEDIA', 'Footer bağlantıları' => 'Footer links', 'Boş bırakılan hesaplar footer’da gösterilmez.' => 'Accounts left blank will not appear in the footer.',
        'Instagram URL' => 'Instagram URL', 'YouTube URL' => 'YouTube URL', 'X URL' => 'X URL', 'Sosyal bağlantıları kaydet' => 'Save social links',
        'Site ayarları kaydedildi.' => 'Site settings saved.', 'HTTPS adresi geçersiz.' => 'Invalid HTTPS URL.',
        'MODERATÖR ADAYLARI' => 'MODERATOR APPLICANTS', 'Bekleyen başvurular' => 'Pending applications', 'bekliyor' => 'pending',
        'Bekleyen başvuru yok.' => 'No pending applications.', 'Onayla' => 'Approve', 'Reddet' => 'Reject', 'ÜYE LİSTESİ' => 'MEMBER LIST',
        'Rol, VIP ve etiket yönetimi' => 'Role, VIP, and tag management', 'Kendi hesabın. VIP:' => 'Your account. VIP:', 'Yetki' => 'Role',
        'Üye' => 'Member', 'Moderatör' => 'Moderator', 'Yönetici' => 'Administrator', 'Rozet' => 'Badge', 'VIP' => 'VIP',
        'Mevcut üyeliği koru' => 'Keep current membership', 'Kapat' => 'Disable', '30 gün ver' => 'Grant 30 days', '1 yıl ver' => 'Grant 1 year',
        'Üye ayarları geçersiz.' => 'Invalid member settings.', 'Kendi yönetici hesabını değiştiremezsin.' => 'You cannot change your own administrator account.',
        'Üye yetkileri ve rozetleri güncellendi.' => 'Member permissions and badges updated.', 'Başvuru yanıtı geçersiz.' => 'Invalid application response.',
        'Başvuru bulunamadı.' => 'Application not found.', 'Aday moderatör olarak atandı.' => 'Applicant promoted to moderator.',
        'Başvuru reddedildi.' => 'Application rejected.', 'Üye yönetimi' => 'Member management', 'Üyeler ve roller' => 'Members and roles',
        'Bekleyen başvuru yok.' => 'No pending applications.',

        'Fikirlerin buluştuğu yer.' => 'A place where ideas meet.', 'Yazı yaz' => 'Write a post', 'Giriş yap' => 'Log in', 'Profil' => 'Profile',
        'Sosyal medya' => 'Social media', 'Sosyal hesaplar yakında.' => 'Social accounts coming soon.', 'Topluluk' => 'Community',
        'Topluluk kuralları' => 'Community guidelines', 'Moderatör başvurusu' => 'Moderator application',
        'Birbirimize karşı nazik olalım.' => 'Let’s be kind to one another.', '· Tüm hakları saklıdır.' => '· All rights reserved.',
        'Hesap menüsünü aç' => 'Open account menu', 'Durumun' => 'Your status', 'Uygula' => 'Apply',

        'Yeni yazı' => 'New post', 'Başlık 4–180 karakter olmalı.' => 'Title must be 4–180 characters.', 'Yazı en az 20 karakter olmalı.' => 'Post must be at least 20 characters.',
        'Bağlantı geçersiz.' => 'Invalid link.', 'Yazı biçimlendirme' => 'Post formatting', 'Altı çizili' => 'Underline', 'Sağa hizala' => 'Align right',
        'YENİ BİR HİKÂYE' => 'A NEW STORY', 'Yazını paylaş' => 'Share your post', 'Fikirlerini ve deneyimlerini toplulukla buluştur.' => 'Share your ideas and experiences with the community.',
        'Kapak görseli (JPG/PNG/WEBP, en fazla 3 MB)' => 'Cover image (JPG/PNG/WEBP, up to 3 MB)', 'Yazın' => 'Your post',
        'Rengi uygula' => 'Apply color', 'Boyut' => 'Size', 'Font' => 'Font', 'Fontu uygula' => 'Apply font',
        'Neka Sans' => 'Neka Sans', 'Canlı önizleme' => 'LIVE PREVIEW', 'CANLI ÖNİZLEME' => 'LIVE PREVIEW', 'Yayımla' => 'Publish',
        'Metni seçip araçlara bas; görünümünü aşağıdaki önizlemede gör.' => 'Select text and use the tools to format it; preview your changes below.',

        'HESAP KURTARMA' => 'ACCOUNT RECOVERY', 'Parolanı yenile' => 'Reset your password',
        'Hesabına bağlı e-posta adresini yaz. Sana bir yenileme bağlantısı gönderelim.' => 'Enter the email address linked to your account and we’ll send you a reset link.',
        'E-posta adresi' => 'Email address', 'Yenileme bağlantısı gönder' => 'Send reset link', 'Girişe dön' => 'Back to login',
        'Parolamı unuttum' => 'Forgot password', 'Bu e-posta kayıtlı ve doğrulanmışsa parola yenileme bağlantısı gönderildi.' => 'If this email belongs to a verified account, a password reset link has been sent.',
        'Yeni parola belirle' => 'Set a new password', 'Yeni parola (10–1024 bayt)' => 'New password (10–1024 bytes)',
        'Parolayı güncelle' => 'Update password', 'Parolan yenilendi. Yeni parolanla giriş yapabilirsin.' => 'Your password has been reset. You can now log in with your new password.',
        'Bağlantı geçersiz ya da süresi dolmuş. Yeni bağlantı iste.' => 'This link is invalid or has expired. Request a new link.',
        'Parola yenileme iste' => 'Request a password reset', 'Çok fazla deneme oldu. Yeni bir parola yenileme bağlantısı iste.' => 'Too many attempts. Request a new password reset link.',

        'TEKRAR HOŞ GELDİN' => 'WELCOME BACK', 'Kaldığın yerden devam et.' => 'Pick up where you left off.',
        'Kullanıcı adı veya e-posta' => 'Username or email', 'Doğrulama yardımı' => 'Verification help', 'Yeni misin?' => 'New here?',
        'Hesap oluştur' => 'Create account', 'Giriş bilgileri hatalı.' => 'Invalid login details.',
        'Çok fazla başarısız deneme oldu. 15 dakika bekleyip tekrar dene.' => 'Too many failed attempts. Wait 15 minutes and try again.',
        'Önce e-posta adresini doğrula. Gelen kutunu ve spam klasörünü kontrol et.' => 'Verify your email address first. Check your inbox and spam folder.',
        'Güvenlik nedeniyle oturumun kapatıldı. Yeni parolanla tekrar giriş yap.' => 'You were logged out for security reasons. Log in again with your new password.',
        'Aramıza katıl' => 'Join our community', 'Hesabını oluştur; fikirlerini, hikâyelerini paylaş.' => 'Create an account to share your ideas and stories.',
        'Hesabın var mı?' => 'Already have an account?', 'Kayıt ol' => 'Sign up',
        'Çok fazla kayıt denemesi oldu. Bir saat sonra tekrar dene.' => 'Too many registration attempts. Try again in an hour.',
        'Kullanıcı adı 3–30 karakter olmalı.' => 'Username must be 3–30 characters.',
        'İşlem tamamlandıysa, e-posta adresine doğrulama bağlantısı gönderildi. Gelen kutusu ve spam klasörünü kontrol et.' => 'If the request was successful, a verification link has been sent. Check your inbox and spam folder.',
        'Şu anda kayıt tamamlanamadı. Biraz sonra tekrar dene.' => 'Registration could not be completed right now. Try again shortly.',

        'E-posta doğrulama' => 'Email verification', 'HESAP GÜVENLİĞİ' => 'ACCOUNT SECURITY',
        'Doğrulama e-postası gelmediyse tekrar gönderelim.' => 'Didn’t receive the verification email? We can send it again.',
        'Hesap e-postası' => 'Account email', 'Yeni bağlantı gönder' => 'Send a new link', 'Giriş sayfasına dön' => 'Back to login page',
        'E-posta adresin doğrulandı. Artık giriş yapabilirsin.' => 'Your email has been verified. You can now log in.',
        'Bağlantı geçersiz veya süresi dolmuş. Yeni bağlantı isteyebilirsin.' => 'This link is invalid or has expired. You can request a new one.',
        'Doğrulama bağlantısı geçersiz.' => 'Invalid verification link.',
        'Eğer bu adres doğrulanmamış bir hesaba aitse yeni doğrulama bağlantısı gönderildi. E-posta ve spam klasörünü kontrol et.' => 'If this email belongs to an unverified account, a new verification link has been sent. Check your inbox and spam folder.',

        'Topluluk kuralları' => 'Community guidelines', 'NEKA TOPLULUĞU' => 'NEKA COMMUNITY',
        'Neka Blog herkesin güvenle fikir paylaşabilmesi için vardır. Yazı ve yorum paylaşırken lütfen bu kurallara uy.' => 'Neka Blog is a place where everyone can safely share ideas. Please follow these guidelines when posting and commenting.',
        'Saygılı ol.' => 'Be respectful.', 'Hakaret, taciz, tehdit ve hedef göstermeye izin verilmez.' => 'Insults, harassment, threats, and targeted abuse are not allowed.',
        'Başkalarının gizliliğini koru.' => 'Respect other people’s privacy.', 'İzinsiz kişisel bilgi veya özel yazışma paylaşma.' => 'Do not share personal information or private messages without permission.',
        'Yasal ve özgün içerik paylaş.' => 'Share lawful and original content.', 'Telif hakkı olan içerikleri izinsiz yayımlama; yasa dışı içerik paylaşma.' => 'Do not publish copyrighted material without permission or share illegal content.',
        'Spam yapma.' => 'Do not spam.', 'Tekrarlı, yanıltıcı veya izinsiz reklam içeren içerikler kaldırılabilir.' => 'Repeated, misleading, or unauthorized promotional content may be removed.',
        'Konuları doğru seç.' => 'Choose the right topic.', 'Yazını uygun kategoriye ekle ve yanıltıcı başlık kullanma.' => 'Choose the right category for your post and avoid misleading titles.',
        'Moderasyon kararlarına uy.' => 'Follow moderation decisions.',
        'Kuralları ihlal eden içerikler moderatörler tarafından kaldırılabilir; tekrarlanan ihlaller hesap kısıtlamasına yol açabilir.' => 'Content that breaks these rules may be removed by moderators. Repeated violations may lead to account restrictions.',
        'Bir sorun görürsen moderasyon ekibine bildir. Moderatör olmak için hesabındaki “Moderatör ol” bağlantısını kullanabilirsin.' => 'Report problems to the moderation team. To apply as a moderator, use the “Become a moderator” link in your account.',

        'Yeni yazı' => 'New post', 'Her fikrin' => 'Every idea', 'bir yeri var.' => 'has a place.',
        'FİKİRLERİN BULUŞMA NOKTASI' => 'WHERE IDEAS MEET', 'Hikâyeni anlat' => 'Tell your story', 'Topluluğa katıl' => 'Join the community',
        'Bugünün' => 'Today’s', 'konusu' => 'topic', 'Topluluğun seçimi' => 'Chosen by the community', 'KEŞFET' => 'EXPLORE',
        'TOPLULUKTAN' => 'FROM THE COMMUNITY', 'Burada henüz yazı yok' => 'No posts here yet',
        '@ · etkileşim' => '@ · engagement', 'etkileşim' => 'engagement',
        'Yeni bir şeyler paylaşarak ilk olabilirsin.' => 'Be the first to share something new.', 'Haftanın konusu' => 'Topic of the week',
        'Bu hafta henüz konu seçilmedi.' => 'No topic has been selected this week yet.', 'etkileşim' => 'engagement',
        'Ayın aktifleri' => 'Most active this month', 'Yılın aktifleri' => 'Most active this year', 'Öne çıkan yazarlar' => 'Featured authors',
        'Reklam alanı' => 'Advertising space', 'İş birlikleri için yer ayırdık' => 'Space reserved for collaborations',
        'NEKA’YA YENİ KATILANLAR' => 'NEW TO NEKA', "NEKA'YA YENİ KATILANLAR" => 'NEW TO NEKA', 'Son kayıt olanlar' => 'Recent members',
        'TOPLAM ÜYE' => 'TOTAL MEMBERS', 'Topluluğa hoş geldin ✨' => 'Welcome to the community ✨',

        'NEKA BLOG · ÖZEL MESAJLAR' => 'NEKA BLOG · PRIVATE MESSAGES', 'Mesaj kutusu' => 'Inbox', 'Konuşmalar' => 'Conversations',
        'Henüz bir konuşman yok. Bir kullanıcının profiline giderek mesaj gönderebilirsin.' => 'You have no conversations yet. Visit a user’s profile to send them a message.',
        'Sohbeti başlatabilirsin.' => 'You can start the conversation.', 'Mesajın' => 'Your message', 'Gönder' => 'Send',
        'Görüntülemek için soldan bir konuşma seç.' => 'Select a conversation on the left to view it.', 'Alıcı seçimi geçersiz.' => 'Invalid recipient.',
        'Mesaj 1–2000 karakter olmalı.' => 'Message must be 1–2000 characters.', 'Kullanıcı bulunamadı.' => 'User not found.',

        'NEKA · GÜVENLİ TOPLULUK' => 'NEKA · A SAFE COMMUNITY', 'Denetim merkezi' => 'Moderation center',
        'Bildirimleri incele, topluluğu güvenli tut.' => 'Review reports and keep the community safe.', 'bekleyen' => 'pending', 'bildirim' => 'report',
        'TOPLULUKTAN GELENLER' => 'FROM THE COMMUNITY', 'İçerik bildirimleri' => 'Content reports', 'Bekleyen bildirim yok. Her şey yolunda görünüyor.' => 'No pending reports. Everything looks good.',
        'Bildirilen:' => 'Reported:', '· Bildiren:' => '· Reported by:', 'İçeriği kaldır' => 'Remove content', 'Reddet' => 'Dismiss',
        'İÇERİK AKIŞI' => 'CONTENT FEED', 'Son yazılar' => 'Recent posts', 'Kaldır' => 'Remove', 'TOPLULUK DESTEĞİ' => 'COMMUNITY SUPPORT',
        'Kullanıcıyı uyar' => 'Warn user', 'Uyarı kullanıcı profilinde görünür.' => 'The warning will be visible on the user’s profile.',
        'Kullanıcı' => 'User', 'Uyarı gerekçesi' => 'Warning reason', 'Uyarıyı kaydet' => 'Save warning',
        'KAYIT DEFTERİ' => 'ACTIVITY LOG', 'Son moderasyon işlemleri' => 'Recent moderation actions',
        'Uyarı gerekçesi 3–500 karakter olmalı.' => 'Warning reason must be 3–500 characters.', 'Kaldırma gerekçesi 3–500 karakter olmalı.' => 'Removal reason must be 3–500 characters.',
        'Kullanıcıya uyarı kaydedildi.' => 'Warning recorded for the user.', 'Yazı bulunamadı veya yayında değil.' => 'Post not found or not published.',
        'Yazı yayından kaldırıldı.' => 'Post unpublished.', 'Bildirime verilecek karar geçersiz.' => 'Invalid decision for this report.',
        'Bildirim bulunamadı veya daha önce işlenmiş.' => 'Report not found or has already been reviewed.',
        'Bildirilen içerik kaldırıldı ve bildirim çözüldü.' => 'Reported content removed and report resolved.',
        'Bildirim kapatıldı; içerik yayında kaldı.' => 'Report dismissed; content remains published.',
        'Bildirim işlenemedi; işlem geri alındı.' => 'Could not process the report; changes were rolled back.',
        'Yazı bildirimi' => 'Post report', 'Yazı kaldırıldı' => 'Post removed', 'Yorum kaldırıldı' => 'Comment removed', 'Denetim işlemi' => 'Moderation action',
        'Bildirilen içerik yayından kaldırılsın mı?' => 'Unpublish the reported content?', 'İçeriği kaldır' => 'Remove content',

        'TOPLULUK EKİBİ' => 'COMMUNITY TEAM', 'Moderatör adaylığı' => 'Moderator application',
        'Topluluğun güvenli ve keyifli kalmasına destek olmak için başvurunu ilet.' => 'Apply to help keep the community safe and welcoming.',
        'Zaten yetkisine sahipsin.' => 'You already have this role.', 'Başvurun değerlendirme bekliyor. Gönderim:' => 'Your application is pending review. Submitted:',
        'Başvurunu güncelle' => 'Update your application', 'Neden moderatör olmak istiyorsun?' => 'Why do you want to become a moderator?',
        'Başvuruyu güncelle' => 'Update application', 'Başvuruyu gönder' => 'Submit application',
        'Başvuruda kendini en az 30 karakterle anlat (en fazla 1000 karakter).' => 'Describe yourself in at least 30 characters (up to 1,000 characters).',
        'Başvurun site sahibine iletildi.' => 'Your application has been sent to the site owner.', 'Moderatör başvurusu' => 'Moderator application', 'site yöneticisi' => 'site administrator',

        'Yazı bulunamadı' => 'Post not found', 'Bu yazı bulunamadı.' => 'This post could not be found.', 'Ana sayfaya dön' => 'Back to home',
        'Kendi yazını bildiremezsin.' => 'You cannot report your own post.', 'Bu yazı için zaten bekleyen bir bildirimin var.' => 'There is already a pending report for this post.',
        'Yazı topluluk kurallarına aykırı olabilir.' => 'This post may violate the community guidelines.', 'Yorum bulunamadı.' => 'Comment not found.',
        'Bu yorum için zaten bekleyen bir bildirimin var.' => 'There is already a pending report for this comment.', 'Yorum topluluk kurallarına aykırı olabilir.' => 'This comment may violate the community guidelines.',
        'Yorum 2–2000 karakter olmalı.' => 'Comment must be 2–2,000 characters.', 'Bildir' => 'Report', 'Beğen' => 'Like',
        'Yorumunu yaz' => 'Write a comment', 'Yorum gönder' => 'Post comment', 've sohbete katıl.' => 'and join the conversation.',
        'İçerik bildirimin moderasyon ekibine iletildi.' => 'Your report has been sent to the moderation team.',

        'Profil mesajı 2–500 karakter olmalı.' => 'Profile update must be 2–500 characters.', 'Hakkımda alanı en fazla 500 karakter olabilir.' => 'About section can be up to 500 characters.',
        'Yaratıcı zihin' => 'Creative mind', 'Beğeni yıldızı' => 'Like star', 'Mor rüya' => 'Violet dream', 'Gün batımı' => 'Sunset', 'Gül bahçesi' => 'Rose garden',
        'Çevrim içi' => 'Online', 'Çevrim dışı' => 'Offline', 'Rahatsız etme' => 'Do not disturb', 'Henüz çevrim içi olmadı' => 'Not online yet',
        'Profil kapak görseli' => 'Profile cover image', 'Neka Blog’a' => 'Joined Neka Blog on', 'Neka Blog\'a' => 'Joined Neka Blog on',
        'Mesaj gönder' => 'Send a message', 'Profili düzenle' => 'Edit profile',
        'Profili kişiselleştir' => 'Customize profile', 'Hakkımda' => 'About me', 'Avatar görseli' => 'Avatar image', 'Kapak görseli' => 'Cover image',
        'Profil rengi' => 'Profile color', 'Avatar efekti' => 'Avatar effect', 'Profil etiketi' => 'Profile tag', 'Değişiklikleri kaydet' => 'Save changes',
        'YAZAR KARTI' => 'AUTHOR CARD', 'Detaylar' => 'Details', 'Kayıt tarihi' => 'Joined', 'Son görülme' => 'Last seen',
        'Toplam okuma' => 'Total views', 'KISA NOTLAR' => 'QUICK NOTES', 'Profil mesajları' => 'Profile updates',
        'Profilinde kısa bir not paylaş' => 'Share a short note on your profile', 'Not paylaş' => 'Post note', 'Henüz profil mesajı yok.' => 'No profile updates yet.',
        'Topluluk ekibinden uyarılar' => 'Warnings from the community team', 'YAZARIN DÜNYASI' => 'AUTHOR’S WORLD', 'Yazıları' => 'Posts',
        'Henüz yayımlanmış yazı yok.' => 'No published posts yet.', 'Aklından geçenleri yaz…' => 'Write what’s on your mind…', 'Şu anda' => 'Now',

        'Durum seçimi geçersiz.' => 'Invalid status selection.', 'İşlem tanınmadı.' => 'Unrecognized action.', 'Yalnızca POST kabul edilir.' => 'Only POST requests are accepted.',
        'SMTP sunucu adı geçersiz.' => 'Invalid SMTP host name.', 'SMTP bağlantısı kurulamadı:' => 'Could not connect to SMTP server:',
        'SMTP TLS şifrelemesi başlatılamadı.' => 'Could not start SMTP TLS encryption.', 'Kimlik bilgileri şifresiz bağlantıda gönderilmez; SSL veya TLS seçin.' => 'Credentials cannot be sent over an unencrypted connection; choose SSL or TLS.',
        'SMTP sunucusundan yanıt alınamadı.' => 'No response received from the SMTP server.', 'SMTP sunucusu beklenmeyen yanıt verdi:' => 'The SMTP server returned an unexpected response:',
        'SMTP komutu gönderilemedi.' => 'Could not send the SMTP command.', 'SMTP e-posta içeriği gönderilemedi.' => 'Could not send the SMTP message.',
        'SMTP parolasını güvenli saklamak için PHP OpenSSL uzantısı gerekli.' => 'The PHP OpenSSL extension is required to store the SMTP password securely.',
        'SMTP parolası şifrelenemedi.' => 'Could not encrypt the SMTP password.', 'SMTP parolası okunamadı; ayarı yeniden kaydedin.' => 'Could not read the SMTP password; save the setting again.',
        'SMTP parolası veritabanında geçersiz.' => 'The SMTP password stored in the database is invalid.',
        'SMTP parolasının şifresi çözülemedi; ayarı yeniden kaydedin.' => 'Could not decrypt the SMTP password; save the setting again.',
        'Giriş sayfası' => 'Login page', 'Günlük yaşam' => 'Everyday life', 'Genel' => 'General', 'Teknoloji' => 'Technology',
        'Yazılım' => 'Software', 'Moda' => 'Fashion', 'Edebiyat' => 'Literature', 'Kitap' => 'Books', 'Anime' => 'Anime', 'Manga' => 'Manga',
        'Matematik' => 'Mathematics', 'Siyaset' => 'Politics', 'Okul' => 'School', 'Arabalar' => 'Cars', 'Ekonomi' => 'Economics',
        'Yaratıcı zihin' => 'Creative mind', 'Beğeni yıldızı' => 'Like star',
        'Yönetim paneli' => 'Admin dashboard', 'Genel bakış' => 'Overview', 'Toplam üye' => 'Total members',
        'Yazı bulunamadı veya zaten yayında değil.' => 'Post not found or it is not currently published.',
        'Bu yazı yayından kaldırılsın mı?' => 'Unpublish this post?',
        'Site adı 1–100 karakter olmalı.' => 'Site name must be 1–100 characters.',
        'Site adresi https:// ile başlamalı.' => 'Site URL must start with https://.',
        'Logo HTTPS adresi veya assets/uploads dosya yolu olmalı.' => 'Logo must be an HTTPS URL or a file path under assets/uploads.',
        ' bağlantısı https:// adresi olmalı.' => ' URL must use https://.',
        'Sosyal medya bağlantıları kaydedildi.' => 'Social media links saved.',
        'Etiketsiz' => 'No badge', 'Yazar' => 'Writer', 'Kitap kurdu' => 'Bookworm', 'Teknoloji tutkunu' => 'Tech enthusiast',
        'Usta yazar' => 'Master writer', 'Topluluk efsanesi' => 'Community legend', 'Mor rüya' => 'Violet dream', 'Okyanus' => 'Ocean',
        'Orman' => 'Forest', 'Sade' => 'Simple', 'Işıltı' => 'Glow', 'Yörünge' => 'Orbit', 'Çiçek' => 'Petal',
        'Üyeler' => 'Members', 'Yetkililer' => 'Moderators', 'Yazılar' => 'Posts', 'Okumalar' => 'Views',
        'Bu ayın değişimi' => 'This month’s change', 'Aylık ve yıllık raporlar' => 'Monthly and yearly reports',
        'Üye ayarları geçersiz.' => 'Invalid member settings.', 'Kendi yönetici hesabını değiştiremezsin.' => 'You cannot change your own administrator account.',
        'Üye yetkileri ve rozetleri güncellendi.' => 'Member permissions and badges updated.', 'Başvuru yanıtı geçersiz.' => 'Invalid application response.',
        'Aday moderatör olarak atandı.' => 'Applicant promoted to moderator.', 'Başvuru reddedildi.' => 'Application rejected.',
        'Kendi hesabın. VIP:' => 'Your account. VIP:', 'kapalı' => 'inactive', 'Bekleyen başvuru yok.' => 'No pending applications.',
        'SMTP sunucu, port veya güvenlik ayarı geçersiz.' => 'Invalid SMTP host, port, or security setting.',
        'SMTP bağlantısı kurulamadı:' => 'Could not connect to SMTP server:', 'SMTP sunucusu beklenmeyen yanıt verdi:' => 'The SMTP server returned an unexpected response:',
        'Site ayarları kaydedildi.' => 'Site settings saved.', 'Site adresi https:// ile başlamalı.' => 'Site URL must start with https://.',
        'Ayarlar kaydedildi.' => 'Settings saved.', 'Yeni logo yükle' => 'Upload a new logo',
        'Kalın' => 'Bold', 'İtalik' => 'Italic', 'Sola hizala' => 'Align left', 'Ortala' => 'Align center',
        'Metin rengi' => 'Text color', 'Günlük yaşam' => 'Everyday life', 'Kullanıcı adı veya e-posta' => 'Username or email',
        'Yeni misin?' => 'New here?', 'Neden moderatör olmak istiyorsun?' => 'Why do you want to become a moderator?',
        'Profil seçimini kontrol et.' => 'Check your profile selections.', 'Profil mesajı 2–500 karakter olmalı.' => 'Profile update must be 2–500 characters.',
        'Hakkımda alanı en fazla 500 karakter olabilir.' => 'About section can be up to 500 characters.',
        'Henüz kendinden bahsetmedi. Buraya kendi hikâyeni ekleyebilirsin.' => 'This member has not added a bio yet. You can add your story here.',
        'Site girişi' => 'Site entrance', 'Özel mesajlar' => 'Private messages',
        'Kullanıcı bulunamadı.' => 'User not found.', 'Yorum bulunamadı.' => 'Comment not found.',
        'Üye yönetimi' => 'Member management', 'Yazı' => 'Post', 'Yetkili' => 'Moderator', 'Okuma' => 'View',
        'Giriş bilgileri hatalı.' => 'Invalid login details.', 'Yalnızca POST kabul edilir.' => 'Only POST requests are accepted.',
        'İşlem tanınmadı.' => 'Unrecognized action.', 'Durum seçimi geçersiz.' => 'Invalid status selection.',
        'Hesabın e-postası' => 'Account email', 'Yeni bağlantı gönder' => 'Send a new link',
        'Doğrulama bağlantısı geçersiz.' => 'Invalid verification link.',
        'SMTP sunucusu boşsa test, hostingin PHP mail() yöntemini dener. Başarısız gönderim ayrıntısı cPanel Error Log’a yazılır.' => 'If the SMTP host is empty, the test uses your hosting provider’s PHP mail() function. Failed delivery details are written to the cPanel Error Log.',
        'Hesabın var mı?' => 'Already have an account?', 'Topluluğun seçimi' => 'Chosen by the community',
        'Sitenin dili' => 'Site language', 'Türkçe' => 'Turkish', 'English' => 'English',
        'published' => 'Published', 'removed' => 'Removed', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected',
        'Bu site için kullanacağınız dili seçin.' => 'Select the language for this site.',
        'Bağlantı kurulamadı. Bilgileri ve cPanel veritabanı izinlerini kontrol edin.' => 'Could not connect. Check the details and cPanel database permissions.',
        'Her şey yolunda görünüyor.' => 'Everything looks good.',
        'Henüz konu seçilmedi.' => 'No topic has been selected yet.', 'Gönderilen:' => 'Submitted:',
        'Sohbet' => 'Conversation', 'Kimden' => 'From', 'Bildirilen' => 'Reported', 'Yönetici hesabı' => 'Administrator account',
        'Ay' => 'Month', 'puan' => 'points',
        "Boş bırakılan hesaplar footer'da gösterilmez." => 'Accounts left blank will not appear in the footer.',
        'Yazı ve kategori yönetimi' => 'Post and category management', 'İçerik ve kategori yönetimi' => 'Content and category management',
        'KATEGORİLER' => 'CATEGORIES', 'Kategori yönetimi' => 'Category management',
        'Kategorileri ekleyebilir, adlarını değiştirebilir veya silebilirsin. Silinen kategorideki yazılar başka bir kategoriye taşınır.' => 'You can add categories, rename them, or delete them. Posts in a deleted category are moved to another category.',
        'Yeni kategori' => 'New category', 'Kategori adı' => 'Category name', 'Kategori ekle' => 'Add category',
        'Adı kaydet' => 'Save name', 'Kategoriyi sil' => 'Delete category', 'Henüz kategori yok.' => 'No categories yet.',
        'Kategori adı 1–60 karakter olmalı.' => 'Category name must be 1–60 characters.', 'Kategori seçimi geçersiz.' => 'Invalid category selection.',
        'Kategori bulunamadı.' => 'Category not found.', 'Bu kategori adı zaten kullanılıyor.' => 'That category name is already in use.',
        'Kategori eklendi.' => 'Category added.', 'Kategori güncellendi.' => 'Category updated.',
        'Kategori silindi. Bu kategorideki yazılar başka kategoriye taşındı.' => 'Category deleted. Its posts were moved to another category.',
        'En az bir kategori kalmalı.' => 'At least one category must remain.', 'Kategori kaydedilemedi.' => 'Could not save the category.',
        'Kategori silinemedi.' => 'Could not delete the category.', 'Bu kategori silinsin mi? Bu kategorideki yazılar başka kategoriye taşınacak.' => 'Delete this category? Its posts will be moved to another category.',
        'Paylaşılan tüm yazılar' => 'All shared posts', 'Buradan her yazıyı düzenleyebilir veya yayından kaldırabilirsin.' => 'Edit any post or unpublish it here.',
        'İşlemler' => 'Actions', 'Düzenle' => 'Edit', 'Yazıyı düzenle' => 'Edit post', 'Yazıyı görüntüle' => 'View post',
        'Yazı güncellendi.' => 'Post updated.', 'Yazı içeriği' => 'Post content', 'Kapak görseli (isteğe bağlı)' => 'Cover image (optional)',
        'Mevcut kapak görseli' => 'Current cover image', 'Kapak görselini kaldır' => 'Remove cover image',
        'Biçimlendirme etiketleri korunur; örnek: [b]kalın metin[/b].' => 'Formatting tags are preserved; for example: [b]bold text[/b].',
        'Geri dön' => 'Go back', 'Yazıyı görüntüle' => 'View post', 'Yazar: ' => 'Author: ',
        'Parola geçerli UTF-8 karakterler içermeli.' => 'Password must contain valid UTF-8 characters.',
        'Parola en fazla 1024 bayt olabilir.' => 'Password can be at most 1,024 bytes.',
        'Parola en az 12 karakter olmalı.' => 'Password must be at least 12 characters long.',
        'Parola büyük harf, küçük harf, rakam ve özel karakter içermeli.' => 'Password must include an uppercase letter, a lowercase letter, a number, and a special character.',
        'Bu parola çok yaygın veya kolay tahmin edilebilir. Lütfen farklı bir parola seç.' => 'This password is too common or easy to guess. Please choose a different password.',
        'En az 12 karakter; büyük/küçük harf, rakam ve özel karakter içermeli.' => 'At least 12 characters, including uppercase and lowercase letters, a number, and a special character.',
        'EK GÜVENLİK' => 'EXTRA SECURITY', 'E-posta doğrulama kodu' => 'Email verification code',
        'Giriş kodunu ' => 'We sent your sign-in code to ', ' adresine gönderdik. Kod 10 dakika geçerlidir.' => '. The code expires in 10 minutes.',
        '6 haneli doğrulama kodu' => '6-digit verification code', 'Kodu doğrula' => 'Verify code', 'Yeni kod gönder' => 'Send a new code',
        'Farklı bir hesapla giriş yap' => 'Sign in with a different account',
        'Kod süresi dolmuş veya geçersiz. Yeniden giriş yap.' => 'The code expired or is invalid. Please sign in again.',
        'Kod süresi dolmuş. Yeni bir kod iste.' => 'The code has expired. Request a new one.',
        'Çok fazla kod denemesi oldu. Biraz bekleyip tekrar dene.' => 'Too many code attempts. Wait a little and try again.',
        'Çok fazla hatalı kod girildi. Yeniden giriş yapıp yeni kod iste.' => 'Too many incorrect codes. Sign in again to request a new code.',
        'Doğrulama kodu hatalı.' => 'Incorrect verification code.', 'Oturum doğrulanamadı. Yeniden giriş yap.' => 'Could not verify the sign-in. Please sign in again.',
        'Doğrulama şu anda tamamlanamadı. Lütfen tekrar dene.' => 'Verification could not be completed right now. Please try again.',
        'Yeni doğrulama kodu e-posta adresine gönderildi.' => 'A new verification code was sent to your email address.',
        'Çok sık kod istendi. Biraz bekleyip tekrar dene.' => 'Codes have been requested too frequently. Wait a little and try again.',
        'E-posta sistemi kullanılamıyor. Yöneticiyle iletişime geç.' => 'The email system is unavailable. Contact the site administrator.',
        'E-posta doğrulama kodu gönderilemedi. Giriş için bu posta sisteminin çalışması gerekiyor.' => 'Could not send the email verification code. The mail system must be working to sign in.',
        'E-posta ayarları gerekli.' => 'Email setup required.',
        'Ek giriş güvenliğini etkinleştirmek için e-posta/SMTP sistemini ayarla. E-posta sistemi ayarlanmadıkça giriş doğrulama kodları gönderilemez ve bu koruma çalışmaz.' => 'Configure email/SMTP to enable extra sign-in security. Until email is configured, sign-in codes cannot be sent and this protection will not work.',
        'E-posta ayarlarını aç →' => 'Open email settings →',
    ];
    return $translations;
}

function translate_response(string $output): string {
    if (site_language() !== 'en' || $output === '') return $output;
    $map = english_translations();
    $html = strpos($output, '<') !== false && strpos($output, '>') !== false;
    if ($html) {
        $output = preg_replace_callback('/>([^<>]+)</u', static function ($match) use ($map) {
            return '>' . translate_text($match[1], $map) . '<';
        }, $output) ?? $output;
        $output = preg_replace_callback('/\b(placeholder|title|aria-label|alt|data-confirm)=("|\')([^"\']*)\2/u', static function ($match) use ($map) {
            return $match[1] . '=' . $match[2] . translate_text($match[3], $map) . $match[2];
        }, $output) ?? $output;
        return $output;
    }
    return translate_text($output, $map);
}

function translate_text(string $text, array $translations): string {
    static $compiledMap = null;
    if ($compiledMap === null) {
        $compiledMap = $translations;
        foreach ($translations as $source => $target) {
            $escaped = htmlspecialchars($source, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            if ($escaped !== $source) $compiledMap[$escaped] = htmlspecialchars($target, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
    }
    $text = strtr($text, $compiledMap);
    $text = preg_replace_callback('/\b(\d+)\s+yazı\b/u', static fn($m) => $m[1] . ' posts', $text) ?? $text;
    $text = preg_replace_callback('/\b(\d+)\s+yorum\b/u', static fn($m) => $m[1] . ' comments', $text) ?? $text;
    $text = preg_replace_callback('/\b(\d+)\s+beğeni\b/u', static fn($m) => $m[1] . ' likes', $text) ?? $text;
    $text = preg_replace_callback('/([^<>]+) ile konuşma/u', static fn($m) => $m[1] . ' conversation', $text) ?? $text;
    return $text;
}

function start_translation_buffer(): void {
    static $started = false;
    if (!$started) { ob_start('translate_response'); $started = true; }
}
