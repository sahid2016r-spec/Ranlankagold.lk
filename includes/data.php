<?php
function rl_delete_invoice(int $invoiceId): bool {
    try {
        $db = rl_db();
        if (!$db || $invoiceId <= 0) {
            // Error suppressed for backend use
            return false;
        }
        if (function_exists('rl_admin_is_head_office') && !rl_admin_is_head_office() && !rl_invoice_by_id($invoiceId)) {
            return false;
        }
        $sql = 'DELETE FROM invoices WHERE id = :id';
        $params = ['id' => $invoiceId];
        if (function_exists('rl_admin_is_head_office') && !rl_admin_is_head_office()) {
            $sql .= ' AND COALESCE(branch_slug, "head-office") = :branch_slug';
            $params['branch_slug'] = rl_admin_branch_slug();
        }
        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
    } catch (Throwable $e) {
        // Suppress all errors
        // Error suppressed for backend use
        return false;
    }
}



function rl_config(): array
{
    static $config;

    if ($config === null) {
        $config = require __DIR__ . '/../config.php';
    }

    return $config;
}

function rl_db(): ?PDO
{
    static $pdo = false;

    if ($pdo !== false) {
        return $pdo;
    }

    $config = rl_config();
    $db = $config['db'];

    try {
        $pdo = new PDO(
            sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $db['host'],
                $db['port'],
                $db['name'],
                $db['charset']
            ),
            $db['user'],
            $db['pass'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
        $pdo->exec("SET time_zone = '+05:30'");
    } catch (Throwable $exception) {
        if (function_exists('rl_log_error')) {
            rl_log_error('Database connection error: ' . $exception->getMessage());
        }
        $pdo = null;
    }

    return $pdo;
}

function rl_db_ready(): bool
{
    return rl_db() instanceof PDO;
}

function rl_h(?string $value): string
{
    $value = preg_replace('/\b(?:RanLanka|Ranlanka)\b/', 'Ran Lanka', (string) $value) ?: (string) $value;
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function rl_default_site_settings(): array
{
    return [
        'business_name' => 'Ran Lanka',
        'phone_primary' => '0114 544 644',
        'phone_secondary' => '0114 544 644',
        'whatsapp_number' => '94712714714',
        'whatsapp_channel_url' => '',
        'email' => 'info@ranlanka.lk',
        'address' => '123 Bauddhaloka Mawatha, Colombo 04',
        'office_hours' => '8.30 am to 5.00 pm',
        'map_embed_html' => '',
        'facebook_url' => '#',
        'instagram_url' => '#',
        'youtube_url' => '#',
        'footer_text' => 'Trusted gold buying and selling service in Sri Lanka with secure, transparent, and customer-friendly support.',
        'canonical_url' => 'https://ranlankagold.lk',
        'robots_content' => 'index,follow',
        'seo_default_title' => 'Ran Lanka | Trusted Gold Buying & Selling',
        'seo_default_description' => 'Trusted gold buying and selling service in Sri Lanka with secure and transparent support.',
        'seo_index_title' => 'Gold Buy Colombo | Sell Gold for Best Rates | Ran Lanka',
        'seo_index_description' => 'Sell your gold with confidence through fair pricing, free testing, quick payment, and professional support.',
        'seo_contact_title' => 'Contact Us | Ran Lanka',
        'seo_contact_description' => 'Contact Ran Lanka for gold buying support, valuation guidance, and trusted customer service.',
        'seo_gold_title' => 'Gold Price Today in Sri Lanka | Ran Lanka',
        'seo_gold_description' => 'Check today\'s updated gold prices in Sri Lanka for 18KT, 21KT, 22KT and 24KT rates.',
        'gold_rate_mode' => 'manual',
        'gold_rate_auto_interval_minutes' => '15',
        'gold_rate_auto_last_sync' => '',
        'gold_rate_auto_last_error' => '',
        'gold_rate_auto_source' => 'ranlankagoldbuyer.com',
    ];
}

function rl_default_gold_rates(): array
{
    return [
        18 => ['karat' => 18, 'buying_rate' => 292500, 'selling_rate' => 300000, 'updated_at' => null],
        21 => ['karat' => 21, 'buying_rate' => 341250, 'selling_rate' => 350000, 'updated_at' => null],
        22 => ['karat' => 22, 'buying_rate' => 357500, 'selling_rate' => 366667, 'updated_at' => null],
        24 => ['karat' => 24, 'buying_rate' => 390000, 'selling_rate' => 400000, 'updated_at' => null],
    ];
}

function rl_default_silver_rates(): array
{
    return [
        '999' => ['grade' => '999', 'label' => 'Fine Silver (999)', 'buying_rate' => 11500, 'selling_rate' => 12500],
        '925' => ['grade' => '925', 'label' => 'Sterling Silver (925)', 'buying_rate' => 9800, 'selling_rate' => 10800],
        '800' => ['grade' => '800', 'label' => 'Standard Silver (800)', 'buying_rate' => 8200, 'selling_rate' => 9200],
    ];
}

function rl_default_hot_deals(): array
{
    return [
        [
            'id' => 1,
            'title' => '22KT Jewellery Flash Offer',
            'short_description' => 'Limited-time jewellery deal. Reserve now before the timer ends.',
            'image_path' => 'assets/images/about/about-home.jpg',
            'point_one' => 'Certified quality finish',
            'point_two' => 'Limited deal stock',
            'point_three' => 'Branch pickup support',
            'whatsapp_message' => 'Hi Ran Lanka, I am interested in your hot deal jewellery. Please share details.',
            'end_at' => '2026-05-01 23:59:59',
            'is_active' => 1,
            'sort_order' => 1,
        ],
        [
            'id' => 2,
            'title' => '24KT Gold Coins - Premium Grade',
            'short_description' => 'Authentic gold coins at exclusive pricing. Invest now with confidence.',
            'image_path' => 'assets/images/about/about-home.jpg',
            'point_one' => '100% authentic certification',
            'point_two' => 'Instant valuation service',
            'point_three' => 'Free secure storage option',
            'whatsapp_message' => 'Hi Ran Lanka, I am interested in your hot deal gold coins. Please share details.',
            'end_at' => '2026-05-01 23:59:59',
            'is_active' => 1,
            'sort_order' => 2,
        ],
        [
            'id' => 3,
            'title' => 'Luxury Watch Trade-In Special',
            'short_description' => 'Premium watches evaluated fairly. Trade in or sell with ease.',
            'image_path' => 'assets/images/about/about-home.jpg',
            'point_one' => 'Expert watch appraisal',
            'point_two' => 'Best market value guaranteed',
            'point_three' => 'Fast settlement process',
            'whatsapp_message' => 'Hi Ran Lanka, I am interested in your luxury watch deal. Please share details.',
            'end_at' => '2026-05-01 23:59:59',
            'is_active' => 1,
            'sort_order' => 3,
        ],
    ];
}

function rl_default_reviews(): array
{
    return [
        [
            'id' => 1,
            'reviewer_name' => 'Customer 1',
            'review_title' => 'â˜…â˜…â˜…â˜…â˜…',
            'review_text' => 'Very professional service and fair gold price. Highly recommended.',
            'rating' => 5,
            'is_visible' => 1,
            'sort_order' => 1,
        ],
        [
            'id' => 2,
            'reviewer_name' => 'Customer 2',
            'review_title' => 'â˜…â˜…â˜…â˜…â˜…',
            'review_text' => 'Friendly team and quick payment process. Very clean service.',
            'rating' => 5,
            'is_visible' => 1,
            'sort_order' => 2,
        ],
        [
            'id' => 3,
            'reviewer_name' => 'Customer 3',
            'review_title' => 'â˜…â˜…â˜…â˜…â˜…',
            'review_text' => 'Transparent valuation and trusted support from start to finish.',
            'rating' => 5,
            'is_visible' => 1,
            'sort_order' => 3,
        ],
    ];
}

function rl_default_sold_ticker_items(): array
{
    return [
        [
            'id' => 1,
            'item_name' => '22KT Bridal Necklace',
            'status_text' => 'SOLD OUT',
            'image_path' => 'assets/images/certificates/1.png',
            'is_active' => 1,
            'sort_order' => 1,
        ],
        [
            'id' => 2,
            'item_name' => 'Gold Coin 8g',
            'status_text' => '18 PCS SOLD',
            'image_path' => 'assets/images/certificates/2.png',
            'is_active' => 1,
            'sort_order' => 2,
        ],
        [
            'id' => 3,
            'item_name' => '916 Gold Ring Collection',
            'status_text' => 'ONLY 3 LEFT',
            'image_path' => 'assets/images/certificates/3.png',
            'is_active' => 1,
            'sort_order' => 3,
        ],
        [
            'id' => 4,
            'item_name' => '24KT Gold Bar 10g',
            'status_text' => 'SOLD OUT',
            'image_path' => 'assets/images/certificates/4.png',
            'is_active' => 1,
            'sort_order' => 4,
        ],
        [
            'id' => 5,
            'item_name' => 'Limited Festival Offer',
            'status_text' => '42 PCS SOLD',
            'image_path' => 'assets/images/logo/ranlanka-gold-wide-logo.png',
            'is_active' => 1,
            'sort_order' => 5,
        ],
    ];
}

function rl_site_settings(): array
{
    $settings = rl_default_site_settings();
    $db = rl_db();

    if (!$db) {
        return $settings;
    }

    rl_fix_canonical_domain_setting();

    $rows = $db->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll();
    foreach ($rows as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }

    // Keep the public branch and head-office telephone consistent even when
    // an older value remains in the production settings table.
    $settings['phone_primary'] = '0114 544 644';
    $settings['phone_secondary'] = '0114 544 644';

    return $settings;
}

function rl_fix_canonical_domain_setting(): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $db = rl_db();
    if (!$db) {
        return;
    }

    try {
        $stmt = $db->prepare(
            'INSERT INTO site_settings (setting_key, setting_value)
             VALUES (:setting_key, :setting_value)
             ON DUPLICATE KEY UPDATE
               setting_value = CASE
                 WHEN setting_value = ""
                   OR setting_value LIKE "%ranlanka.lk%"
                   OR setting_value LIKE "%ranlankagold.com%"
                 THEN VALUES(setting_value)
                 ELSE setting_value
               END'
        );
        $stmt->execute([
            'setting_key' => 'canonical_url',
            'setting_value' => 'https://ranlankagold.lk',
        ]);
    } catch (Throwable $exception) {
        if (function_exists('rl_log_error')) {
            rl_log_error('Canonical domain fix error: ' . $exception->getMessage());
        }
    }
}

function rl_gold_rates(): array
{
    $rates = rl_default_gold_rates();
    $db = rl_db();

    if (!$db) {
        return $rates;
    }

    rl_maybe_sync_gold_rates();

    $rows = $db->query('SELECT karat, buying_rate, selling_rate, updated_at FROM gold_rates ORDER BY karat ASC')->fetchAll();
    foreach ($rows as $row) {
        $karat = (int) $row['karat'];
        $rates[$karat] = [
            'karat' => $karat,
            'buying_rate' => (float) $row['buying_rate'],
            'selling_rate' => (float) $row['selling_rate'],
            'updated_at' => $row['updated_at'] ?? null,
        ];
    }

    ksort($rates);
    return $rates;
}

function rl_latest_gold_rate_updated_at(): ?string
{
    $db = rl_db();
    if (!$db) {
        return null;
    }

    try {
        $updatedAt = $db->query('SELECT MAX(updated_at) AS updated_at FROM gold_rates')->fetchColumn();
    } catch (Throwable $exception) {
        if (function_exists('rl_log_error')) {
            rl_log_error('Latest gold rate date error: ' . $exception->getMessage());
        }
        return null;
    }

    $updatedAt = trim((string) $updatedAt);
    return $updatedAt !== '' ? $updatedAt : null;
}

function rl_ensure_silver_rate_tables(): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }

    $db->exec(
        'CREATE TABLE IF NOT EXISTS silver_rates (
          grade VARCHAR(20) NOT NULL PRIMARY KEY,
          label VARCHAR(120) NOT NULL,
          buying_rate DECIMAL(12,2) NOT NULL,
          selling_rate DECIMAL(12,2) NOT NULL,
          updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )'
    );

    $db->exec(
        'CREATE TABLE IF NOT EXISTS silver_rate_history (
          id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          invoice_id BIGINT UNSIGNED NULL,
          grade VARCHAR(20) NOT NULL,
          label VARCHAR(120) NOT NULL,
          buying_rate DECIMAL(12,2) NOT NULL,
          selling_rate DECIMAL(12,2) NOT NULL,
          changed_by_admin_id INT NULL,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          INDEX idx_srh_grade_date (grade, created_at)
        )'
    );
}

function rl_silver_rates(): array
{
    $rates = rl_default_silver_rates();
    $db = rl_db();

    if (!$db) {
        return $rates;
    }

    rl_ensure_silver_rate_tables();

    $rows = $db->query('SELECT grade, label, buying_rate, selling_rate FROM silver_rates ORDER BY grade DESC')->fetchAll();
    foreach ($rows as $row) {
        $grade = (string) $row['grade'];
        $rates[$grade] = [
            'grade' => $grade,
            'label' => (string) $row['label'],
            'buying_rate' => (float) $row['buying_rate'],
            'selling_rate' => (float) $row['selling_rate'],
        ];
    }

    krsort($rates, SORT_NATURAL);
    return $rates;
}

function rl_active_deals(): array
{
    $defaults = rl_default_hot_deals();
    $db = rl_db();

    if (!$db) {
        return $defaults;
    }

        $rows = $db->query(
                'SELECT * FROM deals
                 WHERE is_active = 1
                     AND (publish_at IS NULL OR publish_at <= NOW())
                     AND (unpublish_at IS NULL OR unpublish_at >= NOW())
                 ORDER BY sort_order ASC, id ASC'
        )->fetchAll();
    return $rows ?: [];
}

function rl_all_deals(): array
{
    $db = rl_db();
    if (!$db) {
        return rl_default_hot_deals();
    }

    $rows = $db->query('SELECT * FROM deals ORDER BY sort_order ASC, id ASC')->fetchAll();
    return $rows ?: [];
}

function rl_reviews(?int $limit = null, bool $visibleOnly = false): array
{
    $defaults = rl_default_reviews();
    $db = rl_db();

    if (!$db) {
        return $limit ? array_slice($defaults, 0, $limit) : $defaults;
    }

    $sql = 'SELECT * FROM reviews';
    if ($visibleOnly) {
        $sql .= ' WHERE is_visible = 1';
    }
    $sql .= ' ORDER BY sort_order ASC, id ASC';
    if ($limit) {
        $sql .= ' LIMIT ' . (int) $limit;
    }

    $rows = $db->query($sql)->fetchAll();
    if ($rows) {
        $rows = array_values(array_filter($rows, static function (array $row): bool {
            $path = trim((string) ($row['image_path'] ?? ''));
            if ($path === '') {
                return false;
            }
            if (preg_match('#^https?://#i', $path)) {
                return true;
            }
            return is_file(__DIR__ . '/../' . ltrim(str_replace('\\', '/', $path), '/'));
        }));
        if ($rows) {
            return $rows;
        }
    }

    $visibleDefaults = $visibleOnly
        ? array_values(array_filter($defaults, static function (array $row): bool {
            return !empty($row['is_visible']);
        }))
        : $defaults;

    return $limit ? array_slice($visibleDefaults, 0, $limit) : $visibleDefaults;
}

function rl_reviews_page_public(int $page = 1, int $perPage = 12): array
{
    $db = rl_db();
    $page = max(1, $page);
    $perPage = max(3, min(48, $perPage));
    $offset = ($page - 1) * $perPage;

    if (!$db) {
        $defaults = array_values(array_filter(rl_default_reviews(), static function (array $row): bool {
            $name = trim((string) ($row['reviewer_name'] ?? ''));
            return !empty($row['is_visible']) && !preg_match('/^Customer\s*\d*$/i', $name);
        }));

        return [
            'items' => array_slice($defaults, $offset, $perPage),
            'total' => count($defaults),
            'page' => $page,
            'perPage' => $perPage,
        ];
    }

    $publicReviewWhere = "is_visible = 1 AND reviewer_name NOT REGEXP '^Customer[[:space:]]*[0-9]*$'";
    $countStmt = $db->query('SELECT COUNT(*) FROM reviews WHERE ' . $publicReviewWhere);
    $total = (int) $countStmt->fetchColumn();

    $stmt = $db->prepare('SELECT * FROM reviews WHERE ' . $publicReviewWhere . ' ORDER BY sort_order ASC, id ASC LIMIT :limit OFFSET :offset');
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return [
        'items' => $stmt->fetchAll(),
        'total' => $total,
        'page' => $page,
        'perPage' => $perPage,
    ];
}

function rl_contact_messages(): array
{
    $result = rl_contact_messages_page('', 'all', 1, 1000);
    return $result['items'];
}

function rl_contact_messages_page(string $search = '', string $status = 'all', int $page = 1, int $perPage = 20): array
{
    $db = rl_db();
    if (!$db) {
        return ['items' => [], 'total' => 0, 'page' => 1, 'perPage' => $perPage];
    }

    $conditions = [];
    $params = [];

    if ($status === 'pending') {
        $conditions[] = 'is_reviewed = 0 AND is_archived = 0';
    } elseif ($status === 'reviewed') {
        $conditions[] = 'is_reviewed = 1 AND is_archived = 0';
    } elseif ($status === 'archived') {
        $conditions[] = 'is_archived = 1';
    }

    $search = trim($search);
    if ($search !== '') {
        $conditions[] = '(full_name LIKE :search OR email LIKE :search OR phone LIKE :search OR subject LIKE :search OR message LIKE :search)';
        $params['search'] = '%' . $search . '%';
    }

    $whereSql = $conditions ? (' WHERE ' . implode(' AND ', $conditions)) : '';

    $countStmt = $db->prepare('SELECT COUNT(*) FROM contact_messages' . $whereSql);
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $perPage = max(5, min(100, $perPage));
    $page = max(1, $page);
    $offset = ($page - 1) * $perPage;

    $listStmt = $db->prepare('SELECT * FROM contact_messages' . $whereSql . ' ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset');
    foreach ($params as $name => $value) {
        $listStmt->bindValue(':' . $name, $value, PDO::PARAM_STR);
    }
    $listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $listStmt->execute();

    return [
        'items' => $listStmt->fetchAll(),
        'total' => $total,
        'page' => $page,
        'perPage' => $perPage,
    ];
}

function rl_whatsapp_link(string $number, string $message = ''): string
{
    $channelUrl = trim(rl_setting('whatsapp_channel_url', ''));
    if ($channelUrl !== '') {
        return $channelUrl;
    }

    $digits = preg_replace('/\D+/', '', $number);
    $url = 'https://wa.me/' . $digits;

    if ($message !== '') {
        $url .= '?text=' . rawurlencode($message);
    }

    return $url;
}

function rl_tel_link(string $phone): string
{
    return 'tel:' . preg_replace('/\s+/', '', $phone);
}

function rl_currency(float $value): string
{
    return 'LKR ' . number_format($value, 0);
}

function rl_rating_stars(int $rating): string
{
    $rating = max(1, min(5, $rating));
    return str_repeat('â˜…', $rating);
}

function rl_map_embed_html(string $rawInput, string $fallbackQuery = 'Ran Lanka Gem and Jewellery, Sri Lanka'): string
{
    $input = trim($rawInput);

    if ($input === '') {
        $embedQuery = trim($fallbackQuery) !== '' ? trim($fallbackQuery) : 'Ran Lanka Gem and Jewellery, Sri Lanka';
        $src = 'https://www.google.com/maps?q=' . rawurlencode($embedQuery) . '&z=16&output=embed';
        return '<iframe title="Ran Lanka Location Map" src="' . rl_h($src) . '" loading="lazy" referrerpolicy="no-referrer-when-downgrade" style="width:100%;height:100%;border:0;display:block" allowfullscreen></iframe>';
    }

    if (stripos($input, '<iframe') !== false) {
        // If admin pasted iframe HTML, extract src and normalize it.
        // Non-embed Google URLs inside iframes are blocked by Google headers.
        $iframeSrc = '';

        if (preg_match('/src\s*=\s*["\']([^"\']+)["\']/i', $input, $srcMatch)) {
            $iframeSrc = html_entity_decode(trim((string) $srcMatch[1]), ENT_QUOTES);
        } elseif (preg_match('/src\s*=\s*([^\s>]+)/i', $input, $srcMatch)) {
            $iframeSrc = html_entity_decode(trim((string) $srcMatch[1], "\"'"), ENT_QUOTES);
        }

        if ($iframeSrc !== '') {
            if ($iframeSrc !== '' && filter_var($iframeSrc, FILTER_VALIDATE_URL)) {
                $iframeParsed = parse_url($iframeSrc);
                $iframeHost = strtolower((string) ($iframeParsed['host'] ?? ''));
                $iframePath = (string) ($iframeParsed['path'] ?? '');
                parse_str((string) ($iframeParsed['query'] ?? ''), $iframeParams);

                $isGoogleHost = strpos($iframeHost, 'google.') !== false || strpos($iframeHost, 'maps.app.goo.gl') !== false;
                $isAlreadyEmbed = strpos($iframePath, '/maps/embed') !== false || isset($iframeParams['output']) && (string) $iframeParams['output'] === 'embed';

                if ($isGoogleHost && $isAlreadyEmbed) {
                    return '<iframe title="Ran Lanka Location Map" src="' . rl_h($iframeSrc) . '" loading="lazy" referrerpolicy="no-referrer-when-downgrade" style="width:100%;height:100%;border:0;display:block" allowfullscreen></iframe>';
                }

                $input = $iframeSrc;
            }
        }
    }

    $query = $input;

    if (filter_var($input, FILTER_VALIDATE_URL)) {
        $parsed = parse_url($input);
        $host = strtolower((string) ($parsed['host'] ?? ''));
        $path = (string) ($parsed['path'] ?? '');
        parse_str((string) ($parsed['query'] ?? ''), $params);

        $candidate = '';

        if (isset($params['q']) && trim((string) $params['q']) !== '') {
            $candidate = (string) $params['q'];
        }

        if ($candidate === '' && isset($params['query']) && trim((string) $params['query']) !== '') {
            $candidate = (string) $params['query'];
        }

        if ($candidate === '' && preg_match('~@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)~', $path, $coordMatch)) {
            $candidate = $coordMatch[1] . ',' . $coordMatch[2];
        }

        if ($candidate === '' && strpos($path, '/place/') !== false) {
            $placePart = explode('/place/', $path, 2)[1] ?? '';
            $placePart = explode('/', $placePart, 2)[0];
            $candidate = str_replace('+', ' ', urldecode($placePart));
        }

        if ($candidate !== '') {
            $query = trim($candidate);
        } elseif (strpos($host, 'google.') !== false || strpos($host, 'maps.app.goo.gl') !== false) {
            // If a Google Maps URL cannot be parsed to a place/query, use the default query.
            $query = $fallbackQuery;
        }
    }

    $src = 'https://www.google.com/maps?q=' . rawurlencode($query) . '&z=16&output=embed';
    return '<iframe title="Ran Lanka Location Map" src="' . rl_h($src) . '" loading="lazy" referrerpolicy="no-referrer-when-downgrade" style="width:100%;height:100%;border:0;display:block" allowfullscreen></iframe>';
}

function rl_save_settings(array $values): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    $statement = $db->prepare(
        'INSERT INTO site_settings (setting_key, setting_value) VALUES (:setting_key, :setting_value)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );

    foreach ($values as $key => $value) {
        $statement->execute([
            'setting_key' => $key,
            'setting_value' => trim((string) $value),
        ]);
    }
}

function rl_ensure_rate_history_table(): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }

    $db->exec(
        'CREATE TABLE IF NOT EXISTS gold_rate_history (
          id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          karat TINYINT UNSIGNED NOT NULL,
          buying_rate DECIMAL(12,2) NOT NULL,
          selling_rate DECIMAL(12,2) NOT NULL,
          changed_by_admin_id INT NULL,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          INDEX idx_grh_karat_date (karat, created_at)
        )'
    );
}

function rl_save_gold_rates(array $rates): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    rl_ensure_rate_history_table();

    $user = $_SESSION['rl_admin_user'] ?? null;
    $adminId = is_array($user) && !empty($user['id']) ? (int) $user['id'] : null;

    $statement = $db->prepare(
        'INSERT INTO gold_rates (karat, buying_rate, selling_rate, updated_at)
         VALUES (:karat, :buying_rate, :selling_rate, NOW())
         ON DUPLICATE KEY UPDATE buying_rate = VALUES(buying_rate), selling_rate = VALUES(selling_rate), updated_at = NOW()'
    );

    $histStmt = $db->prepare(
        'INSERT INTO gold_rate_history (karat, buying_rate, selling_rate, changed_by_admin_id)
         VALUES (:karat, :buying_rate, :selling_rate, :admin_id)'
    );

    foreach ($rates as $rate) {
        $statement->execute([
            'karat' => (int) $rate['karat'],
            'buying_rate' => (float) $rate['buying_rate'],
            'selling_rate' => (float) $rate['selling_rate'],
        ]);
        $histStmt->execute([
            'karat' => (int) $rate['karat'],
            'buying_rate' => (float) $rate['buying_rate'],
            'selling_rate' => (float) $rate['selling_rate'],
            'admin_id' => $adminId,
        ]);
    }
}

function rl_save_silver_rates(array $rates): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    rl_ensure_silver_rate_tables();

    $user = $_SESSION['rl_admin_user'] ?? null;
    $adminId = is_array($user) && !empty($user['id']) ? (int) $user['id'] : null;

    $statement = $db->prepare(
        'INSERT INTO silver_rates (grade, label, buying_rate, selling_rate, updated_at)
         VALUES (:grade, :label, :buying_rate, :selling_rate, NOW())
         ON DUPLICATE KEY UPDATE label = VALUES(label), buying_rate = VALUES(buying_rate), selling_rate = VALUES(selling_rate), updated_at = NOW()'
    );

    $histStmt = $db->prepare(
        'INSERT INTO silver_rate_history (grade, label, buying_rate, selling_rate, changed_by_admin_id)
         VALUES (:grade, :label, :buying_rate, :selling_rate, :admin_id)'
    );

    foreach ($rates as $rate) {
        $grade = trim((string) ($rate['grade'] ?? ''));
        if ($grade === '') {
            continue;
        }

        $label = trim((string) ($rate['label'] ?? $grade));

        $statement->execute([
            'grade' => $grade,
            'label' => $label,
            'buying_rate' => (float) ($rate['buying_rate'] ?? 0),
            'selling_rate' => (float) ($rate['selling_rate'] ?? 0),
        ]);

        $histStmt->execute([
            'grade' => $grade,
            'label' => $label,
            'buying_rate' => (float) ($rate['buying_rate'] ?? 0),
            'selling_rate' => (float) ($rate['selling_rate'] ?? 0),
            'admin_id' => $adminId,
        ]);
    }
}

function rl_gold_rate_history(int $limit = 60): array
{
    $db = rl_db();
    if (!$db) {
        return [];
    }

    rl_ensure_rate_history_table();

    $stmt = $db->prepare(
        'SELECT h.*, u.username
         FROM gold_rate_history h
         LEFT JOIN admin_users u ON u.id = h.changed_by_admin_id
         ORDER BY h.created_at DESC, h.id DESC
         LIMIT :limit'
    );
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function rl_silver_rate_history(int $limit = 60): array
{
    $db = rl_db();
    if (!$db) {
        return [];
    }

    rl_ensure_silver_rate_tables();

    $stmt = $db->prepare(
        'SELECT h.*, u.username
         FROM silver_rate_history h
         LEFT JOIN admin_users u ON u.id = h.changed_by_admin_id
         ORDER BY h.created_at DESC, h.id DESC
         LIMIT :limit'
    );
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function rl_handle_upload(string $fieldName, string $uploadKey = 'deals', string $filePrefix = 'deal'): ?string
{
    if (empty($_FILES[$fieldName]['name'])) {
        return null;
    }

    // Check for upload errors
    if (!isset($_FILES[$fieldName]['error'])) {
        throw new RuntimeException('Upload error: Field not found in request.');
    }

    $error = (int) $_FILES[$fieldName]['error'];
    if ($error !== UPLOAD_ERR_OK) {
        $errorMessages = [
            UPLOAD_ERR_INI_SIZE => 'Uploaded file exceeds the server maximum file size limit.',
            UPLOAD_ERR_FORM_SIZE => 'Uploaded file exceeds the form maximum file size limit.',
            UPLOAD_ERR_PARTIAL => 'Uploaded file was only partially uploaded.',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server temporary upload folder is missing.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write uploaded file to server disk.',
            UPLOAD_ERR_EXTENSION => 'File upload stopped by a PHP extension.',
        ];
        $msg = $errorMessages[$error] ?? 'Unknown upload error code ' . $error;
        throw new RuntimeException($msg);
    }

    if (!is_uploaded_file($_FILES[$fieldName]['tmp_name'])) {
        throw new RuntimeException('Image upload failed: File is not a valid uploaded file.');
    }

    $extension = strtolower(pathinfo($_FILES[$fieldName]['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($extension, $allowed, true)) {
        throw new RuntimeException('Only JPG, PNG, WEBP, and GIF files are allowed.');
    }

    $config = rl_config();
    $relativeDir = trim((string) ($config['uploads'][$uploadKey] ?? $config['uploads']['deals']), '/\\');
    $absoluteDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDir);

    if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0777, true) && !is_dir($absoluteDir)) {
        throw new RuntimeException('Upload folder could not be created. Check server permissions.');
    }

    $safePrefix = preg_replace('/[^a-z0-9_-]/i', '', $filePrefix) ?: 'upload';
    $fileName = $safePrefix . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $extension;
    $absolutePath = $absoluteDir . DIRECTORY_SEPARATOR . $fileName;

    if (!move_uploaded_file($_FILES[$fieldName]['tmp_name'], $absolutePath)) {
        throw new RuntimeException('Uploaded image could not be saved to disk. Check folder permissions.');
    }

    return $relativeDir . '/' . $fileName;
}

function rl_list_media_files(): array
{
    $config = rl_config();
    $relativeDir = trim($config['uploads']['deals'], '/\\');
    $absoluteDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDir);

    $files = [];
    if (!is_dir($absoluteDir)) {
        return $files;
    }

    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    foreach (glob($absoluteDir . DIRECTORY_SEPARATOR . '*') as $path) {
        if (!is_file($path)) {
            continue;
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) {
            continue;
        }
        $fileName = basename($path);
        $files[] = [
            'file_name' => $fileName,
            'relative_path' => $relativeDir . '/' . $fileName,
            'file_size' => filesize($path),
            'modified_at' => date('Y-m-d H:i:s', filemtime($path)),
        ];
    }

    usort($files, static function (array $a, array $b): int { return strcmp($b['modified_at'], $a['modified_at']); });
    return $files;
}

function rl_delete_uploaded_file(?string $relativePath): void
{
    if (!$relativePath) {
        return;
    }

    $allowedUploadRoots = [
        'uploads/deals/',
        'uploads/ticker/',
    ];
    $isManagedUpload = false;
    foreach ($allowedUploadRoots as $root) {
        if (strpos($relativePath, $root) === 0) {
            $isManagedUpload = true;
            break;
        }
    }

    if (!$isManagedUpload) {
        return;
    }

    $absolutePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
    if (is_file($absolutePath)) {
        @unlink($absolutePath);
    }
}

