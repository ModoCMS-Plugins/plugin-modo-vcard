<?php
/**
 * Plugin Name: Modo VCard
 * Description: Cyfrowe wizytówki z pobieraniem pliku vCard, danymi kontaktowymi, linkami społecznościowymi i responsywnym widokiem.
 * Version: 1.0.0
 * Author: multicolor-rgb
 * Author URI: https://ko-fi.com/multicolorplugins
 * Plugin URI: https://github.com/ModoCMS-Plugins/plugin-modo-vcard
 * Text Domain: modo-vcard
 * Credits: VCard Pro by risingisland (functional inspiration).
 *
 * @package ModoVCard
 */

declare(strict_types=1);

if (!defined('MODO_VCARD_VERSION')) {
    define('MODO_VCARD_VERSION', '1.0.0');
    define('MODO_VCARD_ID', 'modo-vcard');
    define('MODO_VCARD_DIR', __DIR__);
}

if (!class_exists('ModoVCard_I18n')) {
    final class ModoVCard_I18n
    {
        /** @var array<string,array<string,string>> */
        private static array $dictionaries = [];
        /** @var array<string,bool> */
        private static array $loaded = [];

        public static function locale(): string
        {
            if (defined('IN_ADMIN') && IN_ADMIN === true && class_exists('\Core\I18n')) {
                return (string) \Core\I18n::getAdminLocale();
            }
            if (class_exists('\Core\I18n')) {
                return (string) \Core\I18n::getLocale();
            }
            return 'en';
        }

        /** @return array<string,string> */
        private static function dictionary(string $locale): array
        {
            $locale = strtolower((string) preg_replace('/[^a-z0-9_-]/i', '', $locale));
            if ($locale === '') {
                $locale = 'en';
            }
            if (isset(self::$loaded[$locale])) {
                return self::$dictionaries[$locale] ?? [];
            }
            $data = [];
            $directories = [MODO_VCARD_DIR . '/assets/lang/', MODO_VCARD_DIR . '/lang/'];
            $candidates = [$locale];
            if (strlen($locale) > 2) {
                $candidates[] = substr($locale, 0, 2);
            }
            $candidates[] = 'en';
            foreach ($candidates as $candidate) {
                foreach ($directories as $directory) {
                    $file = $directory . $candidate . '.php';
                    if (!is_file($file)) {
                        continue;
                    }
                    $tmp = include $file;
                    if (is_array($tmp)) {
                        $data += $tmp;
                    }
                    break;
                }
            }
            self::$loaded[$locale] = true;
            self::$dictionaries[$locale] = $data;
            return $data;
        }

        /** @param array<int,string|int|float> $args */
        public static function t(string $key, array $args = []): string
        {
            $dictionary = self::dictionary(self::locale());
            $value = isset($dictionary[$key]) && is_string($dictionary[$key]) && $dictionary[$key] !== ''
                ? $dictionary[$key]
                : $key;
            if ($args !== []) {
                try {
                    $value = vsprintf($value, $args);
                } catch (\Throwable $e) {
                    $value = $key;
                }
            }
            return $value;
        }

        /** @param array<int,string|int|float> $args */
        public static function e(string $key, array $args = []): void
        {
            echo htmlspecialchars(self::t($key, $args), ENT_QUOTES, 'UTF-8');
        }
    }
}

