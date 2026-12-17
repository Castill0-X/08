
<?php

/**
 * SGAIR-08
 * Sistema centralizado de auditoría.
 *
 * Registra las operaciones realizadas en los diferentes módulos.
 *
 * Tabla utilizada:
 * auditoria(
 *   id,
 *   usuario_id,
 *   accion,
 *   modulo,
 *   descripcion,
 *   fecha
 * )
 */

/**
 * Registrar una operación en la bitácora.
 *
 * @param PDO         $conexion    Conexión a la base de datos.
 * @param string      $accion      Acción realizada.
 * @param string      $modulo      Módulo donde ocurrió.
 * @param string|null $descripcion Descripción de la operación.
 * @param int|null    $usuarioId   Identificador del usuario.
 *
 * @return bool
 */
function registrarAuditoria(
    PDO $conexion,
    string $accion,
    string $modulo,
    ?string $descripcion = null,
    ?int $usuarioId = null
): bool {

    try {

        // Obtener usuario desde la sesión si no se proporciona.
        if (
            $usuarioId === null &&
            session_status() === PHP_SESSION_ACTIVE &&
            isset($_SESSION['usuario_id'])
        ) {
            $usuarioId = (int) $_SESSION['usuario_id'];
        }

        // Normalizar los datos.
        $accion = strtoupper(trim($accion));
        $modulo = strtolower(trim($modulo));

        if ($accion === '' || $modulo === '') {
            error_log(
                'SGAIR-08 Auditoría: acción o módulo vacío.'
            );

            return false;
        }

        // Validar longitud según la estructura de la tabla.
        if (strlen($accion) > 100 || strlen($modulo) > 80) {
            error_log(
                'SGAIR-08 Auditoría: acción o módulo supera la longitud permitida.'
            );

            return false;
        }

        // Preparar inserción.
        $sql = "
            INSERT INTO auditoria (
                usuario_id,
                accion,
                modulo,
                descripcion
            ) VALUES (
                :usuario_id,
                :accion,
                :modulo,
                :descripcion
            )
        ";

        $stmt = $conexion->prepare($sql);

        // Usuario
        if ($usuarioId === null) {
            $stmt->bindValue(':usuario_id', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        }

        // Acción
        $stmt->bindValue(
            ':accion',
            $accion,
            PDO::PARAM_STR
        );

        // Módulo
        $stmt->bindValue(
            ':modulo',
            $modulo,
            PDO::PARAM_STR
        );

        // Descripción
        if ($descripcion === null) {
            $stmt->bindValue(':descripcion', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(
                ':descripcion',
                trim($descripcion),
                PDO::PARAM_STR
            );
        }

        // Ejecutar inserción.
        return $stmt->execute();

    } catch (PDOException $ex) {

        error_log(
            'SGAIR-08 - Error de auditoría: ' . $ex->getMessage()
        );

        return false;
    }
}