function rl_save_deal(array $data): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    // Validate required fields
    $title = trim((string) ($data['title'] ?? ''));
    $shortDesc = trim((string) ($data['short_description'] ?? ''));
    $imagePath = trim((string) ($data['image_path'] ?? ''));
    $pointOne = trim((string) ($data['point_one'] ?? ''));
    $pointTwo = trim((string) ($data['point_two'] ?? ''));
    $pointThree = trim((string) ($data['point_three'] ?? ''));
    $waMessage = trim((string) ($data['whatsapp_message'] ?? ''));

    if (!$title) throw new RuntimeException('Deal title is required.');
    if (!$shortDesc) throw new RuntimeException('Short description is required.');
    if (!$pointOne || !$pointTwo || !$pointThree) throw new RuntimeException('All three deal points are required.');
    if (!$waMessage) throw new RuntimeException('WhatsApp message is required.');
    
    // For new deals, image is required. For updates, image can be empty (keeps existing).
    $isUpdate = !empty($data['id']);
    if (!$imagePath && !$isUpdate) {
        throw new RuntimeException('Deal image is required for new deals.');
    }

    $payload = [
        'title' => $title,
        'short_description' => $shortDesc,
        'image_path' => $imagePath,
        'point_one' => $pointOne,
        'point_two' => $pointTwo,
        'point_three' => $pointThree,
        'whatsapp_message' => $waMessage,
        'end_at' => $data['end_at'] ?: null,
        'publish_at' => $data['publish_at'] ?: null,
        'unpublish_at' => $data['unpublish_at'] ?: null,
        'is_active' => !empty($data['is_active']) ? 1 : 0,
        'sort_order' => (int) ($data['sort_order'] ?? 0),
    ];

    if ($isUpdate) {
        $payload['id'] = (int) $data['id'];
        $statement = $db->prepare(
            'UPDATE deals
             SET title = :title, short_description = :short_description, image_path = :image_path,
                 point_one = :point_one, point_two = :point_two, point_three = :point_three,
                 whatsapp_message = :whatsapp_message, end_at = :end_at, publish_at = :publish_at, unpublish_at = :unpublish_at, is_active = :is_active,
                 sort_order = :sort_order
             WHERE id = :id'
        );
        if (!$statement->execute($payload)) {
            throw new RuntimeException('Failed to update deal: ' . implode(', ', $statement->errorInfo() ?: []));
        }
        return;
    }

    $statement = $db->prepare(
        'INSERT INTO deals
            (title, short_description, image_path, point_one, point_two, point_three, whatsapp_message, end_at, publish_at, unpublish_at, is_active, sort_order)
         VALUES
            (:title, :short_description, :image_path, :point_one, :point_two, :point_three, :whatsapp_message, :end_at, :publish_at, :unpublish_at, :is_active, :sort_order)'
    );
    if (!$statement->execute($payload)) {
        throw new RuntimeException('Failed to insert deal: ' . implode(', ', $statement->errorInfo() ?: []));
    }
}

function rl_delete_deal(int $dealId): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    $imageStmt = $db->prepare('SELECT image_path FROM deals WHERE id = :id LIMIT 1');
    $imageStmt->execute(['id' => $dealId]);
    $imagePath = $imageStmt->fetchColumn();

    $statement = $db->prepare('DELETE FROM deals WHERE id = :id');
    $statement->execute(['id' => $dealId]);

    if ($statement->rowCount() > 0) {
        rl_delete_uploaded_file($imagePath ? (string) $imagePath : null);
    }
}

function rl_ensure_sold_ticker_table(): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }

    $db->exec(
        'CREATE TABLE IF NOT EXISTS sold_ticker_items (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          item_name VARCHAR(191) NOT NULL,
          status_text VARCHAR(120) NOT NULL,
          image_path VARCHAR(255) NOT NULL DEFAULT "",
          is_active TINYINT UNSIGNED NOT NULL DEFAULT 1,
          sort_order INT NOT NULL DEFAULT 0,
          sold_at TIMESTAMP NULL DEFAULT NULL,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )'
    );

    $columns = $db->query('SHOW COLUMNS FROM sold_ticker_items')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('sold_at', $columns, true)) {
        $db->exec('ALTER TABLE sold_ticker_items ADD sold_at TIMESTAMP NULL DEFAULT NULL AFTER sort_order');
        $db->exec(
            "UPDATE sold_ticker_items
             SET sold_at = updated_at
             WHERE UPPER(status_text) REGEXP '(^|[^A-Z])SOLD([^A-Z]|$)'"
        );
    }
}

function rl_sold_ticker_status_is_sold(string $statusText): bool
{
    return preg_match('/\bsold(?:\s*out)?\b/i', $statusText) === 1;
}

function rl_seed_sold_ticker_defaults(): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }

    rl_ensure_sold_ticker_table();

    $seeded = rl_setting('sold_ticker_defaults_seeded', '0');
    if ($seeded === '1') {
        return;
    }

    $count = (int) $db->query('SELECT COUNT(*) FROM sold_ticker_items')->fetchColumn();
    if ($count > 0) {
        rl_save_settings(['sold_ticker_defaults_seeded' => '1']);
        return;
    }

    $statement = $db->prepare(
        'INSERT INTO sold_ticker_items (item_name, status_text, image_path, is_active, sort_order)
         VALUES (:item_name, :status_text, :image_path, :is_active, :sort_order)'
    );

    foreach (rl_default_sold_ticker_items() as $item) {
        $statement->execute([
            'item_name' => (string) $item['item_name'],
            'status_text' => (string) $item['status_text'],
            'image_path' => (string) $item['image_path'],
            'is_active' => !empty($item['is_active']) ? 1 : 0,
            'sort_order' => (int) $item['sort_order'],
        ]);
    }

    rl_save_settings(['sold_ticker_defaults_seeded' => '1']);
}

function rl_sold_ticker_items(bool $activeOnly = true): array
{
    $defaults = rl_default_sold_ticker_items();
    $db = rl_db();

    if (!$db) {
        return $activeOnly
            ? array_values(array_filter($defaults, static function (array $row): bool {
                return !empty($row['is_active']);
            }))
            : $defaults;
    }

    rl_ensure_sold_ticker_table();
    rl_seed_sold_ticker_defaults();

    $sql = 'SELECT * FROM sold_ticker_items';
    if ($activeOnly) {
        $sql .= ' WHERE is_active = 1
                  AND (sold_at IS NULL OR sold_at > DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 24 HOUR))';
    }
    $sql .= ' ORDER BY sort_order ASC, id ASC';

    $rows = $db->query($sql)->fetchAll();
    if ($rows) {
        return $rows;
    }

    return $activeOnly
        ? array_values(array_filter($defaults, static function (array $row): bool {
            return !empty($row['is_active']);
        }))
        : $defaults;
}

function rl_save_sold_ticker_item(array $data): int
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    rl_ensure_sold_ticker_table();

    $payload = [
        'item_name' => trim((string) ($data['item_name'] ?? '')),
        'status_text' => trim((string) ($data['status_text'] ?? '')),
        'image_path' => trim((string) ($data['image_path'] ?? '')),
        'is_active' => !empty($data['is_active']) ? 1 : 0,
        'sort_order' => (int) ($data['sort_order'] ?? 0),
    ];

    if ($payload['item_name'] === '') {
        throw new RuntimeException('Item name is required.');
    }

    if ($payload['status_text'] === '') {
        throw new RuntimeException('Status text is required.');
    }

    if (!empty($data['id'])) {
        $payload['id'] = (int) $data['id'];
        $currentStatement = $db->prepare('SELECT status_text, sold_at FROM sold_ticker_items WHERE id = :id LIMIT 1');
        $currentStatement->execute(['id' => $payload['id']]);
        $currentItem = $currentStatement->fetch();
        if (!$currentItem) {
            throw new RuntimeException('Ticker item was not found. Refresh the page and try again.');
        }

        $newStatusIsSold = rl_sold_ticker_status_is_sold($payload['status_text']);
        $oldStatusIsSold = rl_sold_ticker_status_is_sold((string) ($currentItem['status_text'] ?? ''));
        $payload['sold_at'] = $newStatusIsSold
            ? ($oldStatusIsSold && !empty($currentItem['sold_at']) ? (string) $currentItem['sold_at'] : date('Y-m-d H:i:s'))
            : null;
        $statement = $db->prepare(
            'UPDATE sold_ticker_items
             SET item_name = :item_name, status_text = :status_text, image_path = :image_path,
                 is_active = :is_active, sort_order = :sort_order, sold_at = :sold_at
             WHERE id = :id'
        );
        $statement->execute($payload);
        if ($statement->rowCount() === 0) {
            $existsStmt = $db->prepare('SELECT COUNT(*) FROM sold_ticker_items WHERE id = :id');
            $existsStmt->execute(['id' => (int) $data['id']]);
            if ((int) $existsStmt->fetchColumn() === 0) {
                throw new RuntimeException('Ticker item was not found. Refresh the page and try again.');
            }
        }
        return (int) $data['id'];
    }

    $statement = $db->prepare(
        'INSERT INTO sold_ticker_items (item_name, status_text, image_path, is_active, sort_order, sold_at)
         VALUES (:item_name, :status_text, :image_path, :is_active, :sort_order, :sold_at)'
    );
    $payload['sold_at'] = rl_sold_ticker_status_is_sold($payload['status_text']) ? date('Y-m-d H:i:s') : null;
    $statement->execute($payload);
    return (int) $db->lastInsertId();
}

function rl_delete_sold_ticker_item(int $itemId): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    if ($itemId <= 0) {
        throw new RuntimeException('Ticker item was not found. Refresh the page and try again.');
    }

    rl_ensure_sold_ticker_table();

    $imageStmt = $db->prepare('SELECT image_path FROM sold_ticker_items WHERE id = :id LIMIT 1');
    $imageStmt->execute(['id' => $itemId]);
    $imagePath = $imageStmt->fetchColumn();

    $statement = $db->prepare('DELETE FROM sold_ticker_items WHERE id = :id');
    $statement->execute(['id' => $itemId]);

    if ($statement->rowCount() === 0) {
        throw new RuntimeException('Ticker item was not found. Refresh the page and try again.');
    }

    rl_delete_uploaded_file($imagePath ? (string) $imagePath : null);
}

function rl_set_review_visibility(int $reviewId, int $isVisible): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    $statement = $db->prepare('UPDATE reviews SET is_visible = :is_visible WHERE id = :id');
    $statement->execute(['id' => $reviewId, 'is_visible' => $isVisible ? 1 : 0]);
}

function rl_save_review(array $data): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    $payload = [
        'reviewer_name' => trim((string) ($data['reviewer_name'] ?? '')),
        'review_title' => trim((string) ($data['review_title'] ?? '')),
        'review_text' => trim((string) ($data['review_text'] ?? '')),
        'rating' => max(1, min(5, (int) ($data['rating'] ?? 5))),
        'is_visible' => !empty($data['is_visible']) ? 1 : 0,
        'sort_order' => (int) ($data['sort_order'] ?? 0),
    ];

    if (!empty($data['id'])) {
        $payload['id'] = (int) $data['id'];
        $statement = $db->prepare(
            'UPDATE reviews
             SET reviewer_name = :reviewer_name, review_title = :review_title, review_text = :review_text,
                 rating = :rating, is_visible = :is_visible, sort_order = :sort_order
             WHERE id = :id'
        );
        $statement->execute($payload);
        return;
    }

    $statement = $db->prepare(
        'INSERT INTO reviews (reviewer_name, review_title, review_text, rating, is_visible, sort_order)
         VALUES (:reviewer_name, :review_title, :review_text, :rating, :is_visible, :sort_order)'
    );
    $statement->execute($payload);
}

function rl_delete_review(int $reviewId): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    $statement = $db->prepare('DELETE FROM reviews WHERE id = :id');
    $statement->execute(['id' => $reviewId]);
}

function rl_save_contact_message(array $data): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    $statement = $db->prepare(
        'INSERT INTO contact_messages (full_name, phone, email, subject, message)
         VALUES (:full_name, :phone, :email, :subject, :message)'
    );

    $statement->execute([
        'full_name' => trim((string) ($data['full_name'] ?? '')),
        'phone' => trim((string) ($data['phone'] ?? '')),
        'email' => trim((string) ($data['email'] ?? '')),
        'subject' => trim((string) ($data['subject'] ?? '')),
        'message' => trim((string) ($data['message'] ?? '')),
    ]);
}

function rl_ensure_customer_inquiry_table(): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }

    $db->exec(
        'CREATE TABLE IF NOT EXISTS customer_inquiries (
          id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          inquiry_code VARCHAR(24) NOT NULL UNIQUE,
          full_name VARCHAR(150) NOT NULL,
          phone VARCHAR(80) NOT NULL,
          email VARCHAR(150) NOT NULL,
          service_type VARCHAR(120) NOT NULL DEFAULT "General Inquiry",
          branch_name VARCHAR(120) NOT NULL DEFAULT "Not specified",
          item_summary VARCHAR(255) NOT NULL DEFAULT "",
          status_label VARCHAR(40) NOT NULL DEFAULT "received",
          admin_note TEXT NULL,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          INDEX idx_customer_inquiries_phone (phone),
          INDEX idx_customer_inquiries_created (created_at)
        )'
    );
}

function rl_generate_inquiry_code(): string
{
    return 'RL-' . strtoupper(bin2hex(random_bytes(4)));
}

function rl_create_customer_inquiry(array $data): string
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    rl_ensure_customer_inquiry_table();

    $fullName = trim((string) ($data['full_name'] ?? ''));
    $phone = trim((string) ($data['phone'] ?? ''));
    $email = trim((string) ($data['email'] ?? ''));
    $serviceType = trim((string) ($data['service_type'] ?? 'General Inquiry'));
    $branchName = trim((string) ($data['branch_name'] ?? 'Not specified'));
    $itemSummary = trim((string) ($data['item_summary'] ?? ''));

    if ($fullName === '' || $phone === '' || $email === '') {
        throw new RuntimeException('Full name, phone, and email are required.');
    }

    $statement = $db->prepare(
        'INSERT INTO customer_inquiries
          (inquiry_code, full_name, phone, email, service_type, branch_name, item_summary, status_label)
         VALUES
          (:inquiry_code, :full_name, :phone, :email, :service_type, :branch_name, :item_summary, "received")'
    );

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $code = rl_generate_inquiry_code();
        try {
            $statement->execute([
                'inquiry_code' => $code,
                'full_name' => $fullName,
                'phone' => $phone,
                'email' => $email,
                'service_type' => $serviceType,
                'branch_name' => $branchName,
                'item_summary' => $itemSummary,
            ]);

            return $code;
        } catch (Throwable $exception) {
            if (strpos(strtolower($exception->getMessage()), 'duplicate') === false) {
                throw $exception;
            }
        }
    }

    throw new RuntimeException('Could not generate a unique inquiry code.');
}

function rl_customer_inquiry_by_code(string $inquiryCode): ?array
{
    $db = rl_db();
    if (!$db) {
        return null;
    }

    rl_ensure_customer_inquiry_table();

    $statement = $db->prepare('SELECT * FROM customer_inquiries WHERE inquiry_code = :inquiry_code LIMIT 1');
    $statement->execute(['inquiry_code' => strtoupper(trim($inquiryCode))]);
    $row = $statement->fetch();

    return $row ?: null;
}

function rl_customer_inquiries_page(string $search = '', string $status = 'all', int $page = 1, int $perPage = 20): array
{
    $db = rl_db();
    if (!$db) {
        return ['items' => [], 'total' => 0, 'page' => 1, 'perPage' => $perPage];
    }

    rl_ensure_customer_inquiry_table();

    $conditions = [];
    $params = [];
    if ($status !== 'all' && $status !== '') {
        $conditions[] = 'status_label = :status_label';
        $params['status_label'] = $status;
    }

    $search = trim($search);
    if ($search !== '') {
        $conditions[] = '(inquiry_code LIKE :search OR full_name LIKE :search OR phone LIKE :search OR email LIKE :search OR branch_name LIKE :search)';
        $params['search'] = '%' . $search . '%';
    }

    $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';

    $countStmt = $db->prepare('SELECT COUNT(*) FROM customer_inquiries' . $where);
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $perPage = max(5, min(100, $perPage));
    $page = max(1, $page);
    $offset = ($page - 1) * $perPage;

    $stmt = $db->prepare('SELECT * FROM customer_inquiries' . $where . ' ORDER BY updated_at DESC, id DESC LIMIT :limit OFFSET :offset');
    foreach ($params as $name => $value) {
        $stmt->bindValue(':' . $name, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return ['items' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'perPage' => $perPage];
}

function rl_update_customer_inquiry(int $inquiryId, string $statusLabel, string $adminNote = ''): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    rl_ensure_customer_inquiry_table();

    $allowed = ['received', 'in_review', 'awaiting_customer', 'valuation_ready', 'completed', 'closed'];
    if (!in_array($statusLabel, $allowed, true)) {
        $statusLabel = 'received';
    }

    $stmt = $db->prepare('UPDATE customer_inquiries SET status_label = :status_label, admin_note = :admin_note, updated_at = NOW() WHERE id = :id');
    $stmt->execute([
        'id' => $inquiryId,
        'status_label' => $statusLabel,
        'admin_note' => trim($adminNote),
    ]);
}

function rl_ensure_branch_feedback_table(): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }

    $db->exec(
        'CREATE TABLE IF NOT EXISTS branch_feedback_submissions (
          id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          branch_slug VARCHAR(120) NOT NULL,
          branch_name VARCHAR(150) NOT NULL,
          customer_name VARCHAR(150) NOT NULL,
          customer_phone VARCHAR(80) NOT NULL,
          customer_phone_alt VARCHAR(80) NULL,
          rating TINYINT UNSIGNED NOT NULL DEFAULT 5,
          feedback_text TEXT NOT NULL,
          is_reviewed TINYINT(1) NOT NULL DEFAULT 0,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          INDEX idx_branch_feedback_slug (branch_slug),
          INDEX idx_branch_feedback_created (created_at)
        )'
    );
}

function rl_save_branch_feedback(array $data): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    rl_ensure_branch_feedback_table();

    $branchSlug = trim((string) ($data['branch_slug'] ?? ''));
    $branchName = trim((string) ($data['branch_name'] ?? ''));
    $customerName = trim((string) ($data['customer_name'] ?? ''));
    $customerPhone = trim((string) ($data['customer_phone'] ?? ''));
    $feedbackText = trim((string) ($data['feedback_text'] ?? ''));
    $rating = max(1, min(5, (int) ($data['rating'] ?? 5)));

    if ($branchSlug === '' || $branchName === '' || $customerName === '' || $customerPhone === '' || $feedbackText === '') {
        throw new RuntimeException('All feedback fields are required.');
    }

    $statement = $db->prepare(
        'INSERT INTO branch_feedback_submissions
          (branch_slug, branch_name, customer_name, customer_phone, rating, feedback_text)
         VALUES
          (:branch_slug, :branch_name, :customer_name, :customer_phone, :rating, :feedback_text)'
    );

    $statement->execute([
        'branch_slug' => $branchSlug,
        'branch_name' => $branchName,
        'customer_name' => $customerName,
        'customer_phone' => $customerPhone,
        'rating' => $rating,
        'feedback_text' => $feedbackText,
    ]);
}

function rl_branch_feedback_page(string $branchSlug = '', string $reviewState = 'all', int $page = 1, int $perPage = 20): array
{
    $db = rl_db();
    if (!$db) {
        return ['items' => [], 'total' => 0, 'page' => 1, 'perPage' => $perPage];
    }

    rl_ensure_branch_feedback_table();

    $conditions = [];
    $params = [];
    if ($branchSlug !== '') {
        $conditions[] = 'branch_slug = :branch_slug';
        $params['branch_slug'] = $branchSlug;
    }
    if ($reviewState === 'reviewed') {
        $conditions[] = 'is_reviewed = 1';
    } elseif ($reviewState === 'pending') {
        $conditions[] = 'is_reviewed = 0';
    }

    $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';

    $countStmt = $db->prepare('SELECT COUNT(*) FROM branch_feedback_submissions' . $where);
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $perPage = max(5, min(100, $perPage));
    $page = max(1, $page);
    $offset = ($page - 1) * $perPage;

    $stmt = $db->prepare('SELECT * FROM branch_feedback_submissions' . $where . ' ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset');
    foreach ($params as $name => $value) {
        $stmt->bindValue(':' . $name, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return ['items' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'perPage' => $perPage];
}

function rl_branch_feedback_public(string $branchSlug, int $limit = 3): array
{
    $db = rl_db();
    if (!$db) {
        return [];
    }

    rl_ensure_branch_feedback_table();

    $stmt = $db->prepare(
        'SELECT *
         FROM branch_feedback_submissions
         WHERE branch_slug = :branch_slug AND is_reviewed = 1
         ORDER BY created_at DESC, id DESC
         LIMIT :limit'
    );
    $stmt->bindValue(':branch_slug', trim($branchSlug), PDO::PARAM_STR);
    $stmt->bindValue(':limit', max(1, min(12, $limit)), PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function rl_set_branch_feedback_reviewed(int $feedbackId, int $isReviewed): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    rl_ensure_branch_feedback_table();
    $stmt = $db->prepare('UPDATE branch_feedback_submissions SET is_reviewed = :is_reviewed WHERE id = :id');
    $stmt->execute(['id' => $feedbackId, 'is_reviewed' => $isReviewed ? 1 : 0]);
}

function rl_delete_branch_feedback(int $feedbackId): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    rl_ensure_branch_feedback_table();
    $stmt = $db->prepare('DELETE FROM branch_feedback_submissions WHERE id = :id');
    $stmt->execute(['id' => $feedbackId]);
}

function rl_mark_contact_message_reviewed(int $messageId): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    $statement = $db->prepare('UPDATE contact_messages SET is_reviewed = 1 WHERE id = :id');
    $statement->execute(['id' => $messageId]);
}

function rl_archive_contact_message(int $messageId): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    $statement = $db->prepare('UPDATE contact_messages SET is_archived = 1 WHERE id = :id');
    $statement->execute(['id' => $messageId]);
}

function rl_unarchive_contact_message(int $messageId): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    $statement = $db->prepare('UPDATE contact_messages SET is_archived = 0 WHERE id = :id');
    $statement->execute(['id' => $messageId]);
}

function rl_add_contact_reply_note(int $messageId, string $note): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    $statement = $db->prepare('UPDATE contact_messages SET admin_reply_note = :note, replied_at = NOW(), is_reviewed = 1 WHERE id = :id');
    $statement->execute([
        'id' => $messageId,
        'note' => trim($note),
    ]);
}

function rl_delete_contact_message(int $messageId): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    $statement = $db->prepare('DELETE FROM contact_messages WHERE id = :id');
    $statement->execute(['id' => $messageId]);
}

function rl_csrf_token(): string
{
    if (empty($_SESSION['rl_csrf_token'])) {
        $_SESSION['rl_csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['rl_csrf_token'];
}

function rl_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . rl_h(rl_csrf_token()) . '">';
}

function rl_csrf_verify_or_fail(): void
{
    $token = (string) ($_POST['csrf_token'] ?? '');
    $sessionToken = (string) ($_SESSION['rl_csrf_token'] ?? '');

    if ($token === '' || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
        throw new RuntimeException('Security token mismatch. Please refresh the page and try again.');
    }
}

function rl_csp_nonce(): string
{
    return (string) ($GLOBALS['rl_csp_nonce'] ?? '');
}

function rl_csp_nonce_attr(): string
{
    $nonce = rl_csp_nonce();
    if ($nonce === '') {
        return '';
    }

    return ' nonce="' . rl_h($nonce) . '"';
}

function rl_ip_in_cidr(string $ip, string $cidr): bool
{
    if (strpos($cidr, '/') === false) {
        return $ip === $cidr;
    }

    [$subnet, $prefix] = explode('/', $cidr, 2);
    $prefixLen = (int) $prefix;

    $ipBin = @inet_pton($ip);
    $subnetBin = @inet_pton($subnet);
    if ($ipBin === false || $subnetBin === false || strlen($ipBin) !== strlen($subnetBin)) {
        return false;
    }

    $maxBits = strlen($ipBin) * 8;
    if ($prefixLen < 0 || $prefixLen > $maxBits) {
        return false;
    }

    $fullBytes = intdiv($prefixLen, 8);
    $remainingBits = $prefixLen % 8;

    if ($fullBytes > 0 && substr($ipBin, 0, $fullBytes) !== substr($subnetBin, 0, $fullBytes)) {
        return false;
    }

    if ($remainingBits === 0) {
        return true;
    }

    $mask = ((0xFF << (8 - $remainingBits)) & 0xFF);
    return ((ord($ipBin[$fullBytes]) & $mask) === (ord($subnetBin[$fullBytes]) & $mask));
}

function rl_trusted_proxy_list(): array
{
    $config = rl_config();
    $value = $config['security']['trusted_proxies'] ?? [];
    if (is_string($value)) {
        $value = preg_split('/\s*,\s*/', $value, -1, PREG_SPLIT_NO_EMPTY);
    }

    if (!is_array($value)) {
        return [];
    }

    $trusted = [];
    foreach ($value as $item) {
        $candidate = trim((string) $item);
        if ($candidate !== '') {
            $trusted[] = $candidate;
        }
    }

    return $trusted;
}

function rl_is_trusted_proxy(string $ip): bool
{
    if ($ip === '') {
        return false;
    }

    foreach (rl_trusted_proxy_list() as $trusted) {
        if (rl_ip_in_cidr($ip, $trusted)) {
            return true;
        }
    }

    // Error suppressed for backend use
    return false;
}

function rl_client_ip(): string
{
    $remoteAddr = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    if ($remoteAddr === '') {
        $remoteAddr = '0.0.0.0';
    }

    if (!rl_is_trusted_proxy($remoteAddr)) {
        return $remoteAddr;
    }

    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
        foreach ($parts as $part) {
            $candidate = trim($part);
            if ($candidate !== '' && filter_var($candidate, FILTER_VALIDATE_IP)) {
                return $candidate;
            }
        }
    }

    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        $cfIp = trim((string) $_SERVER['HTTP_CF_CONNECTING_IP']);
        if ($cfIp !== '' && filter_var($cfIp, FILTER_VALIDATE_IP)) {
            return $cfIp;
        }
    }

    return $remoteAddr;
}

function rl_request_is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443'
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}


// Use the central error logger
if (!function_exists('rl_log_error')) {
    require_once __DIR__ . '/error_logger.php';
}

function rl_audit_log(string $action, string $entityType, int $entityId = 0, string $details = ''): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }

    $user = $_SESSION['rl_admin_user'] ?? null;
    $adminId = is_array($user) && !empty($user['id']) ? (int) $user['id'] : null;

    $statement = $db->prepare(
        'INSERT INTO admin_audit_logs (admin_user_id, action, entity_type, entity_id, details, ip_address)
         VALUES (:admin_user_id, :action, :entity_type, :entity_id, :details, :ip_address)'
    );

    $statement->execute([
        'admin_user_id' => $adminId,
        'action' => $action,
        'entity_type' => $entityType,
        'entity_id' => $entityId,
        'details' => $details,
        'ip_address' => rl_client_ip(),
    ]);
}

function rl_recent_audit_logs(int $limit = 100): array
{
    return rl_filtered_audit_logs('', '', '', '', $limit);
}

function rl_filtered_audit_logs(
    string $filterAction,
    string $filterAdmin,
    string $filterDateFrom,
    string $filterDateTo,
    int $limit = 100
): array {
    $db = rl_db();
    if (!$db) {
        return [];
    }

    $limit = max(1, min(500, $limit));
    $where = [];
    $params = [];

    if ($filterAction !== '') {
        $where[] = 'l.action LIKE :action';
        $params['action'] = '%' . $filterAction . '%';
    }
    if ($filterAdmin !== '') {
        $where[] = '(u.username LIKE :admin OR u.full_name LIKE :admin2)';
        $params['admin']  = '%' . $filterAdmin . '%';
        $params['admin2'] = '%' . $filterAdmin . '%';
    }
    if ($filterDateFrom !== '') {
        $where[] = 'l.created_at >= :date_from';
        $params['date_from'] = $filterDateFrom . ' 00:00:00';
    }
    if ($filterDateTo !== '') {
        $where[] = 'l.created_at <= :date_to';
        $params['date_to'] = $filterDateTo . ' 23:59:59';
    }

    $sql = 'SELECT l.*, u.username, u.full_name
            FROM admin_audit_logs l
            LEFT JOIN admin_users u ON u.id = l.admin_user_id';
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY l.created_at DESC, l.id DESC LIMIT :limit';

    $statement = $db->prepare($sql);
    $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
    foreach ($params as $key => $val) {
        $statement->bindValue(':' . $key, $val);
    }
    $statement->execute();

    return $statement->fetchAll();
}

function rl_read_log_tail(int $maxLines = 200): array
{
    $logFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'app.log';
    if (!is_file($logFile)) {
        return [];
    }

    $lines = @file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!$lines) {
        return [];
    }

    return array_slice($lines, -1 * max(1, $maxLines));
}

function rl_setting(string $key, string $fallback = ''): string
{
    $settings = rl_site_settings();
    if (array_key_exists($key, $settings)) {
        return (string) $settings[$key];
    }

    return $fallback;
}

function rl_current_page_filename(): string
{
    return basename((string) ($_SERVER['PHP_SELF'] ?? 'index.php')) ?: 'index.php';
}

function rl_current_page_slug(): string
{
    return preg_replace('/\.php$/', '', rl_current_page_filename()) ?: 'index';
}

function rl_absolute_url(string $path = ''): string
{
    $baseUrl = rtrim(rl_setting('canonical_url', 'https://ranlankagold.lk'), '/');
    $path = ltrim($path, '/');
    return $path === '' ? $baseUrl . '/' : $baseUrl . '/' . $path;
}

function rl_clean_public_path(string $path): string
{
    $path = trim(str_replace('\\', '/', $path));
    if ($path === '' || $path === 'index.php' || $path === 'index') {
        return '';
    }
    return preg_replace('/\.php$/i', '', ltrim($path, '/')) ?: '';
}

function rl_default_og_image_url(): string
{
    return rl_absolute_url('assets/images/logo/icon-512.png');
}

function rl_branch_label(?string $branchSlug): string
{
    $slug = trim((string) $branchSlug);
    if ($slug === '' || $slug === 'head-office') {
        return 'Head Office';
    }
    $branch = rl_branch_directory()[$slug] ?? null;
    return is_array($branch) ? (string) ($branch['name'] ?? $branch['area'] ?? $slug) : ucwords(str_replace('-', ' ', $slug));
}

