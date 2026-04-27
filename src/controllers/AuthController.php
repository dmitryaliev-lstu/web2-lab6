<?php

require_once __DIR__ . '/../models/User.php';

class AuthController {
    
    private User $userModel;

    public function __construct() {
        $this->userModel = new User();
    }

    public function index(): void 
    {
        if (isset($_SESSION['user_id'])) {
            header("Location: /");
            exit();
        }

        $this->render('login');
    }

    public function login(): void 
    {
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            header("Location: /login");
            exit();
        }

        $login = trim($_POST['login'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$login || !$password) {
            header("Location: /login?status=empty_fields");
            exit();
        }

        $user = $this->userModel->findByLogin($login);

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];
            
            header("Location: /");
            exit();
        } else {
            header("Location: /login?status=login_error");
            exit();
        }
    }

    public function register(): void 
    {
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            header("Location: /login");
            exit();
        }

        $fullName = htmlspecialchars(trim($_POST['full_name'] ?? ''));
        $login = trim($_POST['login'] ?? '');
        $password = $_POST['password'] ?? '';

        if (mb_strlen($login) < 3 || mb_strlen($password) < 4) {
            header("Location: /login?status=too_short");
            exit();
        }
        
        if (mb_strlen($fullName) < 2) {
            header("Location: /login?status=empty_fields");
            exit();
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $isCreated = $this->userModel->create($login, $passwordHash, $fullName);

        if ($isCreated) {
            header("Location: /login?status=reg_success");
        } else {
            header("Location: /login?status=login_taken");
        }
        exit();
    }

    public function logout(): void 
    {
        session_unset();
        session_destroy();
        header("Location: /login");
        exit();
    }

    private function render(string $view, array $data = []): void 
    {
        extract($data, EXTR_SKIP);
        require __DIR__ . '/../views/' . $view . '.php';
    }
}