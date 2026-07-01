<?php
// ============================================================
// cms-3847567435897/includes/helpers.php
// ============================================================

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function slugify(string $text): string {
    $text = mb_strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    return trim($text, '-');
}

function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

function flash_set(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function flash_get(): ?array {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function flash_html(): string {
    $f = flash_get();
    if (!$f) return '';
    $cls = match($f['type']) {
        'success' => 'alert-success',
        'error'   => 'alert-danger',
        default   => 'alert-info',
    };
    return '<div class="alert ' . $cls . ' alert-dismissible fade show" role="alert">'
         . h($f['msg'])
         . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}

function upload_image(array $file, string $subDir, ?string $oldFile = null): string|false {
    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    if (!in_array($file['type'], $allowed)) return false;
    if ($file['size'] > 5 * 1024 * 1024) return false;

    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('img_', true) . '.' . strtolower($ext);
    $dir      = UPLOAD_PATH . '/' . $subDir;

    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $dest = $dir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) return false;

    if ($oldFile) {
        $oldPath = UPLOAD_PATH . '/' . $oldFile;
        if (file_exists($oldPath)) unlink($oldPath);
    }

    return $subDir . '/' . $filename;
}

function paginate(int $total, int $perPage, int $current): array {
    $pages = (int) ceil($total / max(1, $perPage));
    return [
        'total'   => $total,
        'perPage' => $perPage,
        'current' => $current,
        'pages'   => $pages,
        'offset'  => ($current - 1) * $perPage,
    ];
}

function setting(string $key): string {
    static $cache = [];
    if (isset($cache[$key])) return $cache[$key];
    try {
        $stmt = db()->prepare('SELECT settingValue FROM settings_table WHERE settingKey = ? LIMIT 1');
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        $cache[$key] = $row ? (string)$row['settingValue'] : '';
    } catch (Exception $e) {
        $cache[$key] = '';
    }
    return $cache[$key];
}

function setting_set(string $key, string $value): void {
    db()->prepare('INSERT INTO settings_table (settingKey, settingValue) VALUES (?, ?)
                   ON DUPLICATE KEY UPDATE settingValue = ?')
         ->execute([$key, $value, $value]);
}

function active_nav(string $page): string {
    $current = basename($_SERVER['PHP_SELF'], '.php');
    return $current === $page ? 'active' : '';
}