function rl_ensure_branch_contact_settings_table(): void
{
    $db = rl_db();
    if (!$db) return;
    $db->exec('CREATE TABLE IF NOT EXISTS branch_contact_settings (
        branch_slug VARCHAR(120) NOT NULL PRIMARY KEY,
        address TEXT NULL,
        phone_primary VARCHAR(80) NULL,
        phone_secondary VARCHAR(80) NULL,
        whatsapp_number VARCHAR(80) NULL,
        email VARCHAR(190) NULL,
        office_hours VARCHAR(190) NULL,
        updated_by_admin_id BIGINT UNSIGNED NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}

function rl_branch_contact_settings(string $branchSlug = ''): array
{
    $branchSlug = trim($branchSlug);
    if ($branchSlug === '') {
        $branchSlug = function_exists('rl_admin_branch_slug') ? rl_admin_branch_slug() : 'head-office';
    }
    $site = rl_default_site_settings();
    $branch = $branchSlug !== 'head-office' ? (rl_branch_directory()[$branchSlug] ?? []) : [];
    $settings = [
        'branch_slug' => $branchSlug,
        'address' => (string) ($branch['address'] ?? $site['address']),
        'phone_primary' => (string) ($branch['telephone'] ?? $site['phone_primary']),
        'phone_secondary' => (string) ($site['phone_secondary'] ?? ''),
        'whatsapp_number' => (string) ($site['whatsapp_number'] ?? ''),
        'email' => (string) ($site['email'] ?? ''),
        'office_hours' => (string) ($branch['hours'] ?? $site['office_hours']),
    ];
    $db = rl_db();
    if (!$db) return $settings;
    rl_ensure_branch_contact_settings_table();
    $stmt = $db->prepare('SELECT * FROM branch_contact_settings WHERE branch_slug = :branch_slug LIMIT 1');
    $stmt->execute(['branch_slug' => $branchSlug]);
    $saved = $stmt->fetch(PDO::FETCH_ASSOC);
    if (is_array($saved)) {
        foreach (array_keys($settings) as $key) {
            if (array_key_exists($key, $saved) && $saved[$key] !== null && trim((string) $saved[$key]) !== '') {
                $settings[$key] = (string) $saved[$key];
            }
        }
    }
    return $settings;
}

function rl_save_branch_contact_settings(string $branchSlug, array $data): void
{
    $db = rl_db();
    if (!$db) throw new RuntimeException('Database connection is not available.');
    rl_ensure_branch_contact_settings_table();
    $admin = function_exists('rl_admin_user') ? rl_admin_user() : null;
    $stmt = $db->prepare('INSERT INTO branch_contact_settings
        (branch_slug, address, phone_primary, phone_secondary, whatsapp_number, email, office_hours, updated_by_admin_id)
        VALUES (:branch_slug, :address, :phone_primary, :phone_secondary, :whatsapp_number, :email, :office_hours, :updated_by_admin_id)
        ON DUPLICATE KEY UPDATE address=VALUES(address), phone_primary=VALUES(phone_primary), phone_secondary=VALUES(phone_secondary), whatsapp_number=VALUES(whatsapp_number), email=VALUES(email), office_hours=VALUES(office_hours), updated_by_admin_id=VALUES(updated_by_admin_id)');
    $stmt->execute([
        'branch_slug' => $branchSlug,
        'address' => trim((string) ($data['address'] ?? '')),
        'phone_primary' => trim((string) ($data['phone_primary'] ?? '')),
        'phone_secondary' => trim((string) ($data['phone_secondary'] ?? '')),
        'whatsapp_number' => trim((string) ($data['whatsapp_number'] ?? '')),
        'email' => trim((string) ($data['email'] ?? '')),
        'office_hours' => trim((string) ($data['office_hours'] ?? '')),
        'updated_by_admin_id' => is_array($admin) && !empty($admin['id']) ? (int) $admin['id'] : null,
    ]);
}

function rl_branch_directory(): array
{
    $branches = [
        'bambalapitiya-branch' => ['name' => 'Ran Lanka Gold Buyer Head Office', 'area' => 'Bambalapitiya', 'address' => '123 Bauddhaloka Mawatha, Colombo 04', 'telephone' => '0114 544 644', 'hours' => '8.30 am to 5.00 pm', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=123+Bauddhaloka+Mawatha+Colombo+04', 'latitude' => '6.896128', 'longitude' => '79.8569691', 'active' => true],
        'colpetty-branch' => ['name' => 'Ran Lanka Gold Buyer - Gold Buyers Near Colombo', 'area' => 'Ran Lanka Gold Buyer - Gold Buyers Near Colombo', 'address' => '366/1 Galle Road, Colombo 00300, Sri Lanka', 'telephone' => '+94 71 171 4714', 'hours' => 'Appointment recommended', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=366%2F1+Galle+Road+Colombo+00300+Ran+Lanka', 'latitude' => '6.9088', 'longitude' => '79.8503', 'active' => true],
        'kollupitiya-branch' => ['name' => 'Ran Lanka Gold Buyer - Gold Buyer Kollupitiya Branch', 'area' => 'Kollupitiya', 'address' => 'Galle Road, Kollupitiya, Colombo 03, Sri Lanka', 'telephone' => '0114 544 644', 'hours' => 'Monday to Friday: 9.00 am - 5.00 pm; Saturday: 9.00 am - 3.00 pm', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=Galle+Road+Kollupitiya+Colombo+03+Ran+Lanka', 'latitude' => '6.9115', 'longitude' => '79.8496', 'active' => true],
        'sea-street-branch' => ['name' => 'Ran Lanka Gold Buyer - Sea Street Branch', 'area' => 'Sea Street', 'address' => 'Sea Street, Pettah, Colombo 11, Sri Lanka', 'telephone' => '0114 544 644', 'hours' => 'Monday to Friday: 9.00 am - 5.00 pm; Saturday: 9.00 am - 3.00 pm', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=Sea+Street+Pettah+Colombo+11+Ran+Lanka', 'latitude' => '6.9367', 'longitude' => '79.8500', 'active' => true],
        'wellawatte-branch' => ['name' => 'Ran Lanka Gold Buyer Colombo 06', 'area' => 'Ran Lanka Gold Buyer Colombo 06', 'address' => '318 Galle Road, Bambalapitiya, Colombo, Sri Lanka', 'telephone' => '+94 77 554 4714', 'hours' => 'Appointment recommended', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=318+Galle+Road+Bambalapitiya+Ran+Lanka', 'latitude' => '6.8811135', 'longitude' => '79.8591468', 'active' => true],
        'dehiwala-branch' => ['name' => 'Ran Lanka Gold Buyer (Old Gold Buyers Dehiwala Branch)', 'area' => 'Ran Lanka Gold Buyer (Old Gold Buyers Dehiwala Branch)', 'address' => 'No. 04 Dehiwala Road, Pepiliyana Road, Dehiwala 10350, Sri Lanka', 'telephone' => '+94 70 555 5814', 'hours' => 'Appointment recommended', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=No+04+Dehiwala+Road+Pepiliyana+Road+Dehiwala+Ran+Lanka', 'latitude' => '6.8524', 'longitude' => '79.8637', 'active' => true],
        'mount-lavinia-branch' => ['name' => 'Ran Lanka - Gold Buyer Mount Lavinia', 'area' => 'Ran Lanka - Gold Buyer Mount Lavinia', 'address' => '73 Templers Road, Dehiwala-Mount Lavinia, Ground Floor, Sri Lanka', 'telephone' => '+94 71 753 7333', 'hours' => 'Appointment recommended', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=73+Templers+Road+Mount+Lavinia+Ran+Lanka', 'latitude' => '6.8328', 'longitude' => '79.8656', 'active' => true],
        'kohuwala-branch' => ['name' => 'Ran Lanka Gold Buyer kohuwala - Gold Buyers Colombo', 'area' => 'Ran Lanka Gold Buyer kohuwala - Gold Buyers Colombo', 'address' => '102, 2nd Floor, Regus, Dutugemunu Street, Kohuwala, Sri Lanka', 'telephone' => '+94 77 724 6739', 'hours' => 'Appointment recommended', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=102+2nd+Floor+Regus+Dutugemunu+Street+Kohuwala+Ran+Lanka', 'latitude' => '6.8686', 'longitude' => '79.8832', 'active' => true],
        'nawala-branch' => ['name' => 'Ran Lanka Gold Buyer - Nawala Branch', 'area' => 'Nawala', 'address' => 'No. 375 Lotus Building, Nawala Road, Sri Jayawardenepura Kotte, Sri Lanka', 'telephone' => '+94 71 371 5715', 'hours' => 'Contact branch to confirm opening hours', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=No+375+Lotus+Building+Nawala+Road+Sri+Jayawardenepura+Kotte+Ran+Lanka', 'latitude' => '6.8966', 'longitude' => '79.8945', 'active' => true],
        'rajagiriya-branch' => ['name' => 'Ran Lanka Gold Buyer - Gold Buyer in Rajagiriya, Colombo Sri Lanka', 'area' => 'Ran Lanka Gold Buyer - Gold Buyer in Rajagiriya, Colombo Sri Lanka', 'address' => '234, Sri Jayawardenepura Mawatha, Rajagiriya, SeSaya Poshtel & Bistro, Sri Lanka', 'telephone' => '+94 71 888 4422', 'hours' => 'Contact branch to confirm opening hours', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=234+Sri+Jayawardenepura+Mawatha+Rajagiriya+Ran+Lanka', 'latitude' => '6.9114', 'longitude' => '79.8936', 'active' => true],
        'bauddhaloka-mawatha-branch' => ['name' => 'Ran Lanka Gold Buyer - Bauddhaloka Mawatha', 'area' => 'Bauddhaloka Mawatha', 'address' => '123 Bauddhaloka Mawatha, Colombo 04', 'telephone' => '0114 544 644', 'hours' => '8.30 am to 5.00 pm', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=123+Bauddhaloka+Mawatha+Colombo+04', 'latitude' => '6.896128', 'longitude' => '79.8569691', 'active' => true],
        'kalubowila-branch' => ['name' => 'Ran Lanka Gold Buyer - Kalubowila', 'area' => 'Kalubowila', 'address' => 'Florida Apartment, Hospital Road, Kalubowila, Sri Lanka', 'telephone' => '+94 71 011 7711', 'hours' => 'Appointment recommended', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=Florida+Apartment+Hospital+Road+Kalubowila+Ran+Lanka', 'latitude' => '6.8660', 'longitude' => '79.8760', 'active' => true],
        'bandaragama-branch' => ['name' => 'Ran Lanka Gem and Jewellery - Bandaragama', 'area' => 'Bandaragama', 'address' => 'Ran Lanka Gem and Jewellery, Bandaragama, Sri Lanka', 'telephone' => '+94 77 554 4714', 'hours' => 'Appointment recommended', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=Ran+Lanka+Gem+and+Jewellery+Bandaragama', 'latitude' => '6.6926179', 'longitude' => '79.9936569', 'active' => true],
        'initium-road-branch' => ['name' => 'Ran Lanka Gold Buyer - Initium Road', 'area' => 'Initium Road', 'address' => 'Initium Road, Mount Lavinia, Sri Lanka', 'telephone' => '+94 71 054 4644', 'hours' => 'Appointment recommended', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=Initium+Road+Mount+Lavinia+Ran+Lanka', 'latitude' => '6.8328', 'longitude' => '79.8656', 'active' => true],
        'dehiwala-hospital-road-branch' => ['name' => 'Ran Lanka Gold Buyer - Dehiwala Hospital Road', 'area' => 'Dehiwala (Hospital Rd)', 'address' => 'Hospital Road, Dehiwala, Sri Lanka', 'telephone' => '+94 71 011 7711', 'hours' => 'Appointment recommended', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=Hospital+Road+Dehiwala+Ran+Lanka', 'latitude' => '6.8488', 'longitude' => '79.8668', 'active' => true],
        'alwis-place-branch' => ['name' => 'Ran Lanka Gold Buyer - Alwis Place', 'area' => 'Alwis Place', 'address' => 'Alwis Place, Dehiwala, Sri Lanka', 'telephone' => '+94 77 449 5814', 'hours' => 'Appointment recommended', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=Alwis+Place+Dehiwala+Ran+Lanka', 'latitude' => '6.8524', 'longitude' => '79.8637', 'active' => true],
        'colombo-06-branch' => ['name' => 'Ran Lanka Gold Buyer Colombo 06', 'area' => 'Ran Lanka Gold Buyer Colombo 06', 'address' => 'Colombo 06, Wellawatte, Sri Lanka', 'telephone' => '+94 74 044 7474', 'hours' => 'Appointment recommended', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=Colombo+06+Wellawatte+Ran+Lanka', 'latitude' => '6.8811', 'longitude' => '79.8591', 'active' => true],
        'pepiliyana-branch' => ['name' => 'Ran Lanka Gold Buyer - Pepiliyana', 'area' => 'Pepiliyana', 'address' => 'Pepiliyana Road, Dehiwala, Sri Lanka', 'telephone' => '+94 77 449 5814', 'hours' => 'Appointment recommended', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=Pepiliyana+Road+Dehiwala+Ran+Lanka', 'latitude' => '6.8524', 'longitude' => '79.8860', 'active' => true],
        'majestic-city-branch' => ['name' => 'Ran Lanka Gold Buyer - Majestic City', 'area' => 'Majestic City', 'address' => 'Majestic City, Galle Road, Bambalapitiya, Sri Lanka', 'telephone' => '+94 77 757 4714', 'hours' => 'Appointment recommended', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=Majestic+City+Galle+Road+Bambalapitiya+Ran+Lanka', 'latitude' => '6.8917', 'longitude' => '79.8567', 'active' => true],
    ];

    foreach ($branches as &$branch) {
        $branch['hours'] = '8.30 am to 5.00 pm';
    }
    unset($branch);

    $googleBusinessProfileUrls = [
        'bambalapitiya-branch' => 'https://maps.app.goo.gl/JjYaCW8RoSg63NJLA',
        'colpetty-branch' => 'https://maps.google.com/?cid=14563386125039459520',
        'kollupitiya-branch' => 'https://maps.google.com/?cid=14563386125039459520',
        'mount-lavinia-branch' => 'https://maps.google.com/?cid=8692046280066554026',
        'rajagiriya-branch' => 'https://maps.google.com/?cid=2787647776526863675',
        'kohuwala-branch' => 'https://maps.google.com/?cid=11507894982475544940',
        'nawala-branch' => 'https://maps.google.com/?cid=14590944183457666411',
        'wellawatte-branch' => 'https://maps.google.com/?cid=10732530755274466655',
        'kalubowila-branch' => 'https://maps.google.com/?cid=1959858849885835623',
        'dehiwala-branch' => 'https://maps.google.com/?cid=18241047182753544116',
        'sea-street-branch' => 'https://maps.google.com/?cid=15826104082948867267',
        'bandaragama-branch' => 'https://maps.google.com/?cid=14908792479485714455',
        'initium-road-branch' => 'https://maps.google.com/?cid=5852746147094715616',
        'dehiwala-hospital-road-branch' => 'https://maps.google.com/?cid=1959858849885835623',
        'alwis-place-branch' => 'https://maps.google.com/?cid=2581506469847111736',
        'colombo-06-branch' => 'https://maps.google.com/?cid=5934131790769355695',
        'pepiliyana-branch' => 'https://maps.google.com/?cid=18241047182753544116',
        'majestic-city-branch' => 'https://maps.google.com/?cid=9999747972703109936',
        'bauddhaloka-mawatha-branch' => 'https://maps.google.com/?cid=17241538755113063147',
    ];
    foreach ($googleBusinessProfileUrls as $branchSlug => $googleBusinessProfileUrl) {
        if (isset($branches[$branchSlug])) {
            $branches[$branchSlug]['google_business_profile_url'] = $googleBusinessProfileUrl;
        }
    }

    return $branches;
}

function rl_service_area_groups(): array
{
    return [
        'Western Province' => [
            'Colombo 01 (Fort)', 'Colombo 02 (Slave Island)', 'Colombo 03 (Kollupitiya)',
            'Colombo 04 (Bambalapitiya)', 'Colombo 05 (Havelock / Kirulapone)',
            'Colombo 06 (Wellawatte)', 'Colombo 07 (Cinnamon Gardens)', 'Colombo 08 (Borella)',
            'Colombo 09 (Dematagoda)', 'Colombo 10 (Maradana)', 'Colombo 11 (Pettah / Sea St)',
            'Colombo 12 (Hulftsdorp)', 'Colombo 13 (Grandpass)', 'Colombo 14 (Grandpass)',
            'Colombo 15 (Mutwal / Modara)', 'Beruwala', 'Colombo', 'Gampaha', 'Katunayaka', 'Minuwangoda', 'Nittambuwa',
            'Kadawatha', 'Kiribathgoda', 'Horana', 'Ingiriya', 'Wattala', 'Ja-Ela', 'Kandana', 'Kalutara',
            'Wadduwa', 'Bandaragama', 'Piliyandala', 'Kesbewa', 'Kahathuduwa', 'Matugama', 'Nagoda',
            'Aluthgama', 'Moratuwa', 'Mount Lavinia', 'Ratmalana', 'Dehiwala', 'Boralesgamuwa', 'Pepiliyana',
            'Maharagama', 'Kohuwala', 'Rajagiriya', 'Negombo', 'Panadura', 'Sri Jayewardenepura Kotte',
            'Nawala', 'Athurugiriya', 'Talawathugoda', 'Homagama', 'Kottawa', 'Kaduwala',
            'Malabe', 'Pugoda', 'Hanwella', 'Padukka', 'Awissawella',
        ],
        'Southern Province' => [
            'Galle', 'Ambalangoda', 'Elpitiya', 'Hikkaduwa', 'Baddegama', 'Ahangama', 'Habaraduwa',
            'Matara', 'Weligama', 'Akuressa', 'Kamburupitiya', 'Deniyaya', 'Hakmana', 'Dickwella',
            'Hambantota', 'Tangalle', 'Tissamaharama', 'Beliatta', 'Ambalantota', 'Walasmulla', 'Suriyawewa',
        ],
        'Sabaragamuwa Province' => [
            'Ratnapura', 'Balangoda', 'Embilipitiya', 'Eheliyagoda', 'Pelmadulla', 'Kahawatta', 'Nivithigala',
            'Kalawana', 'Kuruvita', 'Ayagama', 'Belihuloya', 'Godakawela', 'Opanayaka', 'Imbulpe', 'Kiriella',
            'Kolonna', 'Weligepola', 'Elapattha', 'Kegalle', 'Mawanella', 'Warakapola', 'Rambukkana',
            'Ruwanwella', 'Kitulgala', 'Aranayaka', 'Dehiovita', 'Bulathkohupitiya', 'Deraniyagala',
            'Galigamuwa', 'Hemmathagama', 'Karawanella', 'Kotiyakumbura', 'Yatiyanthota', 'Ambepussa',
        ],
        'Central Province' => [
            'Kandy', 'Gampola', 'Nawalapitiya', 'Akurana', 'Gelioya', 'Matale', 'Dambulla',
            'Nuwara Eliya', 'Hatton', 'Dickoya', 'Ginigathhena',
        ],
        'Northern Province' => [
            'Jaffna', 'Point Pedro', 'Valvettithurai', 'Chavakachcheri', 'Chunnakam', 'Achchuveli',
            'Chankanai', 'Karainagar', 'Kayts', 'Kopay', 'Nallur', 'Kankesanthurai', 'Sandilipay',
            'Tellippalai', 'Uduvil', 'Vavuniya', 'Cheddikulam', 'Omanthai', 'Neriyakulam', 'Puliyankulam',
            'Mannar', 'Madhu', 'Murunkan', 'Nanaddan', 'Pesalai', 'Talaimannar', 'Mullaitivu',
            'Oddusuddan', 'Mankulam', 'Mallavi', 'Puthukkudiyiruppu', 'Thunukkai', 'Kilinochchi',
            'Paranthan', 'Pallai', 'Kandawalai', 'Poonakary',
        ],
        'Uva Province' => [
            'Badulla', 'Bandarawela', 'Ella', 'Haputale', 'Mahiyanganaya', 'Welimada', 'Passara',
            'Demodara', 'Moneragala', 'Bibile', 'Buttala', 'Kataragama', 'Wellawaya',
        ],
        'Eastern Province' => [
            'Ampara', 'Kalmunai', 'Akkaraipattu', 'Addalachenai', 'Pottuvil', 'Arugam Bay',
            'Sainthamaruthu', 'Nintavur', 'Karaitivu', 'Sammanthurai', 'Batticaloa', 'Kattankudy',
            'Eravur', 'Kalavanchikudy', 'Chenkalady', 'Valaichchenai', 'Kalkudah', 'Kokkaddicholai',
            'Trincomalee', 'Kantale', 'Kinniya', 'Mutur', 'Seruwila', 'Thampalakamam',
        ],
        'North Western Province' => [
            'Kurunegala', 'Kuliyapitiya', 'Maho', 'Galgamuwa', 'Nikaweratiya', 'Pannala', 'Giriulla',
            'Alawwa', 'Maelsiripura', 'Polgahawela', 'Narammala', 'Wariyapola', 'Puttalam', 'Chilaw',
            'Nattandiya', 'Dankotuwa', 'Anamaduwa', 'Madampe', 'Kalpitiya', 'Wennappuwa', 'Marawila',
        ],
        'North Central Province' => [
            'Anuradhapura', 'Mihintale', 'Kekirawa', 'Medawachchiya', 'Thambuttegama', 'Nochchiyagama',
            'Galenbindunuwewa', 'Horowpothana', 'Kahatagasdigiliya', 'Kebithigollewa', 'Padaviya',
            'Talawa', 'Eppawala', 'Galnewa', 'Thirappane', 'Rajanganaya', 'Palagala', 'Polonnaruwa',
            'Hingurakgoda', 'Dimbulagala', 'Medirigiriya', 'Welikanda', 'Elahera', 'Lankapura',
        ],
    ];
}

function rl_slugify(string $value): string
{
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9]+/', '-', $value);
    $value = trim((string) $value, '-');
    return $value !== '' ? $value : 'location';
}

function rl_service_area_lookup(): array
{
    $lookup = [];
    foreach (rl_service_area_groups() as $province => $areas) {
        foreach ($areas as $area) {
            $lookup[rl_slugify($area)] = [
                'name' => $area,
                'province' => $province,
            ];
        }
    }
    return $lookup;
}

/**
 * Editorial profiles for the primary city landing pages. Smaller coverage
 * areas continue to use the shared service-area template without pretending
 * that every town has a walk-in Ran Lanka branch.
 */
function rl_primary_city_profiles(): array
{
    return [
        'colombo' => [
            'name' => 'Colombo', 'region' => 'Western Province',
            'summary' => 'Colombo is the main hub for customers who want to compare a current gold buying rate, sell jewellery securely and reach a verified Ran Lanka branch without guessing which buyer to trust.',
            'neighbourhoods' => 'Colombo 01–15, Pettah, Fort, Maradana, Borella, Cinnamon Gardens, Bambalapitiya and Wellawatte',
            'visit' => 'For Colombo customers, call first so the team can confirm the nearest active branch, opening hours, documents and the best route for your item.',
            'faq' => 'Which Ran Lanka branch is nearest to Colombo? The city page lists the closest verified branch options and directions; the final recommendation depends on your starting point and current branch availability.',
            'seo_title' => 'Gold Buyer Colombo | Sell Gold with Clear Valuation | Ran Lanka Gold',
            'meta_description' => 'Find a trusted gold buyer in Colombo. Sell gold, old jewellery and broken gold with free testing, transparent weighing, live-rate guidance and branch directions.',
        ],
        'dehiwala' => [
            'name' => 'Dehiwala', 'region' => 'Western Province',
            'summary' => 'Dehiwala customers looking for a gold buyer can compare nearby Ran Lanka branch options, check the Sri Lanka gold price today and plan a clear, professional valuation visit.',
            'neighbourhoods' => 'Dehiwala, Mount Lavinia, Kalubowila, Nedimala, Attidiya and surrounding Colombo suburbs',
            'visit' => 'Use the directions, call and WhatsApp buttons to confirm the nearest active branch before bringing jewellery for testing or valuation.',
            'faq' => 'Where can I sell gold near Dehiwala? Use the verified branch cards on this page and confirm the nearest route, opening hours and payment options before visiting.',
            'seo_title' => 'Gold Buyer Dehiwala | Sell Gold Near You | Ran Lanka Gold',
            'meta_description' => 'Sell gold near Dehiwala with Ran Lanka Gold. Get free testing, transparent weighing, current-rate guidance, instant payment support and directions to a verified branch.',
        ],
        'wellawatta' => [
            'name' => 'Wellawatta', 'region' => 'Western Province',
            'summary' => 'Wellawatta residents can contact Ran Lanka for a trusted gold buyer route, current gold-rate guidance and professional assessment of jewellery, coins and eligible broken gold.',
            'neighbourhoods' => 'Wellawatta, Bambalapitiya, Pamankada, Kirulapone, Havelock Town and nearby Colombo communities',
            'visit' => 'Confirm the branch address and opening hours before travelling, especially when carrying several valuable items.',
            'faq' => 'Can I sell broken gold near Wellawatta? Eligible broken gold can be inspected, tested and weighed at a verified branch before a final offer is explained.',
            'seo_title' => 'Gold Buyer Wellawatta | Sell Gold Near Me | Ran Lanka Gold',
            'meta_description' => 'Looking for a gold buyer in Wellawatta? Sell jewellery and broken gold with free testing, clear valuation, live-rate guidance and nearby branch directions.',
        ],
        'bambalapitiya' => [
            'name' => 'Bambalapitiya', 'region' => 'Western Province',
            'summary' => 'Bambalapitiya customers can use Ran Lanka Gold to compare nearby branch support, check today’s 22K and 24K rate guidance and sell gold through a transparent process.',
            'neighbourhoods' => 'Bambalapitiya, Colombo 04, Galle Road, Havelock, Wellawatta and nearby areas',
            'visit' => 'Call or WhatsApp before visiting to confirm the most convenient branch, opening hours and documents to bring.',
            'faq' => 'What should I bring to a gold buyer in Bambalapitiya? Bring the gold item, valid identification and any available purchase or ownership documents.',
            'seo_title' => 'Gold Buyer Bambalapitiya | Sell Gold Colombo 04 | Ran Lanka Gold',
            'meta_description' => 'Find a trusted gold buyer in Bambalapitiya and Colombo 04. Get free gold testing, fair valuation, current-rate guidance and easy branch directions.',
        ],
        'kohuwala' => [
            'name' => 'Kohuwala', 'region' => 'Western Province',
            'summary' => 'Kohuwala customers searching for cash for gold can plan a secure visit with nearby Ran Lanka branch guidance, free testing information and clear payment steps.',
            'neighbourhoods' => 'Kohuwala, Nugegoda, Dehiwala, Kalubowila, Pepiliyana and surrounding suburbs',
            'visit' => 'Check the live rate page, then use Call, WhatsApp or Directions to confirm the best branch before travelling.',
            'faq' => 'How is my gold value decided near Kohuwala? The final offer follows inspection, purity testing, payable weight and the applicable buying rate at the branch.',
            'seo_title' => 'Gold Buyer Kohuwala | Cash for Gold Near Me | Ran Lanka Gold',
            'meta_description' => 'Sell gold near Kohuwala with Ran Lanka Gold. Get free testing, transparent weighing, cash-for-gold guidance and directions to a verified nearby branch.',
        ],
        'nugegoda' => [
            'name' => 'Nugegoda', 'region' => 'Western Province',
            'summary' => 'Nugegoda residents can compare gold buyer services, review the selling process and contact Ran Lanka for nearby branch directions before selling jewellery or old gold.',
            'neighbourhoods' => 'Nugegoda, Mirihana, Wijerama, Kohuwala, Maharagama and nearby suburbs',
            'visit' => 'Confirm the nearest branch and current opening hours before your valuation appointment or walk-in visit.',
            'faq' => 'Is gold testing free near Nugegoda? Standard testing and valuation guidance are free, with no obligation to accept an offer; confirm branch availability first.',
            'seo_title' => 'Gold Buyer Nugegoda | Sell Gold with Clear Valuation | Ran Lanka Gold',
            'meta_description' => 'Find a trusted gold buyer in Nugegoda. Sell old gold and jewellery with free testing, transparent weighing, current-rate guidance and quick branch contact.',
        ],
        'rajagiriya' => [
            'name' => 'Rajagiriya', 'region' => 'Western Province',
            'summary' => 'Rajagiriya customers can contact Ran Lanka for gold buyer support, current gold-price guidance and a verified branch route for testing, valuation and payment.',
            'neighbourhoods' => 'Rajagiriya, Battaramulla, Ethul Kotte, Nawala, Borella and nearby Colombo suburbs',
            'visit' => 'Use the branch directions link and call ahead to confirm the best route, opening hours and identification requirements.',
            'faq' => 'Can I sell jewellery near Rajagiriya? Yes, eligible jewellery can be assessed at a verified Ran Lanka branch after testing, weighing and quotation review.',
            'seo_title' => 'Gold Buyer Rajagiriya | Sell Gold Near You | Ran Lanka Gold',
            'meta_description' => 'Sell gold near Rajagiriya with Ran Lanka Gold. Get free testing, fair valuation, live gold-rate guidance, payment support and verified branch directions.',
        ],
        'chilaw' => [
            'name' => 'Chilaw', 'region' => 'North Western Province',
            'summary' => 'Chilaw customers can plan a gold sale with Ran Lanka by checking current Sri Lanka gold-rate guidance, confirming a nearby branch route and understanding the testing process before travelling.',
            'neighbourhoods' => 'Chilaw, Marawila, Wennappuwa, Nattandiya, Dankotuwa and nearby coastal communities',
            'visit' => 'Contact the team before travelling from Chilaw to confirm the closest active branch, route, hours and payment options.',
            'faq' => 'How can I sell gold from Chilaw? Contact Ran Lanka, review the verified nearby branch options, bring identification and complete physical testing and weighing before accepting a quotation.',
            'seo_title' => 'Gold Buyer Chilaw | Sell Gold & Cash for Gold | Ran Lanka Gold',
            'meta_description' => 'Looking for a gold buyer in Chilaw? Get sell-gold guidance, free testing, transparent valuation, current-rate information and directions to a verified branch.',
        ],
        'kandy' => [
            'name' => 'Kandy', 'region' => 'Central Province',
            'summary' => 'Kandy customers can plan a gold valuation before travelling, check today’s Sri Lanka gold rate and arrange a clear route to a nearby Ran Lanka branch for testing and payment support.',
            'neighbourhoods' => 'Kandy city, Peradeniya, Katugastota, Kundasale and nearby Central Province communities',
            'visit' => 'If you are travelling from Kandy or the surrounding hills, WhatsApp the item type first and confirm the most suitable branch route before carrying valuables.',
            'faq' => 'Can I sell gold from Kandy without a local branch? Yes. Kandy is a supported service area; this page identifies verified nearby branch options and makes the service-area relationship clear.',
            'seo_title' => 'Gold Buyer Kandy | Sell Gold Near You | Ran Lanka Gold',
            'meta_description' => 'Find a trusted gold buyer serving Kandy. Sell gold with free testing, transparent weighing, current-rate guidance and verified branch directions.',
        ],
        'galle' => [
            'name' => 'Galle', 'region' => 'Southern Province',
            'summary' => 'Galle residents searching for a gold buyer can use this page to compare the sell-gold process, check the current rate and choose a verified nearby Ran Lanka branch for professional testing.',
            'neighbourhoods' => 'Galle city, Unawatuna, Hikkaduwa, Ambalangoda and the Southern coastal route',
            'visit' => 'Before travelling from Galle, confirm the branch address, opening hours and whether cash or bank-transfer settlement is available for your item.',
            'faq' => 'What should I check before selling gold in Galle? Check the current rate guidance, bring identification, ask how purity and payable weight are explained, and use the directions link to a verified branch.',
        ],
        'negombo' => [
            'name' => 'Negombo', 'region' => 'Western Province',
            'summary' => 'Negombo customers looking to sell old gold, broken jewellery or coins can start here for current-rate guidance, XRF testing information and the nearest verified Ran Lanka branch.',
            'neighbourhoods' => 'Negombo city, Katunayake, Seeduwa, Kochchikade and the airport-side communities',
            'visit' => 'Contact the team before leaving Negombo or the airport area to confirm the best branch and directions for a private, straightforward valuation visit.',
            'faq' => 'Is there a gold buyer near Negombo? Ran Lanka supports Negombo as a service area and lists the nearest verified physical branch options rather than presenting the city as a branch address.',
            'seo_title' => 'Gold Buyer Negombo | Sell Gold with Clear Valuation | Ran Lanka Gold',
            'meta_description' => 'Looking for a gold buyer in Negombo? Get free testing, transparent valuation, current gold-rate guidance and directions to a verified Ran Lanka branch.',
        ],
        'kurunegala' => [
            'name' => 'Kurunegala', 'region' => 'North Western Province',
            'summary' => 'Kurunegala is a practical starting point for North Western customers comparing gold buyer services, current Sri Lanka gold rates and a transparent route to sell jewellery with professional testing.',
            'neighbourhoods' => 'Kurunegala town, Mawathagama, Kuliyapitiya, Wariyapola and the North Western Province route',
            'visit' => 'Call before travelling from Kurunegala so the team can confirm the closest active branch, travel directions and documents to bring.',
            'faq' => 'Does Ran Lanka buy broken gold from Kurunegala? Eligible broken gold can be assessed after inspection, weighing and purity testing at the selected verified branch; the final offer is not determined online.',
        ],
        'jaffna' => [
            'name' => 'Jaffna', 'region' => 'Northern Province',
            'summary' => 'Jaffna customers can use this city guide to understand how to sell gold safely, check gold-price guidance and contact Ran Lanka for the nearest suitable branch route.',
            'neighbourhoods' => 'Jaffna town, Nallur, Chavakachcheri, Point Pedro and Northern Province communities',
            'visit' => 'For a longer journey from Jaffna, confirm the branch, timing, identification requirements and payment options before travelling with gold.',
            'faq' => 'How do I find a gold buyer near me in Jaffna? Start with the nearby-branch cards on this page, then use Call, WhatsApp or Directions to confirm the current route before your visit.',
        ],
        'anuradhapura' => [
            'name' => 'Anuradhapura', 'region' => 'North Central Province',
            'summary' => 'Anuradhapura customers searching for a trusted gold buyer can check the selling process, current rate link and nearest Ran Lanka branch guidance in one place.',
            'neighbourhoods' => 'Anuradhapura city, Mihintale, Kekirawa, Medawachchiya and nearby North Central communities',
            'visit' => 'Confirm the route and branch availability before travelling from Anuradhapura, especially when carrying several items or inherited jewellery for valuation.',
            'faq' => 'Can inherited jewellery be valued near Anuradhapura? Yes, eligible jewellery can be inspected and tested at a verified branch; bring identification and any available supporting documents.',
        ],
        'ratnapura' => [
            'name' => 'Ratnapura', 'region' => 'Sabaragamuwa Province',
            'summary' => 'Ratnapura customers can use this page to prepare for a gold sale, understand purity testing and reach the nearest verified Ran Lanka branch with clear directions.',
            'neighbourhoods' => 'Ratnapura city, Pelmadulla, Eheliyagoda, Balangoda and the Sabaragamuwa route',
            'visit' => 'Call before travelling from Ratnapura to confirm the most convenient branch and whether your gold item needs any special inspection or document preparation.',
            'faq' => 'Does the gold rate today guarantee my Ratnapura offer? No. The online rate is guidance; a final quotation depends on physical testing, payable weight, purity and the applicable branch buying rate.',
        ],
        'matara' => [
            'name' => 'Matara', 'region' => 'Southern Province',
            'summary' => 'Matara residents can plan a secure gold sale with current-rate guidance, a clear testing process and nearby Ran Lanka branch directions for jewellery, coins and eligible broken gold.',
            'neighbourhoods' => 'Matara city, Weligama, Mirissa, Akuressa, Dickwella and the Southern coastal route',
            'visit' => 'Confirm the selected branch and directions before travelling from Matara so your valuation visit is efficient and private.',
            'faq' => 'What is the safest way to sell gold in Matara? Use a verified branch, ask for the item to be tested and weighed in front of you, review the quotation and accept only when the details are clear.',
        ],
        'batticaloa' => [
            'name' => 'Batticaloa', 'region' => 'Eastern Province',
            'summary' => 'Batticaloa customers searching for sell-gold or cash-for-gold support can check the required steps and arrange a verified Ran Lanka branch visit before travelling.',
            'neighbourhoods' => 'Batticaloa city, Kattankudy, Eravur, Kalmunai and nearby Eastern Province communities',
            'visit' => 'Contact Ran Lanka before a longer trip from Batticaloa to confirm the nearest branch, route, opening hours and payment options.',
            'faq' => 'Can Batticaloa customers get gold testing guidance online? Yes, the process can be explained in advance, but final purity and payable weight require physical assessment at a verified branch.',
        ],
        'trincomalee' => [
            'name' => 'Trincomalee', 'region' => 'Eastern Province',
            'summary' => 'Trincomalee residents can use this guide to compare gold-selling steps, check Sri Lanka gold-price guidance and contact the nearest suitable Ran Lanka branch.',
            'neighbourhoods' => 'Trincomalee town, Kinniya, Kantale, Mutur and nearby Eastern Province areas',
            'visit' => 'Please confirm the branch route and timing before travelling from Trincomalee with valuable items.',
            'faq' => 'How can I sell old gold from Trincomalee? Contact the team, review the nearby branch options, bring valid identification and complete testing, weighing and quotation review at the branch.',
        ],
        'kalutara' => [
            'name' => 'Kalutara', 'region' => 'Western Province',
            'summary' => 'Kalutara customers looking for a gold buyer near them can use this page to find branch guidance, current gold-rate information and a transparent sell-gold process.',
            'neighbourhoods' => 'Kalutara, Beruwala, Aluthgama, Wadduwa, Panadura and the Western coastal route',
            'visit' => 'Use the directions and WhatsApp buttons to confirm the nearest active branch before travelling from Kalutara.',
            'faq' => 'Can I get directions to a gold buyer near Kalutara? Yes. Each recommended branch card includes a live directions link; confirm the destination with Ran Lanka before you leave.',
        ],
    ];
}

function rl_service_area_coordinate(string $area, string $province = ''): array
{
    $slug = rl_slugify($area);
    $coordinates = [
        'colombo' => [6.9271, 79.8612],
        'colombo-01-to-15' => [6.9271, 79.8612],
        'colombo-01-fort' => [6.9344, 79.8428],
        'colombo-02-slave-island' => [6.9258, 79.8497],
        'colombo-03-kollupitiya' => [6.9013, 79.8560],
        'colombo-04-bambalapitiya' => [6.8930, 79.8560],
        'colombo-05-havelock-kirulapone' => [6.8850, 79.8740],
        'colombo-06-wellawatte' => [6.8790, 79.8596],
        'colombo-07-cinnamon-gardens' => [6.9147, 79.8616],
        'colombo-08-borella' => [6.9150, 79.8770],
        'colombo-09-dematagoda' => [6.9360, 79.8740],
        'colombo-10-maradana' => [6.9270, 79.8660],
        'colombo-11-pettah-sea-st' => [6.9367, 79.8537],
        'colombo-12-hulftsdorp' => [6.9270, 79.8620],
        'colombo-13-grandpass' => [6.9500, 79.8680],
        'colombo-14-grandpass' => [6.9490, 79.8700],
        'colombo-15-mutwal-modara' => [6.9690, 79.8660],
        'bambalapitiya' => [6.8930, 79.8560],
        'sea-street' => [6.9367, 79.8537],
        'kollupitiya' => [6.9013, 79.8560],
        'orion-city' => [6.9200, 79.8668],
        'rajagiriya' => [6.9114, 79.8936],
        'nawala' => [6.8966, 79.8945],
        'kohuwala' => [6.8686, 79.8832],
        'dehiwala' => [6.8524, 79.8637],
        'maharagama' => [6.8466, 79.9275],
        'wellawatte' => [6.8790, 79.8596],
        'bandaragama' => [6.7192, 80.0041],
        'negombo' => [7.2096, 79.8378],
        'gampaha' => [7.0917, 79.9997],
        'katunayaka' => [7.1699, 79.8882],
        'minuwangoda' => [7.1667, 79.9500],
        'nittambuwa' => [7.1429, 80.0963],
        'kadawatha' => [7.0008, 79.9547],
        'kiribathgoda' => [6.9782, 79.9297],
        'horana' => [6.7159, 80.0626],
        'ingiriya' => [6.7295, 80.1720],
        'wattala' => [6.9896, 79.8937],
        'ja-ela' => [7.0744, 79.8919],
        'kandana' => [7.0480, 79.8951],
        'kalutara' => [6.5854, 79.9607],
        'wadduwa' => [6.6675, 79.9240],
        'piliyandala' => [6.8018, 79.9227],
        'kesbewa' => [6.7954, 79.9384],
        'kahathuduwa' => [6.7836, 79.9843],
        'matugama' => [6.5222, 80.1144],
        'nagoda' => [6.6330, 80.0000],
        'aluthgama' => [6.4298, 79.9988],
        'beruwala' => [6.4788, 79.9828],
        'moratuwa' => [6.7730, 79.8816],
        'mount-lavinia' => [6.8339, 79.8644],
        'ratmalana' => [6.8213, 79.8801],
        'boralesgamuwa' => [6.8428, 79.9006],
        'pepiliyana' => [6.8539, 79.8876],
        'panadura' => [6.7132, 79.9026],
        'sri-jayewardenepura-kotte' => [6.8941, 79.9025],
        'athurugiriya' => [6.8733, 79.9997],
        'talawathugoda' => [6.8776, 79.9419],
        'homagama' => [6.8440, 80.0024],
        'kottawa' => [6.8412, 79.9656],
        'kaduwela' => [6.9350, 79.9844],
        'malabe' => [6.9061, 79.9696],
        'pugoda' => [6.9700, 80.1226],
        'hanwella' => [6.9056, 80.0839],
        'padukka' => [6.8428, 80.0906],
        'awissawella' => [6.9553, 80.2117],
        'galle' => [6.0535, 80.2210],
        'ambalangoda' => [6.2355, 80.0538],
        'elpitiya' => [6.2912, 80.1611],
        'hikkaduwa' => [6.1407, 80.1012],
        'baddegama' => [6.1657, 80.1764],
        'ahangama' => [5.9738, 80.3626],
        'habaraduwa' => [5.9980, 80.3068],
        'matara' => [5.9549, 80.5550],
        'weligama' => [5.9739, 80.4296],
        'akuressa' => [6.0968, 80.4808],
        'hambantota' => [6.1241, 81.1185],
        'tangalle' => [6.0240, 80.7911],
        'ratnapura' => [6.7056, 80.3847],
        'embilipitiya' => [6.3439, 80.8489],
        'kegalle' => [7.2513, 80.3464],
        'mawanella' => [7.2536, 80.4458],
        'kandy' => [7.2906, 80.6337],
        'gampola' => [7.1643, 80.5696],
        'nawalapitiya' => [7.0500, 80.5333],
        'akurana' => [7.3650, 80.6172],
        'matale' => [7.4675, 80.6234],
        'dambulla' => [7.8731, 80.6511],
        'nuwara-eliya' => [6.9497, 80.7891],
        'hatton' => [6.8916, 80.5955],
        'jaffna' => [9.6615, 80.0255],
        'vavuniya' => [8.7514, 80.4971],
        'mannar' => [8.9810, 79.9044],
        'mullaitivu' => [9.2671, 80.8142],
        'kilinochchi' => [9.3803, 80.3770],
        'badulla' => [6.9934, 81.0550],
        'bandarawela' => [6.8289, 80.9909],
        'ella' => [6.8667, 81.0466],
        'haputale' => [6.7654, 80.9515],
        'moneragala' => [6.8728, 81.3500],
        'kataragama' => [6.4134, 81.3346],
        'ampara' => [7.3018, 81.6747],
        'kalmunai' => [7.4167, 81.8167],
        'akkaraipattu' => [7.2167, 81.8500],
        'batticaloa' => [7.7102, 81.6924],
        'kattankudy' => [7.6800, 81.7300],
        'trincomalee' => [8.5874, 81.2152],
        'kantale' => [8.3655, 80.9677],
        'kinniya' => [8.4978, 81.1791],
        'mutur' => [8.4593, 81.2670],
        'kurunegala' => [7.4863, 80.3647],
        'kuliyapitiya' => [7.4688, 80.0401],
        'puttalam' => [8.0362, 79.8283],
        'chilaw' => [7.5758, 79.7953],
        'marawila' => [7.4093, 79.8320],
        'anuradhapura' => [8.3114, 80.4037],
        'polonnaruwa' => [7.9403, 81.0188],
        'hingurakgoda' => [8.0350, 80.9480],
    ];

    if (isset($coordinates[$slug])) {
        return ['lat' => $coordinates[$slug][0], 'lng' => $coordinates[$slug][1]];
    }

    $provinceCenters = [
        'Western Province' => [6.90, 79.92],
        'Southern Province' => [6.10, 80.55],
        'Sabaragamuwa Province' => [6.85, 80.40],
        'Central Province' => [7.25, 80.72],
        'Northern Province' => [9.10, 80.35],
        'Uva Province' => [6.85, 81.15],
        'Eastern Province' => [7.85, 81.55],
        'North Western Province' => [7.75, 80.05],
        'North Central Province' => [8.05, 80.75],
    ];
    $center = $provinceCenters[$province] ?? [7.50, 80.70];
    $hash = sprintf('%u', crc32($slug));
    $latOffset = (((int) substr($hash, -3) % 90) - 45) / 100;
    $lngOffset = (((int) substr($hash, 0, 3) % 90) - 45) / 100;

    return ['lat' => $center[0] + $latOffset, 'lng' => $center[1] + $lngOffset];
}

function rl_geo_distance_km(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $earthRadius = 6371;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) * sin($dLat / 2)
        + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
        * sin($dLng / 2) * sin($dLng / 2);
    return $earthRadius * (2 * atan2(sqrt($a), sqrt(1 - $a)));
}

function rl_service_area_url(string $area): string
{
    $slug = rl_slugify($area);
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if (strpos($host, 'localhost') === 0 || strpos($host, '127.0.0.1') === 0) {
        return 'location-page.php?location=' . rawurlencode($slug);
    }
    return 'gold-buyer-' . $slug;
}

function rl_near_branch_slugs_for_service_area(string $area, string $province = ''): array
{
    $slug = rl_slugify($area);
    $hiddenNearBranchSlugs = ['orion-city-branch'];
    $direct = [
        'rajagiriya' => ['rajagiriya-branch', 'nawala-branch', 'kohuwala-branch'],
        'nawala' => ['nawala-branch', 'rajagiriya-branch', 'kohuwala-branch'],
        'kohuwala' => ['kohuwala-branch', 'nawala-branch', 'dehiwala-branch'],
        'dehiwala' => ['dehiwala-branch', 'wellawatte-branch', 'kohuwala-branch'],
        'wellawatte' => ['wellawatte-branch', 'dehiwala-branch', 'bambalapitiya-branch'],
        'bambalapitiya' => ['bambalapitiya-branch', 'wellawatte-branch', 'kollupitiya-branch'],
        'kollupitiya' => ['kollupitiya-branch', 'bambalapitiya-branch', 'sea-street-branch'],
        'colombo' => ['bambalapitiya-branch', 'kollupitiya-branch', 'sea-street-branch'],
        'colombo-01-to-15' => ['sea-street-branch', 'kollupitiya-branch', 'bambalapitiya-branch'],
        'colombo-01-fort' => ['sea-street-branch', 'kollupitiya-branch', 'bambalapitiya-branch'],
        'colombo-02-slave-island' => ['sea-street-branch', 'kollupitiya-branch', 'bambalapitiya-branch'],
        'colombo-03-kollupitiya' => ['kollupitiya-branch', 'bambalapitiya-branch', 'sea-street-branch'],
        'colombo-04-bambalapitiya' => ['bambalapitiya-branch', 'kollupitiya-branch', 'sea-street-branch'],
        'colombo-05-havelock-kirulapone' => ['bambalapitiya-branch', 'kollupitiya-branch', 'wellawatte-branch'],
        'colombo-06-wellawatte' => ['wellawatte-branch', 'dehiwala-branch', 'bambalapitiya-branch'],
        'colombo-07-cinnamon-gardens' => ['kollupitiya-branch', 'bambalapitiya-branch', 'sea-street-branch'],
        'colombo-08-borella' => ['sea-street-branch', 'kollupitiya-branch', 'bambalapitiya-branch'],
        'colombo-09-dematagoda' => ['sea-street-branch', 'kollupitiya-branch', 'bambalapitiya-branch'],
        'colombo-10-maradana' => ['sea-street-branch', 'kollupitiya-branch', 'bambalapitiya-branch'],
        'colombo-11-pettah-sea-st' => ['sea-street-branch', 'kollupitiya-branch', 'bambalapitiya-branch'],
        'colombo-12-hulftsdorp' => ['sea-street-branch', 'kollupitiya-branch', 'bambalapitiya-branch'],
        'colombo-13-grandpass' => ['sea-street-branch', 'kollupitiya-branch', 'bambalapitiya-branch'],
        'colombo-14-grandpass' => ['sea-street-branch', 'kollupitiya-branch', 'bambalapitiya-branch'],
        'colombo-15-mutwal-modara' => ['sea-street-branch', 'kollupitiya-branch', 'bambalapitiya-branch'],
        'maharagama' => ['kohuwala-branch', 'nawala-branch', 'bandaragama-branch'],
        'mount-lavinia' => ['dehiwala-branch', 'wellawatte-branch', 'kohuwala-branch'],
        'ratmalana' => ['dehiwala-branch', 'wellawatte-branch', 'kohuwala-branch'],
        'moratuwa' => ['dehiwala-branch', 'wellawatte-branch', 'bandaragama-branch'],
        'boralesgamuwa' => ['kohuwala-branch', 'nawala-branch', 'dehiwala-branch'],
        'pepiliyana' => ['kohuwala-branch', 'nawala-branch', 'dehiwala-branch'],
        'piliyandala' => ['bandaragama-branch', 'kohuwala-branch', 'nawala-branch'],
        'kesbewa' => ['bandaragama-branch', 'kohuwala-branch', 'nawala-branch'],
        'kahathuduwa' => ['bandaragama-branch', 'kohuwala-branch', 'nawala-branch'],
        'bandaragama' => ['bandaragama-branch', 'kohuwala-branch', 'dehiwala-branch'],
        'panadura' => ['bandaragama-branch', 'dehiwala-branch', 'wellawatte-branch'],
        'kalutara' => ['bandaragama-branch', 'dehiwala-branch', 'wellawatte-branch'],
        'wadduwa' => ['bandaragama-branch', 'dehiwala-branch', 'wellawatte-branch'],
        'beruwala' => ['bandaragama-branch', 'dehiwala-branch', 'wellawatte-branch'],
        'aluthgama' => ['bandaragama-branch', 'dehiwala-branch', 'wellawatte-branch'],
        'negombo' => ['kollupitiya-branch', 'bambalapitiya-branch', 'wellawatte-branch'],
        'katunayaka' => ['kollupitiya-branch', 'bambalapitiya-branch', 'wellawatte-branch'],
        'minuwangoda' => ['kollupitiya-branch', 'bambalapitiya-branch', 'wellawatte-branch'],
        'ja-ela' => ['kollupitiya-branch', 'bambalapitiya-branch', 'wellawatte-branch'],
        'wattala' => ['kollupitiya-branch', 'bambalapitiya-branch', 'wellawatte-branch'],
        'kandana' => ['kollupitiya-branch', 'bambalapitiya-branch', 'wellawatte-branch'],
        'gampaha' => ['kollupitiya-branch', 'bambalapitiya-branch', 'wellawatte-branch'],
        'chilaw' => ['kollupitiya-branch', 'bambalapitiya-branch', 'wellawatte-branch'],
        'puttalam' => ['kollupitiya-branch', 'bambalapitiya-branch', 'wellawatte-branch'],
        'nattandiya' => ['kollupitiya-branch', 'bambalapitiya-branch', 'wellawatte-branch'],
        'madampe' => ['kollupitiya-branch', 'bambalapitiya-branch', 'wellawatte-branch'],
        'wennappuwa' => ['kollupitiya-branch', 'bambalapitiya-branch', 'wellawatte-branch'],
        'marawila' => ['kollupitiya-branch', 'bambalapitiya-branch', 'wellawatte-branch'],
        'kadawatha' => ['rajagiriya-branch', 'nawala-branch', 'sea-street-branch'],
        'kiribathgoda' => ['rajagiriya-branch', 'sea-street-branch', 'nawala-branch'],
        'kaduwela' => ['rajagiriya-branch', 'nawala-branch', 'kohuwala-branch'],
        'malabe' => ['rajagiriya-branch', 'nawala-branch', 'kohuwala-branch'],
        'talawathugoda' => ['nawala-branch', 'rajagiriya-branch', 'kohuwala-branch'],
        'athurugiriya' => ['rajagiriya-branch', 'nawala-branch', 'kohuwala-branch'],
        'kottawa' => ['kohuwala-branch', 'nawala-branch', 'bandaragama-branch'],
        'homagama' => ['kohuwala-branch', 'nawala-branch', 'bandaragama-branch'],
        'sri-jayewardenepura-kotte' => ['rajagiriya-branch', 'nawala-branch', 'kohuwala-branch'],
        'matale' => ['bambalapitiya-branch', 'rajagiriya-branch', 'nawala-branch'],
    ];

    if (isset($direct[$slug])) {
        return array_values(array_filter(
            $direct[$slug],
            static function (string $branchSlug) use ($hiddenNearBranchSlugs): bool {
                return !in_array($branchSlug, $hiddenNearBranchSlugs, true);
            }
        ));
    }

    $areaCoordinate = rl_service_area_coordinate($area, $province);
    $branchDistances = [];
    foreach (rl_branch_directory() as $branchSlug => $branch) {
        if (in_array($branchSlug, $hiddenNearBranchSlugs, true)) {
            continue;
        }
        if (empty($branch['active'])) {
            continue;
        }
        if (!is_file(__DIR__ . '/../' . $branchSlug . '.php')) {
            continue;
        }
        $branchDistances[$branchSlug] = rl_geo_distance_km(
            (float) $areaCoordinate['lat'],
            (float) $areaCoordinate['lng'],
            (float) ($branch['latitude'] ?? 0),
            (float) ($branch['longitude'] ?? 0)
        );
    }

    if (!empty($branchDistances)) {
        asort($branchDistances, SORT_NUMERIC);
        return array_slice(array_keys($branchDistances), 0, 3);
    }

    if ($province === 'Western Province') {
        return ['rajagiriya-branch', 'nawala-branch', 'kohuwala-branch'];
    }

    return ['bambalapitiya-branch', 'rajagiriya-branch', 'nawala-branch'];
}

function rl_service_area_map_points(): array
{
    $points = [];
    $branches = rl_branch_directory();
    $hiddenMapBranchSlugs = ['orion-city-branch'];
    foreach (rl_service_area_lookup() as $serviceSlug => $serviceArea) {
        $name = (string) ($serviceArea['name'] ?? '');
        $province = (string) ($serviceArea['province'] ?? '');
        $coordinate = rl_service_area_coordinate($name, $province);
        $nearBranchSlug = 'bambalapitiya-branch';
        foreach (rl_near_branch_slugs_for_service_area($name, $province) as $candidateBranchSlug) {
            if (!in_array($candidateBranchSlug, $hiddenMapBranchSlugs, true)) {
                $nearBranchSlug = $candidateBranchSlug;
                break;
            }
        }
        $nearBranch = $branches[$nearBranchSlug] ?? reset($branches);
        $branchName = (string) ($nearBranch['name'] ?? 'Ran Lanka Bambalapitiya Branch');
        $branchShortName = trim(str_replace(['Ran Lanka', 'Branch', 'Main'], '', $branchName));
        $distance = rl_geo_distance_km(
            (float) $coordinate['lat'],
            (float) $coordinate['lng'],
            (float) ($nearBranch['latitude'] ?? 0),
            (float) ($nearBranch['longitude'] ?? 0)
        );

        $points[] = [
            'name' => $name,
            'province' => $province,
            'lat' => round((float) $coordinate['lat'], 5),
            'lng' => round((float) $coordinate['lng'], 5),
            'url' => rl_service_area_url($name),
            'near_branch' => $branchShortName !== '' ? $branchShortName : $branchName,
            'near_branch_url' => $nearBranchSlug,
            'near_branch_distance' => round($distance),
        ];
    }

    return $points;
}

function rl_page_meta(string $slug, string $fallbackTitle, string $fallbackDescription): array
{
    $defaultTitle = trim((string) rl_setting('seo_default_title', ''));
    $defaultDescription = trim((string) rl_setting('seo_default_description', ''));

    $pageTitle = trim((string) rl_setting('seo_' . $slug . '_title', ''));
    $pageDescription = trim((string) rl_setting('seo_' . $slug . '_description', ''));

    // Legacy/admin generic titles that should not override better page-level fallbacks.
    $legacyGenericTitles = [
        'Ran Lanka | Trusted Gold Buying & Selling',
        'Contact Us | Ran Lanka',
        'About Us | Ran Lanka',
        'Our Services | Ran Lanka',
        'Track Your Request | Ran Lanka',
        'Terms and Conditions | Ran Lanka',
        'Sell your old gold - Best buying rate | Ran Lanka',
    ];

    $legacyGenericDescriptions = [
        'Sell your gold with confidence through fair pricing, free testing, quick payment, and professional support.',
        'Contact Ran Lanka for gold buying support, valuation guidance, and trusted customer service.',
        'Learn about Ran Lanka, our mission, and why customers trust our transparent gold services.',
        'Explore Ran Lanka services including gold buying, free testing, and quick secure payments.',
        'Track your gold valuation or inquiry status using your Ran Lanka request code.',
        'Sell your old gold for the best buying rate at Ran Lanka, the best place to sell gold. Find trusted gold buyers near you and gold buyers in Colombo.',
    ];

    if ($pageTitle === '' || ($defaultTitle !== '' && strcasecmp($pageTitle, $defaultTitle) === 0)) {
        $pageTitle = $fallbackTitle;
    }

    if (in_array($pageTitle, $legacyGenericTitles, true)) {
        $pageTitle = $fallbackTitle;
    }

    if ($pageDescription === '' || ($defaultDescription !== '' && strcasecmp($pageDescription, $defaultDescription) === 0)) {
        $pageDescription = $fallbackDescription;
    }

    if (in_array($pageDescription, $legacyGenericDescriptions, true)) {
        $pageDescription = $fallbackDescription;
    }

    // Keep legacy database-managed SEO text aligned with the public brand style.
    $pageTitle = preg_replace('/\b(?:RanLanka|Ranlanka)\b/', 'Ran Lanka', $pageTitle) ?: $pageTitle;
    $pageDescription = preg_replace('/\b(?:RanLanka|Ranlanka)\b/', 'Ran Lanka', $pageDescription) ?: $pageDescription;

    return [
        'title' => $pageTitle,
        'description' => $pageDescription,
        'canonical' => rl_setting('canonical_url', ''),
        'robots' => rl_setting('robots_content', 'index, follow'),
        'keywords' => rl_setting('seo_' . $slug . '_keywords', 'gold, jewelry, selling, buying, Sri Lanka'),
    ];
}

function rl_current_page_social_meta(): array
{
    if (!empty($GLOBALS['rl_social_meta_override']) && is_array($GLOBALS['rl_social_meta_override'])) {
        return $GLOBALS['rl_social_meta_override'];
    }
    $slug = rl_current_page_slug();
    $currentPath = rl_current_page_filename();
    $map = [
        'index' => rl_page_meta('index', 'Gold Buyer Sri Lanka | Live Rates & Fast Payment | Ran Lanka', 'Sell gold safely with transparent testing, market-based rates and fast payment. Check todayâ€™s rates or find your nearest Ran Lanka branch.'),
        'contact' => rl_page_meta('contact', 'Contact Ran Lanka Gold Buying | Branch Support', 'Contact Ran Lanka for gold testing, valuation guidance and branch support. Call, message us or find the most convenient verified branch.'),
        'gold-price-today' => rl_page_meta('gold', 'Gold Price Today Sri Lanka - 22K & 24K | Ran Lanka', 'Check Ran Lankaâ€™s latest published buying rates for 18K, 21K, 22K and 24K gold, with update time and valuation guidance.'),
        'about' => rl_page_meta('about', 'About Ran Lanka | Gold Testing and Valuation Team', 'Learn about Ran Lankaâ€™s approach to transparent gold testing, clear quotations, customer care and branch-based service in Sri Lanka.'),
        'services' => rl_page_meta('services', 'Gold Buying Services | Free Testing & Quick Payment | Ran Lanka', 'Explore our gold buying services: free expert testing, transparent pricing, instant payment, and professional support.'),
        'gold-buying' => ['title' => 'Sell Gold Safely in Sri Lanka | Ran Lanka', 'description' => 'Sell eligible gold with transparent testing, clear valuation and prompt payment support at a verified Ran Lanka branch.'],
        'old-gold' => ['title' => 'Sell Old and Broken Gold | Ran Lanka', 'description' => 'Bring old, broken or unused gold for professional testing, transparent valuation and a no-obligation quotation from Ran Lanka.'],
        'free-gold-testing' => ['title' => 'Free Gold Testing in Sri Lanka | Ran Lanka', 'description' => 'Learn how Ran Lanka checks gold purity and weight, explains XRF surface-test results and prepares a transparent valuation.'],
        'door-to-door-service' => ['title' => 'Door to Door Gold Service Sri Lanka | Ran Lanka', 'description' => 'Request Ran Lanka door-to-door guidance for eligible gold, diamonds, silver and watches. Call first to confirm availability, documents and the safest next step.'],
        'online-gold-selling' => ['title' => 'Online Gold Selling Guidance | Ran Lanka', 'description' => 'Contact Ran Lanka for initial gold-selling guidance, then complete required physical testing and verification at a suitable branch.'],
        'diamond' => ['title' => 'Diamond and Gem Valuation | Ran Lanka', 'description' => 'Ask Ran Lanka about professional diamond and gemstone assessment, eligibility, documentation and branch availability.'],
        'silver' => ['title' => 'Silver Testing and Valuation | Ran Lanka', 'description' => 'Contact Ran Lanka for silver testing, valuation guidance and confirmation of the services available at your nearest branch.'],
        'brand-watches' => ['title' => 'Luxury Watch Assessment | Ran Lanka', 'description' => 'Ask about eligibility and professional assessment for selected branded watches, with clear verification and quotation steps.'],
        'branches' => ['title' => 'Ran Lanka Gold Buyer Branches | Locations and Directions', 'description' => 'Find verified Ran Lanka branches with their current addresses, telephone numbers, opening-hour guidance and Google directions.'],
        'blogs' => ['title' => 'Gold Selling Guides and Updates | Ran Lanka', 'description' => 'Read practical Ran Lanka guides about gold purity, testing, valuation, market rates and selling gold safely in Sri Lanka.'],
        'team' => ['title' => 'Ran Lanka Team | Branch and Customer Support', 'description' => 'Meet the Ran Lanka team supporting customers across verified branches with professional testing, valuation and customer care.'],
        'faq' => rl_page_meta('faq', 'Gold Buying FAQ - Questions About Rates, Testing & Payment | Ran Lanka', 'Frequently asked questions about gold valuation, payment methods, and customer support at Ran Lanka.'),
        'privacy' => rl_page_meta('privacy', 'Privacy Policy | Ran Lanka', 'Read how Ran Lanka protects your personal data and privacy when selling gold online or visiting our branches.'),
        'terms' => rl_page_meta('terms', 'Terms and Conditions | Ran Lanka Gold Buying Service', 'Terms and conditions for using Ran Lanka gold selling services, website, and branches.'),
        'reviews' => ['title' => 'Ran Lanka Branch Reviews and Customer Feedback', 'description' => 'Find official Ran Lanka branch profiles where you can read genuine customer feedback, check directions and contact the relevant branch.'],
        'track' => ['title' => 'Track Your Gold Valuation Request | Ran Lanka', 'description' => 'Track your gold valuation status or customer inquiry in real-time using your Ran Lanka request code.'],
    ];

    if (isset($map[$slug])) {
        return [
            'title' => (string) $map[$slug]['title'],
            'description' => (string) $map[$slug]['description'],
            'url' => rl_absolute_url(rl_clean_public_path($currentPath)),
            'image' => rl_default_og_image_url(),
            'type' => 'website',
        ];
    }

    $branches = rl_branch_directory();
    if (isset($branches[$slug])) {
        $branch = $branches[$slug];
        return [
            'title' => $branch['name'] . ' | Ran Lanka',
            'description' => 'Visit ' . $branch['name'] . ' near me for trusted gold buyer service, gold valuation, transparent pricing, and professional support when you want to sell gold near your location.',
            'url' => rl_absolute_url(rl_clean_public_path($currentPath)),
            'image' => rl_default_og_image_url(),
            'type' => 'website',
        ];
    }

    return [
        'title' => rl_setting('seo_default_title', 'Ran Lanka | Trusted Gold Buying & Selling'),
        'description' => rl_setting('seo_default_description', 'Trusted gold buying and selling service in Sri Lanka with secure and transparent support.'),
        'url' => rl_absolute_url(rl_clean_public_path($currentPath)),
        'image' => rl_default_og_image_url(),
        'type' => 'website',
    ];
}

function rl_current_branch_schema(): ?array
{
    $slug = rl_current_page_slug();
    $branches = rl_branch_directory();
    if (!isset($branches[$slug])) {
        return null;
    }

    $branch = $branches[$slug];
    return [
        '@context' => 'https://schema.org',
        '@type' => 'LocalBusiness',
        'name' => $branch['name'],
        '@id' => rl_absolute_url(rl_clean_public_path(rl_current_page_filename())) . '#business',
        'url' => rl_absolute_url(rl_clean_public_path(rl_current_page_filename())),
        'image' => rl_default_og_image_url(),
        'telephone' => $branch['telephone'],
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => $branch['address'],
            'addressCountry' => 'LK',
        ],
        'geo' => [
            '@type' => 'GeoCoordinates',
            'latitude' => $branch['latitude'],
            'longitude' => $branch['longitude'],
        ],
        'parentOrganization' => ['@id' => rl_absolute_url('') . '#organization'],
    ];

}

function rl_rate_limit_hit(string $key, int $maxAttempts, int $windowSeconds): bool
{
    if (!isset($_SESSION['rl_rate_limits']) || !is_array($_SESSION['rl_rate_limits'])) {
        $_SESSION['rl_rate_limits'] = [];
    }

    if (!isset($_SESSION['rl_rate_limits'][$key])) {
        $_SESSION['rl_rate_limits'][$key] = [];
    }

    $_SESSION['rl_rate_limits'][$key] = array_values(array_filter(
        (array) $_SESSION['rl_rate_limits'][$key],
        static function ($timestamp) use ($windowSeconds): bool {
            return (time() - (int) $timestamp) < $windowSeconds;
        }
    ));

    if (count($_SESSION['rl_rate_limits'][$key]) >= $maxAttempts) {
        return true;
    }

    $_SESSION['rl_rate_limits'][$key][] = time();
    return false;
}

function rl_page_content(string $pageSlug, string $contentKey, string $defaultValue = ''): string
{
    $db = rl_db();
    if (!$db) {
        return $defaultValue;
    }

    $statement = $db->prepare('SELECT content_value FROM page_contents WHERE page_slug = :page_slug AND content_key = :content_key LIMIT 1');
    $statement->execute([
        'page_slug' => $pageSlug,
        'content_key' => $contentKey,
    ]);

    $value = $statement->fetchColumn();
    return $value !== false ? (string) $value : $defaultValue;
}

function rl_page_contents(string $pageSlug): array
{
    $db = rl_db();
    if (!$db) {
        return [];
    }

    $statement = $db->prepare('SELECT content_key, content_value FROM page_contents WHERE page_slug = :page_slug');
    $statement->execute(['page_slug' => $pageSlug]);
    $rows = $statement->fetchAll();

    $result = [];
    foreach ($rows as $row) {
        $result[(string) $row['content_key']] = (string) $row['content_value'];
    }

    return $result;
}

function rl_save_page_contents(string $pageSlug, array $contentMap): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    $user = $_SESSION['rl_admin_user'] ?? null;
    $adminId = is_array($user) && !empty($user['id']) ? (int) $user['id'] : null;

    $statement = $db->prepare(
        'INSERT INTO page_contents (page_slug, content_key, content_value, updated_by_admin_id)
         VALUES (:page_slug, :content_key, :content_value, :updated_by_admin_id)
         ON DUPLICATE KEY UPDATE content_value = VALUES(content_value), updated_by_admin_id = VALUES(updated_by_admin_id), updated_at = NOW()'
    );

    foreach ($contentMap as $key => $value) {
        $statement->execute([
            'page_slug' => $pageSlug,
            'content_key' => trim((string) $key),
            'content_value' => trim((string) $value),
            'updated_by_admin_id' => $adminId,
        ]);
    }
}

function rl_track_event(string $eventType, string $pageSlug, string $meta = ''): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }

    $statement = $db->prepare(
        'INSERT INTO analytics_events (event_type, page_slug, event_meta, ip_address, user_agent)
         VALUES (:event_type, :page_slug, :event_meta, :ip_address, :user_agent)'
    );
    $statement->execute([
        'event_type' => trim($eventType),
        'page_slug' => trim($pageSlug),
        'event_meta' => trim($meta),
        'ip_address' => rl_client_ip(),
        'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
    ]);
}

function rl_send_notification_email(string $recipient, string $subject, string $body): bool
{
    $db = rl_db();
    $status = 'queued';
    $errorText = null;
    $sentAt = null;

    try {
        $sent = rl_smtp_send($recipient, $recipient, $subject, $body);
        if ($sent) {
            $status = 'sent';
            $sentAt = date('Y-m-d H:i:s');
        } else {
            $status = 'failed';
            $errorText = 'Mailer returned false â€” check SMTP settings or PHP mail() config.';
        }
    } catch (Throwable $e) {
        $status = 'failed';
        $errorText = $e->getMessage();
    }

    if ($db) {
        try {
            $statement = $db->prepare(
                'INSERT INTO notifications_log (channel, recipient, subject, body, send_status, error_text, sent_at)
                 VALUES (:channel, :recipient, :subject, :body, :send_status, :error_text, :sent_at)'
            );
            $statement->execute([
                'channel' => 'email',
                'recipient' => $recipient,
                'subject' => $subject,
                'body' => $body,
                'send_status' => $status,
                'error_text' => $errorText,
                'sent_at' => $sentAt,
            ]);
        } catch (Throwable $e) {
            rl_log_error('notifications_log insert error: ' . $e->getMessage());
        }
    }

    return $status === 'sent';
}

function rl_send_notification_email_with_attachment(
    string $recipient,
    string $subject,
    string $body,
    string $attachmentFileName,
    string $attachmentBinary,
    string $attachmentMime = 'application/pdf'
): bool {
    $db = rl_db();
    $status = 'queued';
    $errorText = null;
    $sentAt = null;

    try {
        $sent = rl_smtp_send_with_attachment($recipient, $recipient, $subject, $body, $attachmentFileName, $attachmentBinary, $attachmentMime);
        if ($sent) {
            $status = 'sent';
            $sentAt = date('Y-m-d H:i:s');
        } else {
            $status = 'failed';
            $errorText = 'Mailer returned false while sending attachment.';
        }
    } catch (Throwable $e) {
        $status = 'failed';
        $errorText = $e->getMessage();
    }

    if ($db) {
        try {
            $statement = $db->prepare(
                'INSERT INTO notifications_log (channel, recipient, subject, body, send_status, error_text, sent_at)
                 VALUES (:channel, :recipient, :subject, :body, :send_status, :error_text, :sent_at)'
            );
            $statement->execute([
                'channel' => 'email',
                'recipient' => $recipient,
                'subject' => $subject,
                'body' => $body,
                'send_status' => $status,
                'error_text' => $errorText,
                'sent_at' => $sentAt,
            ]);
        } catch (Throwable $e) {
            rl_log_error('notifications_log insert error: ' . $e->getMessage());
        }
    }

    return $status === 'sent';
}

function rl_ensure_admin_notifications_table(): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }

    $db->exec(
        'CREATE TABLE IF NOT EXISTS admin_notifications (
          id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          message TEXT NOT NULL,
          link VARCHAR(255) NULL,
          is_read TINYINT(1) NOT NULL DEFAULT 0,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          INDEX idx_admin_notifications_read (is_read),
          INDEX idx_admin_notifications_created (created_at)
        )'
    );
}

function rl_admin_notification(string $message, string $link = 'index.php'): void
{
    $db = rl_db();
    if (!$db || trim($message) === '') {
        return;
    }

    try {
        rl_ensure_admin_notifications_table();
        $message = trim($message);
        $link = trim($link) !== '' ? trim($link) : 'index.php';
        $existing = $db->prepare(
            'SELECT id FROM admin_notifications
             WHERE message = :message AND link = :link AND created_at >= CURDATE()
             LIMIT 1'
        );
        $existing->execute(['message' => $message, 'link' => $link]);
        if ($existing->fetchColumn()) {
            return;
        }

        $statement = $db->prepare(
            'INSERT INTO admin_notifications (message, link, is_read) VALUES (:message, :link, 0)'
        );
        $statement->execute(['message' => $message, 'link' => $link]);
    } catch (Throwable $exception) {
        rl_log_error('Admin notification error: ' . $exception->getMessage());
    }
}

function rl_ensure_invoices_table(): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }

    $db->exec(
        'CREATE TABLE IF NOT EXISTS invoices (
          id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          invoice_number VARCHAR(40) NOT NULL UNIQUE,
          invoice_date DATE NOT NULL,
          branch_slug VARCHAR(120) NULL,
          is_reservation TINYINT UNSIGNED NOT NULL DEFAULT 0,
                    company_name VARCHAR(180) NOT NULL DEFAULT "Ran Lanka",
                    company_address TEXT NULL,
                    company_email VARCHAR(150) NULL,
                    company_phone VARCHAR(80) NULL,
          customer_name VARCHAR(150) NOT NULL,
          customer_address TEXT NOT NULL,
          customer_email VARCHAR(150) NOT NULL,
          customer_phone VARCHAR(80) NOT NULL,
          customer_id_number VARCHAR(80) NULL,
          item_description TEXT NOT NULL,
          item_rows_json LONGTEXT NULL,
          notes TEXT NULL,
          amount DECIMAL(12,2) NOT NULL DEFAULT 0,
          discount DECIMAL(12,2) NOT NULL DEFAULT 0,
          total DECIMAL(12,2) NOT NULL DEFAULT 0,
          payment_type VARCHAR(40) NULL,
          advance_payment_type VARCHAR(40) NULL,
          paid_amount DECIMAL(12,2) NULL,
          balance_amount DECIMAL(12,2) NULL,
          show_stamp TINYINT UNSIGNED NOT NULL DEFAULT 1,
          email_sent_at DATETIME NULL,
          email_send_status VARCHAR(30) NOT NULL DEFAULT "pending",
          email_error_text TEXT NULL,
          public_token CHAR(64) NULL,
          public_shared_at DATETIME NULL,
          created_by_admin_id BIGINT UNSIGNED NULL,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          INDEX idx_invoices_customer_name (customer_name),
          INDEX idx_invoices_created_at (created_at),
          UNIQUE INDEX idx_invoices_public_token (public_token)
        )'
    );

    if (!$db->query("SHOW COLUMNS FROM invoices LIKE 'is_reservation'")->fetch()) {
        $db->exec('ALTER TABLE invoices ADD COLUMN is_reservation TINYINT UNSIGNED NOT NULL DEFAULT 0');
    }

    $branchColumn = null;
    try {
        $branchColumn = $db->query("SHOW COLUMNS FROM invoices LIKE 'branch_slug'")->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $exception) {
        $branchColumn = null;
    }
    if (!$branchColumn) {
        try {
            $db->exec('ALTER TABLE invoices ADD COLUMN branch_slug VARCHAR(120) NULL AFTER invoice_date');
        } catch (Throwable $exception) {
            // Try again without a column position for older MySQL variants.
            try {
                $db->exec('ALTER TABLE invoices ADD COLUMN branch_slug VARCHAR(120) NULL');
            } catch (Throwable $ignored) {
                // The query layer below will report the database migration issue clearly.
            }
        }
    }

    try {
        $db->exec('ALTER TABLE invoices ADD COLUMN item_rows_json LONGTEXT NULL AFTER item_description');
    } catch (Throwable $exception) {
        // Column may already exist on upgraded installations.
    }

    if (!$db->query("SHOW COLUMNS FROM invoices LIKE 'notes'")->fetch()) {
        $db->exec('ALTER TABLE invoices ADD COLUMN notes TEXT NULL AFTER item_rows_json');
    }

    try {
        $db->exec('ALTER TABLE invoices ADD COLUMN company_name VARCHAR(180) NOT NULL DEFAULT "Ran Lanka" AFTER invoice_date');
    } catch (Throwable $exception) {
        // Column may already exist on upgraded installations.
    }

    try {
        $db->exec('ALTER TABLE invoices ADD COLUMN company_address TEXT NULL AFTER company_name');
    } catch (Throwable $exception) {
        // Column may already exist on upgraded installations.
    }

    try {
        $db->exec('ALTER TABLE invoices ADD COLUMN company_email VARCHAR(150) NULL AFTER company_address');
    } catch (Throwable $exception) {
        // Column may already exist on upgraded installations.
    }

    try {
        $db->exec('ALTER TABLE invoices ADD COLUMN company_phone VARCHAR(80) NULL AFTER company_email');
    } catch (Throwable $exception) {
        // Column may already exist on upgraded installations.
    }

    try {
        $db->exec('ALTER TABLE invoices ADD COLUMN customer_id_number VARCHAR(80) NULL AFTER customer_phone');
    } catch (Throwable $exception) {
        // Column may already exist on upgraded installations.
    }
    try {
        $db->exec('ALTER TABLE invoices ADD COLUMN customer_phone_alt VARCHAR(80) NULL AFTER customer_phone');
    } catch (Throwable $exception) {
        // Column may already exist on upgraded installations.
    }

    try {
        $db->exec('ALTER TABLE invoices ADD COLUMN payment_type VARCHAR(40) NULL AFTER total');
    } catch (Throwable $exception) {
        // Column may already exist on upgraded installations.
    }

    try {
        $db->exec('ALTER TABLE invoices ADD COLUMN paid_amount DECIMAL(12,2) NULL AFTER payment_type');
    } catch (Throwable $exception) {
        // Column may already exist on upgraded installations.
    }

    try {
        $db->exec('ALTER TABLE invoices ADD COLUMN advance_payment_type VARCHAR(40) NULL AFTER payment_type');
    } catch (Throwable $exception) {
        // Column may already exist on upgraded installations.
    }

    try {
        $db->exec('ALTER TABLE invoices ADD COLUMN balance_amount DECIMAL(12,2) NULL AFTER paid_amount');
    } catch (Throwable $exception) {
        // Column may already exist on upgraded installations.
    }

    try {
        $db->exec('ALTER TABLE invoices ADD COLUMN show_stamp TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER balance_amount');
    } catch (Throwable $exception) {
        // Column may already exist on upgraded installations.
    }

    try {
        $db->exec('ALTER TABLE invoices ADD COLUMN public_token CHAR(64) NULL AFTER email_error_text');
    } catch (Throwable $exception) {
        // Column may already exist on upgraded installations.
    }

    try {
        $db->exec('ALTER TABLE invoices ADD COLUMN public_shared_at DATETIME NULL AFTER public_token');
    } catch (Throwable $exception) {
        // Column may already exist on upgraded installations.
    }

    try {
        $db->exec('ALTER TABLE invoices ADD UNIQUE INDEX idx_invoices_public_token (public_token)');
    } catch (Throwable $exception) {
        // Index may already exist on upgraded installations.
    }
}

function rl_invoice_public_token(int $invoiceId): string
{
    $db = rl_db();
    if (!$db || $invoiceId <= 0) {
        throw new RuntimeException('Invoice share link could not be created.');
    }
    rl_ensure_invoices_table();

    $statement = $db->prepare('SELECT public_token FROM invoices WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $invoiceId]);
    $token = trim((string) ($statement->fetchColumn() ?: ''));
    if ($token !== '') {
        return $token;
    }

    for ($attempt = 0; $attempt < 3; $attempt++) {
        $token = bin2hex(random_bytes(32));
        try {
            $update = $db->prepare(
                'UPDATE invoices SET public_token = :token, public_shared_at = NOW() WHERE id = :id AND public_token IS NULL'
            );
            $update->execute(['token' => $token, 'id' => $invoiceId]);
            if ($update->rowCount() > 0) {
                return $token;
            }
        } catch (Throwable $exception) {
            if ($attempt === 2) {
                throw $exception;
            }
        }

        $statement->execute(['id' => $invoiceId]);
        $existingToken = trim((string) ($statement->fetchColumn() ?: ''));
        if ($existingToken !== '') {
            return $existingToken;
        }
    }
    throw new RuntimeException('Invoice share link could not be created.');
}

function rl_invoice_by_public_token(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }
    $db = rl_db();
    if (!$db) {
        return null;
    }
    rl_ensure_invoices_table();
    $statement = $db->prepare('SELECT * FROM invoices WHERE public_token = :token LIMIT 1');
    $statement->execute(['token' => $token]);
    $invoice = $statement->fetch();
    return $invoice ?: null;
}

function rl_next_invoice_number(): string
{
    $db = rl_db();
    if (!$db) {
        return 'INV-' . date('Ymd-His');
    }

    rl_ensure_invoices_table();

    $prefix = 'INV-' . date('Ym') . '-';
    $statement = $db->prepare('SELECT invoice_number FROM invoices WHERE invoice_number LIKE :prefix ORDER BY id DESC LIMIT 1');
    $statement->execute(['prefix' => $prefix . '%']);
    $lastNumber = (string) ($statement->fetchColumn() ?: '');

    $next = 1;
    if ($lastNumber !== '' && preg_match('/^(INV-\d{6}-)(\d{4})$/', $lastNumber, $matches)) {
        $next = ((int) $matches[2]) + 1;
    }

    return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
}

function rl_create_invoice(array $data): int
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    rl_ensure_invoices_table();

    $companyName = trim((string) ($data['company_name'] ?? ''));
    $companyAddress = trim((string) ($data['company_address'] ?? ''));
    $companyEmail = trim((string) ($data['company_email'] ?? ''));
    $companyPhone = trim((string) ($data['company_phone'] ?? ''));
    $customerName = trim((string) ($data['customer_name'] ?? ''));
    $customerAddress = trim((string) ($data['customer_address'] ?? ''));
    $customerEmail = trim((string) ($data['customer_email'] ?? ''));
    $customerPhone = trim((string) ($data['customer_phone'] ?? ''));
    $customerPhoneAlt = trim((string) ($data['customer_phone_alt'] ?? ''));
    $customerIdNumber = trim((string) ($data['customer_id_number'] ?? ''));
    $itemDescription = trim((string) ($data['item_description'] ?? ''));
    $itemRowsJson = trim((string) ($data['item_rows_json'] ?? ''));
    $amount = max(0, (float) ($data['amount'] ?? 0));
    $discount = max(0, (float) ($data['discount'] ?? 0));
    $total = max(0, $amount - $discount);
    $paidAmount = array_key_exists('paid_amount', $data) && $data['paid_amount'] !== null && trim((string) $data['paid_amount']) !== ''
        ? max(0, (float) $data['paid_amount'])
        : null;
    $balanceAmount = $paidAmount !== null ? max(0, $total - $paidAmount) : null;
    $invoiceDate = trim((string) ($data['invoice_date'] ?? date('Y-m-d')));

    if ($customerName === '' || $customerAddress === '' || $customerPhone === '' || $itemDescription === '') {
        throw new RuntimeException('Customer fields, item, and contact details are required.');
    }

    if ($companyName === '') {
        $companyName = 'Ran Lanka';
    }

    if ($customerEmail !== '' && !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Invalid customer email address.');
    }

    $invoiceNumber = trim((string) ($data['invoice_number'] ?? ''));
    if ($invoiceNumber === '') {
        $invoiceNumber = rl_next_invoice_number();
    }

    $admin = $_SESSION['rl_admin_user'] ?? null;
    $adminId = is_array($admin) && !empty($admin['id']) ? (int) $admin['id'] : null;


    $statement = $db->prepare(
        'INSERT INTO invoices
         (invoice_number, invoice_date, branch_slug, company_name, company_address, company_email, company_phone, customer_name, customer_address, customer_email, customer_phone, customer_phone_alt, customer_id_number, item_description, item_rows_json, notes, amount, discount, total, payment_type, advance_payment_type, paid_amount, balance_amount, show_stamp, created_by_admin_id)
         VALUES
         (:invoice_number, :invoice_date, :branch_slug, :company_name, :company_address, :company_email, :company_phone, :customer_name, :customer_address, :customer_email, :customer_phone, :customer_phone_alt, :customer_id_number, :item_description, :item_rows_json, :notes, :amount, :discount, :total, :payment_type, :advance_payment_type, :paid_amount, :balance_amount, :show_stamp, :created_by_admin_id)'
    );

    $statement->execute([
        'invoice_number' => $invoiceNumber,
        'invoice_date' => $invoiceDate,
        'branch_slug' => function_exists('rl_admin_branch_slug') ? rl_admin_branch_slug() : 'head-office',
        'company_name' => $companyName,
        'company_address' => ($companyAddress !== '' ? $companyAddress : null),
        'company_email' => ($companyEmail !== '' ? $companyEmail : null),
        'company_phone' => ($companyPhone !== '' ? $companyPhone : null),
        'customer_name' => $customerName,
        'customer_address' => $customerAddress,
        'customer_email' => $customerEmail,
        'customer_phone' => $customerPhone,
        'customer_phone_alt' => ($customerPhoneAlt !== '' ? $customerPhoneAlt : null),
        'customer_id_number' => ($customerIdNumber !== '' ? $customerIdNumber : null),
        'item_description' => $itemDescription,
        'item_rows_json' => ($itemRowsJson !== '' ? $itemRowsJson : null),
        'amount' => number_format($amount, 2, '.', ''),
        'discount' => number_format($discount, 2, '.', ''),
        'total' => number_format($total, 2, '.', ''),
        'payment_type' => (string)($data['payment_type'] ?? null),
        'advance_payment_type' => trim((string) ($data['advance_payment_type'] ?? '')) !== '' ? trim((string) $data['advance_payment_type']) : null,
        'paid_amount' => $paidAmount !== null ? number_format($paidAmount, 2, '.', '') : null,
        'balance_amount' => $balanceAmount !== null ? number_format($balanceAmount, 2, '.', '') : null,
        'show_stamp' => array_key_exists('show_stamp', $data) ? (!empty($data['show_stamp']) ? 1 : 0) : 1,
        'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
        'created_by_admin_id' => $adminId,
    ]);

    $invoiceId = (int) $db->lastInsertId();
    // Every invoice receives its permanent private customer URL as soon as it is created.
    rl_invoice_public_token($invoiceId);
    rl_auto_create_gold_testing_report_for_invoice($invoiceId, rl_invoice_by_id($invoiceId) ?: []);
    rl_admin_notification(
        'New invoice ' . $invoiceNumber . ' created for ' . $customerName,
        'invoice-list.php?q=' . rawurlencode($invoiceNumber)
    );
    // The bridge is installed only in the local XAMPP checkout.
    $localCustomerBridge = 'C:/xamppsnew/htdocs/ranlankabusiness/integration/local-customer-sync.php';
    if (PHP_OS_FAMILY === 'Windows' && is_file($localCustomerBridge)) {
        try {
            require_once $localCustomerBridge;
            rl_local_sync_invoice_customer(rl_invoice_by_id($invoiceId));
        } catch (Throwable $exception) {
            error_log('Local invoice customer sync failed: ' . $exception->getMessage());
        }
    }
    return $invoiceId;
}

function rl_update_invoice(int $invoiceId, array $data): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    rl_ensure_invoices_table();
    if (!rl_invoice_by_id($invoiceId)) {
        throw new RuntimeException('Invoice not found or you do not have access to it.');
    }

    $companyName = trim((string) ($data['company_name'] ?? ''));
    $companyAddress = trim((string) ($data['company_address'] ?? ''));
    $companyEmail = trim((string) ($data['company_email'] ?? ''));
    $companyPhone = trim((string) ($data['company_phone'] ?? ''));
    $customerName = trim((string) ($data['customer_name'] ?? ''));
    $customerAddress = trim((string) ($data['customer_address'] ?? ''));
    $customerEmail = trim((string) ($data['customer_email'] ?? ''));
    $customerPhone = trim((string) ($data['customer_phone'] ?? ''));
    $customerPhoneAlt = trim((string) ($data['customer_phone_alt'] ?? ''));
    $customerIdNumber = trim((string) ($data['customer_id_number'] ?? ''));
    $itemDescription = trim((string) ($data['item_description'] ?? ''));
    $itemRowsJson = trim((string) ($data['item_rows_json'] ?? ''));
    $amount = max(0, (float) ($data['amount'] ?? 0));
    $discount = max(0, (float) ($data['discount'] ?? 0));
    $total = max(0, $amount - $discount);
    $paidAmount = array_key_exists('paid_amount', $data) && $data['paid_amount'] !== null && trim((string) $data['paid_amount']) !== ''
        ? max(0, (float) $data['paid_amount'])
        : null;
    $balanceAmount = $paidAmount !== null ? max(0, $total - $paidAmount) : null;
    $invoiceDate = trim((string) ($data['invoice_date'] ?? date('Y-m-d')));
    $invoiceNumber = trim((string) ($data['invoice_number'] ?? ''));

    if ($invoiceId <= 0 || $invoiceNumber === '' || $customerName === '' || $customerAddress === '' || $customerPhone === '' || $itemDescription === '') {
        throw new RuntimeException('Invoice number, customer fields, item, and contact details are required.');
    }

    if ($companyName === '') {
        $companyName = 'Ran Lanka';
    }

    if ($customerEmail !== '' && !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Invalid customer email address.');
    }

    $statement = $db->prepare(
        'UPDATE invoices
         SET invoice_number = :invoice_number,
             invoice_date = :invoice_date,
             company_name = :company_name,
             company_address = :company_address,
             company_email = :company_email,
             company_phone = :company_phone,
             customer_name = :customer_name,
             customer_address = :customer_address,
             customer_email = :customer_email,
             customer_phone = :customer_phone,
             customer_phone_alt = :customer_phone_alt,
             customer_id_number = :customer_id_number,
             item_description = :item_description,
             item_rows_json = :item_rows_json,
             notes = :notes,
             amount = :amount,
             discount = :discount,
             total = :total,
             payment_type = :payment_type,
             advance_payment_type = :advance_payment_type,
             paid_amount = :paid_amount,
             balance_amount = :balance_amount,
             show_stamp = COALESCE(:show_stamp, show_stamp),
             updated_at = NOW()
         WHERE id = :id'
    );

    $statement->execute([
        'id' => $invoiceId,
        'invoice_number' => $invoiceNumber,
        'invoice_date' => $invoiceDate,
        'company_name' => $companyName,
        'company_address' => ($companyAddress !== '' ? $companyAddress : null),
        'company_email' => ($companyEmail !== '' ? $companyEmail : null),
        'company_phone' => ($companyPhone !== '' ? $companyPhone : null),
        'customer_name' => $customerName,
        'customer_address' => $customerAddress,
        'customer_email' => $customerEmail,
        'customer_phone' => $customerPhone,
        'customer_phone_alt' => ($customerPhoneAlt !== '' ? $customerPhoneAlt : null),
        'customer_id_number' => ($customerIdNumber !== '' ? $customerIdNumber : null),
        'item_description' => $itemDescription,
        'item_rows_json' => ($itemRowsJson !== '' ? $itemRowsJson : null),
        'amount' => number_format($amount, 2, '.', ''),
        'discount' => number_format($discount, 2, '.', ''),
        'total' => number_format($total, 2, '.', ''),
        'payment_type' => (string) ($data['payment_type'] ?? ''),
        'advance_payment_type' => trim((string) ($data['advance_payment_type'] ?? '')) !== '' ? trim((string) $data['advance_payment_type']) : null,
        'paid_amount' => $paidAmount !== null ? number_format($paidAmount, 2, '.', '') : null,
        'balance_amount' => $balanceAmount !== null ? number_format($balanceAmount, 2, '.', '') : null,
        'show_stamp' => array_key_exists('show_stamp', $data) ? (!empty($data['show_stamp']) ? 1 : 0) : null,
        'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
    ]);
}

function rl_invoice_by_id(int $invoiceId): ?array
{
    $db = rl_db();
    if (!$db) {
        return null;
    }

    rl_ensure_invoices_table();

    $where = 'WHERE i.id = :id';
    $params = ['id' => $invoiceId];
    if (function_exists('rl_admin_is_head_office') && !rl_admin_is_head_office()) {
        $where .= ' AND COALESCE(i.branch_slug, "head-office") = :branch_slug';
        $params['branch_slug'] = rl_admin_branch_slug();
    }
    $statement = $db->prepare(
        'SELECT i.*, au.full_name AS created_by_name
         FROM invoices i
         LEFT JOIN admin_users au ON au.id = i.created_by_admin_id
         ' . $where . '
         LIMIT 1'
    );
    $statement->execute($params);
    $row = $statement->fetch();

    return $row ?: null;
}

function rl_invoices_page(string $search = '', int $page = 1, int $perPage = 20, string $dateFrom = '', string $dateTo = '', string $branchSlug = '', bool $reservationsOnly = false): array
{
    $db = rl_db();
    if (!$db) {
        return ['items' => [], 'total' => 0, 'page' => 1, 'perPage' => $perPage];
    }

    rl_ensure_invoices_table();

    $conditions = [];
    $params = [];

    if ($reservationsOnly) {
        $conditions[] = 'i.is_reservation = 1';
    }

    if (function_exists('rl_admin_is_head_office') && !rl_admin_is_head_office()) {
        $conditions[] = 'COALESCE(i.branch_slug, "head-office") = :branch_slug';
        $params['branch_slug'] = rl_admin_branch_slug();
    } elseif ($branchSlug !== '') {
        $conditions[] = 'COALESCE(i.branch_slug, "head-office") = :branch_slug';
        $params['branch_slug'] = $branchSlug;
    }

    $search = trim($search);
    if ($search !== '') {
        $conditions[] = '(invoice_number LIKE :search OR customer_name LIKE :search OR customer_email LIKE :search OR customer_phone LIKE :search OR customer_id_number LIKE :search)';
        $params['search'] = '%' . $search . '%';
    }

    if ($dateFrom !== '') {
        $conditions[] = 'invoice_date >= :date_from';
        $params['date_from'] = $dateFrom;
    }
    if ($dateTo !== '') {
        $conditions[] = 'invoice_date <= :date_to';
        $params['date_to'] = $dateTo;
    }
    $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';

    $countStmt = $db->prepare('SELECT COUNT(*) FROM invoices i' . $where);
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $perPage = max(5, min(100, $perPage));
    $page = max(1, $page);
    $offset = ($page - 1) * $perPage;

    $stmt = $db->prepare(
        'SELECT i.*, au.full_name AS created_by_name
         FROM invoices i
         LEFT JOIN admin_users au ON au.id = i.created_by_admin_id'
         . $where .
        ' ORDER BY i.created_at DESC, i.id DESC LIMIT :limit OFFSET :offset'
    );

    foreach ($params as $name => $value) {
        $stmt->bindValue(':' . $name, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return ['items' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'perPage' => $perPage];
}

function rl_mark_invoice_email_status(int $invoiceId, bool $sent, ?string $errorText = null): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }

    rl_ensure_invoices_table();

    $statement = $db->prepare(
        'UPDATE invoices
         SET email_sent_at = :email_sent_at,
             email_send_status = :email_send_status,
             email_error_text = :email_error_text,
             updated_at = NOW()
         WHERE id = :id'
    );

    $statement->execute([
        'id' => $invoiceId,
        'email_sent_at' => $sent ? date('Y-m-d H:i:s') : null,
        'email_send_status' => $sent ? 'sent' : 'failed',
        'email_error_text' => $sent ? null : trim((string) $errorText),
    ]);
}

function rl_ensure_valuation_reports_table(): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }

    $db->exec(
        'CREATE TABLE IF NOT EXISTS valuation_reports (
          id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          report_number VARCHAR(50) NOT NULL UNIQUE,
          report_date DATE NOT NULL,
          customer_name VARCHAR(150) NOT NULL,
          customer_address TEXT NULL,
          customer_phone VARCHAR(80) NULL,
          customer_id_number VARCHAR(80) NULL,
          passport_number VARCHAR(80) NULL,
          bank_name VARCHAR(150) NULL,
          bank_account_number VARCHAR(100) NULL,
          purpose VARCHAR(160) NULL,
          item_rows_json LONGTEXT NULL,
          total_weight DECIMAL(12,3) NOT NULL DEFAULT 0,
          total_value DECIMAL(12,2) NOT NULL DEFAULT 0,
          remarks TEXT NULL,
          valid_until DATE NULL,
          created_by_admin_id BIGINT UNSIGNED NULL,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          INDEX idx_valuation_reports_customer_name (customer_name),
          INDEX idx_valuation_reports_created_at (created_at)
        )'
    );

    $columns = $db->query('SHOW COLUMNS FROM valuation_reports')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('passport_number', $columns, true)) {
        $db->exec('ALTER TABLE valuation_reports ADD COLUMN passport_number VARCHAR(80) NULL AFTER customer_id_number');
    }
    if (!in_array('bank_name', $columns, true)) {
        $db->exec('ALTER TABLE valuation_reports ADD COLUMN bank_name VARCHAR(150) NULL AFTER passport_number');
    }
    if (!in_array('bank_account_number', $columns, true)) {
        $db->exec('ALTER TABLE valuation_reports ADD COLUMN bank_account_number VARCHAR(100) NULL AFTER bank_name');
    }
}

function rl_next_valuation_report_number(): string
{
    $db = rl_db();
    if (!$db) {
        return 'VAL-' . date('Ymd-His');
    }

    rl_ensure_valuation_reports_table();

    $prefix = 'VAL-' . date('Ym') . '-';
    $statement = $db->prepare('SELECT report_number FROM valuation_reports WHERE report_number LIKE :prefix ORDER BY id DESC LIMIT 1');
    $statement->execute(['prefix' => $prefix . '%']);
    $lastNumber = (string) ($statement->fetchColumn() ?: '');

    $next = 1;
    if ($lastNumber !== '' && preg_match('/^(VAL-\d{6}-)(\d{4})$/', $lastNumber, $matches)) {
        $next = ((int) $matches[2]) + 1;
    }

    return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
}

function rl_create_valuation_report(array $data): int
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    rl_ensure_valuation_reports_table();

    $reportNumber = trim((string) ($data['report_number'] ?? ''));
    if ($reportNumber === '') {
        $reportNumber = rl_next_valuation_report_number();
    }

    $customerName = trim((string) ($data['customer_name'] ?? ''));
    $reportDate = trim((string) ($data['report_date'] ?? date('Y-m-d')));
    $itemRowsJson = trim((string) ($data['item_rows_json'] ?? ''));
    if ($customerName === '' || $itemRowsJson === '') {
        throw new RuntimeException('Customer name and valuation item rows are required.');
    }

    $admin = $_SESSION['rl_admin_user'] ?? null;
    $adminId = is_array($admin) && !empty($admin['id']) ? (int) $admin['id'] : null;

    $statement = $db->prepare(
        'INSERT INTO valuation_reports
         (report_number, report_date, customer_name, customer_address, customer_phone, customer_id_number, passport_number, bank_name, bank_account_number, purpose, item_rows_json, total_weight, total_value, remarks, valid_until, created_by_admin_id)
         VALUES
         (:report_number, :report_date, :customer_name, :customer_address, :customer_phone, :customer_id_number, :passport_number, :bank_name, :bank_account_number, :purpose, :item_rows_json, :total_weight, :total_value, :remarks, :valid_until, :created_by_admin_id)'
    );

    $statement->execute([
        'report_number' => $reportNumber,
        'report_date' => $reportDate,
        'customer_name' => $customerName,
        'customer_address' => trim((string) ($data['customer_address'] ?? '')) ?: null,
        'customer_phone' => trim((string) ($data['customer_phone'] ?? '')) ?: null,
        'customer_id_number' => trim((string) ($data['customer_id_number'] ?? '')) ?: null,
        'passport_number' => trim((string) ($data['passport_number'] ?? '')) ?: null,
        'bank_name' => trim((string) ($data['bank_name'] ?? '')) ?: null,
        'bank_account_number' => trim((string) ($data['bank_account_number'] ?? '')) ?: null,
        'purpose' => trim((string) ($data['purpose'] ?? '')) ?: null,
        'item_rows_json' => $itemRowsJson,
        'total_weight' => number_format(max(0, (float) ($data['total_weight'] ?? 0)), 3, '.', ''),
        'total_value' => number_format(max(0, (float) ($data['total_value'] ?? 0)), 2, '.', ''),
        'remarks' => trim((string) ($data['remarks'] ?? '')) ?: null,
        'valid_until' => trim((string) ($data['valid_until'] ?? '')) ?: null,
        'created_by_admin_id' => $adminId,
    ]);

    $invoiceId = (int) $db->lastInsertId();
    return $invoiceId;
}

function rl_update_valuation_report(int $reportId, array $data): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    rl_ensure_valuation_reports_table();

    $reportNumber = trim((string) ($data['report_number'] ?? ''));
    $customerName = trim((string) ($data['customer_name'] ?? ''));
    $reportDate = trim((string) ($data['report_date'] ?? date('Y-m-d')));
    $itemRowsJson = trim((string) ($data['item_rows_json'] ?? ''));
    if ($reportId <= 0 || $reportNumber === '' || $customerName === '' || $itemRowsJson === '') {
        throw new RuntimeException('Report number, customer name, and item rows are required.');
    }

    $statement = $db->prepare(
        'UPDATE valuation_reports
         SET report_number = :report_number,
             report_date = :report_date,
             customer_name = :customer_name,
             customer_address = :customer_address,
             customer_phone = :customer_phone,
             customer_id_number = :customer_id_number,
             passport_number = :passport_number,
             bank_name = :bank_name,
             bank_account_number = :bank_account_number,
             purpose = :purpose,
             item_rows_json = :item_rows_json,
             total_weight = :total_weight,
             total_value = :total_value,
             remarks = :remarks,
             valid_until = :valid_until,
             updated_at = NOW()
         WHERE id = :id'
    );

    $statement->execute([
        'id' => $reportId,
        'report_number' => $reportNumber,
        'report_date' => $reportDate,
        'customer_name' => $customerName,
        'customer_address' => trim((string) ($data['customer_address'] ?? '')) ?: null,
        'customer_phone' => trim((string) ($data['customer_phone'] ?? '')) ?: null,
        'customer_id_number' => trim((string) ($data['customer_id_number'] ?? '')) ?: null,
        'passport_number' => trim((string) ($data['passport_number'] ?? '')) ?: null,
        'bank_name' => trim((string) ($data['bank_name'] ?? '')) ?: null,
        'bank_account_number' => trim((string) ($data['bank_account_number'] ?? '')) ?: null,
        'purpose' => trim((string) ($data['purpose'] ?? '')) ?: null,
        'item_rows_json' => $itemRowsJson,
        'total_weight' => number_format(max(0, (float) ($data['total_weight'] ?? 0)), 3, '.', ''),
        'total_value' => number_format(max(0, (float) ($data['total_value'] ?? 0)), 2, '.', ''),
        'remarks' => trim((string) ($data['remarks'] ?? '')) ?: null,
        'valid_until' => trim((string) ($data['valid_until'] ?? '')) ?: null,
    ]);
}

function rl_delete_valuation_report(int $reportId): bool
{
    $db = rl_db();
    if (!$db || $reportId <= 0) {
        return false;
    }

    rl_ensure_valuation_reports_table();
    $statement = $db->prepare('DELETE FROM valuation_reports WHERE id = :id');
    return $statement->execute(['id' => $reportId]);
}

function rl_valuation_report_by_id(int $reportId): ?array
{
    $db = rl_db();
    if (!$db) {
        return null;
    }

    rl_ensure_valuation_reports_table();
    $statement = $db->prepare(
        'SELECT vr.*, au.full_name AS created_by_name
         FROM valuation_reports vr
         LEFT JOIN admin_users au ON au.id = vr.created_by_admin_id
         WHERE vr.id = :id
         LIMIT 1'
    );
    $statement->execute(['id' => $reportId]);
    $row = $statement->fetch();

    return $row ?: null;
}

function rl_valuation_reports_page(string $search = '', int $page = 1, int $perPage = 20): array
{
    $db = rl_db();
    if (!$db) {
        return ['items' => [], 'total' => 0, 'page' => 1, 'perPage' => $perPage];
    }

    rl_ensure_valuation_reports_table();

    $conditions = [];
    $params = [];
    $search = trim($search);
    if ($search !== '') {
        $conditions[] = '(report_number LIKE :search OR customer_name LIKE :search OR customer_phone LIKE :search OR customer_id_number LIKE :search)';
        $params['search'] = '%' . $search . '%';
    }

    $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    $countStmt = $db->prepare('SELECT COUNT(*) FROM valuation_reports' . $where);
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $perPage = max(5, min(100, $perPage));
    $page = max(1, $page);
    $offset = ($page - 1) * $perPage;

    $stmt = $db->prepare(
        'SELECT vr.*, au.full_name AS created_by_name
         FROM valuation_reports vr
         LEFT JOIN admin_users au ON au.id = vr.created_by_admin_id'
         . $where .
        ' ORDER BY vr.created_at DESC, vr.id DESC LIMIT :limit OFFSET :offset'
    );
    foreach ($params as $name => $value) {
        $stmt->bindValue(':' . $name, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return ['items' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'perPage' => $perPage];
}

function rl_gold_rate_sync_settings(): array
{
    $defaults = ['mode' => 'manual', 'interval' => 15, 'last_sync' => '', 'last_error' => '', 'source' => 'ranlankagoldbuyer.com'];
    $db = rl_db();
    if (!$db) return $defaults;
    $wanted = ['gold_rate_mode', 'gold_rate_auto_interval_minutes', 'gold_rate_auto_last_sync', 'gold_rate_auto_last_error', 'gold_rate_auto_source'];
    $marks = implode(',', array_fill(0, count($wanted), '?'));
    $stmt = $db->prepare('SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN (' . $marks . ')');
    $stmt->execute($wanted);
    $values = [];
    foreach ($stmt->fetchAll() as $row) $values[(string) $row['setting_key']] = (string) $row['setting_value'];
    return [
        'mode' => ($values['gold_rate_mode'] ?? 'manual') === 'auto' ? 'auto' : 'manual',
        'interval' => max(5, min(1440, (int) ($values['gold_rate_auto_interval_minutes'] ?? 15))),
        'last_sync' => $values['gold_rate_auto_last_sync'] ?? '',
        'last_error' => $values['gold_rate_auto_last_error'] ?? '',
        'source' => $values['gold_rate_auto_source'] ?? 'ranlankagoldbuyer.com',
    ];
}

function rl_sync_gold_rates_from_ranlanka(bool $force = false): array
{
    $settings = rl_gold_rate_sync_settings();
    if (!$force && $settings['mode'] !== 'auto') return ['skipped' => true, 'message' => 'Gold rates are in manual mode.'];
    if (!$force && $settings['last_sync'] !== '' && strtotime($settings['last_sync']) > time() - ($settings['interval'] * 60)) {
        return ['skipped' => true, 'message' => 'Cached automatic rates are still current.'];
    }
    $live = rl_fetch_ranlanka_gold_rates();
    rl_save_gold_rates($live['rates']);
    rl_save_settings(['gold_rate_auto_last_sync' => date('Y-m-d H:i:s'), 'gold_rate_auto_last_error' => '', 'gold_rate_auto_source' => 'ranlankagoldbuyer.com official LKR base']);
    return $live;
}

// Read live prices without changing the site's saved rates or sync settings.
function rl_fetch_ranlanka_gold_rates(): array
{
    // ranlankagoldbuyer.com displays its managed 24K LKR base, then applies
    // small client-side fluctuations. Fetch that official base instead of
    // recalculating a different retail price from the international spot feed.
    $endpoint = 'https://ecyqledjewhrvhcwatce.supabase.co/rest/v1/gold_rates?select=kt24_bid_base,kt24_ask_base,updated_at&order=updated_at.desc&limit=1';
    $anonKey = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6ImVjeXFsZWRqZXdocnZoY3dhdGNlIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NTU1MDk1NjMsImV4cCI6MjA3MTA4NTU2M30.jwMrj5CnR-s4AT9S885RDRhaVz5DaFIcO6mHAsCLtzU';
    $json = false;
    if (function_exists('curl_init')) {
        $curl = curl_init($endpoint);
        curl_setopt_array($curl, [CURLOPT_HTTPHEADER => ['Accept: application/json', 'apikey: ' . $anonKey, 'Authorization: Bearer ' . $anonKey], CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_TIMEOUT => 12, CURLOPT_FOLLOWLOCATION => false, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2]);
        $json = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        if ($json === false || $status < 200 || $status >= 300) $json = false;
        curl_close($curl);
    } else {
        $context = stream_context_create(['http' => ['method' => 'GET', 'header' => "Accept: application/json\r\napikey: {$anonKey}\r\nAuthorization: Bearer {$anonKey}\r\n", 'timeout' => 12, 'ignore_errors' => true]]);
        $json = @file_get_contents($endpoint, false, $context);
    }
    if ($json === false) throw new RuntimeException('Could not connect to the Ran Lanka live-rate service. Existing saved rates were kept.');
    $decoded = json_decode($json, true);
    if (!is_array($decoded) || empty($decoded[0]) || !is_array($decoded[0])) throw new RuntimeException('The Ran Lanka official rate service returned invalid data. Existing saved rates were kept.');
    $data = $decoded[0];
    $rates = rl_convert_ranlanka_live_gold_rates($data);
    return ['rates' => $rates, 'source' => 'ranlankagoldbuyer.com', 'fetched_at' => (string) ($data['updated_at'] ?? '')];
}

function rl_convert_ranlanka_live_gold_rates(array $data): array
{
    if (isset($data['kt24_bid_base'], $data['kt24_ask_base'])) {
        $baseBuying = round((float) $data['kt24_bid_base']);
        $baseSelling = round((float) $data['kt24_ask_base']);
        if ($baseBuying < 10000 || $baseBuying > 10000000 || $baseSelling < $baseBuying || $baseSelling > 10000000) {
            throw new RuntimeException('The official Ran Lanka 24K base rate failed validation. Existing saved rates were kept.');
        }
        $ratios = [18 => 0.75, 21 => 0.875, 22 => 0.916, 24 => 1.0];
        $rates = [];
        foreach ($ratios as $karat => $ratio) {
            $rates[] = ['karat' => $karat, 'buying_rate' => round($baseBuying * $ratio), 'selling_rate' => round($baseSelling * $ratio)];
        }
        return $rates;
    }

    $usdLkr = (float) ($data['usdLkrRate'] ?? 0);
    if ($usdLkr < 100 || $usdLkr > 1000) throw new RuntimeException('The live USD/LKR rate failed validation. Existing saved rates were kept.');
    $rates = [];
    foreach ([18, 21, 22, 24] as $karat) {
        $bid = (float) ($data['kt' . $karat . 'Bid'] ?? 0);
        $ask = (float) ($data['kt' . $karat . 'Ask'] ?? 0);
        $buying = round(($bid / 31.1035) * $usdLkr * 8);
        $selling = round(($ask / 31.1035) * $usdLkr * 8);
        if ($buying < 10000 || $buying > 10000000 || $selling < $buying || $selling > 10000000) {
            throw new RuntimeException('A live ' . $karat . 'K rate failed validation. Existing saved rates were kept.');
        }
        $rates[] = ['karat' => $karat, 'buying_rate' => $buying, 'selling_rate' => $selling];
    }
    return $rates;
}

function rl_maybe_sync_gold_rates(): void
{
    static $attempted = false;
    if ($attempted) return;
    $attempted = true;
    $settings = rl_gold_rate_sync_settings();
    if ($settings['mode'] !== 'auto') return;
    try {
        rl_sync_gold_rates_from_ranlanka(false);
    } catch (Throwable $exception) {
        rl_save_settings(['gold_rate_auto_last_error' => $exception->getMessage()]);
        rl_log_error('Automatic gold rate sync error: ' . $exception->getMessage());
    }
}

function rl_ensure_gold_testing_reports_table(): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }

    $db->exec(
        'CREATE TABLE IF NOT EXISTS gold_testing_reports (
          id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          invoice_id BIGINT UNSIGNED NULL,
          branch_slug VARCHAR(120) NULL,
          report_number VARCHAR(80) NOT NULL UNIQUE,
          public_token CHAR(64) NOT NULL UNIQUE,
          customer_name VARCHAR(180) NOT NULL,
          item_name VARCHAR(160) NOT NULL DEFAULT "Coin",
          weight_grams DECIMAL(12,3) NOT NULL DEFAULT 0,
          serial_number VARCHAR(100) NULL,
          tested_at DATETIME NOT NULL,
          ppt_readings_json TEXT NULL,
          karat_readings_json TEXT NULL,
          elements_json LONGTEXT NULL,
          average_ppt DECIMAL(10,2) NOT NULL DEFAULT 0,
          average_karat DECIMAL(10,2) NOT NULL DEFAULT 0,
          touch_result VARCHAR(100) NULL,
          remarks TEXT NULL,
          front_image_path VARCHAR(255) NULL,
          back_image_path VARCHAR(255) NULL,
          created_by_admin_id BIGINT UNSIGNED NULL,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          INDEX idx_gold_testing_invoice (invoice_id),
          INDEX idx_gold_testing_customer (customer_name),
          INDEX idx_gold_testing_tested_at (tested_at)
        )'
    );

    try {
        $db->exec('ALTER TABLE gold_testing_reports ADD COLUMN invoice_id BIGINT UNSIGNED NULL AFTER id');
    } catch (Throwable $exception) {
        // Column may already exist on upgraded installations.
    }
    try {
        $db->exec('ALTER TABLE gold_testing_reports ADD COLUMN branch_slug VARCHAR(120) NULL AFTER invoice_id');
    } catch (Throwable $exception) {
        // Column may already exist on upgraded installations.
    }
}

