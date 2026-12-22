<?php
declare(strict_types=1);

function e($value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf'] ?? '') . '">'; }
function check_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(419); exit('Oturum doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.');
    }
}
function setting(PDO $pdo, string $key, string $fallback = ''): string {
    static $cache = [];
    if (!array_key_exists($key, $cache)) {
        $stmt = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
        $stmt->execute([$key]); $cache[$key] = $stmt->fetchColumn() ?: $fallback;
    }
    return (string) $cache[$key];
}
function auth_remote_ip(): string { $ip=(string)($_SERVER['REMOTE_ADDR']??'unknown');return filter_var($ip,FILTER_VALIDATE_IP)?$ip:'unknown'; }
function auth_rate_hash(string $action,string $subject): string { return hash_hmac('sha256',$action."\0".$subject,smtp_encryption_key()); }
function auth_rate_limited(PDO $pdo,string $action,string $subject,int $limit,int $windowSeconds): bool {
    $q=$pdo->prepare('SELECT attempts,window_started_at FROM auth_rate_limits WHERE action=? AND subject_hash=?');$q->execute([$action,auth_rate_hash($action,$subject)]);$row=$q->fetch();
    return $row&&strtotime($row['window_started_at'])>=time()-$windowSeconds&&(int)$row['attempts'] >= $limit;
}
function auth_record_attempt(PDO $pdo,string $action,string $subject,int $windowSeconds): void {
    static $pruned=false;if(!$pruned){$pdo->exec('DELETE FROM auth_rate_limits WHERE updated_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 7 DAY)');$pruned=true;}
    $cutoff=gmdate('Y-m-d H:i:s',time()-$windowSeconds);$q=$pdo->prepare('INSERT INTO auth_rate_limits(action,subject_hash,attempts,window_started_at) VALUES(?,?,1,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE attempts=IF(window_started_at<? ,1,LEAST(attempts+1,65535)),window_started_at=IF(window_started_at<? ,UTC_TIMESTAMP(),window_started_at),updated_at=UTC_TIMESTAMP()');$q->execute([$action,auth_rate_hash($action,$subject),$cutoff,$cutoff]);
}
function auth_clear_attempt(PDO $pdo,string $action,string $subject): void { $q=$pdo->prepare('DELETE FROM auth_rate_limits WHERE action=? AND subject_hash=?');$q->execute([$action,auth_rate_hash($action,$subject)]); }
function require_login(): void {
    if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
}
function require_admin(array $user): void {
    if (($user['role'] ?? '') !== 'admin') { http_response_code(403); exit('Bu sayfaya erişim yetkiniz yok.'); }
}
function presence_state(array $user): string {
    $mode=(string)($user['presence_mode']??'offline');
    if($mode==='dnd')return 'dnd';
    if($mode==='online'&&!empty($user['last_seen'])&&strtotime($user['last_seen'])>=time()-300)return 'online';
    return 'offline';
}
function excerpt(string $text, int $length = 160): string {
    $text = preg_replace('/\[(?:\/?(?:b|i|u|left|center|right)|align=(?:left|center|right)|\/?align|color=#[a-f0-9]{6}|size=\d{1,2}|font=[a-z-]+|\/?(?:color|size|font))\]/i', '', $text) ?? $text;
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags($text)) ?? '');
    return mb_strlen($text, 'UTF-8') > $length ? mb_substr($text, 0, $length, 'UTF-8') . '…' : $text;
}
function render_rich_text(string $text): string {
    $html = e(trim($text));
    $html = preg_replace_callback('/\[align=(left|center|right)\](.*?)\[\/align\]/is', static function ($match) {
        return '<div class="rich-align align-' . strtolower($match[1]) . '">' . $match[2] . '</div>';
    }, $html) ?? $html;
    $html = preg_replace_callback('/\[color=(#[a-f0-9]{6})\](.*?)\[\/color\]/is', static function ($match) {
        return '<span style="color:' . strtolower($match[1]) . '">' . $match[2] . '</span>';
    }, $html) ?? $html;
    $allowedSizes = [12,14,16,18,20,24,28,32,36,40];
    $html = preg_replace_callback('/\[size=(\d{1,2})\](.*?)\[\/size\]/is', static function ($match) use ($allowedSizes) {
        $size=(int)$match[1];return in_array($size,$allowedSizes,true)?'<span style="font-size:'.$size.'px">'.$match[2].'</span>':$match[2];
    }, $html) ?? $html;
    $allowedFonts = ['sans','serif','slab','rounded','modern','book','hand','code','elegant'];
    $html = preg_replace_callback('/\[font=([a-z-]+)\](.*?)\[\/font\]/is', static function ($match) use ($allowedFonts) {
        $font=strtolower($match[1]);return in_array($font,$allowedFonts,true)?'<span class="rich-font-'.$font.'">'.$match[2].'</span>':$match[2];
    }, $html) ?? $html;
    $html = str_replace(['[b]','[/b]','[i]','[/i]','[u]','[/u]'], ['<strong>','</strong>','<em>','</em>','<u>','</u>'], $html);
    return nl2br($html, false);
}
function save_uploaded_image(string $field, int $maxBytes = 3145728): ?string {
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return null;
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > $maxBytes || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Görsel yüklenemedi veya dosya boyutu sınırı aşıldı.');
    }
    $image = @getimagesize($file['tmp_name']);
    $extensions = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$image || !isset($extensions[$image[2]]) || $image[0] > 6000 || $image[1] > 6000) {
        throw new RuntimeException('Yalnızca geçerli JPG, PNG veya WEBP görselleri yükleyebilirsin.');
    }
    $directory = dirname(__DIR__) . '/assets/uploads';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Görsel klasörü oluşturulamadı.');
    }
    $name = bin2hex(random_bytes(16)) . '.' . $extensions[$image[2]];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $name)) {
        throw new RuntimeException('Görsel sunucuya kaydedilemedi.');
    }
    return 'assets/uploads/' . $name;
}
function site_url(): string {
    global $pdo;
    $configured = trim(setting($pdo, 'site_url', ''));
    if ($configured !== '' && filter_var($configured, FILTER_VALIDATE_URL)) return rtrim($configured, '/');
    $host = preg_replace('/[^a-zA-Z0-9.:-]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $scheme . '://' . $host;
}
function send_site_mail(string $to, string $subject, string $body): bool {
    global $pdo;
    $from = trim(setting($pdo, 'mail_from', ''));
    $name = trim(setting($pdo, 'mail_name', setting($pdo, 'site_name', 'Neka Blog')));
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !filter_var($from, FILTER_VALIDATE_EMAIL)) return false;
    if (trim(setting($pdo, 'smtp_host', '')) !== '') return smtp_send_site_mail($to, $subject, $body, $from, $name);
    $name = str_replace(["\r", "\n", '"'], '', $name);
    $headers = 'From: "' . $name . '" <' . $from . ">\r\n" . 'Content-Type: text/plain; charset=UTF-8' . "\r\n" . 'X-Mailer: NekaBlog';
    return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
}
function smtp_encryption_key(): string {
    global $config;
    if (!empty($config['mail_key'])) {
        $key = hex2bin((string) $config['mail_key']);
        if ($key !== false && strlen($key) === 32) return $key;
    }
    return hash('sha256', "NekaBlog SMTP\0" . ($config['db_user'] ?? '') . "\0" . ($config['db_name'] ?? '') . "\0" . ($config['db_pass'] ?? ''), true);
}
function encrypt_smtp_password(string $password): string {
    if (!function_exists('openssl_encrypt')) throw new RuntimeException('SMTP parolasını güvenli saklamak için PHP OpenSSL uzantısı gerekli.');
    $nonce = random_bytes(12); $tag = '';
    $cipher = openssl_encrypt($password, 'aes-256-gcm', smtp_encryption_key(), OPENSSL_RAW_DATA, $nonce, $tag);
    if ($cipher === false) throw new RuntimeException('SMTP parolası şifrelenemedi.');
    return 'v1:' . base64_encode($nonce . $tag . $cipher);
}
function decrypt_smtp_password(string $stored): string {
    if (strpos($stored, 'v1:') !== 0 || !function_exists('openssl_decrypt')) throw new RuntimeException('SMTP parolası okunamadı; ayarı yeniden kaydedin.');
    $raw = base64_decode(substr($stored, 3), true);
    if ($raw === false || strlen($raw) < 28) throw new RuntimeException('SMTP parolası veritabanında geçersiz.');
    $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', smtp_encryption_key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    if ($plain === false) throw new RuntimeException('SMTP parolasının şifresi çözülemedi; ayarı yeniden kaydedin.');
    return $plain;
}
function password_pepper(): string {
    global $config;
    if(!empty($config['password_key'])){$key=hex2bin((string)$config['password_key']);if($key!==false&&strlen($key)===32)return $key;}
    $material=(string)($config['mail_key']??'')."\0".(string)($config['db_user']??'')."\0".(string)($config['db_name']??'')."\0".(string)($config['db_pass']??'');
    return hash('sha256',"NekaBlog password pepper\0".$material,true);
}
function hash_user_password(string $password): string { return 'N1$'.password_hash(hash_hmac('sha256',$password,password_pepper()),PASSWORD_DEFAULT); }
function verify_user_password(string $password,string $storedHash): bool {
    if(strlen($password)>1024)return false;
    if(strpos($storedHash,'N1$')===0)return password_verify(hash_hmac('sha256',$password,password_pepper()),substr($storedHash,3));
    if(strlen($password)>72)return false;
    return password_verify($password,$storedHash);
}
function password_hash_needs_upgrade(string $storedHash): bool { return strpos($storedHash,'N1$')!==0; }
function password_policy_error(string $password,string $username='',string $email=''): ?string {
    if(!preg_match('//u',$password))return 'Parola geçerli UTF-8 karakterler içermeli.';
    if(strlen($password)>1024)return 'Parola en fazla 1024 bayt olabilir.';
    if(mb_strlen($password,'UTF-8')<12)return 'Parola en az 12 karakter olmalı.';
    if(!preg_match('/\p{Lu}/u',$password)||!preg_match('/\p{Ll}/u',$password)||!preg_match('/\p{N}/u',$password)||!preg_match('/[^\pL\pN]/u',$password))return 'Parola büyük harf, küçük harf, rakam ve özel karakter içermeli.';
    $compact=mb_strtolower($password,'UTF-8');
    $compact=preg_replace('/[^\pL\pN]/u','',$compact)??'';
    $common=['123456','12345678','123456789','1234567890','0123456789','987654321','111111','11111111','000000','00000000','654321','123123','112233','121212','password','password1','password123','passw0rd','admin','admin123','administrator','root','root123','toor','qwerty','qwerty123','qwertyuiop','1q2w3e4r','qazwsx','letmein','welcome','welcome123','guest','guest123','user','user123','test','test123','abc123','abcdef','iloveyou','monkey','dragon','sunshine','football','baseball','princess','login','master','hello','freedom','whatever','trustno1','computer','starwars','hockey','shadow','superman','batman','summer','winter','michael','jessica','ashley','bailey','daniel','charlie','mustang','access','killer','secret','changeme'];
    if(in_array($compact,$common,true)||preg_match('/(?:admin(?:istrator)?|root|password|passw0rd|qwerty|letmein)/u',$compact)||preg_match('/^(?:welcome|guest|user|test)\d{0,8}$/u',$compact)||preg_match('/^(.)\1{5,}$/us',$password))return 'Bu parola çok yaygın veya kolay tahmin edilebilir. Lütfen farklı bir parola seç.';
    $identifiers=[$username,explode('@',$email,2)[0]??''];
    foreach($identifiers as $identifier){$identifier=mb_strtolower(trim($identifier),'UTF-8');$identifier=preg_replace('/[^\pL\pN]/u','',$identifier)??'';if(mb_strlen($identifier,'UTF-8')>=4&&strpos($compact,$identifier)!==false)return 'Bu parola çok yaygın veya kolay tahmin edilebilir. Lütfen farklı bir parola seç.';}
    return null;
}
function email_delivery_is_configured(PDO $pdo): bool {
    $host=trim(setting($pdo,'smtp_host',''));
    $from=trim(setting($pdo,'smtp_from',setting($pdo,'mail_from','')));
    $username=trim(setting($pdo,'smtp_user',''));
    $password=setting($pdo,'smtp_pass','');
    return $host!==''&&filter_var($from,FILTER_VALIDATE_EMAIL)!==false&&$username!==''&&strpos($password,'v1:')===0;
}
function login_email_code_hash(int $userId,string $code): string { return hash_hmac('sha256','login-email-code-v1:'.$userId.':'.$code,password_pepper()); }
function issue_login_email_code(PDO $pdo,array $user,string $ipSubject): string {
    if(!email_delivery_is_configured($pdo))return 'unavailable';
    $accountSubject='user:'.(int)$user['id'];
    if(auth_rate_limited($pdo,'login_otp_send',$ipSubject,20,900)||auth_rate_limited($pdo,'login_otp_send',$accountSubject,3,900))return 'limited';
    auth_record_attempt($pdo,'login_otp_send',$ipSubject,900);
    auth_record_attempt($pdo,'login_otp_send',$accountSubject,900);
    $code=str_pad((string)random_int(0,999999),6,'0',STR_PAD_LEFT);
    $challenge=bin2hex(random_bytes(32));
    $pdo->prepare('INSERT INTO login_email_codes(user_id,challenge_hash,code_hash,expires_at,attempts,consumed_at) VALUES(?,?,?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 10 MINUTE),0,NULL) ON DUPLICATE KEY UPDATE challenge_hash=VALUES(challenge_hash),code_hash=VALUES(code_hash),expires_at=VALUES(expires_at),attempts=0,consumed_at=NULL,created_at=UTC_TIMESTAMP()')->execute([(int)$user['id'],hash('sha256',$challenge),login_email_code_hash((int)$user['id'],$code)]);
    session_regenerate_id(true);
    $_SESSION['login_otp_challenge']=$challenge;
    $english=site_language()==='en';
    $subject=$english?'Neka Blog sign-in verification code':'Neka Blog giriş doğrulama kodu';
    $body=$english
        ? "Hello {$user['username']},\n\nYour sign-in verification code is: {$code}\n\nThis code expires in 10 minutes. If you did not try to sign in, secure your account and do not share this code."
        : "Merhaba {$user['username']},\n\nGiriş doğrulama kodun: {$code}\n\nBu kod 10 dakika içinde sona erer. Giriş yapmaya çalışmadıysan hesabını güvene al ve bu kodu kimseyle paylaşma.";
    if(!send_site_mail((string)$user['email'],$subject,$body)){
        $pdo->prepare('DELETE FROM login_email_codes WHERE user_id=? AND challenge_hash=?')->execute([(int)$user['id'],hash('sha256',$challenge)]);
        unset($_SESSION['login_otp_challenge']);
        return 'failed';
    }
    return 'sent';
}
function masked_email_address(string $email): string {
    $parts=explode('@',$email,2);
    if(count($parts)!==2)return '';
    $local=$parts[0];
    $visible=mb_substr($local,0,1,'UTF-8');
    return $visible.str_repeat('*',max(3,min(8,mb_strlen($local,'UTF-8')-1))).'@'.$parts[1];
}
function smtp_read_response($socket, array $expected): string {
    $response = '';
    do {
        $line = fgets($socket, 1024);
        if ($line === false) throw new RuntimeException('SMTP sunucusundan yanıt alınamadı.');
        $response .= $line;
    } while (strlen($line) >= 4 && $line[3] === '-');
    if (!preg_match('/^(\d{3})/', $response, $match) || !in_array((int) $match[1], $expected, true)) {
        throw new RuntimeException('SMTP sunucusu beklenmeyen yanıt verdi: ' . trim($response));
    }
    return $response;
}
function smtp_command($socket, string $command, array $expected): string {
    if (fwrite($socket, $command . "\r\n") === false) throw new RuntimeException('SMTP komutu gönderilemedi.');
    return smtp_read_response($socket, $expected);
}
function smtp_send_site_mail(string $to, string $subject, string $body, string $from, string $fromName): bool {
    global $pdo;
    $host = trim(setting($pdo, 'smtp_host', ''));
    $port = (int) setting($pdo, 'smtp_port', '465');
    $security = strtolower(trim(setting($pdo, 'smtp_security', 'ssl')));
    $username = trim(setting($pdo, 'smtp_user', ''));
    try {
        if ($host === '' || preg_match('/[\r\n\s]/', $host) || $port < 1 || $port > 65535 || !in_array($security, ['ssl','tls','none'], true)) throw new RuntimeException('SMTP sunucu, port veya güvenlik ayarı geçersiz.');
        $password = decrypt_smtp_password(setting($pdo, 'smtp_pass', ''));
        $context = stream_context_create(['ssl'=>['verify_peer'=>true,'verify_peer_name'=>true,'peer_name'=>$host,'SNI_enabled'=>true]]);
        $transport = $security === 'ssl' ? 'ssl://' : 'tcp://';
        $socket = @stream_socket_client($transport . $host . ':' . $port, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
        if (!$socket) throw new RuntimeException('SMTP bağlantısı kurulamadı: ' . $errstr . ' (' . $errno . ')');
        stream_set_timeout($socket, 15);
        smtp_read_response($socket, [220]);
        $clientName = preg_replace('/[^a-zA-Z0-9.-]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
        smtp_command($socket, 'EHLO ' . $clientName, [250]);
        if ($security === 'tls') {
            smtp_command($socket, 'STARTTLS', [220]);
            $crypto = stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            if ($crypto !== true) throw new RuntimeException('SMTP TLS şifrelemesi başlatılamadı.');
            smtp_command($socket, 'EHLO ' . $clientName, [250]);
        }
        if ($username !== '') {
            if ($security === 'none') throw new RuntimeException('Kimlik bilgileri şifresiz bağlantıda gönderilmez; SSL veya TLS seçin.');
            smtp_command($socket, 'AUTH LOGIN', [334]);
            smtp_command($socket, base64_encode($username), [334]);
            smtp_command($socket, base64_encode($password), [235]);
        }
        smtp_command($socket, 'MAIL FROM:<' . $from . '>', [250]);
        smtp_command($socket, 'RCPT TO:<' . $to . '>', [250,251]);
        smtp_command($socket, 'DATA', [354]);
        $safeName = str_replace(["\r", "\n", '"'], '', $fromName);
        $senderDomain = substr(strrchr($from, '@') ?: '@localhost', 1);
        $messageId = '<' . bin2hex(random_bytes(16)) . '@' . $senderDomain . '>';
        $headers = 'From: =?UTF-8?B?' . base64_encode($safeName) . '?= <' . $from . ">\r\nTo: <" . $to . ">\r\nReply-To: <" . $from . ">\r\nSubject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\nDate: " . date(DATE_RFC2822) . "\r\nMessage-ID: " . $messageId . "\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\nX-Mailer: Neka Blog/1.1.2\r\nAuto-Submitted: auto-generated";
        $normalizedBody = str_replace(["\r\n", "\r"], "\n", $body);
        $encodedBody = quoted_printable_encode($normalizedBody);
        $encodedBody = str_replace(["\r\n", "\r"], "\n", $encodedBody);
        $encodedBody = str_replace("\n", "\r\n", $encodedBody);
        $encodedBody = preg_replace('/(^|\r\n)\./', '$1..', $encodedBody) ?? $encodedBody;
        $message = $headers . "\r\n\r\n" . $encodedBody;
        if (substr($message, -2) !== "\r\n") $message .= "\r\n";
        if (fwrite($socket, $message . ".\r\n") === false) throw new RuntimeException('SMTP e-posta içeriği gönderilemedi.');
        smtp_read_response($socket, [250]);
        @fwrite($socket, "QUIT\r\n");
        fclose($socket);
        return true;
    } catch (Throwable $e) {
        if (isset($socket) && is_resource($socket)) fclose($socket);
        error_log('[Neka Blog SMTP] ' . $e->getMessage());
        return false;
    }
}
function refresh_monthly_snapshot(PDO $pdo): void {
    $today = gmdate('Y-m-d');
    $lastRun = $pdo->query("SELECT setting_value FROM settings WHERE setting_key='snapshot_date'")->fetchColumn();
    if ($lastRun === $today) return;
    $monthKey = gmdate('Y-m');
    $start = $monthKey . '-01 00:00:00';
    $metrics = [
        'members' => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
        'vip_members' => (int) $pdo->query('SELECT COUNT(*) FROM users WHERE vip_until>UTC_TIMESTAMP()')->fetchColumn(),
        'moderators' => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('moderator','admin')")->fetchColumn(),
        'posts' => 0, 'views' => 0, 'likes' => 0, 'comments' => 0,
    ];
    foreach (['posts'=>"SELECT COUNT(*) FROM posts WHERE status='published' AND created_at>=?",'views'=>'SELECT COUNT(*) FROM post_views WHERE created_at>=?','likes'=>'SELECT COUNT(*) FROM post_likes WHERE created_at>=?','comments'=>"SELECT COUNT(*) FROM comments WHERE status='published' AND created_at>=?"] as $key=>$sql) {
        $query = $pdo->prepare($sql); $query->execute([$start]); $metrics[$key] = (int) $query->fetchColumn();
    }
    $save = $pdo->prepare('INSERT INTO monthly_snapshots(month_key,members,vip_members,moderators,posts,views,likes,comments) VALUES(?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE members=VALUES(members),vip_members=VALUES(vip_members),moderators=VALUES(moderators),posts=VALUES(posts),views=VALUES(views),likes=VALUES(likes),comments=VALUES(comments)');
    $save->execute([$monthKey,$metrics['members'],$metrics['vip_members'],$metrics['moderators'],$metrics['posts'],$metrics['views'],$metrics['likes'],$metrics['comments']]);
    $set = $pdo->prepare("INSERT INTO settings(setting_key,setting_value) VALUES('snapshot_date',?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
    $set->execute([$today]);
}
