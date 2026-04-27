<?php
require_once __DIR__ . '/../core/Database.php';

class Chef {
    public function getAll(): array 
    {
        return Database::connection()->query("SELECT * FROM chefs")->fetchAll();
    }
}