function rl_next_gold_testing_report_number(): string
{
    $db = rl_db();
    if (!$db) {
        return 'GTR-' . date('Ymd-His');
    }
    rl_ensure_gold_testing_reports_table();
    $prefix = 'GTR-' . date('Ym') . '-';
    $stmt = $db->prepare('SELECT report_number FROM gold_testing_reports WHERE report_number LIKE :prefix ORDER BY id DESC LIMIT 1');
    $stmt->execute(['prefix' => $prefix . '%']);
    $last = (string) ($stmt->fetchColumn() ?: '');
    $next = 1;
    if ($last !== '' && preg_match('/^(GTR-\d{6}-)(\d{4})$/', $last, $matches)) {
        $next = ((int) $matches[2]) + 1;
    }
    return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
}

function rl_next_gold_testing_serial_number(): string
{
    $db = rl_db();
    $prefix = 'RL-XRF-' . date('Ym') . '-';
    if (!$db) {
        return $prefix . date('His');
    }
    rl_ensure_gold_testing_reports_table();
    $stmt = $db->prepare('SELECT serial_number FROM gold_testing_reports WHERE serial_number LIKE :prefix ORDER BY id DESC LIMIT 1');
    $stmt->execute(['prefix' => $prefix . '%']);
    $last = (string) ($stmt->fetchColumn() ?: '');
    $next = 1;
    if ($last !== '' && preg_match('/^RL-XRF-\d{6}-(\d{4})$/', $last, $matches)) {
        $next = ((int) $matches[1]) + 1;
    }
    return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
}