if (!class_exists('ModoVCard')) {
    final class ModoVCard
    {
        public const ID = MODO_VCARD_ID;
        public const VERSION = MODO_VCARD_VERSION;
        public const TABLE = 'modo_vcards';
        public const SCHEMA_VERSION = '1';
        public const REPO_URL = 'https://github.com/ModoCMS-Plugins/plugin-modo-vcard';
        public const DONATE_URL = 'https://ko-fi.com/multicolorplugins';

        private static bool $booted = false;

        public static function init(): void
        {
            if (self::$booted) {
                return;
            }
            self::$booted = true;
            ModoVCard_Repo::ensureTables();

            if (function_exists('register_plugin')) {
                register_plugin(
                    self::ID,
                    'Modo VCard',
                    self::VERSION,
                    'multicolor-rgb',
                    self::DONATE_URL,
                    self::t('Digital business cards with vCard download and contact details.'),
                    'settings',
                    'ModoVCard_Admin::render'
                );
            }
            if (defined('IN_ADMIN') && IN_ADMIN === true
                && function_exists('createSideMenu')
                && class_exists('\Core\Auth')
                && \Core\Auth::can('manage_settings')) {
                createSideMenu(
                    self::ID,
                    self::t('Modo VCard'),
                    self::ID,
                    '<svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5h18v14H3zM7 9h4m-4 3h4m-4 3h4m4-6h2v6h-2"/></svg>'
                );
            }

            if (defined('IN_ADMIN') && IN_ADMIN === true) {
                ModoVCard_Admin::init();
            } elseif (class_exists('\Core\Hooks')) {
                \Core\Hooks::addFilter('the_content', [ModoVCard_Frontend::class, 'filterContent'], 20);
                \Core\Hooks::addAction('theme-header', [ModoVCard_Frontend::class, 'headAssets']);
                \Core\Hooks::addAction('plugins_loaded', [ModoVCard_Frontend::class, 'handleDownload'], 1);
            } else {
                ModoVCard_Frontend::handleDownload();
            }
        }

        public static function assetUrl(string $file): string
        {
            $base = class_exists('\Core\Router') ? rtrim(\Core\Router::getBaseSubdirectory(), '/') : '';
            return $base . '/plugins/' . self::ID . '/assets/' . ltrim($file, '/') . '?v=' . rawurlencode(self::VERSION);
        }

        public static function adminUrl(string $query = ''): string
        {
            $base = class_exists('\Core\Router') ? rtrim(\Core\Router::getBaseSubdirectory(), '/') : '';
            $url = $base . '/admin/plugins.php?id=' . urlencode(self::ID);
            return $query !== '' ? $url . '&' . ltrim($query, '&') : $url;
        }

        public static function downloadUrl(string $slug): string
        {
            $base = class_exists('\Core\Router') ? rtrim((string) \Core\Router::getSiteUrl(), '/') : '';
            return ($base !== '' ? $base : '') . '/?modo_vcard=' . rawurlencode($slug);
        }

        public static function purgeCache(): void
        {
            if (class_exists('\Core\PageCache')) {
                try {
                    \Core\PageCache::purge();
                } catch (\Throwable $e) {
                    // Best effort.
                }
            }
        }

        public static function t(string $key, array $args = []): string
        {
            return ModoVCard_I18n::t($key, $args);
        }

        public static function e(string $key, array $args = []): void
        {
            ModoVCard_I18n::e($key, $args);
        }

        public static function log(\Throwable $e, string $context = ''): void
        {
            $message = trim($context . ' ' . $e->getMessage());
            if ($message !== '') {
                error_log('[Modo VCard] ' . $message);
            }
        }

        public static function sanitizeUrl(string $url): string
        {
            $url = trim(strip_tags($url));
            if ($url === '') {
                return '';
            }
            if (preg_match('#^(https?://|mailto:|tel:)#i', $url)) {
                return $url;
            }
            if ($url[0] === '/' && !str_starts_with($url, '//')) {
                return $url;
            }
            if (str_starts_with($url, 'uploads/')) {
                return $url;
            }
            return '';
        }

        public static function imageUrl(string $value): string
        {
            $value = self::sanitizeUrl($value);
            if ($value === '') {
                return '';
            }
            if (function_exists('resolve_media_url') && !preg_match('#^https?://#i', $value)) {
                return (string) resolve_media_url($value);
            }
            return $value;
        }

        public static function slug(string $text): string
        {
            $text = html_entity_decode(strip_tags($text), ENT_QUOTES, 'UTF-8');
            $text = function_exists('iconv') ? (string) @iconv('UTF-8', 'ASCII//TRANSLIT', $text) : $text;
            $text = strtolower($text);
            $text = (string) preg_replace('/[^a-z0-9]+/', '-', $text);
            return trim($text, '-');
        }
    }
}

