<?php
declare(strict_types=1);

session_start();
date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit();
}

function respond($data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit();
}

function fail(string $message, int $status = 400, array $extra = []): void
{
    respond(array_merge(['success' => false, 'message' => $message], $extra), $status);
}

function current_bearer_token(): ?string
{
    $authorization = $_SERVER['HTTP_AUTHORIZATION']
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        ?? '';

    if ($authorization === '' && function_exists('getallheaders')) {
        foreach (getallheaders() as $name => $value) {
            if (strcasecmp($name, 'Authorization') === 0) {
                $authorization = $value;
                break;
            }
        }
    }

    if (preg_match('/Bearer\s+(.+)/i', $authorization, $matches)) {
        return trim($matches[1]);
    }

    return null;
}

function user_payload(array $user): array
{
    return [
        'id' => (int)$user['id'],
        'username' => $user['username'],
        'role' => $user['role'],
        'first_name' => $user['first_name'] ?? null,
        'last_name' => $user['last_name'] ?? null,
    ];
}

function remember_user_session(array $user): void
{
    $_SESSION['logged_in'] = true;
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['first_name'] = $user['first_name'] ?? '';
    $_SESSION['last_name'] = $user['last_name'] ?? '';
}

function create_api_token(PDO $pdo, int $userId): array
{
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $expiresAt = date('Y-m-d H:i:s', strtotime('+7 days'));

    $stmt = $pdo->prepare("INSERT INTO api_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)");
    $stmt->execute([$userId, $tokenHash, $expiresAt]);

    return [
        'token' => $token,
        'token_type' => 'Bearer',
        'expires_at' => $expiresAt,
    ];
}

function authenticate_bearer_token(): bool
{
    global $pdo;

    $token = current_bearer_token();
    if ($token === null || $token === '') {
        return false;
    }

    $stmt = $pdo->prepare("
        SELECT u.*
        FROM api_tokens t
        INNER JOIN users u ON u.id = t.user_id
        WHERE t.token_hash = ?
          AND t.expires_at > NOW()
        LIMIT 1
    ");
    $stmt->execute([hash('sha256', $token)]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || (($user['status'] ?? 'approved') === 'pending')) {
        return false;
    }

    remember_user_session($user);
    return true;
}

function require_auth(): void
{
    if (empty($_SESSION['logged_in']) && !authenticate_bearer_token()) {
        fail('Authentication required.', 401);
    }
}

function is_authenticated(): bool
{
    return !empty($_SESSION['logged_in']) || authenticate_bearer_token();
}

function guest_reaction_user_id(): int
{
    if (empty($_SESSION['guest_reaction_user_id'])) {
        $_SESSION['guest_reaction_user_id'] = -random_int(100000000, 999999999);
    }

    return (int)$_SESSION['guest_reaction_user_id'];
}

function current_reaction_user_id(): int
{
    return is_authenticated() ? (int)$_SESSION['user_id'] : guest_reaction_user_id();
}

function require_admin(): void
{
    require_auth();
    if (($_SESSION['role'] ?? '') !== 'admin') {
        fail('Admin access required.', 403);
    }
}

function input_data(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw ?: '{}', true);
        return is_array($decoded) ? $decoded : [];
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        return $_GET;
    }

    if (!empty($_POST)) {
        return $_POST;
    }

    parse_str(file_get_contents('php://input') ?: '', $parsed);
    return is_array($parsed) ? $parsed : [];
}

function require_fields(array $data, array $fields): void
{
    foreach ($fields as $field) {
        if (!isset($data[$field]) || trim((string)$data[$field]) === '') {
            fail("Missing required field: {$field}", 422);
        }
    }
}

function normalize_sdg_indicators($value): string
{
    $values = is_array($value) ? $value : [$value];
    $sdgs = [];

    foreach ($values as $item) {
        $sdg = (int)$item;
        if ($sdg >= 1 && $sdg <= 17) {
            $sdgs[] = $sdg;
        }
    }

    $sdgs = array_values(array_unique($sdgs));
    if (empty($sdgs)) {
        $sdgs = [4];
    }

    sort($sdgs);
    return json_encode($sdgs);
}

function parse_json_or_single(?string $value): array
{
    if (empty($value)) {
        return [];
    }

    $decoded = json_decode($value, true);
    if (is_array($decoded)) {
        return array_values($decoded);
    }

    return [$value];
}

function store_post_images(array $files): ?string
{
    $storedPaths = [];
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $uploadCount = is_array($files['name'] ?? null) ? count($files['name']) : 0;

    for ($i = 0; $i < $uploadCount; $i++) {
        if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            continue;
        }

        $originalName = basename((string)$files['name'][$i]);
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($extension, $allowedExtensions, true)) {
            continue;
        }

        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $originalName);
        $path = 'assets/img/uploads/' . time() . '_' . $i . '_' . $safeName;
        $absolutePath = __DIR__ . '/../' . $path;

        if (move_uploaded_file($files['tmp_name'][$i], $absolutePath)) {
            $storedPaths[] = $path;
        }
    }

    if (empty($storedPaths)) {
        return null;
    }

    return count($storedPaths) === 1 ? $storedPaths[0] : json_encode($storedPaths);
}

function ensure_api_schema(PDO $pdo): void
{
    $pdo->exec("ALTER TABLE `posts` MODIFY `type` enum('news','event','announcement','advisory','achievement','activity') NOT NULL DEFAULT 'news'");

    $postLikes = $pdo->query("SHOW COLUMNS FROM `post_likes` LIKE 'reaction'");
    if (!$postLikes->fetch(PDO::FETCH_ASSOC)) {
        $pdo->exec("ALTER TABLE `post_likes` ADD `reaction` varchar(20) NOT NULL DEFAULT 'love'");
    }

    $commentLikes = $pdo->query("SHOW COLUMNS FROM `comment_likes` LIKE 'reaction'");
    if (!$commentLikes->fetch(PDO::FETCH_ASSOC)) {
        $pdo->exec("ALTER TABLE `comment_likes` ADD `reaction` varchar(20) NOT NULL DEFAULT 'like'");
    }

    $sdg = $pdo->query("SHOW COLUMNS FROM `posts` LIKE 'sdg_indicator'");
    if (!$sdg->fetch(PDO::FETCH_ASSOC)) {
        $pdo->exec("ALTER TABLE `posts` ADD `sdg_indicator` varchar(100) NOT NULL DEFAULT '[4]' AFTER `event_date`");
    } else {
        $pdo->exec("ALTER TABLE `posts` MODIFY `sdg_indicator` varchar(100) NOT NULL DEFAULT '[4]'");
    }

    $visibility = $pdo->query("SHOW COLUMNS FROM `posts` LIKE 'visibility'");
    if (!$visibility->fetch(PDO::FETCH_ASSOC)) {
        $pdo->exec("ALTER TABLE `posts` ADD `visibility` enum('public','private') NOT NULL DEFAULT 'public' AFTER `sdg_indicator`");
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `api_tokens` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `token_hash` char(64) NOT NULL,
            `expires_at` datetime NOT NULL,
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`id`),
            UNIQUE KEY `token_hash` (`token_hash`),
            KEY `user_id` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");
}

function format_post(array $post): array
{
    $post['id'] = (int)$post['id'];
    $post['likes'] = (int)($post['likes'] ?? 0);
    $post['visibility'] = $post['visibility'] ?? 'public';
    $post['images'] = parse_json_or_single($post['image_path'] ?? null);
    $post['sdg_indicators'] = array_map('intval', parse_json_or_single($post['sdg_indicator'] ?? '[4]'));
    return $post;
}

ensure_api_schema($pdo);