function rl_invoice_testing_items(array $invoice): array
{
    $rows = json_decode((string) ($invoice['item_rows_json'] ?? ''), true);
    $items = [];
    foreach (is_array($rows) ? $rows : [] as $row) {
        if (!is_array($row)) continue;
        $name = trim((string) ($row['name'] ?? ''));
        if ($name === '') continue;
        $count = max(1, (int) round((float) ($row['qty'] ?? 1)));
        $grams = max(0, (float) ($row['gram'] ?? 0));
        $weight = $grams > 0 ? round($grams / $count, 3) : (stripos($name, 'coin') !== false ? 8 : 0);
        for ($i = 0; $i < $count && count($items) < 50; $i++) {
            $items[] = ['item_name' => $name, 'weight_grams' => $weight];
        }
    }
    return $items ?: [['item_name' => trim((string) ($invoice['item_description'] ?? '')) ?: '22 KT Gold Coin', 'weight_grams' => 8]];
}

function rl_invoice_testing_report_quantity(array $invoice): int
{
    return count(rl_invoice_testing_items($invoice));
}

// Match by item rather than report position: a report may have been deleted.
function rl_missing_testing_items(array $invoice, array $reports): array
{
    $items = rl_invoice_testing_items($invoice);
    foreach ($reports as $report) {
        foreach ($items as $index => $item) {
            if (strcasecmp(trim($report['item_name']), $item['item_name']) === 0
                && abs((float) $report['weight_grams'] - $item['weight_grams']) < 0.0005) {
                unset($items[$index]);
                break;
            }
        }
    }
    return array_values($items);
}

