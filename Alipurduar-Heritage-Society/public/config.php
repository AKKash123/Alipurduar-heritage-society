<?php
declare(strict_types=1);

define('AHS_SESSION_TTL', 3600); // 1 hour max session lifetime
define('AHS_IDLE_TTL', 300);     // 5 minutes inactivity timeout

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', (string)AHS_SESSION_TTL);
    session_set_cookie_params([
        'lifetime' => AHS_SESSION_TTL,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

define('AHS_DATA_DIR', __DIR__ . '/data');
define('AHS_DATA_FILE', AHS_DATA_DIR . '/site_data.json');
define('AHS_UPLOAD_DIR', __DIR__ . '/uploads');
define('AHS_SQLITE_FILE', AHS_DATA_DIR . '/media.sqlite');

function load_env_file(): void {
    static $loaded = false;
    if ($loaded) return;
    $loaded = true;
    $envPath = dirname(__DIR__) . '/.env';
    if (!is_file($envPath) || !is_readable($envPath)) return;
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines)) return;
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $k = trim($k);
        $v = trim($v, " \t\n\r\0\x0B\"'");
        if ($k !== '' && getenv($k) === false) {
            putenv("$k=$v");
            $_ENV[$k] = $v;
        }
    }
}

function get_mysql_pdo(): ?PDO {
    static $checked = false;
    static $pdo = null;
    if ($checked) return $pdo;
    $checked = true;
    load_env_file();
    $dbFile = dirname(__DIR__) . '/app/Config/Database.php';
    if (!is_file($dbFile)) return null;
    require_once $dbFile;
    try {
        $pdo = \App\Config\Database::getConnection();
        $pdo->exec("CREATE TABLE IF NOT EXISTS ahs_database (
            id INT PRIMARY KEY,
            payload LONGTEXT NOT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE IF NOT EXISTS ahs_media (
            id INT AUTO_INCREMENT PRIMARY KEY,
            filename VARCHAR(255) NOT NULL UNIQUE,
            mime_type VARCHAR(128) NOT NULL,
            media_type VARCHAR(32) NOT NULL DEFAULT 'image',
            file_size INT NOT NULL DEFAULT 0,
            data LONGBLOB NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $e) {
        $pdo = null;
    }
    return $pdo;
}

function get_sqlite_pdo(): ?PDO {
    static $checked = false;
    static $pdo = null;
    if ($checked) return $pdo;
    $checked = true;
    if (!extension_loaded('pdo_sqlite')) return null;
    try {
        ensure_dirs();
        $pdo = new PDO('sqlite:' . AHS_SQLITE_FILE);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec("CREATE TABLE IF NOT EXISTS ahs_media (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            filename TEXT NOT NULL UNIQUE,
            mime_type TEXT NOT NULL,
            media_type TEXT NOT NULL DEFAULT 'image',
            file_size INTEGER NOT NULL DEFAULT 0,
            data BLOB NOT NULL,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP
        )");
    } catch (Throwable $e) {
        $pdo = null;
    }
    return $pdo;
}

function guess_media_mime(string $filename, string $fallback = 'application/octet-stream'): string {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $map = [
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
        'webp' => 'image/webp', 'gif' => 'image/gif', 'bmp' => 'image/bmp',
        'svg' => 'image/svg+xml', 'avif' => 'image/avif',
        'mp4' => 'video/mp4', 'webm' => 'video/webm', 'ogg' => 'video/ogg',
        'mov' => 'video/quicktime', 'm4v' => 'video/x-m4v', 'avi' => 'video/x-msvideo',
        'mkv' => 'video/x-matroska',
        'mp3' => 'audio/mpeg', 'wav' => 'audio/wav', 'm4a' => 'audio/mp4',
        'aac' => 'audio/aac', 'flac' => 'audio/flac', 'oga' => 'audio/ogg',
        'opus' => 'audio/opus', 'pdf' => 'application/pdf',
    ];
    return $map[$ext] ?? $fallback;
}

function save_media_to_sql(string $filename, string $mime, string $mediaType, string $bytes): bool {
    $saved = false;
    $size = strlen($bytes);
    $mysql = get_mysql_pdo();
    if ($mysql) {
        try {
            $stmt = $mysql->prepare(
                "INSERT INTO ahs_media (filename, mime_type, media_type, file_size, data)
                 VALUES (:fn, :mt, :tp, :sz, :dt)
                 ON DUPLICATE KEY UPDATE mime_type = VALUES(mime_type), media_type = VALUES(media_type), file_size = VALUES(file_size), data = VALUES(data)"
            );
            $stmt->bindValue(':fn', $filename);
            $stmt->bindValue(':mt', $mime);
            $stmt->bindValue(':tp', $mediaType);
            $stmt->bindValue(':sz', $size, PDO::PARAM_INT);
            $stmt->bindValue(':dt', $bytes, PDO::PARAM_LOB);
            $stmt->execute();
            $saved = true;
        } catch (Throwable $e) {
            // Fall through to SQLite fallback
        }
    }
    $sqlite = get_sqlite_pdo();
    if ($sqlite) {
        try {
            $stmt = $sqlite->prepare(
                "INSERT INTO ahs_media (filename, mime_type, media_type, file_size, data)
                 VALUES (:fn, :mt, :tp, :sz, :dt)
                 ON CONFLICT(filename) DO UPDATE SET mime_type = excluded.mime_type, media_type = excluded.media_type, file_size = excluded.file_size, data = excluded.data"
            );
            $stmt->bindValue(':fn', $filename);
            $stmt->bindValue(':mt', $mime);
            $stmt->bindValue(':tp', $mediaType);
            $stmt->bindValue(':sz', $size, PDO::PARAM_INT);
            $stmt->bindValue(':dt', $bytes, PDO::PARAM_LOB);
            $stmt->execute();
            $saved = true;
        } catch (Throwable $e) {
            // Ignore
        }
    }
    return $saved;
}

function load_media_from_sql(string $filename): ?array {
    $mysql = get_mysql_pdo();
    if ($mysql) {
        try {
            $stmt = $mysql->prepare("SELECT mime_type, media_type, data FROM ahs_media WHERE filename = :fn LIMIT 1");
            $stmt->execute([':fn' => $filename]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row && isset($row['data'])) {
                return $row;
            }
        } catch (Throwable $e) {
            // Fall through
        }
    }
    $sqlite = get_sqlite_pdo();
    if ($sqlite) {
        try {
            $stmt = $sqlite->prepare("SELECT mime_type, media_type, data FROM ahs_media WHERE filename = :fn LIMIT 1");
            $stmt->execute([':fn' => $filename]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row && isset($row['data'])) {
                return $row;
            }
        } catch (Throwable $e) {
            // Ignore
        }
    }
    return null;
}

function sync_state_to_mysql(PDO $pdo, array $data, string $json): void {
    $stmt = $pdo->prepare("INSERT INTO ahs_database (id, payload) VALUES (1, :p) ON DUPLICATE KEY UPDATE payload = VALUES(payload)");
    $stmt->execute([':p' => $json]);
    try {
        $tbls = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        if (in_array('ahs_members', $tbls, true)) {
            $pdo->exec("DELETE FROM ahs_members");
            $st = $pdo->prepare("INSERT INTO ahs_members (id, name, designation, member_group, bio, photo, photographer) VALUES (?, ?, ?, ?, ?, ?, ?)");
            foreach ($data['members'] ?? [] as $m) {
                $st->execute([$m['id'] ?? '', $m['name'] ?? '', $m['designation'] ?? '', $m['group'] ?? 'member', $m['bio'] ?? '', $m['photo'] ?? '', $m['photographer'] ?? '']);
            }
        }
        if (in_array('ahs_notices', $tbls, true)) {
            $pdo->exec("DELETE FROM ahs_notices");
            $st = $pdo->prepare("INSERT INTO ahs_notices (id, notice_date, category, pinned, title_en, body_en, media, photographer) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            foreach ($data['notices'] ?? [] as $n) {
                $st->execute([$n['id'] ?? '', $n['date'] ?? '', $n['category'] ?? '', !empty($n['pinned']) ? 1 : 0, $n['t'][0] ?? '', $n['b'][0] ?? '', $n['pdf'] ?? ($n['media'] ?? ''), $n['photographer'] ?? '']);
            }
        }
        if (in_array('ahs_blogs', $tbls, true)) {
            $pdo->exec("DELETE FROM ahs_blogs");
            $st = $pdo->prepare("INSERT INTO ahs_blogs (id, title, author, blog_date, category, media, photographer, content) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            foreach ($data['blogs'] ?? [] as $b) {
                $st->execute([$b['id'] ?? '', $b['title'] ?? '', $b['author'] ?? '', $b['date'] ?? '', $b['category'] ?? '', $b['media'] ?? '', $b['photographer'] ?? '', is_array($b['content'] ?? null) ? implode("\n\n", $b['content']) : ($b['content'] ?? '')]);
            }
        }
        if (in_array('ahs_mous', $tbls, true)) {
            $pdo->exec("DELETE FROM ahs_mous");
            $st = $pdo->prepare("INSERT INTO ahs_mous (id, title, partner, mou_date, status, summary, media) VALUES (?, ?, ?, ?, ?, ?, ?)");
            foreach ($data['mous'] ?? [] as $m) {
                $st->execute([$m['id'] ?? '', $m['title'] ?? '', $m['partner'] ?? '', $m['date'] ?? '', $m['status'] ?? '', $m['summary'] ?? '', $m['media'] ?? '']);
            }
        }
        if (in_array('ahs_reviews', $tbls, true)) {
            $pdo->exec("DELETE FROM ahs_reviews");
            $st = $pdo->prepare("INSERT INTO ahs_reviews (id, name, role, rating, status, featured, review_date, text) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            foreach ($data['reviews'] ?? [] as $r) {
                $st->execute([$r['id'] ?? '', $r['name'] ?? '', $r['role'] ?? '', (int)($r['rating'] ?? 5), $r['status'] ?? 'pending', !empty($r['featured']) ? 1 : 0, $r['date'] ?? '', $r['text'] ?? '']);
            }
        }
    } catch (Throwable $e) {
        // Non-fatal if normalized tables don't exist
    }
}

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function get_default_state(): array {
    return [
        'version' => 1,
        'settings' => [
            'brandTitle' => 'ALIPURDUAR<br>HERITAGE SOCIETY',
            'tag' => [
                'A Society for Heritage, Research and Environment',
                'ঐতিহ্য, গবেষণা ও পরিবেশ বিষয়ক একটি সংস্থা',
                'विरासत, शोध और पर्यावरण के लिए एक संस्था',
            ],
            'about' => [
                "Alipurduar Heritage Society (AHS) is a registered non-profit, non-governmental and non-political organisation under the West Bengal Societies Registration Act, 1961. AHS is committed to preserving, researching and promoting the rich historical, cultural, archaeological and ecological heritage of Alipurduar and the wider Dooars region of West Bengal.\n\nInitiated in 2024 by Dr. Subhamay Dutta, who serves as its Founding Secretary, the Society aims to bring together scholars, writers, archaeologists, anthropologists, academicians and heritage enthusiasts on a common platform. AHS has received encouragement, institutional support and patronage from the government and local administration, which have contributed to its heritage-related initiatives and activities.\n\nDr. Debashish Dey serves as the Assistant Secretary and plays an important role in coordinating the Society's activities.\n\nThe Society has been guided and supported by distinguished personalities from academic and administrative fields. Professor Sarit Kumar Choudhuri, Vice-Chancellor of Alipurduar University and an eminent anthropologist, serves as its Chief Patron. Debabrata Roy, WBCS (Exe.), former Sub-Divisional Officer of Alipurduar, is a founding member and served as the Society's founding Chief Patron.\n\nSince its inception, AHS has been working to document and promote the lesser-known histories, traditions and cultural heritage of the region. Its initiatives include scholarly research, archival documentation, heritage publications, archaeological exploration, public awareness programmes and proposals for the conservation of important historical sites such as Buxa Fort and Nal Raja Garh.\n\nThe Society believes that heritage extends beyond monuments and historical buildings to include the memories, traditions, communities, ecology and shared experiences that shape a region's identity. Through continued collaboration with government departments, the administration, universities, scholars and local communities, AHS seeks to strengthen heritage awareness, encourage public participation and promote responsible heritage tourism.\n\nVision: Preserving the Past, Inspiring the Future.",
                "আলিপুরদুয়ার হেরিটেজ সোসাইটি (AHS) পশ্চিমবঙ্গ সোসাইটিজ রেজিস্ট্রেশন অ্যাক্ট, ১৯৬১-এর অধীনে নিবন্ধিত একটি অলাভজনক, অসরকারি ও অরাজনৈতিক সংস্থা। আলিপুরদুয়ার ও বৃহত্তর ডুয়ার্স অঞ্চলের সমৃদ্ধ ঐতিহাসিক, সাংস্কৃতিক, প্রত্নতাত্ত্বিক ও পরিবেশগত ঐতিহ্য সংরক্ষণ, গবেষণা ও প্রচারে এই সংস্থা প্রতিশ্রুতিবদ্ধ।\n\n২০২৪ সালে প্রতিষ্ঠাতা সম্পাদক ড. শুভময় দত্তের উদ্যোগে শুরু হওয়া এই সংস্থা গবেষক, লেখক, প্রত্নতত্ত্ববিদ, নৃতত্ত্ববিদ, শিক্ষাবিদ ও ঐতিহ্যপ্রেমীদের এক অভিন্ন মঞ্চে যুক্ত করার লক্ষ্যে কাজ করছে। সরকারি ও স্থানীয় প্রশাসনের উৎসাহ, প্রাতিষ্ঠানিক সহায়তা ও পৃষ্ঠপোষকতা সংস্থার উদ্যোগগুলোকে এগিয়ে নিয়ে যেতে গুরুত্বপূর্ণ ভূমিকা রেখেছে।\n\nসহ-সম্পাদক ড. দেবাশিস দে সংস্থার বিভিন্ন কার্যক্রম সমন্বয়ে গুরুত্বপূর্ণ ভূমিকা পালন করেন।\n\nশিক্ষা ও প্রশাসনিক ক্ষেত্রের বিশিষ্ট ব্যক্তিবর্গ এই সংস্থাকে দিকনির্দেশনা ও সহায়তা প্রদান করে আসছেন। আলিপুরদুয়ার বিশ্ববিদ্যালয়ের উপাচার্য ও বিশিষ্ট নৃতত্ত্ববিদ অধ্যাপক সরিৎ কুমার চৌধুরী সংস্থার প্রধান পৃষ্ঠপোষক হিসেবে দায়িত্ব পালন করছেন। আলিপুরদুয়ারের প্রাক্তন মহকুমা শাসক দেবব্রত রায়, ডব্লিউবিসিএস (এক্সিকিউটিভ), সংস্থার একজন প্রতিষ্ঠাতা সদস্য এবং প্রতিষ্ঠাকালীন প্রধান পৃষ্ঠপোষক হিসেবে দায়িত্ব পালন করেছেন।\n\nপ্রতিষ্ঠার পর থেকে AHS এই অঞ্চলের স্বল্পপরিচিত ইতিহাস, ঐতিহ্য ও সাংস্কৃতিক ধারা নথিভুক্ত ও প্রচারে কাজ করে চলেছে—যার মধ্যে রয়েছে গবেষণা, সংগ্রহশালা নথিভুক্তকরণ, ঐতিহ্য প্রকাশনা, প্রত্নতাত্ত্বিক অনুসন্ধান, জনসচেতনতা কর্মসূচি এবং বক্সা দুর্গ ও নলরাজার গড়ের মতো গুরুত্বপূর্ণ ঐতিহাসিক স্থান সংরক্ষণের প্রস্তাব।\n\nদৃষ্টিভঙ্গি: অতীতের সংরক্ষণ, ভবিষ্যতের অনুপ্রেরণা।",
                "अलीपुरद्वार हेरिटेज सोसाइटी (AHS) पश्चिम बंगाल सोसाइटी पंजीकरण अधिनियम, 1961 के अंतर्गत पंजीकृत एक गैर-लाभकारी, गैर-सरकारी और गैर-राजनीतिक संगठन है। AHS अलीपुरद्वार और पश्चिम बंगाल के व्यापक डुआर्स क्षेत्र की समृद्ध ऐतिहासिक, सांस्कृतिक, पुरातात्विक और पारिस्थितिक विरासत के संरक्षण, शोध और संवर्धन के लिए प्रतिबद्ध है।\n\n2024 में संस्थापक सचिव डॉ. शुभमय दत्ता द्वारा प्रारंभ की गई यह संस्था विद्वानों, लेखकों, पुरातत्वविदों, मानवविज्ञानियों, शिक्षाविदों और विरासत प्रेमियों को एक साझा मंच पर लाने का लक्ष्य रखती है। सरकार और स्थानीय प्रशासन से प्राप्त प्रोत्साहन, संस्थागत सहयोग और संरक्षण ने इसकी विरासत पहलों को सशक्त किया है।\n\nडॉ. देबाशीष दे सहायक सचिव के रूप में संस्था की गतिविधियों के समन्वय में महत्वपूर्ण भूमिका निभाते हैं।\n\nशैक्षणिक और प्रशासनिक क्षेत्र की प्रतिष्ठित हस्तियों का मार्गदर्शन और सहयोग संस्था को प्राप्त है। अलीपुरद्वार विश्वविद्यालय के कुलपति एवं प्रख्यात मानवविज्ञानी प्रोफेसर सरित कुमार चौधुरी इसके मुख्य संरक्षक हैं। अलीपुरद्वार के पूर्व अनुमंडल अधिकारी देबब्रत रॉय, WBCS (Exe.), संस्था के संस्थापक सदस्य हैं और उन्होंने संस्थापक मुख्य संरक्षक के रूप में सेवा दी है।\n\nस्थापना के बाद से AHS क्षेत्र के कम-ज्ञात इतिहास, परंपराओं और सांस्कृतिक विरासत के दस्तावेज़ीकरण और प्रचार के लिए कार्य कर रहा है—जिसमें शोध, अभिलेखीय दस्तावेज़ीकरण, विरासत प्रकाशन, पुरातात्विक अन्वेषण, जन-जागरूकता कार्यक्रम और बक्सा किला तथा नलराजा गढ़ जैसे महत्वपूर्ण स्थलों के संरक्षण के प्रस्ताव शामिल हैं।\n\nदृष्टि: अतीत का संरक्षण, भविष्य की प्रेरणा।",
            ],
            'footerMotto' => 'Preserving the Past, Inspiring the Future',
            'copyright' => '© 2026 Alipurduar Heritage Society',
            'contactEmail' => 'ahs.apd2024@gmail.com',
            'contactPhone' => '+91 3564 250 100',
            'contactAddress' => 'Alipurduar Junction, West Bengal 736123',
            'defaultLang' => 0,
            'theme' => 'auto',
            'chronologyStyle' => 'vertical',
            'watermarkEnabled' => true,
            'defaultPhotographer' => 'Alipurduar Heritage Society',
            'noticeAutoScroll' => true,
            'adminPass' => 'admin2026',
        ],
        'sections' => [
            'home' => true,
            'hero' => true,
            'stats' => true,
            'about' => true,
            'work' => true,
            'museum' => true,
            'photos' => true,
            'docs' => true,
            'sites' => true,
            'oral' => true,
            'comm' => true,
            'pers' => true,
            'maps' => true,
            'research' => true,
            'notices' => true,
            'blogs' => true,
            'members' => true,
            'mou' => true,
            'consultation' => true,
            'news' => true,
            'pubs' => true,
            'gallery' => true,
            'reviews' => true,
            'contact' => true,
            'langSwitcher' => true,
            'themeBtn' => true,
        ],
        'navButtons' => [],
        'places' => [
            [
                'id' => 'buxatr', 'f' => 'Buxa_Tiger_Reserve_forest_2014.jpg', 'z' => 'al', 'c' => 'n', 's' => 3, 'll' => [26.74, 89.56], 'hero' => true, 'gal' => true,
                'n' => ['Buxa Tiger Reserve', 'বক্সা ব্যাঘ্র প্রকল্প', 'बक्सा टाइगर रिज़र्व'],
                'i' => ['Forested Himalayan foothills on the Bhutan border, home to tigers, elephants and many birds.', 'ভুটান সীমান্তের হিমালয়-পাদদেশের অরণ্য; বাঘ, হাতি ও বহু পাখির আবাস।', 'भूटान सीमा पर हिमालय की तलहटी का वन; बाघ, हाथी और कई पक्षियों का घर।'],
            ],
            [
                'id' => 'buxafort', 'f' => null, 'url' => 'assets/ahs/buxa_fort_archival.jpg', 'mediaType' => 'image', 'photographer' => 'Alipurduar Heritage Society', 'z' => 'al', 'c' => 'h', 's' => 0, 'll' => [26.7967, 89.5878], 'a' => 0, 'hero' => true, 'gal' => true,
                'n' => ['Buxa Fort (Archival View)', 'বক্সা দুর্গ (ঐতিহাসিক আলোকচিত্র)', 'बक्सा किला (ऐतिहासिक छायाचित्र)'],
                'i' => ['Historic barracks and hill ridge at Buxa Fort inside Buxa Tiger Reserve, later a colonial detention camp.', 'বক্সা ব্যাঘ্র প্রকল্পের ভেতরের শৈল-দুর্গ ও ব্যারাকের ঐতিহাসিক আলোকচিত্র, পরে ঔপনিবেশিক বন্দিশিবির।', 'बक्सा टाइगर रिज़र्व के भीतर ऐतिहासिक बक्सा किला और बैरक का दुर्लभ छायाचित्र।'],
            ],
            [
                'id' => 'nalrajagarh', 'f' => null, 'url' => 'assets/ahs/nal_raja_garh.jpg', 'mediaType' => 'image', 'photographer' => 'Alipurduar Heritage Society', 'z' => 'al', 'c' => 'h', 's' => 3, 'll' => [26.565, 89.383], 'hero' => true, 'gal' => true,
                'n' => ['Nal Raja Garh, Chilapata', 'নলরাজার গড়, চিলাপাতা', 'नलराजा गढ़, चिलापाता'],
                'i' => ['Ancient brick fortification ruins (5th century Gupta period) deep inside Chilapata Forest.', 'চিলাপাতা বনের গভীরে প্রাচীন ইটের তৈরি দুর্গ ও তোরণের ধ্বংসাবশেষ।', 'चिलापाता वन के भीतर प्राचीन ईंट किलेबंदी (गुप्त काल) के अवशेष।'],
            ],
            [
                'id' => 'jaldapara', 'f' => 'Elephant_Safari_in_Jaldapara_National_Park.jpg', 'z' => 'al', 'c' => 'n', 's' => 2, 'll' => [26.68, 89.33], 'a' => 2, 'hero' => true, 'gal' => true,
                'n' => ['Jaldapara National Park', 'জলদাপাড়া জাতীয় উদ্যান', 'जलदापाड़ा राष्ट्रीय उद्यान'],
                'i' => ['National park on the Torsa floodplain, known for the one-horned rhinoceros and for elephant safaris.', 'তোর্সা নদীর বন্যাসমভূমির জাতীয় উদ্যান; একশৃঙ্গ গণ্ডার ও হাতি-সাফারির জন্য বিখ্যাত।', 'तोर्सा नदी के बाढ़ मैदान का राष्ट्रीय उद्यान; एक सींग वाले गैंडे और हाथी सफ़ारी के लिए प्रसिद्ध।'],
            ],
            [
                'id' => 'chilapata', 'f' => 'Entry_to_the_Chilapata_Forest.jpg', 'z' => 'al', 'c' => 'n', 's' => 3, 'll' => [26.52, 89.33], 'hero' => true, 'gal' => true,
                'n' => ['Chilapata Forest', 'চিলাপাতা বন', 'चिलापाता वन'],
                'i' => ['Dense forest between Jaldapara and Buxa, holding the ruins of Nalraja Garh.', 'জলদাপাড়া ও বক্সার মাঝের ঘন বন, নলরাজার গড়ের ধ্বংসাবশেষসহ।', 'जलदापाड़ा और बक्सा के बीच का घना जंगल, नलराजा गढ़ के खंडहरों सहित।'],
            ],
            [
                'id' => 'jayanti', 'f' => 'Jayanti_river_Alipurduar.jpg', 'z' => 'al', 'c' => 'n', 's' => 4, 'll' => [26.711, 89.578], 'hero' => true, 'gal' => true,
                'n' => ['Jayanti River', 'জয়ন্তী নদী', 'जयंती नदी'],
                'i' => ['Riverside forest village on the Jayanti river in Buxa.', 'বক্সার জয়ন্তী নদীর তীরে বনগ্রাম।', 'बक्सा में जयंती नदी के किनारे वन ग्राम।'],
            ],
            [
                'id' => 'mahakal', 'f' => 'Mahakal_cave_entrance_WLB_DSC_8653.jpg', 'z' => 'al', 'c' => 'c', 's' => 3, 'll' => [26.775, 89.605], 'hero' => true, 'gal' => true,
                'n' => ['Mahakal Cave, Buxa', 'মহাকাল গুহা, বক্সা', 'महाकाल गुफ़ा, बक्सा'],
                'i' => ['Cave shrine in the Buxa hills, visited by pilgrims and trekkers.', 'বক্সার পাহাড়ে গুহা-মন্দির; তীর্থযাত্রী ও ট্রেকাররা আসেন।', 'बक्सा की पहाड़ियों में गुफा-मंदिर, जहाँ तीर्थयात्री और ट्रेकर आते हैं।'],
            ],
            [
                'id' => 'rajabhat', 'f' => 'Rajabhatkhawa_Railway_Station.jpg', 'z' => 'al', 'c' => 'h', 's' => 1, 'll' => [26.529, 89.559], 'hero' => true, 'gal' => true,
                'n' => ['Rajabhatkhawa', 'রাজাভাতখাওয়া', 'राजाभातखावा'],
                'i' => ['Forest gateway to Buxa, with a railway station, nature centre and butterfly park.', 'বক্সার বনপ্রবেশদ্বার; রেল স্টেশন, প্রকৃতি কেন্দ্র ও প্রজাপতি উদ্যান আছে।', 'बक्सा का वन प्रवेशद्वार; रेलवे स्टेशन, प्रकृति केंद्र और तितली उद्यान।'],
            ],
            [
                'id' => 'khayerbari', 'f' => 'Leopard_Khayerbari_Dooars.jpg', 'z' => 'al', 'c' => 'n', 's' => 2, 'll' => [26.70, 89.26], 'hero' => true, 'gal' => true,
                'n' => ['South Khayerbari Leopard Rescue Centre', 'দক্ষিণ খয়েরবাড়ি লেপার্ড রেসকিউ সেন্টার', 'दक्षिण खैरबाड़ी तेंदुआ बचाव केंद्र'],
                'i' => ['Wildlife rescue centre in the Dooars that cares for rescued leopards.', 'ডুয়ার্সের বন্যপ্রাণ উদ্ধারকেন্দ্র, যেখানে উদ্ধার করা লেপার্ডদের যত্ন নেওয়া হয়।', 'डुआर्स का वन्यजीव बचाव केंद्र, जहाँ बचाए गए तेंदुओं की देखभाल होती है।'],
            ],
            [
                'id' => 'totopara', 'f' => 'Hut_used_for_living_by_the_TOTO_aboriginals.jpg', 'z' => 'al', 'c' => 'c', 's' => 6, 'll' => [26.82, 89.29], 'a' => 4, 'hero' => true, 'gal' => true,
                'n' => ['Toto Para', 'টোটোপাড়া', 'तोतोपाड़ा'],
                'i' => ['Home of the Toto, one of India’s smallest tribal communities.', 'টোটো জনগোষ্ঠীর বাস, ভারতের অন্যতম ক্ষুদ্র আদিবাসী সম্প্রদায়।', 'भारत के सबसे छोटे जनजातीय समुदायों में से एक, तोतो का घर।'],
            ],
            [
                'id' => 'junction', 'f' => null, 'z' => 'al', 'c' => 'h', 's' => 1, 'll' => [26.4873, 89.527], 'a' => 1, 'hero' => false, 'gal' => false,
                'n' => ['Alipurduar Junction', 'আলিপুরদুয়ার জংশন', 'अलीपुरद्वार जंक्शन'],
                'i' => ['Rail hub of the Dooars and gateway to the Northeast.', 'ডুয়ার্সের রেল-কেন্দ্র ও উত্তর-পূর্বের প্রবেশপথ।', 'डुआर्स का रेल केंद्र और पूर्वोत्तर का प्रवेशद्वार।'],
            ],
            [
                'id' => 'jaigaon', 'f' => null, 'z' => 'al', 'c' => 'h', 's' => 6, 'll' => [26.857, 89.379], 'hero' => false, 'gal' => false,
                'n' => ['Jaigaon', 'জয়গাঁও', 'जयगाँव'],
                'i' => ['Border town facing Phuentsholing in Bhutan.', 'ভুটানের ফুন্টশোলিং-এর মুখোমুখি সীমান্ত শহর।', 'भूटान के फुन्टशोलिंग के सामने स्थित सीमावर्ती नगर।'],
            ],
            [
                'id' => 'ahs150launch', 'f' => null, 'url' => 'assets/ahs/ahs_150_launch.jpg', 'mediaType' => 'image', 'photographer' => 'Alipurduar Heritage Society', 'z' => 'al', 'c' => 'c', 's' => 1, 'll' => [26.489, 89.527], 'hero' => true, 'gal' => true,
                'n' => ['Alipurduar 150 Years & Digital Archive Launch', 'আলিপুরদুয়ার সার্ধশতবর্ষ ও ডিজিটাল আর্কাইভ উদ্বোধন', 'अलीपुरद्वार 150 वर्ष एवं डिजिटल अभिलेखागार लोकार्पण'],
                'i' => ['Inauguration of the commemorative volume Smritite O Oitijhye Alipurduar 150 and the AHS Digital Archive & Website (29 Nov 2026).', 'আলিপুরদুয়ার মহকুমার গৌরবময় ১৫০ বছর (১৮৭৬–২০২৬) উপলক্ষে স্মারক গ্রন্থ ও ডিজিটাল আর্কাইভের উদ্বোধন।', 'अलीपुरद्वार उपखंड के 150 वर्षों (1876–2026) पर स्मारक ग्रंथ एवं डिजिटल अभिलेखागार का लोकार्पण।'],
            ],
        ],
        'articles' => [
            [
                't' => ['Buxa Fort: Gateway, Garrison, Prison', 'বক্সা দুর্গ: প্রবেশদ্বার, ছাউনি, কারাগার', 'बक्सा किला: प्रवेशद्वार, छावनी, कारागार'],
                'media' => 'assets/ahs/buxa_fort_archival.jpg', 'mediaType' => 'image', 'photographer' => 'Alipurduar Heritage Society',
                'p' => [
                    ['Buxa Fort sits on a ridge of the Bhutan foothills and once guarded a duar, a mountain gateway into the plains.', 'After the Duar War of 1864–65, the British took control of the Dooars and the fort became a military post.', 'In the 1930s and 1940s it served as a detention camp for political prisoners, and later it sheltered refugees.', 'Today it is a trekking destination inside Buxa Tiger Reserve.'],
                    ['বক্সা দুর্গ ভুটান সীমান্তের পাদদেশের এক শৈলশিরায় অবস্থিত। একসময় সমভূমিতে নামার ‘দুয়ার’ বা গিরিপথ পাহারা দিত এই দুর্গ।', '১৮৬৪–৬৫ সালের দুয়ার যুদ্ধের পর ব্রিটিশরা ডুয়ার্সের দখল নেয় এবং দুর্গটি সামরিক ঘাঁটিতে পরিণত হয়।', '১৯৩০ ও ১৯৪০-এর দশকে এখানে রাজবন্দিদের আটকে রাখা হতো, পরে শরণার্থীরাও আশ্রয় পান।', 'আজ এটি বক্সা ব্যাঘ্র প্রকল্পের ভেতরে ট্রেকিংয়ের গন্তব্য।'],
                    ['बक्सा किला भूटान की तलहटी की एक पहाड़ी पर स्थित है और कभी मैदानों में उतरने वाले ‘दुआर’ यानी पहाड़ी द्वार की रक्षा करता था।', '1864–65 के दुआर युद्ध के बाद अंग्रेज़ों ने डुआर्स पर अधिकार किया और किला सैन्य चौकी बन गया।', '1930 और 1940 के दशक में यहाँ राजनीतिक बंदियों को रखा गया, बाद में शरणार्थियों को भी आश्रय मिला।', 'आज यह बक्सा टाइगर रिज़र्व के भीतर ट्रेकिंग का गंतव्य है।'],
                ],
            ],
            [
                't' => ['From Railway Town to District', 'রেলশহর থেকে জেলা', 'रेल नगर से ज़िले तक'],
                'p' => [
                    ['Alipurduar grew around the railway and the tea economy of the Dooars. Its junction connects North Bengal with Assam and the wider Northeast.', 'After the princely state of Cooch Behar merged with West Bengal in 1950, the area remained part of Jalpaiguri district.', 'Alipurduar became a district of its own on 25 June 2014.'],
                    ['রেলপথ ও ডুয়ার্সের চা-অর্থনীতিকে ঘিরেই আলিপুরদুয়ার গড়ে ওঠে। এর জংশন উত্তরবঙ্গকে অসম ও বৃহত্তর উত্তর-পূর্বের সঙ্গে যুক্ত করেছে।', '১৯৫০ সালে কোচবিহার রাজ্য পশ্চিমবঙ্গে মিশে গেলে এলাকাটি জলপাইগুড়ি জেলার অংশ থাকে।', '২০১৪ সালের ২৫ জুন আলিপুরদুয়ার আলাদা জেলা হয়।'],
                    ['अलीपुरद्वार रेलवे और डुआर्स की चाय अर्थव्यवस्था के इर्द-गिर्द बसा। इसका जंक्शन उत्तर बंगाल को असम और पूर्वोत्तर से जोड़ता है।', '1950 में कूचबिहार रियासत के पश्चिम बंगाल में विलय के बाद यह क्षेत्र जलपाईगुड़ी ज़िले का हिस्सा रहा।', '25 जून 2014 को अलीपुरद्वार अलग ज़िला बना।'],
                ],
            ],
            [
                't' => ['Jaldapara: Rhino Country', 'জলদাপাড়া: গণ্ডারের দেশ', 'जलदापाड़ा: गैंडों का देश'],
                'p' => [
                    ['Jaldapara lies on the floodplain of the Torsa river, a mix of tall grassland and riverine forest.', 'It became a wildlife sanctuary in 1941 and a national park in 2012. It is best known for the Indian one-horned rhinoceros.', 'Elephants, deer and many birds also live here, and visitors explore the park on forest safaris.'],
                    ['জলদাপাড়া তোর্সা নদীর বন্যাসমভূমিতে অবস্থিত; এখানে উঁচু তৃণভূমি ও নদীতীরের বন মিলেমিশে আছে।', '১৯৪১ সালে এটি অভয়ারণ্য হয় এবং ২০১২ সালে জাতীয় উদ্যানের মর্যাদা পায়। ভারতীয় একশৃঙ্গ গণ্ডারের জন্য এটি সবচেয়ে বিখ্যাত।', 'এখানে হাতি, হরিণ ও নানা পাখিরও বাস। দর্শনার্থীরা বন-সাফারিতে ঘুরে দেখেন।'],
                    ['जलदापाड़ा तोर्सा नदी के बाढ़ मैदान में बसा है, जहाँ ऊँचे घास के मैदान और नदी किनारे के जंगल मिलते हैं।', '1941 में यह अभयारण्य बना और 2012 में राष्ट्रीय उद्यान का दर्जा मिला। यह भारतीय एक सींग वाले गैंडे के लिए सबसे प्रसिद्ध है।', 'यहाँ हाथी, हिरण और कई पक्षी भी रहते हैं। पर्यटक वन सफ़ारी से इसे देखते हैं।'],
                ],
            ],
            [
                't' => ['Tea and the Making of the Dooars', 'চা ও ডুয়ার্সের গড়ে ওঠা', 'चाय और डुआर्स का निर्माण'],
                'p' => [
                    ['Tea planting began in the Dooars in the 1870s, soon after the British took control of the region.', 'Planters brought workers from Chota Nagpur and Nepal to clear forest and pluck leaf. Santhal, Oraon, Munda and Nepali families settled in labour lines beside the gardens.', 'Their languages, songs and festivals are now part of everyday life in Alipurduar, and tea remains a major source of work.'],
                    ['ব্রিটিশরা অঞ্চলটির নিয়ন্ত্রণ নেওয়ার অল্পদিন পরেই, ১৮৭০-এর দশকে ডুয়ার্সে চা-চাষ শুরু হয়।', 'বন কেটে চা-পাতা তোলার জন্য বাগান-মালিকরা ছোটনাগপুর ও নেপাল থেকে শ্রমিক আনেন। সাঁওতাল, ওরাওঁ, মুন্ডা ও নেপালি পরিবার বাগানের পাশের শ্রমিক-বসতিতে থিতু হয়।', 'তাঁদের ভাষা, গান ও উৎসব আজ আলিপুরদুয়ারের দৈনন্দিন জীবনের অংশ, আর চা এখনও কর্মসংস্থানের বড় উৎস।'],
                    ['अंग्रेज़ों के क्षेत्र पर नियंत्रण के कुछ ही समय बाद, 1870 के दशक में डुआर्स में चाय की खेती शुरू हुई।', 'बागान मालिक जंगल साफ़ करने और पत्ती तोड़ने के लिए छोटानागपुर और नेपाल से श्रमिक लाए। संथाल, उराँव, मुंडा और नेपाली परिवार बागानों के पास श्रमिक बस्तियों में बस गए।', 'उनकी भाषाएँ, गीत और त्योहार आज अलीपुरद्वार के रोज़मर्रा के जीवन का हिस्सा हैं, और चाय अब भी रोज़गार का बड़ा स्रोत है।'],
                ],
            ],
            [
                't' => ['The Toto of Totopara', 'টোটোপাড়ার টোটো', 'तोतोपाड़ा के तोतो'],
                'p' => [
                    ['The Toto live mainly in Totopara, a village near the Bhutan border in the Madarihat area.', 'They are one of India’s smallest tribal communities and are recognised as a Particularly Vulnerable Tribal Group.', 'Protecting their language, customs and land is a central task of heritage work in the district.'],
                    ['টোটোরা মূলত মাদারিহাট এলাকায় ভুটান সীমান্তের কাছে টোটোপাড়া গ্রামে বাস করেন।', 'এঁরা ভারতের অন্যতম ক্ষুদ্র আদিবাসী সম্প্রদায় এবং বিশেষভাবে ঝুঁকিপ্রবণ আদিবাসী গোষ্ঠী হিসেবে স্বীকৃত।', 'তাঁদের ভাষা, রীতিনীতি ও জমি রক্ষা করা জেলার ঐতিহ্য-কাজের একটি কেন্দ্রীয় দায়িত্ব।'],
                    ['तोतो मुख्यतः मादारीहाट क्षेत्र में भूटान सीमा के पास तोतोपाड़ा गाँव में रहते हैं।', 'वे भारत के सबसे छोटे जनजातीय समुदायों में से हैं और विशेष रूप से कमज़ोर जनजातीय समूह के रूप में मान्य हैं।', 'उनकी भाषा, रीति-रिवाज और ज़मीन की रक्षा ज़िले के विरासत कार्य का केंद्रीय दायित्व है।'],
                ],
            ],
        ],
        'timeline' => [
            ['year' => '1864–65', 'era' => 'Colonial', 't' => ['Duar War & Treaty of Sinchula', 'দুয়ার যুদ্ধ ও সিঞ্চুলা চুক্তি', 'दुआर युद्ध और सिंचुला संधि'], 'd' => ['The British take control of the Dooars after the Duar War; Buxa Fort becomes a strategic frontier garrison.', 'দুয়ার যুদ্ধের পর ব্রিটিশরা ডুয়ার্সের দখল নেয়; বক্সা দুর্গ সামরিক ঘাঁটিতে পরিণত হয়।', 'दुआर युद्ध के बाद अंग्रेज़ों ने डुआर्स पर अधिकार किया; बक्सा किला सैन्य चौकी बना।']],
            ['year' => '1870s', 'era' => 'Economy', 't' => ['Rise of Dooars Tea Estates', 'ডুয়ার্সে চা-বাগানের সূচনা', 'डुआर्स में चाय बागानों की शुरुआत'], 'd' => ['Commercial tea planting begins across the foothills, bringing diverse communities to settle in the Dooars.', 'পাদদেশজুড়ে বাণিজ্যিক চা-চাষ শুরু হয় এবং নানা জনগোষ্ঠী ডুয়ার্সে থিতু হন।', 'तलहटी में व्यावसायिक चाय की खेती शुरू हुई, जिससे विविध समुदाय डुआर्स में बसे।']],
            ['year' => '1930s–40s', 'era' => 'Freedom', 't' => ['Buxa Detention Camp', 'বক্সা বন্দিশিবির', 'बक्सा बंदी शिविर'], 'd' => ['Buxa Fort serves as a high-security colonial detention camp for Indian freedom fighters.', 'ভারতের স্বাধীনতা সংগ্রামীদের জন্য বক্সা দুর্গ উচ্চ-নিরাপত্তার বন্দিশিবির হিসেবে ব্যবহৃত হয়।', 'भारतीय स्वतंत्रता सेनानियों के लिए बक्सा किला उच्च-सुरक्षा बंदी शिविर के रूप में प्रयुक्त हुआ।']],
            ['year' => '1950', 'era' => 'Integration', 't' => ['Merger of Cooch Behar', 'কোচবিহারের সংযুক্তি', 'कूचबिहार का विलय'], 'd' => ['The princely state of Cooch Behar merges with West Bengal; the Alipurduar subdivision remains in Jalpaiguri.', 'কোচবিহার রাজ্য পশ্চিমবঙ্গে মিশে যায়; আলিপুরদুয়ার মহকুমা জলপাইগুড়ি জেলার অংশ থাকে।', 'कूचबिहार रियासत का पश्चिम बंगाल में विलय हुआ; अलीपुरद्वार जलपाईगुड़ी ज़िले का हिस्सा रहा।']],
            ['year' => '2014', 'era' => 'Modern', 't' => ['Formation of Alipurduar District', 'আলিপুরদুয়ার জেলা গঠন', 'अलीपुरद्वार ज़िले का गठन'], 'd' => ['On 25 June 2014, Alipurduar is carved out as the 20th district of West Bengal.', '২০১৪ সালের ২৫ জুন আলিপুরদুয়ার পশ্চিমবঙ্গের ২০তম জেলা হিসেবে আত্মপ্রকাশ করে।', '25 जून 2014 को अलीपुरद्वार पश्चिम बंगाल के 20वें ज़िले के रूप में गठित हुआ।']],
        ],
        'news' => [
            ['t' => ['Alipurduar 150 Years: Commemorative Volume & Digital Archive Launch', 'আলিপুরদুয়ার মহকুমার ১৫০ বছর: স্মারক গ্রন্থ ও ডিজিটাল আর্কাইভের উদ্বোধন', 'अलीपुरद्वार के 150 वर्ष: स्मारक ग्रंथ एवं डिजिटल अभिलेखागार का लोकार्पण'], 'd' => '29 Nov 2026', 'media' => 'assets/ahs/ahs_150_launch.jpg', 'mediaType' => 'image', 'photographer' => 'Alipurduar Heritage Society', 's' => ['Alipurduar Heritage Society inaugurated the commemorative volume Smritite O Oitijhye Alipurduar 150 (1876–2026) alongside the official Digital Museum & Archive portal.', 'আলিপুরদুয়ার হেরিটেজ সোসাইটির উদ্যোগে গৌরবময় ১৫০ অনুষ্ঠানে স্মারক গ্রন্থ ও ডিজিটাল আর্কাইভ উদ্বোধন করা হয়।', 'अलीपुरद्वार हेरिटेज सोसाइटी द्वारा 150 वर्ष के उपलक्ष्य में स्मारक ग्रंथ एवं डिजिटल संग्रहालय पोर्टल का लोकार्पण किया गया।']],
            ['t' => ['Uttarer Saradin: Sardhashatabarsha Utsav & Online Heritage Archive', 'উত্তরের সারাদিন: সার্ধশতবর্ষ উদযাপন ও ডিজিটাল মিউজিয়াম', 'उत्तरर सारादिन: सार्धशतवर्ष उत्सव और डिजिटल संग्रहालय'], 'd' => '25 Nov 2026', 'media' => 'assets/ahs/press_uttarer_saradin.jpg', 'mediaType' => 'image', 'photographer' => 'Uttarer Saradin Press Archive', 's' => ['Regional daily coverage announcing the 29 November celebration, publication of Smritite O Oitijhye Alipurduar 150, and the dedicated online museum.', '২৯ নভেম্বর সার্ধশতবর্ষ উৎসব, স্মারক গ্রন্থ প্রকাশ ও ডিজিটাল মিউজিয়াম নিয়ে উত্তরের সারাদিন পত্রিকার প্রতিবেদন।', '29 नवंबर के सार्धशतवर्ष समारोह, पुस्तक विमोचन और ऑनलाइन डिजिटल संग्रहालय पर समाचार पत्र की रिपोर्ट।']],
            ['t' => ['Himalaya Darpan: Alipurduar 150-Year Celebration & Research Volume', 'হিমালয় দর্পণ: আলিপুরদুয়ারের ১৫০ বছর উদযাপন ও গবেষণা গ্রন্থ', 'हिमालय दर्पण: अलीपुरद्वार के 150 वर्ष एवं शोध ग्रंथ की चर्चा'], 'd' => '26 Nov 2026', 'media' => 'assets/ahs/press_himalaya_darpan.jpg', 'mediaType' => 'image', 'photographer' => 'Himalaya Darpan (Siliguri Edition)', 's' => ['Siliguri Edition (Page 11) report highlighting AHS Founding Secretary Dr. Subhamay Dutta, scholarly contributors, and the Digital Archive launch.', 'শিলিগুড়ি সংস্করণে (পৃষ্ঠা ১১) আলিপুরদুয়ার হেরিটেজ সোসাইটির ১৫০ বছর উদযাপন ও ডিজিটাল সংগ্রহশালার প্রতিবেদন প্রকাশিত হয়েছে।', 'सिलीगुड़ी संस्करण (पृष्ठ 11) में 150 वर्ष समारोह और डिजिटल अभिलेखागार के शुभारंभ पर प्रकाशित विशेष समाचार।']],
            ['t' => ['Preparatory Convention at Red Cross Bhavan: 150 Years of Subdivision', 'মহকুমার সার্ধশতবর্ষ উদযাপনের প্রস্তুতি সভা (রেড ক্রস ভবন)', 'अनुमंडल के 150 वर्ष समारोह की तैयारी बैठक (रेड क्रॉस भवन)'], 'd' => '05 Nov 2026', 'media' => 'assets/ahs/press_mahakuma_150.jpg', 'mediaType' => 'image', 'photographer' => 'Damini Saha · Press Archive', 's' => ['Feature report on the preparatory meeting convened by AHS at Red Cross Bhavan, Alipurduar, uniting researchers and historians.', 'আলিপুরদুয়ার রেড ক্রস ভবনে হেরিটেজ সোসাইটির প্রস্তুতি সভা নিয়ে দামিনী সাহার প্রতিবেদন।', 'रेड क्रॉस भवन में अलीपुरद्वार हेरिटेज सोसाइटी की तैयारी बैठक पर प्रकाशित लेख।']],
        ],
        'reviews' => [
            ['id' => 'r1', 'name' => 'Dr. Anirban Sen', 'role' => 'Historian, Kolkata', 'rating' => 5, 'status' => 'approved', 'featured' => true, 'date' => '2026-10-14', 'text' => 'An extraordinary digital archive for North Bengal. The Buxa Fort records and multilingual audio narration make local history accessible to every generation.'],
            ['id' => 'r2', 'name' => 'Meera Tamang', 'role' => 'Educator, Alipurduar', 'rating' => 5, 'status' => 'approved', 'featured' => false, 'date' => '2026-11-02', 'text' => 'My students use the interactive heritage map and chronology every week. Having Bengali, Hindi, and English side by side is a wonderful initiative.'],
            ['id' => 'r3', 'name' => 'Subhajit Roy', 'role' => 'Wildlife Photographer', 'rating' => 4, 'status' => 'approved', 'featured' => false, 'date' => '2026-11-21', 'text' => 'Great collection covering Jaldapara, Chilapata, and Rasikbil. Looking forward to seeing more archival railway photographs added.'],
        ],
        'notices' => [
            [
                'id' => 'n1',
                'date' => '2026-12-15',
                'category' => 'Announcement',
                'pinned' => true,
                't' => ['Call for Archival Photographs & Family Records (Pre-1980)', '১৯৮০-র পূর্ববর্তী পারিবারিক নথি ও আলোকচিত্র সংগ্রহের বিজ্ঞপ্তি', '1980 से पूर्व के पारिवारिक अभिलेख व छायाचित्र संग्रह सूचना'],
                'b' => ['Residents of Alipurduar and the Dooars are invited to share pre-1980 photographs, letters, and railway memorabilia for digital preservation. Original items are returned immediately after scanning.', 'আলিপুরদুয়ার ও ডুয়ার্সের বাসিন্দাদের ১৯৮০-র আগের আলোকচিত্র, চিঠি ও রেল-স্মারক ডিজিটাল সংরক্ষণের জন্য জমা দেওয়ার অনুরোধ জানানো হচ্ছে। স্ক্যানের পর মূল নথি ফেরত দেওয়া হবে।', 'अलीपुरद्वार व डुआर्स के निवासियों से 1980 से पूर्व की तस्वीरें, पत्र और रेल स्मृति-चिह्न डिजिटल संरक्षण हेतु साझा करने का अनुरोध है। स्कैनिंग के बाद मूल सामग्री लौटा दी जाएगी।'],
            ],
            [
                'id' => 'n2',
                'date' => '2026-12-28',
                'category' => 'Event',
                'pinned' => false,
                't' => ['Annual Heritage Walk & Buxa Trail Briefing', 'বার্ষিক হেরিটেজ ওয়াক ও বক্সা ট্রেইল পরিচিতি সভা', 'वार्षिक हेरिटेज वॉक एवं बक्सा ट्रेल परिचय बैठक'],
                'b' => ['Registration is open for students and researchers joining the January heritage walk from Rajabhatkhawa to Buxa Fort.', 'জানুয়ারি মাসে রাজাভাতখাওয়া থেকে বক্সা দুর্গ পর্যন্ত হেরিটেজ ওয়াকে অংশগ্রহণেচ্ছু শিক্ষার্থী ও গবেষকদের নাম নথিভুক্তিকরণ চলছে।', 'जनवरी में राजाभातखावा से बक्सा किले तक होने वाली हेरिटेज वॉक के लिए विद्यार्थियों व शोधकर्ताओं का पंजीकरण खुला है।'],
            ],
            [
                'id' => 'n3',
                'date' => '2027-01-05',
                'category' => 'Archive',
                'pinned' => false,
                't' => ['Digital Museum Audio Guide Updated in Bengali & Hindi', 'বাংলা ও হিন্দিতে ডিজিটাল মিউজিয়াম অডিও গাইড হালনাগাদ', 'बांग्ला और हिन्दी में डिजिटल संग्रहालय ऑडियो गाइड अद्यतन'],
                'b' => ['All archival articles in the Publications section now support browser-based Bengali, Hindi, and English audio narration.', 'প্রকাশনা বিভাগের সব প্রবন্ধ এখন বাংলা, হিন্দি ও ইংরেজি অডিও পাঠ সমর্থন করে।', 'प्रकाशन अनुभाग के सभी लेख अब बांग्ला, हिन्दी और अंग्रेज़ी ऑडियो वाचन का समर्थन करते हैं।'],
            ],
        ],
        'customSections' => [],
        'blogs' => [
            [
                'id' => 'b1',
                'title' => 'Preserving the Wooden Bridges & Rail Heritage of Dooars',
                'author' => 'AHS Editorial Desk',
                'date' => '2026-12-10',
                'category' => 'Heritage',
                'media' => '',
                'mediaType' => 'image',
                'photographer' => 'Alipurduar Heritage Society',
                'content' => [
                    'Across the Dooars, old meter-gauge alignments, timber culverts, and station buildings tell the story of how tea, timber, and people moved across North Bengal.',
                    'Our documentation team is recording surviving architectural details and oral histories from retired railway staff before they fade from memory.'
                ],
            ],
        ],
        'members' => [
            [
                'id' => 'm_cp1',
                'name' => 'Smreeta Subba, WBCS (Exe.)',
                'designation' => 'Sub-Divisional Officer, Alipurduar',
                'group' => 'chief_patron',
                'tenure' => 'November 2026 – Present',
                'bio' => 'Sub-Divisional Officer of Alipurduar serving as Chief Patron of Alipurduar Heritage Society.',
                'photo' => '',
                'photographer' => 'Alipurduar Heritage Society',
            ],
            [
                'id' => 'm_cp2',
                'name' => 'Richard Lepcha, WBCS (Exe.)',
                'designation' => 'Sub-Divisional Officer, Alipurduar',
                'group' => 'chief_patron',
                'tenure' => 'March 2026 to November 2026',
                'bio' => 'Served as Sub-Divisional Officer of Alipurduar and Chief Patron of Alipurduar Heritage Society.',
                'photo' => '',
                'photographer' => 'Alipurduar Heritage Society',
            ],
            [
                'id' => 'm_cp3',
                'name' => 'Debabrata Roy, WBCS (Exe.)',
                'designation' => 'Former Sub-Divisional Officer, Alipurduar · Founding Chief Patron',
                'group' => 'chief_patron',
                'tenure' => '1st May 2025 to March 2026',
                'bio' => 'Former Sub-Divisional Officer of Alipurduar, founding member and founding Chief Patron of the Society.',
                'photo' => '',
                'photographer' => 'Alipurduar Heritage Society',
            ],
            [
                'id' => 'm_cp4',
                'name' => 'Professor Sarit Kumar Choudhuri',
                'designation' => 'Vice-Chancellor, Alipurduar University',
                'group' => 'chief_patron',
                'tenure' => 'Academic Chief Patron',
                'bio' => 'Vice-Chancellor of Alipurduar University and an eminent anthropologist guiding the Society.',
                'photo' => '',
                'photographer' => 'Alipurduar Heritage Society',
            ],
            [
                'id' => 'm_c1',
                'name' => 'Dr. Sulekha Pandit',
                'designation' => 'President (Acting)',
                'group' => 'committee',
                'tenure' => '2026 – 2027',
                'bio' => '',
                'photo' => '',
                'photographer' => 'Alipurduar Heritage Society',
            ],
            [
                'id' => 'm_c2',
                'name' => 'Anup Ranjan Dey',
                'designation' => 'Vice President',
                'group' => 'committee',
                'tenure' => '2026 – 2027',
                'bio' => '',
                'photo' => '',
                'photographer' => 'Alipurduar Heritage Society',
            ],
            [
                'id' => 'm_c3',
                'name' => 'Dr. Subhamay Dutta',
                'designation' => 'Secretary',
                'group' => 'committee',
                'tenure' => '2026 – 2027',
                'bio' => 'Founding Secretary (initiated AHS in 2024)',
                'photo' => '',
                'photographer' => 'Alipurduar Heritage Society',
            ],
            [
                'id' => 'm_c4',
                'name' => 'Dr. Debasish Dey',
                'designation' => 'Assistant Secretary',
                'group' => 'committee',
                'tenure' => '2026 – 2027',
                'bio' => '',
                'photo' => '',
                'photographer' => 'Alipurduar Heritage Society',
            ],
            [
                'id' => 'm_c5',
                'name' => 'Dr. Arijit Saha',
                'designation' => 'Treasurer',
                'group' => 'committee',
                'tenure' => '2026 – 2027',
                'bio' => '',
                'photo' => '',
                'photographer' => 'Alipurduar Heritage Society',
            ],
            [
                'id' => 'm_c6',
                'name' => 'Bipul Oraon',
                'designation' => 'Treasurer',
                'group' => 'committee',
                'tenure' => '2026 – 2027',
                'bio' => '',
                'photo' => '',
                'photographer' => 'Alipurduar Heritage Society',
            ],
        ],
        'associates' => [],
        'mous' => [
            [
                'id' => 'mou1',
                'title' => 'Academic & Archival Heritage Documentation Agreement',
                'partner' => 'Regional Historical & Educational Institutions',
                'date' => '2026-11-15',
                'status' => 'Active MOU',
                'summary' => 'Collaborative Memorandum of Understanding for joint field surveys, student heritage walks, and digital preservation of Dooars records.',
                'media' => '',
                'photographer' => 'Alipurduar Heritage Society',
            ],
        ],
        'pubLinks' => [
            [
                'id' => 'pl1',
                'title' => 'Directorate of Archaeology and Museums – West Bengal',
                'source' => 'Govt. of West Bengal (ICAD)',
                'url' => 'https://icad.wb.gov.in/directorates/archaeology.php',
                'summary' => 'Official state portal for archaeological heritage, protected monuments, and museum collections.',
            ],
            [
                'id' => 'pl2',
                'title' => 'West Bengal Heritage Commission – Official Portal',
                'source' => 'West Bengal Heritage Commission',
                'url' => 'https://wbhc.in/',
                'summary' => 'State heritage registry, notifications, and conservation guidelines.',
            ],
        ],
        'communities' => [
            [
                'id' => 'comm1',
                't' => ['Toto', 'টোটো', 'तोतो'],
                'desc' => ['Indigenous community of Totopara near the Bhutan border, recognized as a Particularly Vulnerable Tribal Group.', 'ভুটান সীমান্তের কাছে টোটোপাড়ায় বসবাসকারী ভারতের অন্যতম ক্ষুদ্র আদিবাসী সম্প্রদায়।', 'भूटान सीमा के पास तोतोपाड़ा में रहने वाला प्रमुख जनजातीय समुदाय।'],
                'media' => '',
                'mediaType' => 'image',
                'photographer' => 'Alipurduar Heritage Society',
                'placeId' => 'totopara',
                'pdf' => '',
            ],
            [
                'id' => 'comm2',
                't' => ['Mech', 'মেচ', 'मेच'],
                'desc' => ['Bodo-Kachari indigenous community historically settled across the forest edges and river valleys of the Dooars.', 'ডুয়ার্সের বনাঞ্চল ও নদী উপত্যকায় ঐতিহাসিকভাবে বসবাসকারী বোড়ো-কাছাড়ি জনগোষ্ঠী।', 'डुआर्स के वन क्षेत्रों और नदी घाटियों में ऐतिहासिक रूप से बसा बोडो-कछारी समुदाय।'],
                'media' => '',
                'mediaType' => 'image',
                'photographer' => 'Alipurduar Heritage Society',
                'placeId' => '',
                'pdf' => '',
            ],
            [
                'id' => 'comm3',
                't' => ['Rajbanshi', 'রাজবংশী', 'राजबंशी'],
                'desc' => ['Indigenous community of North Bengal and the Dooars celebrated for Bhawaiya folk songs, agrarian traditions, and regional heritage.', 'উত্তরবঙ্গ ও ডুয়ার্সের ভূমিপুত্র জনগোষ্ঠী; ভাওয়াইয়া সংগীত ও লোকঐতিহ্যের ধারক।', 'उत्तर बंगाल और डुआर्स का मूल समुदाय, जो भवाईया लोकगीतों और समृद्ध सांस्कृतिक परंपराओं के लिए प्रसिद्ध है।'],
                'media' => '',
                'mediaType' => 'image',
                'photographer' => 'Alipurduar Heritage Society',
                'placeId' => '',
                'pdf' => '',
            ],
            [
                'id' => 'comm4',
                't' => ['Santhal', 'সাঁওতাল', 'संथाल'],
                'desc' => ['Vibrant community across the Dooars tea belt preserving Sohrai wall art, Karam festivities, and rich oral heritage.', 'ডুয়ার্সের চা-বাগান অঞ্চলে সহরাই শিল্প, করম উৎসব ও সমৃদ্ধ মৌখিক ঐতিহ্যের ধারক জনগোষ্ঠী।', 'डुआर्स के चाय बागान क्षेत्र में सोहराई कला, करम उत्सव और समृद्ध मौखिक परंपराओं को संजोए हुए समुदाय।'],
                'media' => '',
                'mediaType' => 'image',
                'photographer' => 'Alipurduar Heritage Society',
                'placeId' => '',
                'pdf' => '',
            ],
        ],
        'oralHistory' => [
            [
                'id' => 'oral1',
                't' => ['Railway families', 'রেল পরিবারের কথা', 'रेल परिवारों की बातें'],
                'narrator' => 'Alipurduar Junction Elders',
                'place' => 'Alipurduar Junction',
                'year' => '1950s–1980s',
                'desc' => ['Personal recollections of locomotive drivers, station masters, and railway colony families who shaped Alipurduar Junction.', 'আলিপুরদুয়ার জংশন গড়ে তোলা রেল চালক, স্টেশন মাস্টার ও রেল কলোনির পরিবারের স্মৃতিকথা।', 'अलीपुरद्वार जंक्शन को आकार देने वाले रेल चालकों, स्टेशन मास्टरों और रेल कॉलोनी के परिवारों की यादें।'],
                'media' => '', 'mediaType' => 'image', 'audio' => '', 'pdf' => '', 'photographer' => 'Alipurduar Heritage Society',
            ],
            [
                'id' => 'oral2',
                't' => ['Tea garden workers', 'চা-শ্রমিকের কথা', 'चाय श्रमिकों की बातें'],
                'narrator' => 'Dooars Tea Estate Voices',
                'place' => 'Kalchini & Madarihat Tea Belt',
                'year' => '1940s–1970s',
                'desc' => ['Spoken memories of Santhal, Oraon, Munda, and Nepali families working across historic Dooars tea estates.', 'ডুয়ার্সের ঐতিহাসিক চা-বাগানের সাঁওতাল, ওরাওঁ, মুন্ডা ও নেপালি পরিবারের জীবন-অভিজ্ঞতা ও স্মৃতিকথা।', 'ऐतिहासिक डुआर्स चाय बागानों में काम करने वाले संथाल, उराँव, मुंडा और नेपाली परिवारों की मौखिक स्मृतियाँ।'],
                'media' => '', 'mediaType' => 'image', 'audio' => '', 'pdf' => '', 'photographer' => 'Alipurduar Heritage Society',
            ],
            [
                'id' => 'oral3',
                't' => ['Border traders', 'সীমান্ত ব্যবসায়ী', 'सीमा व्यापारी'],
                'narrator' => 'Buxa & Jaigaon Trade Archive',
                'place' => 'Buxa Duar & Jaigaon',
                'year' => 'Pre-1960s',
                'desc' => ['Accounts of cross-foothill trade routes connecting Alipurduar, Buxa, and Bhutan through generations.', 'আলিপুরদুয়ার, বক্সা ও ভুটানের মধ্যকার ঐতিহাসিক সীমান্ত বাণিজ্য পথের স্মৃতি ও বিবরণ।', 'अलीपुरद्वार, बक्सा और भूटान को जोड़ने वाले पारंपरिक सीमा व्यापार मार्गों के संस्मरण।'],
                'media' => '', 'mediaType' => 'image', 'audio' => '', 'pdf' => '', 'photographer' => 'Alipurduar Heritage Society',
            ],
        ],
        'contacts' => [],
    ];
}

function ensure_dirs(): void {
    if (!is_dir(AHS_DATA_DIR)) {
        mkdir(AHS_DATA_DIR, 0755, true);
    }
    if (!is_dir(AHS_UPLOAD_DIR)) {
        mkdir(AHS_UPLOAD_DIR, 0755, true);
    }
}

function load_site_data(): array {
    ensure_dirs();
    $def = get_default_state();
    $decoded = null;
    $mysql = get_mysql_pdo();
    if ($mysql) {
        try {
            $row = $mysql->query("SELECT payload FROM ahs_database WHERE id = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            if ($row && !empty($row['payload'])) {
                $tmp = json_decode((string)$row['payload'], true);
                if (is_array($tmp)) {
                    $decoded = $tmp;
                }
            }
        } catch (Throwable $e) {
            // Fallback to JSON file
        }
    }
    if (!is_array($decoded) && file_exists(AHS_DATA_FILE)) {
        $raw = file_get_contents(AHS_DATA_FILE);
        $tmp = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($tmp)) {
            $decoded = $tmp;
        }
    }
    if (!is_array($decoded)) {
        save_site_data($def);
        return $def;
    }
    $decoded['settings'] = array_merge($def['settings'], $decoded['settings'] ?? []);
    $decoded['sections'] = array_merge($def['sections'], $decoded['sections'] ?? []);
    return array_merge($def, $decoded);
}

function save_site_data(array $data): bool {
    ensure_dirs();
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }
    $ok = file_put_contents(AHS_DATA_FILE, $json, LOCK_EX) !== false;
    $mysql = get_mysql_pdo();
    if ($mysql) {
        try {
            sync_state_to_mysql($mysql, $data, $json);
            $ok = true;
        } catch (Throwable $e) {
            // Keep JSON result
        }
    }
    return $ok;
}

function public_site_data(array $data): array {
    $copy = $data;
    unset($copy['settings']['adminPass']);
    return $copy;
}

function is_admin(): bool {
    if (empty($_SESSION['ahs_admin'])) {
        return false;
    }
    $now = time();
    $loginAt = (int)($_SESSION['ahs_login_at'] ?? 0);
    $lastAct = (int)($_SESSION['ahs_last_act'] ?? 0);
    if (!$loginAt || ($now - $loginAt) > AHS_SESSION_TTL || !$lastAct || ($now - $lastAct) > AHS_IDLE_TTL) {
        unset($_SESSION['ahs_admin'], $_SESSION['ahs_login_at'], $_SESSION['ahs_last_act']);
        return false;
    }
    return true;
}

function admin_session_meta(): ?array {
    if (!is_admin()) {
        return null;
    }
    $loginAt = (int)$_SESSION['ahs_login_at'];
    return [
        'sessionExpiresAt' => ($loginAt + AHS_SESSION_TTL) * 1000,
        'sessionMaxMs'     => AHS_SESSION_TTL * 1000,
        'idleTimeoutMs'    => AHS_IDLE_TTL * 1000,
    ];
}
