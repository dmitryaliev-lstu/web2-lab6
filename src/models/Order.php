<?php
require_once __DIR__ . '/../core/Database.php';

class Order {
    
    public function createTable(): void 
    {
        $pdo = Database::connection();
        
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");

        $pdo->exec("DROP TABLE IF EXISTS orders, menu, chefs, users;");

        $pdo->exec("CREATE TABLE users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            login VARCHAR(50) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            full_name VARCHAR(100) NOT NULL,
            role ENUM('admin', 'user') NOT NULL DEFAULT 'user'
        ) DEFAULT CHARSET=utf8mb4;");

        $pdo->exec("CREATE TABLE chefs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            category VARCHAR(50) NOT NULL
        ) DEFAULT CHARSET=utf8mb4;");

        $pdo->exec("CREATE TABLE menu (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(150) NOT NULL,
            portions_left SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            price INT UNSIGNED NOT NULL
        ) DEFAULT CHARSET=utf8mb4;");

        $pdo->exec("CREATE TABLE orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_date VARCHAR(20) NOT NULL,
            user_id INT NOT NULL,
            menu_id INT NOT NULL,
            chef_id INT NOT NULL,
            quantity TINYINT UNSIGNED NOT NULL DEFAULT 1,
            status ENUM('Новый', 'Готовится', 'Выполнен', 'Отменен') NOT NULL DEFAULT 'Новый',
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (menu_id) REFERENCES menu(id) ON DELETE RESTRICT,
            FOREIGN KEY (chef_id) REFERENCES chefs(id) ON DELETE RESTRICT
        ) DEFAULT CHARSET=utf8mb4;");

        $adminHash = password_hash('admin', PASSWORD_DEFAULT);
        $pdo->exec("INSERT INTO users (login, password_hash, full_name, role) VALUES ('admin', '$adminHash', 'Главный Администратор', 'admin')");

        $pdo->exec("INSERT INTO chefs (name, category) VALUES 
            ('Константин Ивлев', 'Шеф-повар'),
            ('Гордон Рамзи', 'Шеф-повар'),
            ('Джейми Оливер', 'Су-шеф'),
            ('Анна Сидорова', 'Кондитер');
        ");

        $pdo->exec("INSERT INTO menu (title, portions_left, price) VALUES 
            ('Стейк Рибай прожарки Medium', 10, 2500),
            ('Борщ с пампушками и салом', 15, 450),
            ('Салат Цезарь с курицей', 25, 600),
            ('Паста Карбонара', 20, 750),
            ('Шоколадный фондан', 12, 400);
        ");

        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
    }

    public function getAll(string $search = '', int $minQty = 0, ?int $userId = null, string $role = 'user'): array 
    {
        $pdo = Database::connection();
        $params = [];
        
        $sql = "SELECT o.id, o.order_date, u.full_name as client_name, m.title as dish, c.name as chef, o.quantity, o.status 
                FROM orders o 
                JOIN users u ON o.user_id = u.id 
                JOIN menu m ON o.menu_id = m.id 
                JOIN chefs c ON o.chef_id = c.id 
                WHERE 1=1";

        if ($role === 'user' && $userId !== null) {
            $sql .= " AND o.user_id = ?";
            $params[] = $userId;
        }

        if ($search !== '') {
            $sql .= " AND (u.full_name LIKE ? OR m.title LIKE ? OR c.name LIKE ?)";
            array_push($params, "%$search%", "%$search%", "%$search%");
        }
        if ($minQty > 0) {
            $sql .= " AND o.quantity >= ?";
            $params[] = $minQty;
        }

        $sql .= " ORDER BY o.id DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function create(int $userId, int $menuId, int $chefId, int $quantity): void 
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmtMenu = $pdo->prepare("SELECT portions_left FROM menu WHERE id = ? FOR UPDATE");
            $stmtMenu->execute([$menuId]);
            $menuItem = $stmtMenu->fetch();

            if (!$menuItem || $menuItem['portions_left'] < $quantity) {
                throw new Exception("not_enough");
            }

            $stmtUpdate = $pdo->prepare("UPDATE menu SET portions_left = portions_left - ? WHERE id = ?");
            $stmtUpdate->execute([$quantity, $menuId]);

            date_default_timezone_set('Europe/Moscow');
            $date = date('d.m.Y H:i');

            $stmtOrder = $pdo->prepare("INSERT INTO orders (order_date, user_id, menu_id, chef_id, quantity, status) VALUES (?, ?, ?, ?, ?, 'Новый')");
            $stmtOrder->execute([$date, $userId, $menuId, $chefId, $quantity]);

            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function updateStatus(int $orderId, string $status): void 
    {
        $stmt = Database::connection()->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$status, $orderId]);
    }

    public function cancelOrder(int $orderId, int $userId, string $role): void 
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? FOR UPDATE");
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();

            if (!$order || $order['status'] === 'Отменен') {
                throw new Exception("cannot_cancel");
            }
            
            if ($role !== 'admin') {
                if ($order['user_id'] != $userId) {
                    throw new Exception("access_denied");
                }
                if ($order['status'] !== 'Новый') {
                    throw new Exception("cannot_cancel_already_cooking");
                }
            }

            $stmtUpdate = $pdo->prepare("UPDATE menu SET portions_left = portions_left + ? WHERE id = ?");
            $stmtUpdate->execute([$order['quantity'], $order['menu_id']]);

            $stmtStatus = $pdo->prepare("UPDATE orders SET status = 'Отменен' WHERE id = ?");
            $stmtStatus->execute([$orderId]);

            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function getReportData(string $dateFrom, string $dateTo): array 
    {
        $pdo = Database::connection();
        $params = [];
        
        $sql = "SELECT o.id, o.order_date, u.full_name as client_name, 
                       m.title as dish, c.name as chef, o.quantity, 
                       m.price, (m.price * o.quantity) as total_price, o.status 
                FROM orders o 
                JOIN users u ON o.user_id = u.id 
                JOIN menu m ON o.menu_id = m.id 
                JOIN chefs c ON o.chef_id = c.id 
                WHERE 1=1";

        if (!empty($dateFrom)) {
            $sql .= " AND STR_TO_DATE(o.order_date, '%d.%m.%Y %H:%i') >= STR_TO_DATE(?, '%Y-%m-%d 00:00:00')";
            $params[] = $dateFrom;
        }
        if (!empty($dateTo)) {
            $sql .= " AND STR_TO_DATE(o.order_date, '%d.%m.%Y %H:%i') <= STR_TO_DATE(?, '%Y-%m-%d 23:59:59')";
            $params[] = $dateTo;
        }

        $sql .= " ORDER BY STR_TO_DATE(o.order_date, '%d.%m.%Y %H:%i') ASC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getOrderDateRange(): array 
    {
        $pdo = Database::connection();
        $sql = "SELECT 
                    MIN(STR_TO_DATE(order_date, '%d.%m.%Y %H:%i')) as min_date, 
                    MAX(STR_TO_DATE(order_date, '%d.%m.%Y %H:%i')) as max_date 
                FROM orders";
        $row = $pdo->query($sql)->fetch();
        
        return [
            'min' => $row['min_date'] ? date('Y-m-d', strtotime($row['min_date'])) : date('Y-m-d'),
            'max' => $row['max_date'] ? date('Y-m-d', strtotime($row['max_date'])) : date('Y-m-d')
        ];
    }
}