function rl_repair_invoice_testing_reports(array $invoice): void
{
    $id = (int) $invoice['id'];
    $reports = rl_gold_testing_reports_for_invoice($id);
    $items = rl_invoice_testing_items($invoice);
    $missing = rl_missing_testing_items($invoice, $reports);
    $first = $items[0];
    $keep = 0;
    foreach ($items as $item) {
        if ($item == $first) $keep++;
    }
    // Only replace surplus copies of the original first item, never other reports.
    $update = rl_db()->prepare("UPDATE gold_testing_reports SET item_name=?, weight_grams=?
        WHERE id=? AND invoice_id=? AND item_name=? AND weight_grams=?
        AND remarks='Auto-created for invoice quantity; verify readings before issuing.'
        AND updated_at=created_at");
    foreach ($reports as $report) {
        if (!$missing) break;
        if ($report['item_name'] !== $first['item_name'] || (float) $report['weight_grams'] != $first['weight_grams']) continue;
        if ($keep-- > 0) continue;
        $update->execute([$missing[0]['item_name'], $missing[0]['weight_grams'], $report['id'], $id, $first['item_name'], $first['weight_grams']]);
        if ($update->rowCount()) array_shift($missing);
    }
    rl_auto_create_gold_testing_reports_for_invoice($id, $invoice);
}

function rl_gold_testing_reports_for_invoice(int $invoiceId): array
{
    if ($invoiceId <= 0) return [];
    $db = rl_db();
    if (!$db) return [];
    if (function_exists('rl_invoice_by_id') && !rl_invoice_by_id($invoiceId)) return [];
    rl_ensure_gold_testing_reports_table();
    $statement = $db->prepare('SELECT id, invoice_id, report_number, public_token, serial_number, customer_name, item_name, weight_grams, tested_at FROM gold_testing_reports WHERE invoice_id = :invoice_id ORDER BY id ASC');
    $statement->execute(['invoice_id' => $invoiceId]);
    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

function rl_auto_create_gold_testing_reports_for_invoice(int $invoiceId, array $invoice): array
{
    if ($invoiceId <= 0 || empty($invoice['id'])) return [];

    $db = rl_db();
    if (!$db) return [];
    rl_ensure_gold_testing_reports_table();
    $reports = rl_gold_testing_reports_for_invoice($invoiceId);
    $targetCount = rl_invoice_testing_report_quantity($invoice);
    if (count($reports) >= $targetCount) return $reports;

    $defaultImages = ['front_image_path' => '', 'back_image_path' => ''];
    foreach (array_keys($defaultImages) as $imageColumn) {
        $imageRows = $db->query("SELECT {$imageColumn} FROM gold_testing_reports WHERE {$imageColumn} <> '' ORDER BY id DESC");
        while ($imagePath = $imageRows->fetchColumn()) {
            $imagePath = (string) $imagePath;
            if (strpos($imagePath, 'uploads/gold-testing-reports/') === 0 && strpos($imagePath, '..') === false && is_file(__DIR__ . '/../' . $imagePath)) {
                $defaultImages[$imageColumn] = $imagePath;
                break;
            }
        }
        $imageRows->closeCursor();
    }
    $missing = rl_missing_testing_items($invoice, $reports);
    foreach (array_slice($missing, 0, $targetCount - count($reports)) as $item) {
        $itemName = $item['item_name'];
        $unitWeight = $item['weight_grams'];
        $reportId = rl_save_gold_testing_report([
            'report_number' => rl_next_gold_testing_report_number(),
            'branch_slug' => (string) ($invoice['branch_slug'] ?? 'head-office'),
            'customer_name' => trim((string) ($invoice['customer_name'] ?? '')) ?: 'Invoice Customer',
            'customer_phone' => trim((string) ($invoice['customer_phone'] ?? '')),
            'customer_id_number' => trim((string) ($invoice['customer_id_number'] ?? '')),
            'item_name' => $itemName,
            'weight_grams' => $unitWeight,
            'serial_number' => rl_next_gold_testing_serial_number(),
            'tested_at' => date('Y-m-d H:i:s'),
            'ppt_readings_json' => json_encode([916, 916, 916]),
            'karat_readings_json' => json_encode([22, 22, 22]),
            'front_image_path' => $defaultImages['front_image_path'],
            'back_image_path' => $defaultImages['back_image_path'],
            'elements_json' => json_encode([
                ['name' => 'Gold (Au)', 'value' => 91.60],
                ['name' => 'Silver (Ag)', 'value' => 0.30],
                ['name' => 'Copper (Cu)', 'value' => 7.60],
                ['name' => 'Zinc (Zn)', 'value' => 0.20],
                ['name' => 'Others', 'value' => 0.30],
            ]),
            'average_ppt' => 916,
            'average_karat' => 22,
            'touch_result' => '22 KT',
            'remarks' => 'Auto-created for invoice quantity; verify readings before issuing.',
        ]);
        $update = $db->prepare('UPDATE gold_testing_reports SET invoice_id = :invoice_id WHERE id = :id');
        $update->execute(['invoice_id' => $invoiceId, 'id' => $reportId]);
        $reports = rl_gold_testing_reports_for_invoice($invoiceId);
    }
    return $reports;
}

function rl_auto_create_gold_testing_report_for_invoice(int $invoiceId, array $invoice): int
{
    $reports = rl_auto_create_gold_testing_reports_for_invoice($invoiceId, $invoice);
    return !empty($reports[0]['id']) ? (int) $reports[0]['id'] : 0;
}

function rl_gold_testing_report_for_invoice(int $invoiceId): ?array
{
    $reports = rl_gold_testing_reports_for_invoice($invoiceId);
    return !empty($reports) ? $reports[0] : null;
}

function rl_save_gold_testing_report(array $data, int $reportId = 0): int
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }
    rl_ensure_gold_testing_reports_table();

    $reportNumber = trim((string) ($data['report_number'] ?? ''));
    $customerName = trim((string) ($data['customer_name'] ?? ''));
    $itemName = trim((string) ($data['item_name'] ?? ''));
    if ($reportNumber === '' || $customerName === '' || $itemName === '') {
        throw new RuntimeException('Report number, customer name, and item name are required.');
    }

    $params = [
        'report_number' => $reportNumber,
        'branch_slug' => trim((string) ($data['branch_slug'] ?? (function_exists('rl_admin_branch_slug') ? rl_admin_branch_slug() : 'head-office'))) ?: 'head-office',
        'customer_name' => $customerName,
        'item_name' => $itemName,
        'weight_grams' => number_format(max(0, (float) ($data['weight_grams'] ?? 0)), 3, '.', ''),
        'serial_number' => trim((string) ($data['serial_number'] ?? '')) ?: rl_next_gold_testing_serial_number(),
        'tested_at' => trim((string) ($data['tested_at'] ?? '')) ?: date('Y-m-d H:i:s'),
        'ppt_readings_json' => (string) ($data['ppt_readings_json'] ?? '[]'),
        'karat_readings_json' => (string) ($data['karat_readings_json'] ?? '[]'),
        'elements_json' => (string) ($data['elements_json'] ?? '[]'),
        'average_ppt' => number_format(max(0, (float) ($data['average_ppt'] ?? 0)), 2, '.', ''),
        'average_karat' => number_format(max(0, (float) ($data['average_karat'] ?? 0)), 2, '.', ''),
        'touch_result' => (($touchResult = trim((string) ($data['touch_result'] ?? ''))) !== '' ? preg_replace('/\s*K$/i', ' KT', $touchResult) : null),
        'remarks' => trim((string) ($data['remarks'] ?? '')) ?: null,
        'front_image_path' => trim((string) ($data['front_image_path'] ?? '')) ?: null,
        'back_image_path' => trim((string) ($data['back_image_path'] ?? '')) ?: null,
    ];

    if ($reportId > 0) {
        if (!rl_gold_testing_report_by_id($reportId)) {
            throw new RuntimeException('Testing report not found or you do not have access to it.');
        }
        $params['id'] = $reportId;
        $stmt = $db->prepare(
            'UPDATE gold_testing_reports SET branch_slug=:branch_slug, report_number=:report_number, customer_name=:customer_name,
             item_name=:item_name, weight_grams=:weight_grams, serial_number=:serial_number, tested_at=:tested_at,
             ppt_readings_json=:ppt_readings_json, karat_readings_json=:karat_readings_json,
             elements_json=:elements_json, average_ppt=:average_ppt, average_karat=:average_karat,
             touch_result=:touch_result, remarks=:remarks, front_image_path=:front_image_path,
             back_image_path=:back_image_path WHERE id=:id'
        );
        $stmt->execute($params);
        return $reportId;
    }

    $params['public_token'] = bin2hex(random_bytes(32));
    $admin = $_SESSION['rl_admin_user'] ?? null;
    $params['created_by_admin_id'] = is_array($admin) && !empty($admin['id']) ? (int) $admin['id'] : null;
    $stmt = $db->prepare(
        'INSERT INTO gold_testing_reports
         (branch_slug, report_number, public_token, customer_name, item_name, weight_grams, serial_number, tested_at,
          ppt_readings_json, karat_readings_json, elements_json, average_ppt, average_karat, touch_result,
          remarks, front_image_path, back_image_path, created_by_admin_id)
         VALUES (:branch_slug, :report_number, :public_token, :customer_name, :item_name, :weight_grams, :serial_number, :tested_at,
          :ppt_readings_json, :karat_readings_json, :elements_json, :average_ppt, :average_karat, :touch_result,
          :remarks, :front_image_path, :back_image_path, :created_by_admin_id)'
    );
    $stmt->execute($params);
    return (int) $db->lastInsertId();
}

