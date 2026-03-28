<?php
/**
 * Global Helper Functions
 */

declare(strict_types=1);

/**
 * Start session if not already started
 */
function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Redirect to URL
 */
function redirect(string $url): void {
    header("Location: " . $url);
    exit;
}

/**
 * Sanitize output for XSS prevention
 */
function e(string $text): string {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

/**
 * Get current URL
 */
function currentUrl(): string {
    return $_SERVER['REQUEST_URI'];
}

/**
 * Check if current page matches
 */
function isPage(string $page): bool {
    return strpos($_SERVER['PHP_SELF'], $page) !== false;
}

/**
 * Format number (e.g., 1.2k, 3.4M)
 */
function formatNumber(int $num): string {
    if ($num >= 1000000) {
        return round($num / 1000000, 1) . 'M';
    } elseif ($num >= 1000) {
        return round($num / 1000, 1) . 'k';
    }
    return (string) $num;
}

/**
 * Generate CSRF token
 */
function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF token
 */
function validateCsrfToken(?string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token ?? '');
}

/**
 * Get flash message
 */
function getFlashMessage(): ?array {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

/**
 * Set flash message
 */
function setFlashMessage(string $type, string $message): void {
    $_SESSION['flash_message'] = ['type' => $type, 'message' => $message];
}

/**
 * Get base URL
 */
function baseUrl(): string {
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    
    // Filesystem path of the root (one level up from includes/)
    $rootPath = str_ireplace('\\', '/', dirname(__DIR__));
    
    // Filesystem path of the current script
    $scriptPath = str_ireplace('\\', '/', $_SERVER['SCRIPT_FILENAME']);
    
    // URL path of the current script
    $scriptUri = $_SERVER['SCRIPT_NAME'] ?? '';
    
    // Find the relative path from root to script
    $relativePath = str_ireplace($rootPath, '', $scriptPath);
    
    // Find where the relative path starts in the script URI (searching from the end)
    $pos = strripos($scriptUri, $relativePath);
    
    if ($pos !== false) {
        $baseUrlPath = substr($scriptUri, 0, $pos);
    } else {
        // Fallback to current directory if calculation fails
        $baseUrlPath = dirname($scriptUri);
    }
    
    return $protocol . '://' . $host . rtrim(str_replace('\\', '/', $baseUrlPath), '/');
}


/**
 * Truncate text
 */
function truncate(string $text, int $length = 100, string $suffix = '...'): string {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . $suffix;
}

/**
 * Get avatar HTML
 */
function getAvatarHtml(?string $avatar_url, string $username, string $size = 'md'): string {
    $sizeClass = match($size) {
        'sm' => 'w-8 h-8 text-xs',
        'lg' => 'w-16 h-16 text-xl',
        default => 'w-10 h-10 text-sm'
    };
    
    $initials = strtoupper(substr($username, 0, 2));
    $bgColor = 'bg-gradient-to-br from-orange-500 to-red-600';
    
    if ($avatar_url) {
        return '<img src="' . e($avatar_url) . '" alt="' . e($username) . '" class="' . $sizeClass . ' rounded-full object-cover">';
    }
    
    return '<div class="' . $sizeClass . ' rounded-full ' . $bgColor . ' flex items-center justify-center text-white font-semibold">' . $initials . '</div>';
}

/**
 * Parse markdown-like content (basic)
 */
function parseContent(?string $content): string {
    if (!$content) return '';
    
    // Escape HTML
    $content = htmlspecialchars($content, ENT_QUOTES, 'UTF-8');
    
    // Convert newlines to <br>
    $content = nl2br($content);
    
    // Bold: **text**
    $content = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $content);
    
    // Italic: *text*
    $content = preg_replace('/\*(.+?)\*/', '<em>$1</em>', $content);
    
    // Links: [text](url)
    $content = preg_replace('/\[([^\]]+)\]\(([^)]+)\)/', '<a href="$2" target="_blank" rel="noopener" class="text-orange-500 hover:underline">$1</a>', $content);
    
    return $content;
}

/**
 * Get vote button classes
 */
function getVoteButtonClasses(?int $user_vote, string $type): string {
    $baseClasses = 'vote-btn transition-colors duration-200 ';
    
    if ($type === 'up') {
        if ($user_vote === 1) {
            return $baseClasses . 'text-orange-500';
        }
        return $baseClasses . 'text-gray-500 hover:text-orange-500';
    } else {
        if ($user_vote === -1) {
            return $baseClasses . 'text-blue-500';
        }
        return $baseClasses . 'text-gray-500 hover:text-blue-500';
    }
}

/**
 * Time ago helper function
 */
function timeAgo(string $datetime): string {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'just now';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . 'm ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . 'h ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . 'd ago';
    } elseif ($diff < 2592000) {
        $weeks = floor($diff / 604800);
        return $weeks . 'w ago';
    } else {
        return date('M j, Y', $time);
    }
}

/**
 * Upload an image and return the relative path
 * 
 * @param array $file The $_FILES element
 * @param string $targetDir Relative to project root
 * @return string|null Relative path to the uploaded file or null on failure
 */
function uploadImage(array $file, string $targetDir = 'uploads/posts'): ?string {
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $maxSize = 5 * 1024 * 1024; // 5MB
    
    // Validate MIME type
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    
    if (!in_array($mimeType, $allowedTypes)) {
        throw new Exception("Invalid file type. Only JPG, PNG, GIF, and WEBP are allowed.");
    }
    
    if ($file['size'] > $maxSize) {
        throw new Exception("File is too large. Maximum size is 5MB.");
    }
    
    // Base directory is the project root (one level up from includes/)
    $rootDir = dirname(__DIR__);
    $uploadPath = $rootDir . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, trim($targetDir, '/\\')) . DIRECTORY_SEPARATOR;
    
    if (!is_dir($uploadPath)) {
        if (!mkdir($uploadPath, 0755, true)) {
            throw new Exception("Failed to create upload directory.");
        }
    }
    
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    if (empty($extension)) {
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp'
        ];
        $extension = $extensions[$mimeType] ?? 'jpg';
    }
    
    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
    $targetFile = $uploadPath . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $targetFile)) {
        return trim($targetDir, '/') . '/' . $filename;
    }
    
    return null;
}









