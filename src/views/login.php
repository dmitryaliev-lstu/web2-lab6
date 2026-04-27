<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Вход в систему - Ресторан</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f4f4f9; }
        .container { max-width: 800px; margin: 50px auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h2 { text-align: center; margin-bottom: 30px; }
        .forms { display: flex; gap: 20px; }
        .form-box { flex: 1; padding: 20px; border: 1px solid #eee; background: #fafafa; border-radius: 8px; }
        input, button { width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-size: 14px; }
        button { cursor: pointer; font-weight: bold; color: white; border: none; }
        .btn-login { background: #007bff; }
        .btn-login:hover { background: #0069d9; }
        .btn-register { background: #28a745; }
        .btn-register:hover { background: #218838; }
        .success-msg { color: #155724; background: #d4edda; padding: 10px; margin-bottom: 20px; border-radius: 4px; text-align: center; }
        .error-msg { color: #721c24; background: #f8d7da; padding: 10px; margin-bottom: 20px; border-radius: 4px; text-align: center; }
    </style>
</head>
<body>

<div class="container">
    <h2>Добро пожаловать в систему ресторана</h2>

    <?php if (isset($_GET['status'])): ?>
        <?php if ($_GET['status'] === 'reg_success'): ?>
            <div class="success-msg">✅ Регистрация прошла успешно! Теперь вы можете войти.</div>
        <?php elseif ($_GET['status'] === 'login_error'): ?>
            <div class="error-msg">❌ Неверный логин или пароль.</div>
        <?php elseif ($_GET['status'] === 'login_taken'): ?>
            <div class="error-msg">❌ Пользователь с таким логином уже существует.</div>
        <?php elseif ($_GET['status'] === 'empty_fields'): ?>
            <div class="error-msg">❌ Пожалуйста, заполните все поля.</div>
        <?php elseif ($_GET['status'] === 'too_short'): ?>
            <div class="error-msg">❌ Логин (мин. 3 симв.) или пароль (мин. 4 симв.) слишком короткие.</div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="forms">
        <div class="form-box">
            <h3>Вход</h3>
            <form action="/login" method="POST">
                <input type="text" name="login" placeholder="Ваш логин" required>
                <input type="password" name="password" placeholder="Пароль" required>
                <button type="submit" class="btn-login">Войти</button>
            </form>
        </div>

        <div class="form-box">
            <h3>Регистрация</h3>
            <form action="/register" method="POST">
                <input type="text" name="full_name" placeholder="Фамилия и Имя" required>
                <input type="text" name="login" placeholder="Придумайте логин" required>
                <input type="password" name="password" placeholder="Придумайте пароль" required>
                <button type="submit" class="btn-register">Зарегистрироваться</button>
            </form>
        </div>
    </div>
</div>

</body>
</html>