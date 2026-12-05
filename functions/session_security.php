<?php
/**
 * Session handling, CSRF protection and access helpers shared by the
 * dashboard (functions/backend) and the JSON API (functions/api).
 *
 * Token transport (any one is accepted):
 *   - POST field      csrf_token          (added to forms by dashboard/js/csrf.js)
 *   - HTTP header     X-CSRF-Token        (added to fetch/XHR by dashboard/js/csrf.js)
 *   - query parameter csrf_token          (added to endpoint links by dashboard/js/csrf.js)
 */

if (!function_exists('minniark_session_start')) {

    // a login stays valid for this long after the last request
    define('MINNIARK_SESSION_LIFETIME', 86400);

    /**
     * Starts the session once, with hardened cookie flags.
     */
    function minniark_session_start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $sendCookie = !headers_sent();
        if ($sendCookie) {
            session_set_cookie_params([
                'lifetime' => MINNIARK_SESSION_LIFETIME,
                'path'     => '/',
                'secure'   => minniark_is_https(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            ini_set('session.use_strict_mode', '1');
            ini_set('session.gc_maxlifetime', (string) MINNIARK_SESSION_LIFETIME);
            minniark_session_storage();
        }

        session_start();

        // renew the cookie so the 24 hours count from the last request, not from the login
        if ($sendCookie && isset($_COOKIE[session_name()]) && $_COOKIE[session_name()] === session_id()) {
            $params = session_get_cookie_params();
            unset($params['lifetime']);
            setcookie(session_name(), session_id(), ['expires' => time() + MINNIARK_SESSION_LIFETIME] + $params);
        }
    }

    /**
     * Own session folder outside the web root. In the shared default folder the server's cleanup
     * (24 minutes on most systems) would end the session long before the cookie expires.
     */
    function minniark_session_storage(): void
    {
        if (ini_get('session.save_handler') !== 'files') {
            return;
        }

        $dir = sys_get_temp_dir() . '/minniark-sessions-' . substr(hash('sha256', __DIR__), 0, 16);
        if (!is_dir($dir)) {
            @mkdir($dir, 0700);
        }

        // never use a link or a folder somebody else created
        $foreign = function_exists('posix_geteuid') && @fileowner($dir) !== posix_geteuid();
        if (!is_dir($dir) || is_link($dir) || $foreign || !is_writable($dir)) {
            return;
        }

        session_save_path($dir);
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
    }

    function minniark_is_https(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? null) == 443)
            || (strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    }

    /**
     * Returns the CSRF token of the current session, creating it if needed.
     */
    function csrf_token(): string
    {
        minniark_session_start();

        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    /**
     * Hidden input for server-rendered forms.
     */
    function csrf_field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * Meta tag plus the client script that attaches the token to forms,
     * fetch/XHR requests and endpoint links. Echo it inside <head>.
     */
    function csrf_head(): string
    {
        $token  = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
        $script = 'js/csrf.js';
        $file   = __DIR__ . '/../dashboard/js/csrf.js';
        if (is_file($file)) {
            $script .= '?v=' . filemtime($file);
        }

        return '<meta name="csrf-token" content="' . $token . '">' . "\n"
             . '  <script src="' . $script . '"></script>' . "\n";
    }

    function csrf_is_valid(): bool
    {
        minniark_session_start();

        $expected = $_SESSION['csrf_token'] ?? '';
        if (!is_string($expected) || $expected === '') {
            return false;
        }

        $sent = $_POST['csrf_token']
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? $_GET['csrf_token']
            ?? '';

        return is_string($sent) && hash_equals($expected, $sent);
    }

    /**
     * Aborts with 403 unless the request carries a valid token.
     * Use it in endpoints that change data on GET requests.
     */
    function csrf_require(): void
    {
        if (csrf_is_valid()) {
            return;
        }

        error_log('CSRF check failed for ' . ($_SERVER['REQUEST_METHOD'] ?? '?') . ' ' . ($_SERVER['SCRIPT_NAME'] ?? '?'));
        minniark_deny(403, 'Invalid or missing security token. Please reload the page and try again.');
    }

    /**
     * Requires a valid token for every state-changing HTTP method.
     */
    function csrf_protect(): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if (!in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            csrf_require();
        }
    }

    function minniark_is_admin(): bool
    {
        minniark_session_start();
        return !empty($_SESSION['loggedin']) && !empty($_SESSION['admin']);
    }

    /**
     * True when the request expects JSON (API calls, fetch with JSON body).
     */
    function minniark_wants_json(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $type   = $_SERVER['CONTENT_TYPE'] ?? '';
        $script = $_SERVER['SCRIPT_NAME'] ?? '';

        return str_contains($accept, 'application/json')
            || str_contains($type, 'application/json')
            || (bool)preg_match('#/api/[^/]+\.php$#', $script);
    }

    /**
     * Ends the request with an error status, as JSON or plain text.
     */
    function minniark_deny(int $status, string $message): never
    {
        http_response_code($status);

        if (minniark_wants_json()) {
            if (!headers_sent()) {
                header('Content-Type: application/json');
            }
            echo json_encode(['success' => false, 'error' => $message]);
        } else {
            if (!headers_sent()) {
                header('Content-Type: text/plain; charset=utf-8');
            }
            echo $message;
        }

        exit;
    }

    /**
     * True for a plain file or folder name: no path separators, no leading dot.
     */
    function minniark_safe_name(?string $name): bool
    {
        return $name !== null && $name !== '' && $name[0] !== '.' && strpbrk($name, "/\\\0") === false;
    }

    /**
     * True if Markdown contains raw HTML or unsafe link targets, i.e. Parsedown's
     * safe mode would render it differently. Also looks into JSON encoded values.
     */
    function minniark_has_unsafe_markup(mixed $value, string $key = ''): bool
    {
        if (is_array($value)) {
            foreach ($value as $k => $v) {
                if (minniark_has_unsafe_markup($v, (string) $k)) return true;
            }
            return false;
        }
        if (!is_string($value) || stripos($key, 'password') !== false) return false;

        $json = json_decode($value, true);
        if (is_array($json)) return minniark_has_unsafe_markup($json);

        require_once __DIR__ . '/../vendor/autoload.php';
        $safe = new Parsedown();
        $safe->setSafeMode(true);

        return (new Parsedown())->text($value) !== $safe->text($value);
    }

    /**
     * Only admins may store raw HTML, everybody else is limited to plain Markdown.
     */
    function minniark_restrict_markup(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' || minniark_is_admin()) return;

        $input = $_POST ?: (string) file_get_contents('php://input');
        if (minniark_has_unsafe_markup($input)) {
            minniark_deny(400, 'HTML and unsafe links are only allowed for administrators.');
        }
    }

    /**
     * True once the installer has created settings and at least one account.
     */
    function minniark_is_installed(): bool
    {
        $base = dirname(__DIR__) . '/userdata/config';
        // once installed, a lock keeps the installer closed even if account files get lost
        if (is_file($base . '/installed.lock')) {
            return true;
        }
        $installed = is_file($base . '/settings.yml') && (bool)glob($base . '/user/*.yml');
        if ($installed) {
            @file_put_contents($base . '/installed.lock', date('c'));
        }
        return $installed;
    }
}
