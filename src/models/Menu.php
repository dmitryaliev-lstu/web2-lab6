<?php
require_once __DIR__ . '/../core/Database.php';

class Menu {
    public function getAll(): array 
    {
        return Database::connection()->query("SELECT * FROM menu")->fetchAll();
    }
}