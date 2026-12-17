<?php

function autenticarUsuarioMaxikiosco(mysqli $conexion, string $usuario, string $contrasena): ?array
{
    $consulta = $conexion->prepare(
        'SELECT ID_Usuario, Nombre, Usuario, Contraseña, Rol FROM usuarios WHERE Usuario = ? LIMIT 1'
    );
    $consulta->bind_param('s', $usuario);
    $consulta->execute();
    $cuenta = $consulta->get_result()->fetch_assoc();

    if (!$cuenta) {
        return null;
    }

    $hashGuardado = (string) $cuenta['Contraseña'];
    if (password_verify($contrasena, $hashGuardado)) {
        if (password_needs_rehash($hashGuardado, PASSWORD_DEFAULT)) {
            $nuevoHash = password_hash($contrasena, PASSWORD_DEFAULT);
            $actualizar = $conexion->prepare('UPDATE usuarios SET Contraseña = ? WHERE ID_Usuario = ?');
            $actualizar->bind_param('si', $nuevoHash, $cuenta['ID_Usuario']);
            $actualizar->execute();
        }
    } elseif (hash_equals($hashGuardado, $contrasena)) {
        $nuevoHash = password_hash($contrasena, PASSWORD_DEFAULT);
        $actualizar = $conexion->prepare('UPDATE usuarios SET Contraseña = ? WHERE ID_Usuario = ?');
        $actualizar->bind_param('si', $nuevoHash, $cuenta['ID_Usuario']);
        $actualizar->execute();
    } else {
        return null;
    }

    unset($cuenta['Contraseña']);
    return $cuenta;
}
