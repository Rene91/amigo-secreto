# amigo-secreto

Aplicación PHP con arquitectura modelo–vista–controlador para organizar juegos de amigo secreto. Usa SQLite, registro de invitados con código personal, sorteo y tickets descargables.

## Requisitos

- PHP con extensiones PDO SQLite y mbstring; GD para tickets PNG.
- Servidor web con PHP y permisos de escritura en `data/` y `public/uploads/`.
- Proteger `data/` del acceso web. El proyecto incluye `.htaccess` para Apache; en otros servidores hay que configurar esa protección.

## Inicio local

Desde la carpeta del proyecto, ejecutar `php -S localhost:8000 -t .` y abrir `http://localhost:8000/public/`. La base SQLite se crea automáticamente al iniciar.

Antes de publicar el sitio, cambiar la contraseña inicial del administrador y configurar HTTPS. La base `data/app.db` y las imágenes de `public/uploads/` se excluyen del repositorio: respaldarlas por separado al migrar el sistema.

## Pruebas

Con el servidor local activo: `php tests/integracion_grupos.php`. Si se usa otra dirección, definir `AMIGO_TEST_BASE` con la URL de la carpeta `public`. La prueba crea y elimina sus propios grupos temporales.
