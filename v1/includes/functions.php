<?php
require_once __DIR__ . '/../config/config.php';

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never {
    header('Location: ' . $path);
    exit;
}

function current_user(): ?array {
    static $checked = false;
    if (empty($_SESSION['user'])) {
        return null;
    }
    if (!$checked) {
        $stmt = db()->prepare('SELECT role, session_version FROM users WHERE id = ? AND is_active = 1');
        $stmt->execute([$_SESSION['user']['id']]);
        $account = $stmt->fetch();
        if (!$account || (int)$account['session_version'] !== (int)($_SESSION['user']['session_version'] ?? 0)) {
            $_SESSION = [];
            session_regenerate_id(true);
            return null;
        }
        $_SESSION['user']['role'] = $account['role'];
        $checked = true;
    }
    return $_SESSION['user'];
}

function require_login(): void {
    if (!current_user()) {
        flash('Please log in to continue.', 'warning');
        $directory = basename(dirname($_SERVER['SCRIPT_NAME']));
        if (in_array($directory, ['admin', 'designer'], true)) {
            redirect('../login.php');
        }
        redirect('login.php');
    }
}

function require_role(array $roles): void {
    require_login();
    if (!in_array(current_user()['role'], $roles, true)) {
        http_response_code(403);
        exit('You do not have permission to view this page.');
    }
}

function flash(string $message, string $type = 'success'): void {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function get_flash(): ?array {
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void {
    $sent = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Your form session expired. Please go back and try again.');
    }
}

function dashboard_url(): string {
    return 'dashboard.php';
}

function project_image(?string $image): string {
    return $image ? 'uploads/' . rawurlencode($image) : 'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?w=1200';
}

function login_attempts_exceeded(string $email): bool {
    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM login_attempts
         WHERE email = ?
         AND ip_address = ?
         AND attempted_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)"
    );

    $stmt->execute([
        strtolower(trim($email)),
        $_SERVER['REMOTE_ADDR'] ?? ''
    ]);

    return (int) $stmt->fetchColumn() >= 5;
}

function record_login_attempt(string $email): void {
    $stmt = db()->prepare(
        "INSERT INTO login_attempts (email, ip_address)
         VALUES (?, ?)"
    );

    $stmt->execute([
        strtolower(trim($email)),
        $_SERVER['REMOTE_ADDR'] ?? ''
    ]);
}

function clear_login_attempts(string $email): void {
    $stmt = db()->prepare(
        "DELETE FROM login_attempts
         WHERE email = ?
         AND ip_address = ?"
    );

    $stmt->execute([
        strtolower(trim($email)),
        $_SERVER['REMOTE_ADDR'] ?? ''
    ]);
}
function audit_admin_change(string $action, int $id, ?string $newValue): void {
    $statements = [
        'user.role' => ['SELECT role FROM users WHERE id = ? FOR UPDATE', 'UPDATE users SET role = ? WHERE id = ?'],
        'project.deleted' => ['SELECT title FROM projects WHERE id = ? FOR UPDATE', 'DELETE FROM projects WHERE id = ?'],
        'proposal.status' => ['SELECT status FROM design_requests WHERE id = ? FOR UPDATE', 'UPDATE design_requests SET status = ? WHERE id = ?'],
    ];
    [$read, $write] = $statements[$action];
    $actor = current_user();
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $select = $pdo->prepare($read);
        $select->execute([$id]);
        $oldValue = $select->fetchColumn();
        if ($oldValue !== false && $oldValue !== $newValue) {
            $params = [$id];
            if ($newValue !== null) {
                array_unshift($params, $newValue);
            }
            $pdo->prepare($write)->execute($params);
            $log = $pdo->prepare('INSERT INTO admin_audit_log (actor_id, actor_name, action, target_id, old_value, new_value) VALUES (?, ?, ?, ?, ?, ?)');
            $log->execute([$actor['id'], $actor['name'], $action, $id, $oldValue, $newValue]);
        }
        $pdo->commit();
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}
