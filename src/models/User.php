<?php
require_once __DIR__ . '/../core/Database.php';

class User {
    
    public function findByLogin(string $login): ?array 
    {
        $stmt = Database::connection()->prepare("SELECT * FROM users WHERE login = ?");
        $stmt->execute([$login]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public function create(string $login, string $passwordHash, string $fullName, string $role = 'user'): bool 
    {
        try {
            $stmt = Database::connection()->prepare(
                "INSERT INTO users (login, password_hash, full_name, role) VALUES (?, ?, ?, ?)"
            );
            return $stmt->execute([$login, $passwordHash, $fullName, $role]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function getAll(): array 
    {
        return Database::connection()->query("SELECT id, login, full_name FROM users ORDER BY full_name ASC")->fetchAll();
    }

}