# MaxiKiosco

Aplicación web en PHP y MySQL para administrar ventas, turnos de caja, productos, proveedores, usuarios, permisos y reportes.

## Requisitos

- Windows y XAMPP (Apache, MySQL/MariaDB y PHP 8.0 o posterior).
- Extensiones PHP `mysqli` y `mysqlnd`.
- Un navegador actualizado y conexión a Internet para cargar Bootstrap desde jsDelivr.

## Instalación local

1. Copie la carpeta `maxikiosco` en `C:\xampp\htdocs\Proyectos`.
2. Inicie Apache y MySQL desde el panel de XAMPP.
3. En phpMyAdmin, importe `maxikiosco.sql` en una base vacía. El volcado elimina y vuelve a crear las tablas de `maxikiosco`; exporte primero cualquier base que ya contenga información que quiera conservar.
4. Abra `http://localhost/Proyectos/maxikiosco/maxikiosco.php`.
5. Inicie sesión con la cuenta administrativa inicial:
   - Nombre: `SISTEMA`
   - Usuario: `1234`
   - Contraseña: se entrega por separado y no está incluida en el repositorio.

Cambie la contraseña inicial antes de usar el sistema con datos reales. Las contraseñas se guardan como hashes.

## Configuración de la base

En una instalación XAMPP predeterminada, la aplicación usa `localhost`, el usuario `root` y contraseña vacía. Para configurar otra base sin editar el código, defina estas variables de entorno para PHP:

- `MAXIKIOSCO_DB_HOST`
- `MAXIKIOSCO_DB_USER`
- `MAXIKIOSCO_DB_PASSWORD`
- `MAXIKIOSCO_DB_NAME`

No ejecute los archivos de migración después de importar `maxikiosco.sql`: el volcado nuevo ya incluye esos cambios. Para actualizar una instalación anterior, haga primero una copia de seguridad, revise que no haya nombres de usuario duplicados y aplique una sola vez `tienda/migracion_turnos_ventas.sql` y `migracion_tipos_datos.sql`.

## Uso

- Abra un turno desde **Turnos** antes de registrar ventas.
- Administre productos, proveedores y usuarios desde sus módulos.
- Configure el acceso del rol Usuario desde **Roles**.
- Consulte ventas por período y tipo de turno desde **Reportes**.
- Para instrucciones detalladas, consulte [`manual_usuario.html`](manual_usuario.html) o [`Manual_de_usuario.pdf`](Manual_de_usuario.pdf).

## Datos y publicación

El volcado distribuido crea las tablas vacías y contiene una única fila inicial en `usuarios`: la cuenta administrativa `SISTEMA`. No incluye productos, permisos configurados, proveedores, turnos, ventas ni datos personales. La contraseña inicial se entrega por separado y no se guarda en este repositorio. No publique una copia de su base real, credenciales, archivos `.env` ni datos de clientes.

`ANUNCIO.html` es una maqueta independiente con un formulario de registro que no guarda información y no forma parte del sistema; queda excluida del repositorio mediante `.gitignore`.

## Pruebas y limitaciones

`Casos_Prueba_Caja_Blanca.txt` documenta pruebas manuales propuestas. No es un informe de pruebas automatizadas ni afirma que se hayan ejecutado. Para probar ventas, use una base de pruebas aislada.

El proyecto está preparado para demostración local con XAMPP; no está endurecido ni configurado para desplegarse directamente en un servidor público de producción.
