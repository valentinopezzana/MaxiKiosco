<?php
// ===== INICIO: INICIAR SESION =====
// Una sesión conserva datos del usuario entre una petición y otra.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// ===== FIN: INICIAR SESION =====

// ===== INICIO: DATOS DE ACCESO DISPONIBLES =====
// Estas variables facilitan que las páginas sepan si hay una cuenta conectada y su nombre.
$logueado = !empty($_SESSION['usuario_id']);
$nombreUsuario = $_SESSION['usuario_nombre'] ?? '';
// ===== FIN: DATOS DE ACCESO DISPONIBLES =====
?>
