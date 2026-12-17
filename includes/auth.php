<?php
// includes/auth.php — Sesión del usuario y protección de páginas por rol.

require_once __DIR__ . '/funciones.php';

/** Devuelve ['id_usuario', 'nombre', 'id_rol'] o null si no hay sesión. */
function usuario_actual(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

function es_rol(int $id_rol): bool
{
    $u = usuario_actual();
    return $u !== null && (int) $u['id_rol'] === $id_rol;
}

/** Guarda al usuario en sesión después de un login correcto. */
function iniciar_sesion(array $usuario): void
{
    session_regenerate_id(true); // evita fijación de sesión
    $_SESSION['usuario'] = [
        'id_usuario' => (int) $usuario['id_usuario'],
        'nombre'     => $usuario['nombre'],
        'id_rol'     => (int) $usuario['id_rol'],
    ];
}

/** A dónde entra cada rol después de iniciar sesión. */
function inicio_por_rol(int $id_rol): string
{
    return match ($id_rol) {
        ROL_ADMIN    => BASE_URL . '/admin/index.php',
        ROL_VENDEDOR => BASE_URL . '/vendedor/index.php',
        default      => BASE_URL . '/catalogo.php',
    };
}

/** Exige sesión iniciada. */
function requiere_login(): void
{
    if (usuario_actual() === null) {
        flash('warning', 'Inicia sesión para continuar.');
        redirigir(BASE_URL . '/login.php');
    }
}

/** Exige uno de los roles indicados. Ej. requiere_rol([ROL_ADMIN]); */
function requiere_rol(array $roles): void
{
    requiere_login();
    if (!in_array((int) usuario_actual()['id_rol'], $roles, true)) {
        http_response_code(403);
        flash('danger', 'Acceso denegado: no tienes permiso para entrar a esa sección.');
        redirigir(BASE_URL . '/index.php');
    }
}

// ── Límite de intentos de login (fuerza bruta) ───────────────────────
// Se cuenta por correo + IP en archivos temporales: no depende de la cookie
// (que un atacante puede borrar) y no requiere tablas nuevas.
const LOGIN_MAX_INTENTOS = 5;    // fallos permitidos…
const LOGIN_VENTANA_SEG  = 900;  // …en 15 minutos; después se bloquea lo que resta de la ventana

function archivo_intentos(string $correo): string
{
    $dir = sys_get_temp_dir() . '/glowup_login';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    return $dir . '/' . hash('sha256', mb_strtolower(trim($correo)) . '|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
}

function leer_intentos(string $correo): array
{
    $f = archivo_intentos($correo);
    $d = is_file($f) ? json_decode((string) @file_get_contents($f), true) : null;
    if (!is_array($d) || time() - (int) ($d['desde'] ?? 0) > LOGIN_VENTANA_SEG) {
        return ['n' => 0, 'desde' => time()];
    }
    return $d;
}

/** Segundos que faltan para poder intentar de nuevo (0 = puede intentar). */
function segundos_bloqueo_login(string $correo): int
{
    $d = leer_intentos($correo);
    return $d['n'] >= LOGIN_MAX_INTENTOS ? max(0, $d['desde'] + LOGIN_VENTANA_SEG - time()) : 0;
}

function registrar_fallo_login(string $correo): void
{
    $d = leer_intentos($correo);
    $d['n']++;
    @file_put_contents(archivo_intentos($correo), json_encode($d), LOCK_EX);
}

function limpiar_fallos_login(string $correo): void
{
    @unlink(archivo_intentos($correo));
}