function rl_gold_testing_report_by_id(int $reportId): ?array
{
    $db = rl_db();
    if (!$db || $reportId <= 0) return null;
    rl_ensure_gold_testing_reports_table();
    $sql = 'SELECT g.* FROM gold_testing_reports g LEFT JOIN invoices i ON i.id = g.invoice_id WHERE g.id = :id';
    $params = ['id' => $reportId];
    if (function_exists('rl_admin_is_head_office') && !rl_admin_is_head_office()) {
        $sql .= ' AND COALESCE(g.branch_slug, i.branch_slug, "head-office") = :branch_slug';
        $params['branch_slug'] = rl_admin_branch_slug();
    }
    $stmt = $db->prepare($sql . ' LIMIT 1');
    $stmt->execute($params);
    return $stmt->fetch() ?: null;
}

function rl_gold_testing_report_by_token(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
    $db = rl_db();
    if (!$db) return null;
    rl_ensure_gold_testing_reports_table();
    $stmt = $db->prepare('SELECT * FROM gold_testing_reports WHERE public_token = :token LIMIT 1');
    $stmt->execute(['token' => $token]);
    return $stmt->fetch() ?: null;
}

function rl_gold_testing_reports_page(string $search = '', int $page = 1, int $perPage = 20, int $invoiceId = 0): array
{
    $db = rl_db();
    if (!$db) return ['items' => [], 'total' => 0];
    rl_ensure_gold_testing_reports_table();
    $page = max(1, $page);
    $perPage = max(5, min(100, $perPage));
    $params = [];
    $where = '';
    $conditions = [];
    if (function_exists('rl_admin_is_head_office') && !rl_admin_is_head_office()) {
        $conditions[] = 'COALESCE(g.branch_slug, i.branch_slug, "head-office") = :branch_slug';
        $params['branch_slug'] = rl_admin_branch_slug();
    }
    if (trim($search) !== '') {
        $conditions[] = '(g.report_number LIKE :search OR g.customer_name LIKE :search OR g.serial_number LIKE :search)';
        $params['search'] = '%' . trim($search) . '%';
    }
    if ($invoiceId > 0) {
        $conditions[] = 'g.invoice_id = :invoice_id';
        $params['invoice_id'] = $invoiceId;
    }
    $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    $count = $db->prepare('SELECT COUNT(*) FROM gold_testing_reports g LEFT JOIN invoices i ON i.id = g.invoice_id' . $where);
    $count->execute($params);
    $stmt = $db->prepare('SELECT g.* FROM gold_testing_reports g LEFT JOIN invoices i ON i.id = g.invoice_id' . $where . ' ORDER BY g.tested_at DESC, g.id DESC LIMIT :limit OFFSET :offset');
    foreach ($params as $key => $value) $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
    $stmt->execute();
    return ['items' => $stmt->fetchAll(), 'total' => (int) $count->fetchColumn()];
}

function rl_delete_gold_testing_report(int $reportId): bool
{
    $db = rl_db();
    if (!$db || $reportId <= 0) return false;
    rl_ensure_gold_testing_reports_table();
    if (!rl_gold_testing_report_by_id($reportId)) return false;
    $stmt = $db->prepare('DELETE FROM gold_testing_reports WHERE id = :id');
    return $stmt->execute(['id' => $reportId]);
}

function rl_export_messages_csv(array $rows): string
{
    $handle = fopen('php://temp', 'w+');
    if (!$handle) {
        return '';
    }

    fputcsv($handle, ['ID', 'Name', 'Phone', 'Email', 'Subject', 'Message', 'Priority', 'Stage', 'Reviewed', 'Archived', 'Created At']);
    foreach ($rows as $row) {
        fputcsv($handle, [
            (int) ($row['id'] ?? 0),
            (string) ($row['full_name'] ?? ''),
            (string) ($row['phone'] ?? ''),
            (string) ($row['email'] ?? ''),
            (string) ($row['subject'] ?? ''),
            (string) ($row['message'] ?? ''),
            (string) ($row['priority_level'] ?? 'normal'),
            (string) ($row['workflow_stage'] ?? 'new'),
            !empty($row['is_reviewed']) ? 'Yes' : 'No',
            !empty($row['is_archived']) ? 'Yes' : 'No',
            (string) ($row['created_at'] ?? ''),
        ]);
    }

    rewind($handle);
    $csv = stream_get_contents($handle);
    fclose($handle);
    return (string) $csv;
}

function rl_contact_message_bulk_action(array $messageIds, string $action): int
{
    $db = rl_db();
    if (!$db || !$messageIds) {
        return 0;
    }

    $ids = array_values(array_unique(array_map('intval', $messageIds)));
    $ids = array_values(array_filter($ids, static function (int $id): bool {
        return $id > 0;
    }));
    if (!$ids) {
        return 0;
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    if ($action === 'archive') {
        $sql = 'UPDATE contact_messages SET is_archived = 1 WHERE id IN (' . $placeholders . ')';
    } elseif ($action === 'unarchive') {
        $sql = 'UPDATE contact_messages SET is_archived = 0 WHERE id IN (' . $placeholders . ')';
    } elseif ($action === 'review') {
        $sql = 'UPDATE contact_messages SET is_reviewed = 1 WHERE id IN (' . $placeholders . ')';
    } elseif ($action === 'delete') {
        $sql = 'DELETE FROM contact_messages WHERE id IN (' . $placeholders . ')';
    } else {
        return 0;
    }

    $statement = $db->prepare($sql);
    $statement->execute($ids);
    return $statement->rowCount();
}

function rl_update_contact_message_workflow(int $messageId, string $priority, string $stage, ?int $assignedAdminId = null): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    $allowedPriority = ['low', 'normal', 'high', 'urgent'];
    $allowedStage = ['new', 'in_progress', 'waiting', 'resolved'];
    if (!in_array($priority, $allowedPriority, true)) {
        $priority = 'normal';
    }
    if (!in_array($stage, $allowedStage, true)) {
        $stage = 'new';
    }

    $statement = $db->prepare(
        'UPDATE contact_messages
         SET priority_level = :priority_level,
             workflow_stage = :workflow_stage,
             assigned_to_admin_id = :assigned_to_admin_id
         WHERE id = :id'
    );
    $statement->execute([
        'id' => $messageId,
        'priority_level' => $priority,
        'workflow_stage' => $stage,
        'assigned_to_admin_id' => $assignedAdminId,
    ]);
}

function rl_ensure_admin_user_branch_column(): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }
    try {
        $db->exec('ALTER TABLE admin_users ADD COLUMN branch_slug VARCHAR(120) NOT NULL DEFAULT "head-office" AFTER role');
    } catch (Throwable $exception) {
        // Column may already exist on upgraded installations.
    }
}

function rl_admin_users(): array
{
    $db = rl_db();
    if (!$db) {
        return [];
    }

    rl_ensure_admin_user_branch_column();
    return $db->query('SELECT id, username, email, full_name, role, branch_slug, permissions_json, created_at, updated_at, password_updated_at FROM admin_users ORDER BY id ASC')->fetchAll();
}

function rl_save_admin_user(array $data): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }
    rl_ensure_admin_user_branch_column();

    $payload = [
        'username' => trim((string) ($data['username'] ?? '')),
        'email' => trim((string) ($data['email'] ?? '')),
        'full_name' => trim((string) ($data['full_name'] ?? '')),
        'role' => trim((string) ($data['role'] ?? 'editor')),
        'branch_slug' => trim((string) ($data['branch_slug'] ?? 'head-office')) ?: 'head-office',
        'permissions_json' => !empty($data['permissions_json']) ? (string) $data['permissions_json'] : null,
    ];

    if (!empty($data['id'])) {
        $payload['id'] = (int) $data['id'];
        $statement = $db->prepare(
            'UPDATE admin_users
             SET username = :username, email = :email, full_name = :full_name, role = :role, branch_slug = :branch_slug, permissions_json = :permissions_json, updated_at = NOW()
             WHERE id = :id'
        );
        $statement->execute($payload);
        return;
    }

    $password = (string) ($data['password'] ?? '');
    if (strlen($password) < 8) {
        throw new RuntimeException('New admin password must be at least 8 characters long.');
    }

    $payload['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
    $statement = $db->prepare(
        'INSERT INTO admin_users (username, email, password_hash, full_name, role, branch_slug, permissions_json, password_updated_at)
         VALUES (:username, :email, :password_hash, :full_name, :role, :branch_slug, :permissions_json, NOW())'
    );
    $statement->execute($payload);
}

function rl_delete_admin_user(int $adminUserId): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    $statement = $db->prepare('DELETE FROM admin_users WHERE id = :id');
    $statement->execute(['id' => $adminUserId]);
}

function rl_reports_period_sql(string $groupBy): array
{
    $groupBy = strtolower(trim($groupBy));
    if ($groupBy === 'week') {
        return [
            'select' => "DATE_FORMAT(DATE_SUB(DATE(created_at), INTERVAL WEEKDAY(created_at) DAY), '%Y-%m-%d')",
            'group' => "YEAR(created_at), WEEK(created_at, 1)",
            'order' => "MIN(created_at)",
        ];
    }

    if ($groupBy === 'month') {
        return [
            'select' => "DATE_FORMAT(created_at, '%Y-%m')",
            'group' => "YEAR(created_at), MONTH(created_at)",
            'order' => "MIN(created_at)",
        ];
    }

    return [
        'select' => "DATE(created_at)",
        'group' => "DATE(created_at)",
        'order' => "DATE(created_at)",
    ];
}

function rl_reports_overview(int $days = 30, string $groupBy = 'day'): array
{
    $db = rl_db();
    if (!$db) {
        return ['messagesByPeriod' => [], 'viewsByPeriod' => [], 'topPages' => [], 'inquiriesByPeriod' => [], 'feedbackByPeriod' => []];
    }

    $periodSql = rl_reports_period_sql($groupBy);

    $messagesStmt = $db->prepare(
        'SELECT ' . $periodSql['select'] . ' AS period_key, COUNT(*) AS total
         FROM contact_messages
         WHERE created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
         GROUP BY ' . $periodSql['group'] . '
         ORDER BY ' . $periodSql['order'] . ' ASC'
    );
    $messagesStmt->execute(['days' => $days]);
    $messagesByPeriod = $messagesStmt->fetchAll();

    $viewsStmt = $db->prepare(
        'SELECT ' . $periodSql['select'] . ' AS period_key, COUNT(*) AS total
         FROM analytics_events
         WHERE event_type = "page_view"
           AND created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
         GROUP BY ' . $periodSql['group'] . '
         ORDER BY ' . $periodSql['order'] . ' ASC'
    );
    $viewsStmt->execute(['days' => $days]);
    $viewsByPeriod = $viewsStmt->fetchAll();

    $topPagesStmt = $db->prepare(
        'SELECT page_slug, COUNT(*) AS total
         FROM analytics_events
         WHERE event_type = "page_view"
           AND created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
         GROUP BY page_slug
         ORDER BY total DESC
         LIMIT 10'
    );
    $topPagesStmt->execute(['days' => $days]);
    $topPages = $topPagesStmt->fetchAll();

    rl_ensure_customer_inquiry_table();
    rl_ensure_branch_feedback_table();

    $inquiriesStmt = $db->prepare(
        'SELECT ' . $periodSql['select'] . ' AS period_key, COUNT(*) AS total
         FROM customer_inquiries
         WHERE created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
         GROUP BY ' . $periodSql['group'] . '
         ORDER BY ' . $periodSql['order'] . ' ASC'
    );
    $inquiriesStmt->execute(['days' => $days]);
    $inquiriesByPeriod = $inquiriesStmt->fetchAll();

    $feedbackStmt = $db->prepare(
        'SELECT ' . $periodSql['select'] . ' AS period_key, COUNT(*) AS total
         FROM branch_feedback_submissions
         WHERE created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
         GROUP BY ' . $periodSql['group'] . '
         ORDER BY ' . $periodSql['order'] . ' ASC'
    );
    $feedbackStmt->execute(['days' => $days]);
    $feedbackByPeriod = $feedbackStmt->fetchAll();

    return [
        'messagesByPeriod' => $messagesByPeriod,
        'viewsByPeriod' => $viewsByPeriod,
        'topPages' => $topPages,
        'inquiriesByPeriod' => $inquiriesByPeriod,
        'feedbackByPeriod' => $feedbackByPeriod,
    ];
}

function rl_reports_social_clicks(int $days = 30, string $groupBy = 'day'): array
{
    $db = rl_db();
    if (!$db) {
        return ['totals' => [], 'byPeriod' => []];
    }

    $periodSql = rl_reports_period_sql($groupBy);

    $totals = $db->prepare(
        'SELECT event_meta AS button, COUNT(*) AS total
         FROM analytics_events
         WHERE event_type = "button_click"
           AND created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
         GROUP BY event_meta
         ORDER BY total DESC'
    );
    $totals->execute(['days' => $days]);
    $totalsRows = $totals->fetchAll();

    $periodStmt = $db->prepare(
        'SELECT ' . $periodSql['select'] . ' AS period_key, COUNT(*) AS total
         FROM analytics_events
         WHERE event_type = "button_click"
           AND created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
         GROUP BY ' . $periodSql['group'] . '
         ORDER BY ' . $periodSql['order'] . ' ASC'
    );
    $periodStmt->execute(['days' => $days]);
    $periodRows = $periodStmt->fetchAll();

    return ['totals' => $totalsRows, 'byPeriod' => $periodRows];
}
function rl_backup_directory(): string
{
    $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'backups';
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    return $dir;
}

function rl_create_backup(): string
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    rl_ensure_backups_table();

    $tables = ['site_settings', 'gold_rates', 'silver_rates', 'gold_rate_history', 'silver_rate_history', 'deals', 'reviews', 'contact_messages', 'admin_users', 'admin_audit_logs', 'admin_login_attempts', 'page_contents', 'notifications_log', 'analytics_events', 'invoices', 'valuation_reports'];
    $lines = [
        'SET NAMES utf8mb4;',
        'SET FOREIGN_KEY_CHECKS=0;',
    ];

    foreach ($tables as $table) {
        try {
            $rows = $db->query('SELECT * FROM ' . $table)->fetchAll();
        } catch (Throwable $exception) {
            continue;
        }

        $lines[] = 'DELETE FROM ' . $table . ';';
        foreach ($rows as $row) {
            $columns = array_keys($row);
            $quotedColumns = '`' . implode('`,`', $columns) . '`';
            $values = [];
            foreach ($row as $value) {
                if ($value === null) {
                    $values[] = 'NULL';
                } else {
                    $values[] = $db->quote((string) $value);
                }
            }
            $lines[] = 'INSERT INTO ' . $table . ' (' . $quotedColumns . ') VALUES (' . implode(',', $values) . ');';
        }
    }

    $lines[] = 'SET FOREIGN_KEY_CHECKS=1;';
    $content = implode(PHP_EOL, $lines) . PHP_EOL;

    $fileName = 'backup-' . date('Ymd-His') . '.sql';
    $path = rl_backup_directory() . DIRECTORY_SEPARATOR . $fileName;
    file_put_contents($path, $content);

    $user = $_SESSION['rl_admin_user'] ?? null;
    $adminId = is_array($user) && !empty($user['id']) ? (int) $user['id'] : null;
    $statement = $db->prepare('INSERT INTO system_backups (file_name, file_size, created_by_admin_id) VALUES (:file_name, :file_size, :created_by_admin_id)');
    $statement->execute([
        'file_name' => $fileName,
        'file_size' => filesize($path) ?: 0,
        'created_by_admin_id' => $adminId,
    ]);

    return $fileName;
}

function rl_list_backups(): array
{
    $db = rl_db();
    if (!$db) {
        return [];
    }

    rl_ensure_backups_table();

    return $db->query('SELECT b.*, u.username FROM system_backups b LEFT JOIN admin_users u ON u.id = b.created_by_admin_id ORDER BY b.created_at DESC')->fetchAll();
}

function rl_ensure_backups_table(): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }

    $db->exec(
        'CREATE TABLE IF NOT EXISTS system_backups (
          id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          file_name VARCHAR(191) NOT NULL UNIQUE,
          file_size BIGINT UNSIGNED NOT NULL DEFAULT 0,
          created_by_admin_id INT NULL,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          CONSTRAINT fk_backups_admin FOREIGN KEY (created_by_admin_id) REFERENCES admin_users(id) ON DELETE SET NULL
        )'
    );
}

function rl_restore_backup(string $fileName): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    $safeName = basename($fileName);
    $path = rl_backup_directory() . DIRECTORY_SEPARATOR . $safeName;
    if (!is_file($path)) {
        throw new RuntimeException('Backup file not found.');
    }

    $sql = file_get_contents($path);
    if ($sql === false || trim($sql) === '') {
        throw new RuntimeException('Backup file is empty.');
    }

    $db->exec($sql);
}

function rl_ensure_branch_password_reset_requests_table(): void
{
    $db = rl_db();
    if (!$db) return;
    $db->exec('CREATE TABLE IF NOT EXISTS branch_password_reset_requests (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        admin_user_id INT NOT NULL,
        request_token CHAR(64) NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT "pending",
        approved_by_admin_id INT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        reviewed_at DATETIME NULL,
        expires_at DATETIME NOT NULL,
        INDEX idx_branch_reset_status (status, created_at),
        INDEX idx_branch_reset_user (admin_user_id, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}

function rl_branch_password_reset_request(string $usernameOrEmail): ?array
{
    $db = rl_db();
    if (!$db) return null;
    rl_ensure_branch_password_reset_requests_table();
    $stmt = $db->prepare('SELECT r.*, u.username, u.email, u.full_name, u.branch_slug
        FROM branch_password_reset_requests r JOIN admin_users u ON u.id = r.admin_user_id
        WHERE (u.username = :value OR u.email = :value) AND u.role = "branch"
          AND r.status IN ("pending", "approved") AND r.expires_at >= NOW()
        ORDER BY r.id DESC LIMIT 1');
    $stmt->execute(['value' => trim($usernameOrEmail)]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function rl_create_branch_password_reset_request(string $usernameOrEmail): ?array
{
    $db = rl_db();
    if (!$db) return null;
    rl_ensure_branch_password_reset_requests_table();
    $stmt = $db->prepare('SELECT id, username, email, full_name, branch_slug FROM admin_users WHERE (username = :value OR email = :value) AND role = "branch" AND is_active = 1 LIMIT 1');
    $stmt->execute(['value' => trim($usernameOrEmail)]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) return null;
    $existing = rl_branch_password_reset_request($usernameOrEmail);
    if ($existing) return $existing;
    $token = bin2hex(random_bytes(32));
    $insert = $db->prepare('INSERT INTO branch_password_reset_requests (admin_user_id, request_token, expires_at) VALUES (:admin_user_id, :request_token, DATE_ADD(NOW(), INTERVAL 2 HOUR))');
    $insert->execute(['admin_user_id' => (int) $user['id'], 'request_token' => hash('sha256', $token)]);
    rl_admin_notification('Branch password reset request: ' . (string) $user['username'] . ' (' . (string) $user['branch_slug'] . ')', 'branch-password-requests.php');
    return rl_branch_password_reset_request($usernameOrEmail);
}

function rl_review_branch_password_reset_request(int $requestId, string $status): void
{
    if (!in_array($status, ['approved', 'denied'], true)) throw new RuntimeException('Invalid reset request status.');
    $db = rl_db();
    if (!$db) throw new RuntimeException('Database connection is not available.');
    rl_ensure_branch_password_reset_requests_table();
    $admin = function_exists('rl_admin_user') ? rl_admin_user() : null;
    $stmt = $db->prepare('UPDATE branch_password_reset_requests SET status = :status, approved_by_admin_id = :admin_id, reviewed_at = NOW() WHERE id = :id AND status = "pending"');
    $stmt->execute(['status' => $status, 'admin_id' => (int) ($admin['id'] ?? 0) ?: null, 'id' => $requestId]);
}

function rl_create_password_reset(string $usernameOrEmail): ?array
{
    $db = rl_db();
    if (!$db) {
        return null;
    }

    $statement = $db->prepare('SELECT id, username, email, full_name FROM admin_users WHERE username = :value OR email = :value LIMIT 1');
    $statement->execute(['value' => trim($usernameOrEmail)]);
    $user = $statement->fetch();
    if (!$user) {
        return null;
    }

    $token = bin2hex(random_bytes(24));
    $tokenHash = hash('sha256', $token);
    $expiresAt = date('Y-m-d H:i:s', time() + 3600);
    $insert = $db->prepare('INSERT INTO admin_password_resets (admin_user_id, reset_token, expires_at, is_used) VALUES (:admin_user_id, :reset_token, :expires_at, 0)');
    $insert->execute([
        'admin_user_id' => (int) $user['id'],
        'reset_token' => $tokenHash,
        'expires_at' => $expiresAt,
    ]);

    return [
        'token' => $token,
        'user' => $user,
        'expires_at' => $expiresAt,
    ];
}

function rl_reset_password_by_token(string $token, string $newPassword): void
{
    if (strlen($newPassword) < 8) {
        throw new RuntimeException('Password must be at least 8 characters long.');
    }

    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    $tokenHash = hash('sha256', trim($token));
    $statement = $db->prepare(
        'SELECT r.id, r.admin_user_id
         FROM admin_password_resets r
         WHERE r.reset_token = :reset_token AND r.is_used = 0 AND r.expires_at >= NOW()
         LIMIT 1'
    );
    $statement->execute(['reset_token' => $tokenHash]);
    $reset = $statement->fetch();
    if (!$reset) {
        throw new RuntimeException('Reset token is invalid or expired.');
    }

    $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $updateUser = $db->prepare('UPDATE admin_users SET password_hash = :password_hash, password_updated_at = NOW(), updated_at = NOW() WHERE id = :id');
    $updateUser->execute([
        'id' => (int) $reset['admin_user_id'],
        'password_hash' => $passwordHash,
    ]);

    $updateReset = $db->prepare('UPDATE admin_password_resets SET is_used = 1 WHERE id = :id');
    $updateReset->execute(['id' => (int) $reset['id']]);
}

// â”€â”€â”€ Blog Posts â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

function rl_ensure_blog_posts_table(): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }

    $db->exec(
        'CREATE TABLE IF NOT EXISTS blog_posts (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          title VARCHAR(255) NOT NULL DEFAULT "",
          slug VARCHAR(191) NOT NULL DEFAULT "",
          excerpt TEXT NULL,
          body LONGTEXT NULL,
          image_path VARCHAR(255) NULL,
          author VARCHAR(100) NOT NULL DEFAULT "Ran Lanka",
          is_published TINYINT UNSIGNED NOT NULL DEFAULT 0,
          published_at DATETIME NULL,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          UNIQUE KEY uk_blog_slug (slug)
        )'
    );
}

function rl_blog_posts(bool $publishedOnly = true, int $limit = 20, int $offset = 0): array
{
    $db = rl_db();
    if (!$db) {
        return [];
    }

    rl_ensure_blog_posts_table();

    $where = $publishedOnly ? 'WHERE is_published = 1' : '';
    $stmt = $db->prepare("SELECT * FROM blog_posts {$where} ORDER BY COALESCE(publish_date, published_at) DESC, id DESC LIMIT :limit OFFSET :offset");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function rl_blog_post_by_id(int $id): ?array
{
    $db = rl_db();
    if (!$db) {
        return null;
    }

    rl_ensure_blog_posts_table();

    $stmt = $db->prepare('SELECT * FROM blog_posts WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function rl_blog_post_by_slug(string $slug): ?array
{
    $db = rl_db();
    if (!$db) {
        return null;
    }

    rl_ensure_blog_posts_table();

    $stmt = $db->prepare('SELECT * FROM blog_posts WHERE slug = :slug AND is_published = 1 LIMIT 1');
    $stmt->execute(['slug' => $slug]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function rl_save_blog_post(array $data): int
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    rl_ensure_blog_posts_table();

    $title = trim((string) ($data['title'] ?? ''));
    if ($title === '') {
        throw new RuntimeException('Blog post title is required.');
    }

    $slug = trim((string) ($data['slug'] ?? ''));
    if ($slug === '') {
        $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower($title));
        $slug = trim($slug, '-');
    }
    $slug = substr($slug, 0, 191);

    // Force all new blog posts to be published immediately
    $isPublished = 1;
    $publishedAt = date('Y-m-d H:i:s');

    $payload = [
        'title' => $title,
        'slug' => $slug,
        'excerpt' => trim((string) ($data['excerpt'] ?? '')),
        'body' => trim((string) ($data['body'] ?? '')),
        'image_path' => trim((string) ($data['image_path'] ?? '')),
        'author' => trim((string) ($data['author'] ?? 'Ran Lanka')) ?: 'Ran Lanka',
        'is_published' => $isPublished,
        'published_at' => $publishedAt,
        'publish_date' => !empty($data['publish_date']) ? $data['publish_date'] : null,
    ];

    if (!empty($data['id'])) {
        $payload['id'] = (int) $data['id'];
        $stmt = $db->prepare(
            'UPDATE blog_posts
             SET title = :title, slug = :slug, excerpt = :excerpt, body = :body,
                 image_path = :image_path, author = :author, is_published = :is_published,
                 published_at = :published_at, publish_date = :publish_date
             WHERE id = :id'
        );
        $stmt->execute($payload);
        return (int) $data['id'];
    }

    $stmt = $db->prepare(
        'INSERT INTO blog_posts (title, slug, excerpt, body, image_path, author, is_published, published_at, publish_date)
         VALUES (:title, :slug, :excerpt, :body, :image_path, :author, :is_published, :published_at, :publish_date)'
    );
    $stmt->execute($payload);
    return (int) $db->lastInsertId();
}

function rl_delete_blog_post(int $id): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    rl_ensure_blog_posts_table();
    $db->prepare('DELETE FROM blog_posts WHERE id = :id')->execute(['id' => $id]);
}

function rl_blog_post_count(bool $publishedOnly = false): int
{
    $db = rl_db();
    if (!$db) {
        return 0;
    }

    rl_ensure_blog_posts_table();
    $where = $publishedOnly ? 'WHERE is_published = 1' : '';
    return (int) $db->query("SELECT COUNT(*) FROM blog_posts {$where}")->fetchColumn();
}

// â”€â”€â”€ Live Gold Rate API â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

/**
 * Fetch the current gold price (USD per troy ounce) from metals-api.com / metalpriceapi.com.
 * Returns an associative array with karat buying rates in LKR, or an error string.
 *
 * Uses free-tier endpoint from metalpriceapi.com with a stored API key in site_settings.
 * If no API key, falls back to scraping goldpricez.com (best-effort).
 *
 * Returns: ['rates' => [24=>n, 22=>n, 21=>n, 18=>n], 'source' => string]
 *       or ['error' => string]
 */
function rl_fetch_live_gold_rate(): array
{
    $apiKey = rl_setting('gold_api_key', '');

    // Try metalpriceapi.com if API key is configured
    if ($apiKey !== '') {
        $url = 'https://api.metalpriceapi.com/v1/latest?api_key=' . urlencode($apiKey) . '&base=XAU&currencies=LKR';
        $json = @file_get_contents($url, false, stream_context_create([
            'http' => ['timeout' => 10, 'ignore_errors' => true],
        ]));
        if ($json !== false) {
            $data = json_decode($json, true);
            if (!empty($data['success']) && isset($data['rates']['LKR'])) {
                $lkrPerOz = (float) $data['rates']['LKR']; // LKR per troy oz of 24K
                $lkrPerGram24k = $lkrPerOz / 31.1035;
                return [
                    'rates' => [
                        24 => round($lkrPerGram24k),
                        22 => round($lkrPerGram24k * 22 / 24),
                        21 => round($lkrPerGram24k * 21 / 24),
                        18 => round($lkrPerGram24k * 18 / 24),
                    ],
                    'source' => 'metalpriceapi.com',
                ];
            }
            if (!empty($data['error']['message'])) {
                return ['error' => 'API error: ' . (string) $data['error']['message']];
            }
        }
        return ['error' => 'Could not reach metalpriceapi.com. Check your API key or network.'];
    }

    // Fallback: no API key configured
    return ['error' => 'No gold API key configured. Please add your metalpriceapi.com key in Settings â†’ Analytics / API Keys.'];
}

// â”€â”€â”€ Content History (Change Tracking + Rollback) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

function rl_ensure_content_history_table(): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }
    $db->exec(
        'CREATE TABLE IF NOT EXISTS content_history (
          id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          entity_type VARCHAR(60) NOT NULL,
          entity_id INT UNSIGNED NOT NULL DEFAULT 0,
          entity_label VARCHAR(255) NOT NULL DEFAULT "",
          changed_by_admin_id INT NULL,
          snapshot_json LONGTEXT NOT NULL,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          INDEX idx_ch_entity (entity_type, entity_id),
          INDEX idx_ch_created (created_at)
        )'
    );
}

function rl_content_history_push(string $entityType, int $entityId, string $label, array $snapshot): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }
    rl_ensure_content_history_table();
    $user = $_SESSION['rl_admin_user'] ?? null;
    $adminId = is_array($user) && !empty($user['id']) ? (int) $user['id'] : null;
    $stmt = $db->prepare(
        'INSERT INTO content_history (entity_type, entity_id, entity_label, changed_by_admin_id, snapshot_json)
         VALUES (:entity_type, :entity_id, :entity_label, :admin_id, :snapshot_json)'
    );
    $stmt->execute([
        'entity_type' => $entityType,
        'entity_id' => $entityId,
        'entity_label' => $label,
        'admin_id' => $adminId,
        'snapshot_json' => json_encode($snapshot),
    ]);
    // Keep only the last 30 revisions per entity
    $cleanStmt = $db->prepare(
        'DELETE FROM content_history
         WHERE entity_type = :entity_type AND entity_id = :entity_id
           AND id NOT IN (
             SELECT id FROM (
               SELECT id FROM content_history
               WHERE entity_type = :et2 AND entity_id = :ei2
               ORDER BY id DESC LIMIT 30
             ) AS keep_ids
           )'
    );
    $cleanStmt->execute([
        'entity_type' => $entityType,
        'entity_id' => $entityId,
        'et2' => $entityType,
        'ei2' => $entityId,
    ]);
}