if (!class_exists('ModoVCard_Repo')) {
    final class ModoVCard_Repo
    {
        private static bool $schemaChecked = false;

        public static function db(): ?\PDO
        {
            try {
                return \Core\Database::getConnection();
            } catch (\Throwable $e) {
                ModoVCard::log($e, 'DB connection failed');
                return null;
            }
        }

        public static function ensureTables(): void
        {
            if (self::$schemaChecked) {
                return;
            }
            self::$schemaChecked = true;
            $db = self::db();
            if (!$db) {
                return;
            }
            try {
                $db->exec("CREATE TABLE IF NOT EXISTS " . ModoVCard::TABLE . " (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    slug TEXT NOT NULL UNIQUE,
                    full_name TEXT NOT NULL,
                    job_title TEXT,
                    company TEXT,
                    phone TEXT,
                    email TEXT,
                    website TEXT,
                    address TEXT,
                    bio TEXT,
                    avatar TEXT,
                    links TEXT,
                    status TEXT NOT NULL DEFAULT 'active',
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
                )");
                $db->exec("CREATE INDEX IF NOT EXISTS idx_mvcard_slug ON " . ModoVCard::TABLE . "(slug)");
            } catch (\Throwable $e) {
                ModoVCard::log($e, 'Schema creation failed');
            }
        }

        /** @return array<int,array<string,mixed>> */
        public static function all(): array
        {
            $db = self::db();
            if (!$db) {
                return [];
            }
            try {
                return $db->query("SELECT * FROM " . ModoVCard::TABLE . " ORDER BY id DESC")->fetchAll() ?: [];
            } catch (\Throwable $e) {
                return [];
            }
        }

        /** @return array<string,mixed>|null */
        public static function find(int $id): ?array
        {
            $db = self::db();
            if (!$db || $id <= 0) {
                return null;
            }
            try {
                $stmt = $db->prepare("SELECT * FROM " . ModoVCard::TABLE . " WHERE id = :id LIMIT 1");
                $stmt->execute([':id' => $id]);
                return $stmt->fetch() ?: null;
            } catch (\Throwable $e) {
                return null;
            }
        }

        /** @return array<string,mixed>|null */
        public static function findBySlug(string $slug, bool $activeOnly = true): ?array
        {
            $db = self::db();
            if (!$db || $slug === '') {
                return null;
            }
            try {
                $sql = "SELECT * FROM " . ModoVCard::TABLE . " WHERE slug = :s";
                if ($activeOnly) {
                    $sql .= " AND status = 'active'";
                }
                $sql .= " LIMIT 1";
                $stmt = $db->prepare($sql);
                $stmt->execute([':s' => $slug]);
                return $stmt->fetch() ?: null;
            } catch (\Throwable $e) {
                return null;
            }
        }

        public static function save(int $id, array $data): int
        {
            $db = self::db();
            if (!$db) {
                return 0;
            }
            $fields = [
                'slug' => $data['slug'], 'full_name' => $data['full_name'], 'job_title' => $data['job_title'],
                'company' => $data['company'], 'phone' => $data['phone'], 'email' => $data['email'],
                'website' => $data['website'], 'address' => $data['address'], 'bio' => $data['bio'],
                'avatar' => $data['avatar'], 'links' => $data['links'], 'status' => $data['status'],
            ];
            try {
                if ($id > 0) {
                    $stmt = $db->prepare("UPDATE " . ModoVCard::TABLE . " SET slug = :slug, full_name = :full_name, job_title = :job_title,
                        company = :company, phone = :phone, email = :email, website = :website, address = :address,
                        bio = :bio, avatar = :avatar, links = :links, status = :status, updated_at = CURRENT_TIMESTAMP WHERE id = :id");
                    $stmt->execute($fields + [':id' => $id]);
                    return $id;
                }
                $stmt = $db->prepare("INSERT INTO " . ModoVCard::TABLE . " (slug, full_name, job_title, company, phone, email, website, address, bio, avatar, links, status)
                    VALUES (:slug, :full_name, :job_title, :company, :phone, :email, :website, :address, :bio, :avatar, :links, :status)");
                $stmt->execute($fields);
                return (int) $db->lastInsertId();
            } catch (\Throwable $e) {
                ModoVCard::log($e, 'Save failed');
                return 0;
            }
        }

        public static function delete(int $id): bool
        {
            $db = self::db();
            if (!$db || $id <= 0) {
                return false;
            }
            try {
                $db->prepare("DELETE FROM " . ModoVCard::TABLE . " WHERE id = :id")->execute([':id' => $id]);
                return true;
            } catch (\Throwable $e) {
                return false;
            }
        }

        /** @return array<int,array{label:string,url:string}> */
        public static function parseLinks(string $raw): array
        {
            $out = [];
            foreach (preg_split('/\R/', $raw) ?: [] as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $parts = explode('|', $line, 2);
                $label = trim($parts[0]);
                $url = trim($parts[1] ?? '');
                if ($url === '') {
                    $url = $label;
                    $label = '';
                }
                $url = ModoVCard::sanitizeUrl($url);
                if ($url !== '') {
                    $out[] = ['label' => $label !== '' ? $label : $url, 'url' => $url];
                }
            }
            return $out;
        }
    }
}

if (!class_exists('ModoVCard_Frontend')) {
    final class ModoVCard_Frontend
    {
        private static bool $rendered = false;
        private static bool $cssDone = false;

        public static function handleDownload(): void
        {
            if (!isset($_GET['modo_vcard']) || !is_string($_GET['modo_vcard'])) {
                return;
            }
            $slug = ModoVCard::slug((string) $_GET['modo_vcard']);
            $card = $slug !== '' ? ModoVCard_Repo::findBySlug($slug) : null;
            if ($card === null) {
                if (!headers_sent()) {
                    http_response_code(404);
                    header('Content-Type: text/plain; charset=utf-8');
                }
                echo 'Card not found';
                exit;
            }

            $content = self::vcard($card);
            $filename = ($slug !== '' ? $slug : 'contact') . '.vcf';
            if (!headers_sent()) {
                header('Content-Type: text/vcard; charset=utf-8');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                header('X-Content-Type-Options: nosniff');
                header('Cache-Control: no-store, private');
            }
            echo $content;
            exit;
        }

        public static function filterContent(string $content): string
        {
            if (defined('IN_ADMIN') && IN_ADMIN === true) {
                return $content;
            }
            if ($content === '' || stripos($content, '[modo_vcard') === false) {
                return $content;
            }
            $result = preg_replace_callback('/\[modo_vcard\b([^\]]*)\]/i', static function (array $m): string {
                $attrs = self::parseAttributes((string) $m[1]);
                $slug = ModoVCard::slug((string) ($attrs['id'] ?? $attrs['slug'] ?? ''));
                $card = $slug !== '' ? ModoVCard_Repo::findBySlug($slug) : null;
                if ($card === null) {
                    return '';
                }
                self::$rendered = true;
                return self::render($card, $attrs);
            }, $content);
            return $result === null ? $content : $result;
        }

        /** @param array<string,mixed> $card @param array<string,string> $args */
        public static function render(array $card, array $args = []): string
        {
            $name = trim((string) ($card['full_name'] ?? ''));
            if ($name === '') {
                return '';
            }
            $slug = (string) ($card['slug'] ?? '');
            $title = trim((string) ($card['job_title'] ?? ''));
            $company = trim((string) ($card['company'] ?? ''));
            $phone = trim((string) ($card['phone'] ?? ''));
            $email = trim((string) ($card['email'] ?? ''));
            $website = trim((string) ($card['website'] ?? ''));
            $address = trim((string) ($card['address'] ?? ''));
            $bio = trim((string) ($card['bio'] ?? ''));
            $avatar = ModoVCard::imageUrl((string) ($card['avatar'] ?? ''));
            $links = ModoVCard_Repo::parseLinks((string) ($card['links'] ?? ''));
            $class = preg_replace('/[^a-z0-9_\- ]/i', '', (string) ($args['class'] ?? ''));

            $html = '<section class="modo-vcard ' . self::esc($class) . '" id="vcard-' . self::esc(substr(hash('sha256', $slug), 0, 8)) . '">';
            $html .= '<div class="modo-vcard__head">';
            if ($avatar !== '') {
                $html .= '<img class="modo-vcard__avatar" src="' . self::esc($avatar) . '" alt="' . self::esc($name) . '" loading="lazy">';
            }
            $html .= '<div class="modo-vcard__identity"><h2 class="modo-vcard__name">' . self::esc($name) . '</h2>';
            if ($title !== '') {
                $html .= '<p class="modo-vcard__title">' . self::esc($title) . '</p>';
            }
            if ($company !== '') {
                $html .= '<p class="modo-vcard__company">' . self::esc($company) . '</p>';
            }
            $html .= '</div></div>';

            if ($bio !== '') {
                $html .= '<p class="modo-vcard__bio">' . nl2br(self::esc($bio)) . '</p>';
            }

            $rows = [];
            if ($phone !== '') {
                $rows[] = ['tel', 'Phone', $phone, 'tel:' . preg_replace('/[^0-9+]/', '', $phone)];
            }
            if ($email !== '') {
                $rows[] = ['mail', 'Email', $email, 'mailto:' . $email];
            }
            if ($website !== '') {
                $rows[] = ['web', 'Website', $website, $website];
            }
            if ($address !== '') {
                $rows[] = ['pin', 'Address', $address, ''];
            }
            if ($rows !== []) {
                $html .= '<div class="modo-vcard__contact">';
                foreach ($rows as $row) {
                    $html .= '<div class="modo-vcard__row"><span class="modo-vcard__label">' . self::esc(ModoVCard::t($row[1])) . '</span>';
                    if ($row[3] !== '') {
                        $html .= '<a class="modo-vcard__value" href="' . self::esc($row[3]) . '">' . self::esc($row[2]) . '</a>';
                    } else {
                        $html .= '<span class="modo-vcard__value">' . self::esc($row[2]) . '</span>';
                    }
                    $html .= '</div>';
                }
                $html .= '</div>';
            }

            if ($links !== []) {
                $html .= '<div class="modo-vcard__links">';
                foreach ($links as $link) {
                    $html .= '<a class="modo-vcard__link" href="' . self::esc($link['url']) . '" target="_blank" rel="noopener noreferrer nofollow">' . self::esc($link['label']) . '</a>';
                }
                $html .= '</div>';
            }

            $html .= '<a class="modo-vcard__download" href="' . self::esc(ModoVCard::downloadUrl($slug)) . '">'
                . self::esc(ModoVCard::t('Add to contacts')) . '</a>';
            $html .= '</section>';

            return $html;
        }

        public static function headAssets(): void
        {
            if (self::$cssDone) {
                return;
            }
            $content = class_exists('\ThemeState') ? (string) (\ThemeState::$currentPage['content'] ?? '') : '';
            if (self::$rendered || stripos($content, '[modo_vcard') !== false) {
                self::$cssDone = true;
                echo '<link rel="stylesheet" href="' . self::esc(ModoVCard::assetUrl('vcard.css')) . '">' . PHP_EOL;
            }
        }

        /** @param array<string,mixed> $card */
        private static function vcard(array $card): string
        {
            $name = (string) ($card['full_name'] ?? '');
            $lines = [
                'BEGIN:VCARD',
                'VERSION:3.0',
                'FN:' . self::vescape($name),
                'N:' . self::vescape($name) . ';;;;',
            ];
            foreach (['company' => 'ORG', 'job_title' => 'TITLE', 'phone' => 'TEL;TYPE=WORK,VOICE', 'email' => 'EMAIL;TYPE=INTERNET', 'website' => 'URL', 'address' => 'ADR;TYPE=WORK', 'bio' => 'NOTE'] as $field => $prefix) {
                $value = trim((string) ($card[$field] ?? ''));
                if ($value !== '') {
                    $lines[] = $prefix . ':' . self::vescape($value);
                }
            }
            $avatar = ModoVCard::imageUrl((string) ($card['avatar'] ?? ''));
            if ($avatar !== '' && preg_match('#^https?://#i', $avatar)) {
                $lines[] = 'PHOTO;VALUE=URI:' . self::vescape($avatar);
            }
            foreach (ModoVCard_Repo::parseLinks((string) ($card['links'] ?? '')) as $link) {
                if (preg_match('#^https?://#i', $link['url'])) {
                    $lines[] = 'URL:' . self::vescape($link['url']);
                }
            }
            $lines[] = 'END:VCARD';
            return self::fold(implode("\r\n", $lines)) . "\r\n";
        }

        private static function vescape(string $value): string
        {
            $value = str_replace(["\\", "\r\n", "\r", "\n"], ["\\\\", "\\n", "\\n", "\\n"], $value);
            return str_replace([';', ','], ['\\;', '\\,'], $value);
        }

        private static function fold(string $value): string
        {
            $lines = explode("\r\n", $value);
            foreach ($lines as &$line) {
                if (strlen($line) <= 75) {
                    continue;
                }
                $chunks = str_split($line, 75);
                $line = array_shift($chunks) . "\r\n " . implode("\r\n ", $chunks);
            }
            unset($line);
            return implode("\r\n", $lines);
        }

        /** @param array<string,string> $raw @return array<string,string> */
        private static function parseAttributes(string $raw): array
        {
            $attrs = [];
            if (preg_match_all('/([a-zA-Z0-9_\-]+)\s*=\s*("([^"]*)"|\'([^\']*)\'|([^\s]+))/', $raw, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $match) {
                    $value = $match[3] !== '' ? $match[3] : ($match[4] !== '' ? $match[4] : $match[5]);
                    $attrs[strtolower($match[1])] = $value;
                }
            }
            return $attrs;
        }

        private static function esc(string $value): string
        {
            return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        }
    }
}

if (!class_exists('ModoVCard_Admin')) {
    final class ModoVCard_Admin
    {
        public static function init(): void
        {
            ModoVCard_Repo::ensureTables();
            self::handleActions();
            if (class_exists('\Core\Hooks')) {
                \Core\Hooks::addAction('admin_head', [self::class, 'headAssets']);
                \Core\Hooks::addAction('admin_footer', [self::class, 'footerAssets']);
            }
        }

        private static function handleActions(): void
        {
            if (!class_exists('\Core\Auth') || !\Core\Auth::check()) {
                return;
            }
            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !isset($_POST['mvcard_action'])) {
                return;
            }
            if (($_GET['id'] ?? '') !== ModoVCard::ID) {
                return;
            }
            if (!\Core\Auth::can('manage_settings')) {
                self::redirect('mvcard_view=list&mvcard_notice=capability');
            }
            if (!class_exists('\Core\Security') || !\Core\Security::verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
                self::redirect('mvcard_view=list&mvcard_notice=csrf');
            }

            $action = (string) $_POST['mvcard_action'];
            if ($action === 'save') {
                $id = (int) ($_POST['card_id'] ?? 0);
                $name = trim(strip_tags((string) ($_POST['full_name'] ?? '')));
                $slug = ModoVCard::slug((string) ($_POST['slug'] ?? ''));
                if ($slug === '') {
                    $slug = ModoVCard::slug($name);
                }
                if ($slug === '') {
                    $slug = 'card-' . time();
                }
                $existing = ModoVCard_Repo::findBySlug($slug, false);
                if ($existing !== null && (int) $existing['id'] !== $id) {
                    self::redirect('mvcard_view=edit&mvcard_id=' . $id . '&mvcard_notice=exists');
                }
                if ($name === '') {
                    self::redirect('mvcard_view=edit&mvcard_id=' . $id . '&mvcard_notice=name');
                }
                $data = [
                    'slug' => $slug,
                    'full_name' => $name,
                    'job_title' => trim(strip_tags((string) ($_POST['job_title'] ?? ''))),
                    'company' => trim(strip_tags((string) ($_POST['company'] ?? ''))),
                    'phone' => trim(strip_tags((string) ($_POST['phone'] ?? ''))),
                    'email' => trim((string) ($_POST['email'] ?? '')),
                    'website' => ModoVCard::sanitizeUrl((string) ($_POST['website'] ?? '')),
                    'address' => trim(strip_tags((string) ($_POST['address'] ?? ''))),
                    'bio' => trim(strip_tags((string) ($_POST['bio'] ?? ''))),
                    'avatar' => ModoVCard::sanitizeUrl((string) ($_POST['avatar'] ?? '')),
                    'links' => trim((string) ($_POST['links'] ?? '')),
                    'status' => ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active',
                ];
                $saved = ModoVCard_Repo::save($id, $data);
                if ($saved <= 0) {
                    self::redirect('mvcard_view=list&mvcard_notice=error');
                }
                self::audit('modo_vcard.save', 'card:' . $saved);
                ModoVCard::purgeCache();
                self::redirect('mvcard_view=list&mvcard_notice=saved');
            }
            if ($action === 'delete') {
                $id = (int) ($_POST['card_id'] ?? 0);
                ModoVCard_Repo::delete($id);
                self::audit('modo_vcard.delete', 'card:' . $id);
                ModoVCard::purgeCache();
                self::redirect('mvcard_view=list&mvcard_notice=deleted');
            }
        }

        public static function headAssets(): void
        {
            if (($_GET['id'] ?? '') !== ModoVCard::ID) {
                return;
            }
            echo '<link rel="stylesheet" href="' . self::esc(ModoVCard::assetUrl('admin.css')) . '">' . PHP_EOL;
        }

        public static function footerAssets(): void
        {
            if (($_GET['id'] ?? '') !== ModoVCard::ID) {
                return;
            }
            echo '<script src="' . self::esc(ModoVCard::assetUrl('admin.js')) . '" defer></script>' . PHP_EOL;
        }

        public static function render(): void
        {
            if (!class_exists('\Core\Auth') || !\Core\Auth::can('manage_settings')) {
                echo '<div class="card"><p>' . self::esc(ModoVCard::t('You do not have permission to manage business cards.')) . '</p></div>';
                return;
            }
            $view = (string) ($_GET['mvcard_view'] ?? 'list');
            if (!in_array($view, ['list', 'edit', 'help'], true)) {
                $view = 'list';
            }
            echo '<div class="mvcard-admin">';
            echo '<div class="page-header"><div><h1 class="page-title">' . self::esc(ModoVCard::t('Modo VCard')) . '</h1>';
            echo '<p style="color:var(--text-muted);font-size:13px;margin:4px 0 0;">' . self::esc(ModoVCard::t('Digital business cards with vCard download.')) . '</p></div></div>';
            echo '<nav class="mvcard-tabs">';
            foreach (['list' => 'Cards', 'help' => 'Help'] as $key => $label) {
                $active = $view === $key || ($key === 'list' && $view === 'edit') ? ' is-active' : '';
                echo '<a class="mvcard-tab' . $active . '" href="' . self::esc(ModoVCard::adminUrl('mvcard_view=' . $key)) . '">' . self::esc(ModoVCard::t($label)) . '</a>';
            }
            echo '</nav>';
            self::notice();
            if ($view === 'edit') {
                self::renderEditor();
            } elseif ($view === 'help') {
                self::renderHelp();
            } else {
                self::renderList();
            }
            echo '</div>';
        }

        private static function notice(): void
        {
            $notice = (string) ($_GET['mvcard_notice'] ?? '');
            if ($notice === '') {
                return;
            }
            $map = [
                'saved' => ['success', ModoVCard::t('Saved.')],
                'deleted' => ['success', ModoVCard::t('Deleted.')],
                'name' => ['error', ModoVCard::t('A name is required.')],
                'exists' => ['error', ModoVCard::t('This slug is already in use.')],
                'csrf' => ['error', ModoVCard::t('Invalid security token. Refresh the page and try again.')],
                'capability' => ['error', ModoVCard::t('You do not have permission to manage business cards.')],
                'error' => ['error', ModoVCard::t('The change could not be saved.')],
            ];
            [$type, $text] = $map[$notice] ?? ['info', $notice];
            echo '<div class="mvcard-notice mvcard-notice--' . self::esc($type) . '">' . self::esc($text) . '</div>';
        }

        private static function renderList(): void
        {
            $cards = ModoVCard_Repo::all();
            echo '<div class="mvcard-toolbar"><h2>' . self::esc(ModoVCard::t('Business cards')) . '</h2>';
            echo '<a class="btn btn-primary" href="' . self::esc(ModoVCard::adminUrl('mvcard_view=edit&mvcard_id=0')) . '">+ ' . self::esc(ModoVCard::t('New card')) . '</a></div>';
            if ($cards === []) {
                echo '<div class="card mvcard-empty">' . self::esc(ModoVCard::t('No cards yet.')) . '</div>';
                return;
            }
            echo '<div class="card mvcard-table-card"><div class="mvcard-table-wrap"><table class="mvcard-table"><thead><tr>';
            echo '<th>' . self::esc(ModoVCard::t('Name')) . '</th><th>' . self::esc(ModoVCard::t('Slug')) . '</th><th>' . self::esc(ModoVCard::t('Company')) . '</th><th>' . self::esc(ModoVCard::t('Status')) . '</th><th></th></tr></thead><tbody>';
            foreach ($cards as $card) {
                $id = (int) $card['id'];
                echo '<tr>';
                echo '<td><strong>' . self::esc((string) $card['full_name']) . '</strong><br><span class="mvcard-muted">' . self::esc((string) ($card['job_title'] ?? '')) . '</span></td>';
                echo '<td><code>' . self::esc((string) $card['slug']) . '</code></td>';
                echo '<td>' . self::esc((string) ($card['company'] ?? '')) . '</td>';
                echo '<td><span class="mvcard-badge mvcard-badge--' . self::esc((string) $card['status']) . '">' . self::esc((string) $card['status']) . '</span></td>';
                echo '<td class="mvcard-actions">';
                echo '<a class="btn btn-secondary mvcard-btn-xs" href="' . self::esc(ModoVCard::adminUrl('mvcard_view=edit&mvcard_id=' . $id)) . '">' . self::esc(ModoVCard::t('Edit')) . '</a> ';
                echo '<a class="btn btn-secondary mvcard-btn-xs" href="' . self::esc(ModoVCard::downloadUrl((string) $card['slug'])) . '" target="_blank" rel="noopener">' . self::esc(ModoVCard::t('Download vCard')) . '</a> ';
                echo '<form method="post" action="' . self::esc(ModoVCard::adminUrl('mvcard_view=list')) . '" class="mvcard-inline" data-mvcard-confirm="' . self::esc(ModoVCard::t('Delete this card?')) . '">';
                echo '<input type="hidden" name="csrf_token" value="' . self::esc(\Core\Security::generateCsrfToken()) . '">';
                echo '<input type="hidden" name="mvcard_action" value="delete"><input type="hidden" name="card_id" value="' . $id . '">';
                echo '<button class="btn btn-danger-ghost mvcard-btn-xs" type="submit">' . self::esc(ModoVCard::t('Delete')) . '</button></form>';
                echo '</td></tr>';
            }
            echo '</tbody></table></div></div>';
        }

        private static function renderEditor(): void
        {
            $id = (int) ($_GET['mvcard_id'] ?? 0);
            $card = $id > 0 ? ModoVCard_Repo::find($id) : null;
            if ($id > 0 && $card === null) {
                echo '<div class="card mvcard-empty">' . self::esc(ModoVCard::t('Card not found.')) . '</div>';
                return;
            }
            $value = static fn(string $key, string $default = ''): string => $card !== null ? (string) ($card[$key] ?? $default) : $default;
            ?>
            <form method="post" action="<?= self::esc(ModoVCard::adminUrl('mvcard_view=edit&mvcard_id=' . $id)) ?>" class="card mvcard-form">
                <input type="hidden" name="csrf_token" value="<?= self::esc(\Core\Security::generateCsrfToken()) ?>">
                <input type="hidden" name="mvcard_action" value="save">
                <input type="hidden" name="card_id" value="<?= $id ?>">
                <h2><?= self::esc($card ? ModoVCard::t('Edit card') : ModoVCard::t('New card')) ?></h2>
                <div class="mvcard-grid">
                    <div class="form-group"><label class="form-label" for="mvcard-name"><?php ModoVCard::e('Full name'); ?></label><input class="form-control" id="mvcard-name" name="full_name" required value="<?= self::esc($value('full_name')) ?>"></div>
                    <div class="form-group"><label class="form-label" for="mvcard-slug"><?php ModoVCard::e('Slug'); ?></label><input class="form-control" id="mvcard-slug" name="slug" value="<?= self::esc($value('slug')) ?>"></div>
                    <div class="form-group"><label class="form-label" for="mvcard-job"><?php ModoVCard::e('Job title'); ?></label><input class="form-control" id="mvcard-job" name="job_title" value="<?= self::esc($value('job_title')) ?>"></div>
                    <div class="form-group"><label class="form-label" for="mvcard-company"><?php ModoVCard::e('Company'); ?></label><input class="form-control" id="mvcard-company" name="company" value="<?= self::esc($value('company')) ?>"></div>
                    <div class="form-group"><label class="form-label" for="mvcard-phone"><?php ModoVCard::e('Phone'); ?></label><input class="form-control" id="mvcard-phone" name="phone" value="<?= self::esc($value('phone')) ?>"></div>
                    <div class="form-group"><label class="form-label" for="mvcard-email"><?php ModoVCard::e('Email'); ?></label><input class="form-control" type="email" id="mvcard-email" name="email" value="<?= self::esc($value('email')) ?>"></div>
                    <div class="form-group"><label class="form-label" for="mvcard-website"><?php ModoVCard::e('Website'); ?></label><input class="form-control" id="mvcard-website" name="website" value="<?= self::esc($value('website')) ?>"></div>
                    <div class="form-group"><label class="form-label" for="mvcard-avatar"><?php ModoVCard::e('Avatar URL'); ?></label><input class="form-control" id="mvcard-avatar" name="avatar" value="<?= self::esc($value('avatar')) ?>"></div>
                </div>
                <div class="form-group"><label class="form-label" for="mvcard-address"><?php ModoVCard::e('Address'); ?></label><input class="form-control" id="mvcard-address" name="address" value="<?= self::esc($value('address')) ?>"></div>
                <div class="form-group"><label class="form-label" for="mvcard-bio"><?php ModoVCard::e('Bio'); ?></label><textarea class="form-control" id="mvcard-bio" name="bio" rows="4"><?= self::esc($value('bio')) ?></textarea></div>
                <div class="form-group"><label class="form-label" for="mvcard-links"><?php ModoVCard::e('Links (Label|URL, one per line)'); ?></label><textarea class="form-control mvcard-links" id="mvcard-links" name="links" rows="4"><?= self::esc($value('links')) ?></textarea></div>
                <div class="form-group"><label class="form-label" for="mvcard-status"><?php ModoVCard::e('Status'); ?></label>
                    <select class="form-control" id="mvcard-status" name="status">
                        <option value="active"<?= $value('status', 'active') === 'active' ? ' selected' : '' ?>><?php ModoVCard::e('Active'); ?></option>
                        <option value="inactive"<?= $value('status') === 'inactive' ? ' selected' : '' ?>><?php ModoVCard::e('Disabled'); ?></option>
                    </select></div>
                <div class="mvcard-form-actions"><button type="submit" class="btn btn-primary"><?php ModoVCard::e('Save card'); ?></button><a class="btn btn-secondary" href="<?= self::esc(ModoVCard::adminUrl('mvcard_view=list')) ?>"><?php ModoVCard::e('Cancel'); ?></a></div>
            </form>
            <?php
        }

        private static function renderHelp(): void
        {
            ?>
            <div class="card mvcard-help">
                <h2><?php ModoVCard::e('Shortcode'); ?></h2>
                <pre><code>[modo_vcard id="jan-kowalski"]
[modo_vcard slug="jan-kowalski" class="my-card"]</code></pre>
                <h2><?php ModoVCard::e('Template function'); ?></h2>
                <pre><code>&lt;?php echo modo_vcard('jan-kowalski'); ?&gt;</code></pre>
                <h2><?php ModoVCard::e('Download'); ?></h2>
                <p><?php ModoVCard::e('Each card has an “Add to contacts” link that returns a vCard 3.0 file. The file contains the name, company, job title, phone, e-mail, website, address, note, avatar URL and http(s) links.'); ?></p>
                <h2><?php ModoVCard::e('Data'); ?></h2>
                <p><?php ModoVCard::e('Cards live in modo_vcards. There are no visitor logs and no raw IP addresses in this plugin.'); ?></p>
            </div>
            <?php
        }

        private static function redirect(string $query): void
        {
            if (!headers_sent()) {
                header('Location: ' . ModoVCard::adminUrl($query), true, 303);
            }
            exit;
        }

        private static function audit(string $action, string $target): void
        {
            if (class_exists('\Core\Audit')) {
                \Core\Audit::log($action, $target);
            }
        }

        private static function esc(string $value): string
        {
            return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        }
    }
}

if (!function_exists('modo_vcard')) {
    /** @param array<string,mixed> $args */
    function modo_vcard(string $slug, array $args = []): string
    {
        $card = ModoVCard_Repo::findBySlug(ModoVCard::slug($slug));
        return $card !== null ? ModoVCard_Frontend::render($card, $args) : '';
    }
}

ModoVCard::init();
