<?php
require_once __DIR__ . '/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'];
$data = input_data();

if ($method === 'POST') {
    if (($data['action'] ?? '') === 'register') {
        $username = trim((string)($data['username'] ?? $data['reg_usn'] ?? ''));
        $firstName = trim((string)($data['first_name'] ?? $data['reg_firstname'] ?? ''));
        $lastName = trim((string)($data['last_name'] ?? $data['reg_lastname'] ?? ''));
        $email = trim((string)($data['email'] ?? $data['reg_email'] ?? ''));
        $yearLevel = trim((string)($data['year_level'] ?? $data['reg_year'] ?? ''));
        $section = trim((string)($data['section'] ?? $data['reg_section'] ?? ''));
        $password = (string)($data['password'] ?? $data['reg_password'] ?? '');
        $confirm = (string)($data['confirm_password'] ?? $data['reg_confirm'] ?? $password);

        if ($username === '' || $firstName === '' || $lastName === '' || $email === '' || $yearLevel === '' || $section === '' || $password === '') {
            fail('All registration fields are required.', 422);
        }

        if ($password !== $confirm) {
            fail('Passwords do not match.', 422);
        }

        $exists = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $exists->execute([$username]);
        if ($exists->fetch()) {
            fail('That USN is already registered.', 409);
        }

        $stmt = $pdo->prepare("INSERT INTO users (username, first_name, last_name, email, year_level, section, password_hash, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'student', 'pending')");
        $stmt->execute([$username, $firstName, $lastName, $email, $yearLevel, $section, password_hash($password, PASSWORD_DEFAULT)]);

        respond(['success' => true, 'message' => 'Account created. Please wait for admin approval.', 'id' => (int)$pdo->lastInsertId()], 201);
    }

    require_fields($data, ['username', 'password']);

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([trim((string)$data['username'])]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify((string)$data['password'], $user['password_hash'])) {
        fail('Invalid username or password.', 401);
    }

    if (($user['status'] ?? 'approved') === 'pending') {
        fail('Account is pending admin approval.', 403);
    }

    remember_user_session($user);
    $token = create_api_token($pdo, (int)$user['id']);

    respond([
        'success' => true,
        'message' => 'Login successful.',
        'token' => $token['token'],
        'token_type' => $token['token_type'],
        'expires_at' => $token['expires_at'],
        'user' => user_payload($user),
    ]);
}

if ($method === 'GET') {
    require_auth();
    respond([
        'success' => true,
        'user' => [
            'id' => (int)$_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'role' => $_SESSION['role'],
            'first_name' => $_SESSION['first_name'] ?? '',
            'last_name' => $_SESSION['last_name'] ?? '',
        ],
    ]);
}

if ($method === 'DELETE') {
    $token = current_bearer_token();
    if ($token) {
        $stmt = $pdo->prepare("DELETE FROM api_tokens WHERE token_hash = ?");
        $stmt->execute([hash('sha256', $token)]);
    }

    session_destroy();
    respond(['success' => true, 'message' => 'Logged out.']);
}

fail('Method not allowed.', 405);
