<?php

require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/Menu.php';
require_once __DIR__ . '/../models/Chef.php';
require_once __DIR__ . '/../models/User.php'; 

class OrderController {
    
    private Order $orderModel;
    private Menu $menuModel;
    private Chef $chefModel;
    private User $userModel;

    public function __construct() {
        $this->orderModel = new Order();
        $this->menuModel = new Menu();
        $this->chefModel = new Chef();
        $this->userModel = new User(); 
    }

    private function requireAuth(): void {
        if (!isset($_SESSION['user_id'])) {
            header("Location: /login");
            exit();
        }
    }

    public function index(): void 
    {
        $this->requireAuth();

        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $minQty = isset($_GET['min_qty']) ? (int)$_GET['min_qty'] : 0;

        $userId = $_SESSION['user_id'];
        $userRole = $_SESSION['role'];
        $userName = $_SESSION['full_name'];

        $ordersList = $this->orderModel->getAll($search, $minQty, $userId, $userRole);
        $menuList = $this->menuModel->getAll();
        $chefsList = $this->chefModel->getAll();
        $dateRange = $this->orderModel->getOrderDateRange();
        
        $usersList = ($userRole === 'admin') ? $this->userModel->getAll() : [];

        $this->render('home', [
            'orders' => $ordersList,
            'menu' => $menuList,
            'chefs' => $chefsList,
            'users' => $usersList,
            'search' => $search,
            'minQty' => $minQty,
            'userId' => $userId,
            'userRole' => $userRole,
            'userName' => $userName,
            'dateLimits' => $dateRange
        ]);
    }

    public function store(): void 
    {
        $this->requireAuth();
        if ($_SERVER["REQUEST_METHOD"] !== "POST") { exit(); }

        $menuId = (int)($_POST['menu_id'] ?? 0);
        $chefId = (int)($_POST['chef_id'] ?? 0);
        $quantity = (int)($_POST['quantity'] ?? 1);

        if ($_SESSION['role'] === 'admin' && isset($_POST['target_user_id'])) {
            $userId = (int)$_POST['target_user_id'];
        } else {
            $userId = $_SESSION['user_id'];
        }

        if ($userId <= 0 || $menuId <= 0 || $chefId <= 0 || $quantity <= 0) {
            header("Location: /?status=error");
            exit();
        }

        try {
            $this->orderModel->create($userId, $menuId, $chefId, $quantity);
            header("Location: /?status=success");
        } catch (Exception $e) {
            header("Location: /?status=" . ($e->getMessage() === "not_enough" ? "not_enough" : "error"));
        }
        exit();
    }

    public function changeStatus(): void 
    {
        $this->requireAuth();
        if ($_SERVER["REQUEST_METHOD"] === "POST" && $_SESSION['role'] === 'admin') {
            $orderId = (int)($_POST['order_id'] ?? 0);
            $status = $_POST['status'] ?? '';
            if ($status !== 'Отменен' && $orderId > 0) {
                $this->orderModel->updateStatus($orderId, $status);
            }
        }
        header("Location: /");
        exit();
    }

    public function cancel(): void 
    {
        $this->requireAuth();
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            try {
                $this->orderModel->cancelOrder((int)$_POST['order_id'], $_SESSION['user_id'], $_SESSION['role']);
            } catch (Exception $e) {}
        }
        header("Location: /");
        exit();
    }

    public function init(): void 
    {
        $this->orderModel->createTable();
        echo "База данных успешно инициализирована! <br><a href='/'>Вернуться</a>";
    }

    private function render(string $view, array $data = []): void {
        extract($data, EXTR_SKIP);
        require __DIR__ . '/../views/' . $view . '.php';
    }
}