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
        'mkv' => 'video/x-matroska', 'pdf' => 'application/pdf',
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
                'Preserving the History, Heritage and Collective Memory of Alipurduar',
                'আলিপুরদুয়ারের ইতিহাস, ঐতিহ্য ও সম্মিলিত স্মৃতির সংরক্ষণ',
                'अलीपुरद्वार के इतिहास, विरासत और सामूहिक स्मृति का संरक्षण',
            ],
            'about' => [
                'Founded in 2018, the Society documents, protects and shares the heritage of the Dooars: its forts, railways, forests, tea gardens and the people who shaped them.',
                '২০১৮ সালে প্রতিষ্ঠিত এই সংস্থা ডুয়ার্সের দুর্গ, রেলপথ, বন, চা-বাগান ও মানুষের ঐতিহ্য নথিভুক্ত, সংরক্ষণ ও প্রচার করে।',
                '2018 में स्थापित यह संस्था डुआर्स की विरासत — किले, रेलमार्ग, जंगल, चाय बागान और उनसे जुड़े लोगों — का दस्तावेज़ीकरण, संरक्षण और प्रसार करती है।',
            ],
            'footerMotto' => 'Our Heritage | Our Responsibility | Our Future',
            'copyright' => '© 2026 Alipurduar Heritage Society',
            'contactEmail' => 'archive@alipurduarheritage.org',
            'contactPhone' => '+91 3564 250 100',
            'contactAddress' => 'Alipurduar Junction, West Bengal 736123',
            'defaultLang' => 0,
            'theme' => 'auto',
            'chronologyStyle' => 'vertical',
            'watermarkEnabled' => true,
            'defaultPhotographer' => 'Alipurduar Heritage Society',
            'adminPass' => 'admin2026',
        ],
        'sections' => [
            'hero' => true,
            'stats' => true,
            'about' => true,
            'work' => true,
            'museum' => true,
            'notices' => true,
            'blogs' => true,
            'members' => true,
            'mou' => true,
            'news' => true,
            'pubs' => true,
            'gallery' => true,
            'reviews' => true,
            'contact' => true,
        ],
        'places' => [
            [
                'id' => 'buxatr', 'f' => 'Buxa_Tiger_Reserve_forest_2014.jpg', 'z' => 'al', 'c' => 'n', 's' => 3, 'll' => [26.74, 89.56], 'hero' => true, 'gal' => true,
                'n' => ['Buxa Tiger Reserve', 'বক্সা ব্যাঘ্র প্রকল্প', 'बक्सा टाइगर रिज़र्व'],
                'i' => ['Forested Himalayan foothills on the Bhutan border, home to tigers, elephants and many birds.', 'ভুটান সীমান্তের হিমালয়-পাদদেশের অরণ্য; বাঘ, হাতি ও বহু পাখির আবাস।', 'भूटान सीमा पर हिमालय की तलहटी का वन; बाघ, हाथी और कई पक्षियों का घर।'],
            ],
            [
                'id' => 'buxafort', 'f' => 'Buxa_Fort%2C_Alipurduar.jpg', 'z' => 'al', 'c' => 'h', 's' => 0, 'll' => [26.7967, 89.5878], 'a' => 0, 'hero' => true, 'gal' => true,
                'n' => ['Buxa Fort', 'বক্সা দুর্গ', 'बक्सा किला'],
                'i' => ['Hill fort inside Buxa Tiger Reserve, later a colonial detention camp.', 'বক্সা ব্যাঘ্র প্রকল্পের ভেতরের শৈল-দুর্গ, পরে ঔপনিবেশিক বন্দিশিবির।', 'बक्सा टाइगर रिज़र्व के भीतर पहाड़ी किला, बाद में औपनिवेशिक बंदी शिविर।'],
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
        ],
        'articles' => [
            [
                't' => ['Buxa Fort: Gateway, Garrison, Prison', 'বক্সা দুর্গ: প্রবেশদ্বার, ছাউনি, কারাগার', 'बक्सा किला: प्रवेशद्वार, छावनी, कारागार'],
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
            ['t' => ['Heritage walk at the old station', 'পুরনো স্টেশনে হেরিটেজ ওয়াক', 'पुराने स्टेशन पर हेरिटेज वॉक'], 'd' => '12 Nov 2026', 's' => ['Guided morning walk exploring Alipurduar Junction\'s colonial railway architecture.', 'আলিপুরদুয়ার জংশনের ঐতিহাসিক রেল স্থাপত্য নিয়ে প্রভাতী হেরিটেজ ভ্রমণ।', 'अलीपुरद्वार जंक्शन की ऐतिहासिक रेल वास्तुकला पर निर्देशित भ्रमण।']],
            ['t' => ['Call for family photographs', 'পারিবারিক ছবির আহ্বান', 'पारिवारिक तस्वीरों का आह्वान'], 'd' => '03 Dec 2026', 's' => ['Contribute pre-1980 family and town photographs to our community digital archive.', '১৯৮০-র আগের পারিবারিক ও শহরের ছবি আমাদের ডিজিটাল সংগ্রহে দান করুন।', '1980 से पहले की पारिवारिक व नगर की तस्वीरें हमारे डिजिटल अभिलेखागार में साझा करें।']],
            ['t' => ['Oral history workshop', 'মৌখিক ইতিহাস কর্মশালা', 'मौखिक इतिहास कार्यशाला'], 'd' => '20 Jan 2027', 's' => ['Training volunteers to record elder memories across tea gardens and forest villages.', 'চা-বাগান ও বনগ্রামের প্রবীণদের স্মৃতিকথা সংরক্ষণে স্বেচ্ছাসেবক প্রশিক্ষণ।', 'चाय बागानों और वन ग्रामों के बुजुर्गों की यादें सहेजने हेतु कार्यशाला।']],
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
                'id' => 'm1',
                'name' => 'Sri / Dr. Chief Patron Name',
                'designation' => 'Chief Patron',
                'group' => 'chief_patron',
                'bio' => 'Guiding the Alipurduar Heritage Society in preserving the historical and cultural legacy of the Dooars.',
                'photo' => '',
                'photographer' => 'Alipurduar Heritage Society',
            ],
            [
                'id' => 'm2',
                'name' => 'Distinguished Member Name',
                'designation' => 'Distinguished Member · Historian',
                'group' => 'distinguished',
                'bio' => 'Contributing archival research, community outreach, and historical documentation across Alipurduar district.',
                'photo' => '',
                'photographer' => 'Alipurduar Heritage Society',
            ],
        ],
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
