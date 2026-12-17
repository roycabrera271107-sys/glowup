<?php
// includes/funciones.php — Utilidades compartidas por TODO el equipo.

if (session_status() === PHP_SESSION_NONE) {
    // Cookie de sesión endurecida: JS no la lee (httponly), no viaja en peticiones
    // de otros sitios (samesite) y PHP rechaza ids de sesión inventados (strict_mode).
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Carpeta web del proyecto: '/glowup' en XAMPP (htdocs/glowup) y '' en Docker/Render (raíz del sitio).
// Se calcula sola comparando la carpeta del proyecto con la raíz de Apache; APP_BASE_URL la fuerza.
define('BASE_URL', (static function (): string {
    $forzada = getenv('APP_BASE_URL');
    if ($forzada !== false) {
        return rtrim($forzada, '/');
    }
    $raiz = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $app  = str_replace('\\', '/', dirname(__DIR__));
    if ($raiz !== '' && stripos($app, rtrim($raiz, '/')) === 0) {
        return rtrim(substr($app, strlen(rtrim($raiz, '/'))), '/');
    }
    return '/glowup'; // consola o servidor raro: el valor de XAMPP
})());
const ROL_ADMIN     = 1;
const ROL_VENDEDOR  = 2;
const ROL_CLIENTE   = 3;

const EDO_PENDIENTE = 1;
const EDO_ENVIADO   = 2;
const EDO_ENTREGADO = 3;
const EDO_CANCELADO = 4;

const STOCK_MINIMO  = 5;  // alerta cuando el stock es <= 5
const POR_PAGINA    = 12; // productos por página
const HORAS_APARTADO = 72; // un pedido sin anticipo se cancela solo después de estas horas

/** Escapa texto antes de imprimirlo en HTML (evita XSS). */
function e($texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

/** Formato de dinero: 1234.5 -> $1,234.50 */
function dinero($n): string
{
    return '$' . number_format((float) $n, 2);
}

/** Redirige y termina el script. */
function redirigir(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Folio legible del pedido: 7 -> GU-00007 */
function folio(int $id_pedido): string
{
    return 'GU-' . str_pad((string) $id_pedido, 5, '0', STR_PAD_LEFT);
}

// ── Mensajes flash (se muestran una sola vez) ────────────────────────
function flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'][] = [$tipo, $mensaje]; // tipo: success, danger, warning, info
}

function mostrar_flash(): void
{
    foreach ($_SESSION['flash'] ?? [] as [$tipo, $mensaje]) {
        echo '<div class="alert alert-' . e($tipo) . ' alert-dismissible fade show">'
           . e($mensaje)
           . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
    unset($_SESSION['flash']);
}

// ── Protección CSRF para formularios POST ───────────────────────────
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_check(?string $token = null): void
{
    $token = $token ?? ($_POST['csrf'] ?? '');
    if (!hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(400);
        exit('Solicitud inválida (token CSRF). Recarga la página e intenta de nuevo.');
    }
}