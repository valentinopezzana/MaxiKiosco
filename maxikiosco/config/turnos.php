<?php
// ===== INICIO: OPCIONES VALIDAS DE TURNO =====
// Las claves se guardan en la base; los nombres se muestran en formularios e informes.
function catalogoTiposTurno(): array
{
    return ['manana' => 'Mañana', 'tarde' => 'Tarde', 'noche' => 'Noche'];
}

function nombreTipoTurno(?string $tipo): string
{
    return catalogoTiposTurno()[$tipo ?? ''] ?? 'Sin especificar';
}
// ===== FIN: OPCIONES VALIDAS DE TURNO =====

// ===== INICIO: ASEGURAR COLUMNA DE TIPO =====
// Añade TipoTurno a bases existentes solo si la columna todavía no está creada.
function asegurarColumnaTipoTurno(mysqli $conexion): void
{
    static $columnaVerificada = false;
    if ($columnaVerificada) {
        return;
    }

    $resultado = $conexion->query("SHOW COLUMNS FROM turnos LIKE 'TipoTurno'");
    if ($resultado->num_rows === 0) {
        $conexion->query('ALTER TABLE turnos ADD COLUMN TipoTurno VARCHAR(10) NULL DEFAULT NULL AFTER Usuario');
    }

    $columnaVerificada = true;
}
// ===== FIN: ASEGURAR COLUMNA DE TIPO =====
