<?php
// panel-m2m/includes/database.php

require_once 'config.php';

class Database {
    private static $instance = null;
    private $connection;

    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);

        } catch (PDOException $e) {
            logError("Database Connection Error: " . $e->getMessage());
            die("Database connection failed. Please contact administrator.");
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->connection;
    }

    // ============ MÉTODOS DE USUARIOS ============

    /**
     * Verificar credenciales de usuario
     */
    public function verifyUser($email, $password) {
        $stmt = $this->connection->prepare("
            SELECT id, email, password, nombre, rol, activo
            FROM usuarios
            WHERE email = ? AND activo = 1
        ");

        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Actualizar último login
            $this->updateLastLogin($user['id']);
            return $user;
        }

        return false;
    }

    /**
     * Actualizar último login
     */
    private function updateLastLogin($userId) {
        $stmt = $this->connection->prepare("
            UPDATE usuarios
            SET last_login = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$userId]);
    }

    /**
     * Obtener usuario por ID
     */
    public function getUserById($id) {
        $stmt = $this->connection->prepare("
            SELECT id, email, nombre, rol, activo, created_at, last_login
            FROM usuarios
            WHERE id = ?
        ");

        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Obtener todos los usuarios
     */
    public function getAllUsers() {
        $stmt = $this->connection->prepare("
            SELECT id, email, nombre, rol, activo,
                   DATE_FORMAT(created_at, '%d/%m/%Y %H:%i') as creado,
                   DATE_FORMAT(last_login, '%d/%m/%Y %H:%i') as ultimo_login
            FROM usuarios
            ORDER BY created_at DESC
        ");

        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Crear nuevo usuario
     */
    public function createUser($data) {
        $stmt = $this->connection->prepare("
            INSERT INTO usuarios (email, password, nombre, rol, activo)
            VALUES (?, ?, ?, ?, ?)
        ");

        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);

        return $stmt->execute([
            $data['email'],
            $hashedPassword,
            $data['nombre'],
            $data['rol'],
            $data['activo'] ?? 1
        ]);
    }

    // ============ MÉTODOS DE CHIPS ============

    /**
     * Obtener todos los chips
     */
    public function getAllChips($filters = []) {
        $sql = "
            SELECT c.*,
                   u.nombre as usuario_nombre,
                   DATE_FORMAT(c.created_at, '%d/%m/%Y %H:%i') as creado_formato,
                   DATE_FORMAT(c.last_sync, '%d/%m/%Y %H:%i') as ultima_sincronizacion
            FROM chips c
            LEFT JOIN usuarios u ON c.usuario_id = u.id
            WHERE 1=1
        ";

        $params = [];

        if (!empty($filters['estado'])) {
            $sql .= " AND c.estado = ?";
            $params[] = $filters['estado'];
        }

        if (!empty($filters['operador'])) {
            $sql .= " AND c.operador = ?";
            $params[] = $filters['operador'];
        }

        if (!empty($filters['search'])) {
            $sql .= " AND (c.chip_id LIKE ? OR c.numero_telefono LIKE ?)";
            $searchTerm = "%{$filters['search']}%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        $sql .= " ORDER BY c.created_at DESC";

        $stmt = $this->connection->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Obtener chip por ID
     */
    public function getChipById($id) {
        $stmt = $this->connection->prepare("
            SELECT c.*, u.nombre as usuario_nombre
            FROM chips c
            LEFT JOIN usuarios u ON c.usuario_id = u.id
            WHERE c.id = ?
        ");

        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Actualizar estado de chip
     */
    public function updateChipStatus($chipId, $status, $userId, $reason = '') {
        // Primero obtener datos actuales
        $currentChip = $this->getChipById($chipId);

        // Actualizar chip
        $stmt = $this->connection->prepare("
            UPDATE chips
            SET estado = ?, usuario_id = ?, updated_at = NOW()
            WHERE id = ?
        ");

        $result = $stmt->execute([$status, $userId, $chipId]);

        if ($result) {
            // Registrar acción
            $this->logChipAction($chipId, $userId, $status, $reason, $currentChip);
        }

        return $result;
    }

    /**
     * Registrar acción de chip
     */
    private function logChipAction($chipId, $userId, $action, $reason, $oldData) {
        $stmt = $this->connection->prepare("
            INSERT INTO acciones_chips (chip_id, usuario_id, accion, motivo, datos_anteriores)
            VALUES (?, ?, ?, ?, ?)
        ");

        $oldDataJson = json_encode($oldData);

        return $stmt->execute([
            $chipId,
            $userId,
            $action,
            $reason,
            $oldDataJson
        ]);
    }

    /**
     * Sincronizar chips desde API
     */
    public function syncChipsFromAPI($apiChips) {
        foreach ($apiChips as $chipData) {
            // Verificar si el chip ya existe
            $stmt = $this->connection->prepare("
                SELECT id FROM chips WHERE chip_id = ?
            ");
            $stmt->execute([$chipData['id']]);
            $existing = $stmt->fetch();

            if ($existing) {
                // Actualizar
                $updateStmt = $this->connection->prepare("
                    UPDATE chips
                    SET numero_telefono = ?, estado = ?, operador = ?,
                        consumo_mb = ?, limite_mb = ?, plan_code = ?, plan_name = ?, last_sync = NOW()
                    WHERE chip_id = ?
                ");

                $updateStmt->execute([
                    $chipData['phone'] ?? null,
                    $chipData['status'] ?? 'inactivo',
                    $chipData['operator'] ?? null,
                    $chipData['consumption'] ?? 0,
                    $chipData['limit'] ?? 1024,
                    $chipData['planCode'] ?? null,
                    $chipData['planName'] ?? null,
                    $chipData['id']
                ]);
            } else {
                // Insertar nuevo
                $insertStmt = $this->connection->prepare("
                    INSERT INTO chips (chip_id, numero_telefono, estado, operador,
                                     consumo_mb, limite_mb, plan_code, plan_name, last_sync)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");

                $insertStmt->execute([
                    $chipData['id'],
                    $chipData['phone'] ?? null,
                    $chipData['status'] ?? 'inactivo',
                    $chipData['operator'] ?? null,
                    $chipData['consumption'] ?? 0,
                    $chipData['limit'] ?? 1024,
                    $chipData['planCode'] ?? null,
                    $chipData['planName'] ?? null
                ]);
            }
        }

        return true;
    }

    /**
     * Obtener estadísticas de chips
     */
    public function getChipStats() {
        $stats = [];

        // Total chips
        $stmt = $this->connection->query("SELECT COUNT(*) as total FROM chips");
        $stats['total'] = $stmt->fetch()['total'];

        // Chips por estado
        $stmt = $this->connection->query("
            SELECT estado, COUNT(*) as cantidad
            FROM chips
            GROUP BY estado
        ");
        $stats['por_estado'] = $stmt->fetchAll();

        // Chips por operador
        $stmt = $this->connection->query("
            SELECT operador, COUNT(*) as cantidad
            FROM chips
            WHERE operador IS NOT NULL
            GROUP BY operador
        ");
        $stats['por_operador'] = $stmt->fetchAll();

        // Consumo total
        $stmt = $this->connection->query("SELECT SUM(consumo_mb) as total_consumo FROM chips");
        $stats['consumo_total'] = $stmt->fetch()['total_consumo'] ?? 0;

        return $stats;
    }

    /**
     * Obtener historial de acciones
     */
    public function getActionHistory($limit = 50) {
        $stmt = $this->connection->prepare("
            SELECT a.*,
                   c.chip_id, c.numero_telefono,
                   u.nombre as usuario_nombre,
                   DATE_FORMAT(a.created_at, '%d/%m/%Y %H:%i') as fecha_formato
            FROM acciones_chips a
            JOIN chips c ON a.chip_id = c.id
            JOIN usuarios u ON a.usuario_id = u.id
            ORDER BY a.created_at DESC
            LIMIT ?
        ");

        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }
}

// Función helper para obtener instancia de DB
function db() {
    return Database::getInstance()->getConnection();
}

// Función helper para obtener la clase Database
function getDatabase() {
    return Database::getInstance();
}
?>