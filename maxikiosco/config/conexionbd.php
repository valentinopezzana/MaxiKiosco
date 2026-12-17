<?php
// ===== INICIO: DATOS DE CONEXION =====
// Estos valores indican dónde está MySQL, qué credenciales usar y a qué base conectarse.
$host = getenv('MAXIKIOSCO_DB_HOST') ?: 'localhost';
$user = getenv('MAXIKIOSCO_DB_USER') ?: 'root';
$pass = getenv('MAXIKIOSCO_DB_PASSWORD') ?: '';
$bd = getenv('MAXIKIOSCO_DB_NAME') ?: 'maxikiosco';

// ===== INICIO: ABRIR CONEXION =====
// mysqli_connect devuelve el objeto que usarán las páginas para ejecutar consultas.
$conexion = mysqli_connect($host, $user, $pass, $bd);

// Si la conexión falla, se detiene la página en vez de continuar sin base de datos.
if (!$conexion) {
    throw new mysqli_sql_exception('No se pudo conectar con la base de datos.');
}

// UTF-8 permite guardar y leer correctamente acentos y otros caracteres.
mysqli_set_charset($conexion, 'utf8mb4');
// ===== FIN: ABRIR CONEXION =====
// ===== FIN: DATOS DE CONEXION =====