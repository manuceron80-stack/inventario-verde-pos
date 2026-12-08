<?php
// ============================================================================
// ARCHIVO: conexion.php
// DESCRIPCIÓN: Configura y establece la conexión PDO con MySQL.
//   - Compatible con variables de entorno de Railway (MYSQL_URL o MYSQLHOST/etc.)
//   - Compatible con servidor local XAMPP (127.0.0.1:3307, base "automatas")
//   - Si la base en Railway está vacía, crea las tablas y datos iniciales
//     automáticamente a partir de base_de_datos.sql.
// ============================================================================

declare(strict_types=1);

// 1. Detectar credenciales desde Railway / entorno o usar XAMPP por defecto
$host = getenv('MYSQLHOST') ?: (getenv('DB_HOST') ?: '127.0.0.1');
$puerto = getenv('MYSQLPORT') ?: (getenv('DB_PORT') ?: '3307');
$base = getenv('MYSQLDATABASE') ?: (getenv('DB_NAME') ?: 'automatas');
$usuarioBD = getenv('MYSQLUSER') ?: (getenv('DB_USER') ?: 'root');
$claveBD = getenv('MYSQLPASSWORD');
if ($claveBD === false) {
    $claveBD = getenv('DB_PASS') !== false ? (string)getenv('DB_PASS') : '';
}

$mysqlUrl = getenv('MYSQL_URL') ?: (getenv('DATABASE_URL') ?: (getenv('MYSQL_PUBLIC_URL') ?: ''));
if ($mysqlUrl !== '') {
    $partes = parse_url($mysqlUrl);
    if (is_array($partes)) {
        if (!empty($partes['host'])) $host = $partes['host'];
        if (!empty($partes['port'])) $puerto = (string)$partes['port'];
        if (!empty($partes['path'])) $base = ltrim($partes['path'], '/');
        if (isset($partes['user'])) $usuarioBD = urldecode($partes['user']);
        if (isset($partes['pass'])) $claveBD = urldecode($partes['pass']);
    }
}

try {
    // 2. Instancia de PDO configurada con manejo de errores por excepciones y UTF-8
    $conexion = new PDO(
        "mysql:host=$host;port=$puerto;dbname=$base;charset=utf8mb4",
        $usuarioBD,
        $claveBD,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
         PDO::ATTR_EMULATE_PREPARES => false]
    );

    // 3. Auto-inicialización: si es una base nueva en Railway (sin tabla empleados)
    //    o aún tiene el catálogo anterior de jardinería, carga base_de_datos.sql (Tecnología).
    $existeEmpleados = $conexion->query("SHOW TABLES LIKE 'empleados'")->fetch();
    $necesitaMigracionTech = false;
    if ($existeEmpleados) {
        $existeProd = $conexion->query("SHOW TABLES LIKE 'productos'")->fetch();
        if ($existeProd) {
            $qViejo = $conexion->query("SELECT id FROM productos WHERE nombre = 'Fertilizante Orgánico Humus 2kg' LIMIT 1");
            if ($qViejo->fetch()) {
                $necesitaMigracionTech = true;
            }
        }
    }
    if ((!$existeEmpleados || $necesitaMigracionTech) && is_file(__DIR__ . '/base_de_datos.sql')) {
        if ($necesitaMigracionTech) {
            $conexion->exec('SET FOREIGN_KEY_CHECKS = 0');
            foreach (['garantias', 'detalle_devoluciones', 'devoluciones', 'detalle_ventas', 'ventas', 'productos', 'usuarios', 'empleados'] as $tDrop) {
                $conexion->exec("DROP TABLE IF EXISTS `$tDrop`");
            }
            $conexion->exec('SET FOREIGN_KEY_CHECKS = 1');
        }
        $lineasSql = file(__DIR__ . '/base_de_datos.sql', FILE_IGNORE_NEW_LINES);
        if ($lineasSql !== false) {
            $sentencia = '';
            foreach ($lineasSql as $linea) {
                $trim = trim($linea);
                if ($trim === '' || str_starts_with($trim, '--')) {
                    continue;
                }
                if (preg_match('/^(DROP\s+DATABASE|CREATE\s+DATABASE|USE\s+)/i', $trim)) {
                    continue;
                }
                $sentencia .= $linea . "\n";
                if (str_ends_with($trim, ';')) {
                    $conexion->exec($sentencia);
                    $sentencia = '';
                }
            }
        }
    }
} catch (PDOException $e) {
    http_response_code(500);
    exit('No se pudo conectar a la base de datos. Revisa conexion.php o las variables de entorno de Railway.');
}