function rl_content_history_list(string $entityType, int $entityId, int $limit = 20): array
{
    $db = rl_db();
    if (!$db) {
        return [];
    }
    rl_ensure_content_history_table();
    $stmt = $db->prepare(
        'SELECT h.id, h.entity_label, h.created_at, u.username, u.full_name
         FROM content_history h
         LEFT JOIN admin_users u ON u.id = h.changed_by_admin_id
         WHERE h.entity_type = :entity_type AND h.entity_id = :entity_id
         ORDER BY h.id DESC
         LIMIT :limit'
    );
    $stmt->bindValue(':entity_type', $entityType, PDO::PARAM_STR);
    $stmt->bindValue(':entity_id', $entityId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function rl_content_history_get_snapshot(int $historyId): ?array
{
    $db = rl_db();
    if (!$db) {
        return null;
    }
    rl_ensure_content_history_table();
    $stmt = $db->prepare('SELECT entity_type, entity_id, entity_label, snapshot_json, created_at FROM content_history WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $historyId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    $row['snapshot'] = json_decode((string) $row['snapshot_json'], true) ?: [];
    return $row;
}

// â”€â”€â”€ CMS Draft / Approval Workflow â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

function rl_ensure_cms_drafts_table(): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }
    $db->exec(
        'CREATE TABLE IF NOT EXISTS cms_drafts (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          page_slug VARCHAR(100) NOT NULL,
          draft_json LONGTEXT NOT NULL,
          status VARCHAR(20) NOT NULL DEFAULT "draft",
          reviewer_note TEXT NULL,
          submitted_by_admin_id INT NULL,
          reviewed_by_admin_id INT NULL,
          submitted_at DATETIME NULL,
          reviewed_at DATETIME NULL,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          UNIQUE KEY uq_cms_draft_page (page_slug)
        )'
    );
}

function rl_cms_draft_get(string $pageSlug): ?array
{
    $db = rl_db();
    if (!$db) {
        return null;
    }
    rl_ensure_cms_drafts_table();
    $stmt = $db->prepare('SELECT d.*, su.username AS submitted_by_name, ru.username AS reviewed_by_name FROM cms_drafts d LEFT JOIN admin_users su ON su.id = d.submitted_by_admin_id LEFT JOIN admin_users ru ON ru.id = d.reviewed_by_admin_id WHERE d.page_slug = :page_slug LIMIT 1');
    $stmt->execute(['page_slug' => $pageSlug]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    $row['draft'] = json_decode((string) $row['draft_json'], true) ?: [];
    return $row;
}

function rl_cms_draft_save(string $pageSlug, array $contentMap, string $status = 'draft'): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }
    rl_ensure_cms_drafts_table();
    $user = $_SESSION['rl_admin_user'] ?? null;
    $adminId = is_array($user) && !empty($user['id']) ? (int) $user['id'] : null;
    $submittedAt = ($status === 'pending_review') ? date('Y-m-d H:i:s') : null;
    $stmt = $db->prepare(
        'INSERT INTO cms_drafts (page_slug, draft_json, status, submitted_by_admin_id, submitted_at)
         VALUES (:page_slug, :draft_json, :status, :admin_id, :submitted_at)
         ON DUPLICATE KEY UPDATE draft_json = VALUES(draft_json), status = VALUES(status),
           submitted_by_admin_id = VALUES(submitted_by_admin_id), submitted_at = IF(VALUES(status) = "pending_review", VALUES(submitted_at), submitted_at),
           updated_at = NOW()'
    );
    $stmt->execute([
        'page_slug' => $pageSlug,
        'draft_json' => json_encode($contentMap),
        'status' => $status,
        'admin_id' => $adminId,
        'submitted_at' => $submittedAt,
    ]);
}

function rl_cms_draft_approve(string $pageSlug, string $note = ''): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }
    rl_ensure_cms_drafts_table();
    $draft = rl_cms_draft_get($pageSlug);
    if (!$draft || empty($draft['draft'])) {
        throw new RuntimeException('No pending draft found for this page.');
    }
    $user = $_SESSION['rl_admin_user'] ?? null;
    $adminId = is_array($user) && !empty($user['id']) ? (int) $user['id'] : null;
    // Publish the draft content
    rl_save_page_contents($pageSlug, $draft['draft']);
    // Mark draft as approved
    $stmt = $db->prepare('UPDATE cms_drafts SET status = "approved", reviewer_note = :note, reviewed_by_admin_id = :admin_id, reviewed_at = NOW() WHERE page_slug = :page_slug');
    $stmt->execute(['note' => trim($note), 'admin_id' => $adminId, 'page_slug' => $pageSlug]);
}

function rl_cms_draft_reject(string $pageSlug, string $note = ''): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }
    rl_ensure_cms_drafts_table();
    $user = $_SESSION['rl_admin_user'] ?? null;
    $adminId = is_array($user) && !empty($user['id']) ? (int) $user['id'] : null;
    $stmt = $db->prepare('UPDATE cms_drafts SET status = "rejected", reviewer_note = :note, reviewed_by_admin_id = :admin_id, reviewed_at = NOW() WHERE page_slug = :page_slug');
    $stmt->execute(['note' => trim($note), 'admin_id' => $adminId, 'page_slug' => $pageSlug]);
}

function rl_cms_drafts_pending(): array
{
    $db = rl_db();
    if (!$db) {
        return [];
    }
    rl_ensure_cms_drafts_table();
    return $db->query("SELECT d.*, u.username AS submitted_by_name FROM cms_drafts d LEFT JOIN admin_users u ON u.id = d.submitted_by_admin_id WHERE d.status = 'pending_review' ORDER BY d.submitted_at ASC")->fetchAll();
}

// â”€â”€â”€ Blog Draft / Approval Workflow â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

function rl_ensure_blog_workflow_columns(): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }
    rl_ensure_blog_posts_table();
    try { $db->exec('ALTER TABLE blog_posts ADD COLUMN IF NOT EXISTS workflow_status VARCHAR(20) NOT NULL DEFAULT "published" AFTER is_published'); } catch (Throwable $e) {}
    try { $db->exec('ALTER TABLE blog_posts ADD COLUMN IF NOT EXISTS reviewer_note TEXT NULL AFTER workflow_status'); } catch (Throwable $e) {}
    try { $db->exec('ALTER TABLE blog_posts ADD COLUMN IF NOT EXISTS submitted_for_review_at DATETIME NULL AFTER reviewer_note'); } catch (Throwable $e) {}
    try { $db->exec('ALTER TABLE blog_posts ADD COLUMN IF NOT EXISTS reviewed_by_admin_id INT NULL AFTER submitted_for_review_at'); } catch (Throwable $e) {}
}

function rl_blog_submit_for_review(int $postId): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }
    rl_ensure_blog_workflow_columns();
    $stmt = $db->prepare('UPDATE blog_posts SET workflow_status = "pending_review", is_published = 0, submitted_for_review_at = NOW() WHERE id = :id');
    $stmt->execute(['id' => $postId]);
}

function rl_blog_approve(int $postId, string $note = ''): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }
    rl_ensure_blog_workflow_columns();
    $user = $_SESSION['rl_admin_user'] ?? null;
    $adminId = is_array($user) && !empty($user['id']) ? (int) $user['id'] : null;
    $stmt = $db->prepare('UPDATE blog_posts SET workflow_status = "published", is_published = 1, reviewer_note = :note, reviewed_by_admin_id = :admin_id, published_at = COALESCE(published_at, NOW()) WHERE id = :id');
    $stmt->execute(['note' => trim($note), 'admin_id' => $adminId, 'id' => $postId]);
}

function rl_blog_reject(int $postId, string $note = ''): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }
    rl_ensure_blog_workflow_columns();
    $user = $_SESSION['rl_admin_user'] ?? null;
    $adminId = is_array($user) && !empty($user['id']) ? (int) $user['id'] : null;
    $stmt = $db->prepare('UPDATE blog_posts SET workflow_status = "rejected", is_published = 0, reviewer_note = :note, reviewed_by_admin_id = :admin_id WHERE id = :id');
    $stmt->execute(['note' => trim($note), 'admin_id' => $adminId, 'id' => $postId]);
}

function rl_blog_posts_pending_review(): array
{
    $db = rl_db();
    if (!$db) {
        return [];
    }
    rl_ensure_blog_workflow_columns();
    return $db->query("SELECT * FROM blog_posts WHERE workflow_status = 'pending_review' ORDER BY submitted_for_review_at ASC")->fetchAll();
}

// â”€â”€â”€ Webhook Integrations â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

function rl_ensure_webhooks_table(): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }
    $db->exec(
        'CREATE TABLE IF NOT EXISTS webhooks (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          name VARCHAR(120) NOT NULL,
          event_type VARCHAR(60) NOT NULL,
          channel VARCHAR(40) NOT NULL DEFAULT "http",
          url TEXT NOT NULL,
          secret_key VARCHAR(120) NULL,
          extra_json TEXT NULL,
          is_active TINYINT(1) NOT NULL DEFAULT 1,
          last_triggered_at DATETIME NULL,
          last_status VARCHAR(40) NULL,
          last_error TEXT NULL,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )'
    );
    $db->exec(
        'CREATE TABLE IF NOT EXISTS webhook_delivery_log (
          id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          webhook_id INT UNSIGNED NOT NULL,
          event_type VARCHAR(60) NOT NULL,
          payload_json MEDIUMTEXT NOT NULL,
          response_code INT NULL,
          response_body TEXT NULL,
          send_status VARCHAR(20) NOT NULL DEFAULT "sent",
          delivered_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          INDEX idx_wdl_webhook (webhook_id, delivered_at)
        )'
    );
}

function rl_list_webhooks(): array
{
    $db = rl_db();
    if (!$db) {
        return [];
    }
    rl_ensure_webhooks_table();
    return $db->query('SELECT * FROM webhooks ORDER BY event_type ASC, id ASC')->fetchAll();
}

function rl_save_webhook(array $data): int
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }
    rl_ensure_webhooks_table();
    $payload = [
        'name' => trim((string) ($data['name'] ?? '')),
        'event_type' => trim((string) ($data['event_type'] ?? 'new_lead')),
        'channel' => trim((string) ($data['channel'] ?? 'http')),
        'url' => trim((string) ($data['url'] ?? '')),
        'secret_key' => trim((string) ($data['secret_key'] ?? '')) ?: null,
        'extra_json' => !empty($data['extra_json']) ? (string) $data['extra_json'] : null,
        'is_active' => !empty($data['is_active']) ? 1 : 0,
    ];
    if ($payload['name'] === '') {
        throw new RuntimeException('Webhook name is required.');
    }
    if ($payload['url'] === '') {
        throw new RuntimeException('Webhook URL is required.');
    }
    if (!empty($data['id'])) {
        $payload['id'] = (int) $data['id'];
        $stmt = $db->prepare('UPDATE webhooks SET name = :name, event_type = :event_type, channel = :channel, url = :url, secret_key = :secret_key, extra_json = :extra_json, is_active = :is_active, updated_at = NOW() WHERE id = :id');
        $stmt->execute($payload);
        return (int) $data['id'];
    }
    $stmt = $db->prepare('INSERT INTO webhooks (name, event_type, channel, url, secret_key, extra_json, is_active) VALUES (:name, :event_type, :channel, :url, :secret_key, :extra_json, :is_active)');
    $stmt->execute($payload);
    return (int) $db->lastInsertId();
}

function rl_delete_webhook(int $webhookId): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }
    rl_ensure_webhooks_table();
    $db->prepare('DELETE FROM webhooks WHERE id = :id')->execute(['id' => $webhookId]);
}

function rl_fire_webhook(string $eventType, array $payload): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }
    rl_ensure_webhooks_table();
    $stmt = $db->prepare("SELECT * FROM webhooks WHERE event_type = :event_type AND is_active = 1");
    $stmt->execute(['event_type' => $eventType]);
    $hooks = $stmt->fetchAll();
    foreach ($hooks as $hook) {
        $jsonPayload = json_encode($payload);
        $headers = ['Content-Type: application/json'];
        $secretKey = (string) ($hook['secret_key'] ?? '');
        if ($secretKey !== '') {
            $sig = hash_hmac('sha256', (string) $jsonPayload, $secretKey);
            $headers[] = 'X-Ran Lanka-Signature: sha256=' . $sig;
        }
        $responseCode = null;
        $responseBody = '';
        $status = 'sent';
        $errorText = null;
        try {
            $ctx = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => implode("\r\n", $headers),
                    'content' => $jsonPayload,
                    'timeout' => 8,
                    'ignore_errors' => true,
                ],
            ]);
            $responseBody = (string) @file_get_contents((string) $hook['url'], false, $ctx);
            if (isset($http_response_header) && is_array($http_response_header)) {
                preg_match('/HTTP\/\S+\s+(\d{3})/', (string) $http_response_header[0], $m);
                $responseCode = isset($m[1]) ? (int) $m[1] : null;
            }
            if ($responseCode && $responseCode >= 400) {
                $status = 'failed';
                $errorText = 'HTTP ' . $responseCode;
            }
        } catch (Throwable $e) {
            $status = 'failed';
            $errorText = $e->getMessage();
        }
        // Log delivery
        try {
            $logStmt = $db->prepare(
                'INSERT INTO webhook_delivery_log (webhook_id, event_type, payload_json, response_code, response_body, send_status)
                 VALUES (:webhook_id, :event_type, :payload_json, :response_code, :response_body, :send_status)'
            );
            $logStmt->execute([
                'webhook_id' => (int) $hook['id'],
                'event_type' => $eventType,
                'payload_json' => (string) $jsonPayload,
                'response_code' => $responseCode,
                'response_body' => substr((string) $responseBody, 0, 1000),
                'send_status' => $status,
            ]);
            $upd = $db->prepare('UPDATE webhooks SET last_triggered_at = NOW(), last_status = :status, last_error = :error WHERE id = :id');
            $upd->execute(['status' => $status, 'error' => $errorText, 'id' => (int) $hook['id']]);
        } catch (Throwable $e) {
            rl_log_error('Webhook delivery log error: ' . $e->getMessage());
        }
    }
}

function rl_webhook_delivery_log(int $webhookId, int $limit = 20): array
{
    $db = rl_db();
    if (!$db) {
        return [];
    }
    rl_ensure_webhooks_table();
    $stmt = $db->prepare('SELECT * FROM webhook_delivery_log WHERE webhook_id = :webhook_id ORDER BY delivered_at DESC LIMIT :limit');
    $stmt->bindValue(':webhook_id', $webhookId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

// â”€â”€â”€ Email Queue / Retry Monitor â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

function rl_email_queue_list(string $status = 'all', int $limit = 100): array
{
    $db = rl_db();
    if (!$db) {
        return [];
    }
    $where = '';
    $params = [];
    if ($status !== 'all') {
        $where = ' WHERE send_status = :status';
        $params['status'] = $status;
    }
    $stmt = $db->prepare('SELECT * FROM notifications_log' . $where . ' ORDER BY created_at DESC LIMIT :limit');
    foreach ($params as $k => $v) {
        $stmt->bindValue(':' . $k, $v, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function rl_email_queue_retry(int $notificationId): bool
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }
    $stmt = $db->prepare('SELECT * FROM notifications_log WHERE id = :id AND channel = "email" AND send_status = "failed" LIMIT 1');
    $stmt->execute(['id' => $notificationId]);
    $row = $stmt->fetch();
    if (!$row) {
        throw new RuntimeException('Notification not found or not in failed state.');
    }
    $sent = rl_send_notification_email((string) $row['recipient'], (string) $row['subject'], (string) $row['body']);
    // The send function already logs a new record; mark original as retried
    $upd = $db->prepare('UPDATE notifications_log SET send_status = "retried", error_text = CONCAT(IFNULL(error_text,""), " | retried") WHERE id = :id');
    $upd->execute(['id' => $notificationId]);
    return $sent;
}

function rl_email_queue_stats(): array
{
    $db = rl_db();
    if (!$db) {
        return ['total' => 0, 'sent' => 0, 'failed' => 0, 'queued' => 0];
    }
    $rows = $db->query("SELECT send_status, COUNT(*) AS cnt FROM notifications_log GROUP BY send_status")->fetchAll();
    $stats = ['total' => 0, 'sent' => 0, 'failed' => 0, 'queued' => 0];
    foreach ($rows as $row) {
        $s = (string) $row['send_status'];
        $cnt = (int) $row['cnt'];
        $stats['total'] += $cnt;
        if ($s === 'sent') {
            $stats['sent'] += $cnt;
        } elseif ($s === 'failed') {
            $stats['failed'] += $cnt;
        } elseif ($s === 'queued') {
            $stats['queued'] += $cnt;
        }
    }
    return $stats;
}

// â”€â”€â”€ Admin Session Tracking â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

function rl_ensure_admin_sessions_table(): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }
    $db->exec(
        'CREATE TABLE IF NOT EXISTS admin_sessions (
          id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          admin_user_id INT NOT NULL,
          session_id_hash VARCHAR(128) NOT NULL,
          ip_address VARCHAR(100) NOT NULL,
          user_agent VARCHAR(255) NOT NULL DEFAULT "",
          last_activity TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          is_active TINYINT(1) NOT NULL DEFAULT 1,
          UNIQUE KEY uq_session_hash (session_id_hash),
          INDEX idx_admin_sessions_user (admin_user_id, is_active)
        )'
    );
}

function rl_admin_session_register(): void
{
    $db = rl_db();
    $user = rl_admin_user();
    if (!$db || !$user) {
        return;
    }
    rl_ensure_admin_sessions_table();
    $hash = hash('sha256', session_id());
    try {
        $stmt = $db->prepare(
            'INSERT INTO admin_sessions (admin_user_id, session_id_hash, ip_address, user_agent, is_active)
             VALUES (:admin_user_id, :session_id_hash, :ip, :ua, 1)
             ON DUPLICATE KEY UPDATE last_activity = NOW(), is_active = 1, ip_address = VALUES(ip_address)'
        );
        $stmt->execute([
            'admin_user_id' => (int) $user['id'],
            'session_id_hash' => $hash,
            'ip' => rl_client_ip(),
            'ua' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        ]);
    } catch (Throwable $e) {
        // Non-critical
    }
}

function rl_admin_sessions_list(): array
{
    $db = rl_db();
    if (!$db) {
        return [];
    }
    rl_ensure_admin_sessions_table();
    return $db->query(
        'SELECT s.*, u.username, u.full_name
         FROM admin_sessions s
         LEFT JOIN admin_users u ON u.id = s.admin_user_id
         WHERE s.is_active = 1 AND s.last_activity >= DATE_SUB(NOW(), INTERVAL 2 HOUR)
         ORDER BY s.last_activity DESC'
    )->fetchAll();
}

function rl_admin_session_revoke(int $sessionId): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }
    rl_ensure_admin_sessions_table();
    $db->prepare('UPDATE admin_sessions SET is_active = 0 WHERE id = :id')->execute(['id' => $sessionId]);
}

function rl_admin_session_revoke_user(int $adminUserId): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }
    rl_ensure_admin_sessions_table();
    $db->prepare('UPDATE admin_sessions SET is_active = 0 WHERE admin_user_id = :admin_user_id')->execute(['admin_user_id' => $adminUserId]);
}

// â”€â”€â”€ IP Allowlist â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

function rl_ensure_ip_allowlist_table(): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }
    $db->exec(
        'CREATE TABLE IF NOT EXISTS ip_allowlist (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          ip_pattern VARCHAR(60) NOT NULL,
          label VARCHAR(120) NOT NULL DEFAULT "",
          is_active TINYINT(1) NOT NULL DEFAULT 1,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )'
    );
}

function rl_ip_allowlist_list(): array
{
    $db = rl_db();
    if (!$db) {
        return [];
    }
    rl_ensure_ip_allowlist_table();
    return $db->query('SELECT * FROM ip_allowlist ORDER BY id ASC')->fetchAll();
}

function rl_ip_allowlist_save(string $ipPattern, string $label): int
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }
    rl_ensure_ip_allowlist_table();
    $ip = trim($ipPattern);
    if ($ip === '') {
        throw new RuntimeException('IP pattern is required.');
    }
    $stmt = $db->prepare('INSERT INTO ip_allowlist (ip_pattern, label, is_active) VALUES (:ip, :label, 1)');
    $stmt->execute(['ip' => $ip, 'label' => trim($label)]);
    return (int) $db->lastInsertId();
}

function rl_ip_allowlist_delete(int $id): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }
    rl_ensure_ip_allowlist_table();
    $db->prepare('DELETE FROM ip_allowlist WHERE id = :id')->execute(['id' => $id]);
}

function rl_ip_allowlist_check(string $ip): bool
{
    $db = rl_db();
    if (!$db) {
        return true; // fail open if DB not available
    }
    rl_ensure_ip_allowlist_table();
    $rows = $db->query("SELECT ip_pattern FROM ip_allowlist WHERE is_active = 1")->fetchAll();
    if (!$rows) {
        return true; // empty list = no restriction
    }
    foreach ($rows as $row) {
        $pattern = (string) $row['ip_pattern'];
        if ($pattern === $ip) {
            return true;
        }
        // Support CIDR notation like 192.168.1.0/24
        if (strpos($pattern, '/') !== false) {
            list($subnet, $bits) = explode('/', $pattern, 2);
            $bits = (int) $bits;
            if ($bits >= 0 && $bits <= 32) {
                $mask = $bits === 0 ? 0 : (~0 << (32 - $bits));
                if ((ip2long($ip) & $mask) === (ip2long($subnet) & $mask)) {
                    return true;
                }
            }
        }
        // Support wildcard like 192.168.*
        if (strpos($pattern, '*') !== false) {
            $regex = '/^' . str_replace(['.', '*'], ['\.', '\d+'], $pattern) . '$/';
            if (preg_match($regex, $ip)) {
                return true;
            }
        }
    }
    return false;
}

// â”€â”€â”€ 2FA OTP â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

function rl_ensure_2fa_table(): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }
    $db->exec(
        'CREATE TABLE IF NOT EXISTS admin_2fa_tokens (
          id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          admin_user_id INT NOT NULL,
          otp_code VARCHAR(10) NOT NULL,
          expires_at DATETIME NOT NULL,
          is_used TINYINT(1) NOT NULL DEFAULT 0,
          ip_address VARCHAR(100) NOT NULL DEFAULT "",
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          INDEX idx_2fa_user_exp (admin_user_id, expires_at, is_used)
        )'
    );
    try {
        $db->exec('ALTER TABLE admin_users ADD COLUMN IF NOT EXISTS two_fa_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER permissions_json');
    } catch (Throwable $e) {}
}

function rl_2fa_generate_otp(int $adminUserId): string
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }
    rl_ensure_2fa_table();
    $otp = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    $expiresAt = date('Y-m-d H:i:s', time() + 600); // 10 minutes
    // Invalidate any previous OTPs
    $db->prepare('UPDATE admin_2fa_tokens SET is_used = 1 WHERE admin_user_id = :id AND is_used = 0')->execute(['id' => $adminUserId]);
    $stmt = $db->prepare('INSERT INTO admin_2fa_tokens (admin_user_id, otp_code, expires_at, ip_address) VALUES (:id, :otp, :expires, :ip)');
    $stmt->execute(['id' => $adminUserId, 'otp' => $otp, 'expires' => $expiresAt, 'ip' => rl_client_ip()]);
    return $otp;
}

function rl_2fa_verify_otp(int $adminUserId, string $code): bool
{
    $db = rl_db();
    if (!$db) {
        return false;
    }
    rl_ensure_2fa_table();
    $stmt = $db->prepare('SELECT id FROM admin_2fa_tokens WHERE admin_user_id = :id AND otp_code = :otp AND is_used = 0 AND expires_at >= NOW() LIMIT 1');
    $stmt->execute(['id' => $adminUserId, 'otp' => trim($code)]);
    $row = $stmt->fetch();
    if (!$row) {
        return false;
    }
    $db->prepare('UPDATE admin_2fa_tokens SET is_used = 1 WHERE id = :id')->execute(['id' => (int) $row['id']]);
    return true;
}

function rl_2fa_toggle(int $adminUserId, bool $enabled): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }
    rl_ensure_2fa_table();
    $db->prepare('UPDATE admin_users SET two_fa_enabled = :enabled WHERE id = :id')->execute(['enabled' => $enabled ? 1 : 0, 'id' => $adminUserId]);
}

// â”€â”€â”€ Message SLA helpers â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

function rl_contact_message_sla_hours(): int
{
    return (int) rl_setting('message_sla_hours', '24');
}

function rl_contact_message_sla_status(array $message): string
{
    if (!empty($message['is_reviewed']) || !empty($message['is_archived'])) {
        return 'resolved';
    }
    $createdAt = strtotime((string) ($message['created_at'] ?? ''));
    if (!$createdAt) {
        return 'unknown';
    }
    $ageHours = (time() - $createdAt) / 3600;
    $slaHours = rl_contact_message_sla_hours();
    if ($ageHours > $slaHours) {
        return 'breached';
    }
    if ($ageHours > ($slaHours * 0.75)) {
        return 'at_risk';
    }
    return 'ok';
}

// â”€â”€â”€ Conversion Funnel (Reports) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

function rl_reports_conversion_funnel(int $days = 30): array
{
    $db = rl_db();
    if (!$db) {
        return [];
    }
    $window = 'DATE_SUB(NOW(), INTERVAL ' . (int) $days . ' DAY)';
    $views = (int) $db->query("SELECT COUNT(*) FROM analytics_events WHERE event_type = 'page_view' AND created_at >= {$window}")->fetchColumn();
    $ctaClicks = (int) $db->query("SELECT COUNT(*) FROM analytics_events WHERE event_type = 'button_click' AND created_at >= {$window}")->fetchColumn();
    $leads = (int) $db->query("SELECT COUNT(*) FROM contact_messages WHERE created_at >= {$window}")->fetchColumn();
    $inquiries = (int) $db->query("SELECT COUNT(*) FROM customer_inquiries WHERE created_at >= {$window}")->fetchColumn();
    $completed = 0;
    try {
        $completed = (int) $db->query("SELECT COUNT(*) FROM customer_inquiries WHERE status_label IN ('completed','valuation_ready') AND created_at >= {$window}")->fetchColumn();
    } catch (Throwable $e) {}
    return [
        'page_views' => $views,
        'cta_clicks' => $ctaClicks,
        'leads' => $leads,
        'inquiries' => $inquiries,
        'completed' => $completed,
    ];
}

// â”€â”€â”€ SEO Sitemap â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

function rl_generate_sitemap_xml(): string
{
    $baseUrl = rtrim((string) rl_setting('canonical_url', 'https://ranlankagold.lk'), '/');
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    
    // Static pages
    $staticPages = [
        ['url' => '/', 'priority' => '1.0'],
        ['url' => '/about', 'priority' => '0.8'],
        ['url' => '/services', 'priority' => '0.8'],
        ['url' => '/sell-gold', 'priority' => '0.9'],
        ['url' => '/buy-gold', 'priority' => '0.85'],
        ['url' => '/cash-for-gold', 'priority' => '0.9'],
        ['url' => '/sell-old-gold', 'priority' => '0.8'],
        ['url' => '/sell-broken-gold', 'priority' => '0.8'],
        ['url' => '/sell-gold-jewellery', 'priority' => '0.8'],
        ['url' => '/sell-gold-coins', 'priority' => '0.75'],
        ['url' => '/sell-gold-bars', 'priority' => '0.75'],
        ['url' => '/contact', 'priority' => '0.9'],
        ['url' => '/reviews', 'priority' => '0.8'],
        ['url' => '/faq', 'priority' => '0.6'],
        ['url' => '/privacy', 'priority' => '0.3'],
        ['url' => '/terms', 'priority' => '0.3'],
        ['url' => '/silver', 'priority' => '0.7'],
        ['url' => '/diamond', 'priority' => '0.7'],
        ['url' => '/brand-watches', 'priority' => '0.7'],
        ['url' => '/gold-price-today', 'priority' => '0.8'],
        ['url' => '/gold-partners', 'priority' => '0.6'],
        ['url' => '/free-gold-testing', 'priority' => '0.7'],
        ['url' => '/door-to-door-service', 'priority' => '0.75'],
        ['url' => '/branches', 'priority' => '0.8'],
        ['url' => '/blogs', 'priority' => '0.8'],
    ];
    
    foreach ($staticPages as $page) {
        $xml .= '  <url>' . "\n";
        $xml .= '    <loc>' . htmlspecialchars($baseUrl . $page['url'], ENT_XML1, 'UTF-8') . '</loc>' . "\n";
        $xml .= '    <priority>' . $page['priority'] . '</priority>' . "\n";
        $xml .= '  </url>' . "\n";
    }
    
    // Branch pages
    $branches = rl_branch_directory();
    foreach ($branches as $branchSlug => $branch) {
        $slug = strtolower(trim((string) ($branch['slug'] ?? $branchSlug)));
        if ($slug === '' || empty($branch['active'])) {
            continue;
        }
        $path = '/' . $slug;
        if (!is_file(__DIR__ . '/../' . $slug . '.php')) {
            continue;
        }
        $xml .= '  <url>' . "\n";
        $xml .= '    <loc>' . htmlspecialchars($baseUrl . $path, ENT_XML1, 'UTF-8') . '</loc>' . "\n";
        $xml .= '    <priority>0.7</priority>' . "\n";
        $xml .= '  </url>' . "\n";
    }

    // Indexable service-area pages. These describe coverage and link visitors
    // to a verified physical branch; they must not represent a city as a branch.
    $primaryCitySlugs = array_keys(function_exists('rl_primary_city_profiles') ? rl_primary_city_profiles() : []);
    foreach (rl_service_area_lookup() as $serviceAreaSlug => $serviceArea) {
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $serviceAreaSlug)) {
            continue;
        }
        $xml .= '  <url>' . "\n";
        $xml .= '    <loc>' . htmlspecialchars($baseUrl . '/gold-buyer-' . $serviceAreaSlug, ENT_XML1, 'UTF-8') . '</loc>' . "\n";
        $xml .= '    <changefreq>monthly</changefreq>' . "\n";
        $priority = in_array($serviceAreaSlug, $primaryCitySlugs, true) ? '0.8' : '0.5';
        $xml .= '    <priority>' . $priority . '</priority>' . "\n";
        $xml .= '  </url>' . "\n";
    }

    // Blog posts
    $blogPosts = rl_blog_posts(true, 500, 0);
    foreach ($blogPosts as $post) {
        $blogSlug = strtolower(trim((string) ($post['slug'] ?? '')));
        if ($blogSlug === '' || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $blogSlug)) {
            continue;
        }
        $lastMod = !empty($post['updated_at']) ? $post['updated_at'] : ($post['published_at'] ?? date('Y-m-d'));
        $xml .= '  <url>' . "\n";
        $xml .= '    <loc>' . htmlspecialchars($baseUrl . '/blog-post?slug=' . rawurlencode($blogSlug), ENT_XML1, 'UTF-8') . '</loc>' . "\n";
        $xml .= '    <lastmod>' . htmlspecialchars(date('Y-m-d', strtotime((string) $lastMod)), ENT_XML1, 'UTF-8') . '</lastmod>' . "\n";
        $xml .= '    <changefreq>monthly</changefreq>' . "\n";
        $xml .= '    <priority>0.6</priority>' . "\n";
        $xml .= '  </url>' . "\n";
    }
    
    $xml .= '</urlset>';
    
    return $xml;
}

function rl_ensure_admin_user_status_column(): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }

    try {
        $db->exec('ALTER TABLE admin_users ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER role');
        return;
    } catch (Throwable $e) {
        // Fallback for MySQL versions that do not support IF NOT EXISTS on ADD COLUMN.
    }

    try {
        $db->exec('ALTER TABLE admin_users ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER role');
    } catch (Throwable $e) {
        // Ignore if already exists or table is not ready.
    }
}







