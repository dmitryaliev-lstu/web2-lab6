<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Управление рестораном</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f4f4f9; }
        .container { max-width: 1100px; margin: auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; margin-bottom: 30px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; vertical-align: middle; }
        th { background-color: #007bff; color: white; }
        .success-msg { color: #155724; background: #d4edda; padding: 10px; margin-bottom: 10px; border: 1px solid #c3e6cb; border-radius: 4px; }
        .error-msg { color: #721c24; background: #f8d7da; padding: 10px; margin-bottom: 10px; border: 1px solid #f5c6cb; border-radius: 4px; }
        .warning-msg { color: #856404; background: #fff3cd; padding: 10px; margin-bottom: 10px; border: 1px solid #ffeeba; border-radius: 4px; }
        .forms { display: flex; gap: 20px; margin-bottom: 20px; }
        .form-box { flex: 1; padding: 15px; border: 1px solid #eee; background: #fafafa; border-radius: 8px; }
        input, select, button { width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-size: 14px; }
        button { cursor: pointer; font-weight: bold; }
        .btn-submit { background: #28a745; color: white; border: none; }
        .btn-submit:hover { background: #218838; }
        .btn-search { background: #007bff; color: white; border: none; }
        .btn-search:hover { background: #0069d9; }
        .btn-cancel { background: #dc3545; color: white; border: none; padding: 6px 10px; margin: 0; font-size: 12px;}
        .btn-cancel:hover { background: #c82333; }
        .filter-actions { display: flex; gap: 10px; align-items: center; }
        .reset-link { font-size: 14px; color: #dc3545; text-decoration: none; white-space: nowrap; }
        .reset-link:hover { text-decoration: underline; }
        h3 { margin-bottom: 10px; border-bottom: 2px solid #eee; padding-bottom: 5px; }
        
        .profile-header { display: flex; justify-content: space-between; align-items: center; background: #e9ecef; padding: 15px 20px; border-radius: 8px; margin-bottom: 20px; }
        .profile-header strong { font-size: 18px; }
        .logout-link { background: #dc3545; color: white; padding: 8px 15px; text-decoration: none; border-radius: 4px; font-weight: bold; }
        .logout-link:hover { background: #c82333; }
        
        .status-badge { display: inline-block; padding: 4px 8px; border-radius: 4px; font-weight: bold; font-size: 12px; }
        .status-Новый { background: #cce5ff; color: #004085; }
        .status-Готовится { background: #fff3cd; color: #856404; }
        .status-Выполнен { background: #d4edda; color: #155724; }
        .status-Отменен { background: #f8d7da; color: #721c24; }
        
        .admin-status-form { display: flex; gap: 5px; margin: 0; }
        .admin-status-form select { margin: 0; padding: 5px; width: 110px; }
        .admin-status-form button { margin: 0; padding: 5px 10px; width: auto; background: #007bff; color: white; border: none;}
    </style>
</head>
<body>

<div class="container">
    
    <div class="profile-header">
        <div>
            <strong>Здравствуйте, <?= htmlspecialchars($userName) ?>!</strong>
            <span style="color: #6c757d; margin-left: 10px;">
                (Роль: <?= $userRole === 'admin' ? 'Администратор' : 'Клиент ресторана' ?>)
            </span>
        </div>
        <a href="/logout" class="logout-link">Выйти</a>
    </div>

    <?php if (isset($_GET['status'])): ?>
        <?php if ($_GET['status'] === 'success'): ?>
            <div class="success-msg">✅ Заказ успешно оформлен!</div>
        <?php elseif ($_GET['status'] === 'not_enough'): ?>
            <div class="warning-msg">⚠️ Извините, на кухне не хватает порций для этого заказа.</div>
        <?php elseif ($_GET['status'] === 'error'): ?>
            <div class="error-msg">❌ Ошибка сохранения. Проверьте данные.</div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="forms">
        <div class="form-box">
            <h3>Сделать заказ</h3>
            <form action="/order/store" method="POST">
                
                <?php if ($userRole === 'admin'): ?>
                    <label style="font-size: 12px; color: #666;">Оформить на клиента:</label>
                    <select name="target_user_id" required>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= $u['id'] ?>" <?= $u['id'] == $userId ? 'selected' : '' ?>>
                                <?= htmlspecialchars($u['full_name']) ?> (@<?= htmlspecialchars($u['login']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>

                <select name="menu_id" required>
                    <option value="" disabled selected>Выберите блюдо...</option>
                    <?php foreach ($menu as $item): ?>
                        <option value="<?= $item['id'] ?>" <?= $item['portions_left'] == 0 ? 'disabled' : '' ?>>
                            <?= htmlspecialchars($item['title']) ?> (<?= $item['portions_left'] ?> шт. | <?= $item['price'] ?> руб.)
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="chef_id" required>
                    <option value="" disabled selected>Выберите повара...</option>
                    <?php foreach ($chefs as $chef): ?>
                        <option value="<?= $chef['id'] ?>">
                            <?= htmlspecialchars($chef['name']) ?> (<?= htmlspecialchars($chef['category']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>

                <input type="number" name="quantity" value="1" min="1" max="255" required>
                <button type="submit" class="btn-submit">Отправить заказ</button>
            </form>
        </div>

        <div class="form-box">
            <h3>Поиск по заказам</h3>
            <form action="/" method="GET">
                <input type="text" name="search" placeholder="Поиск по блюду, повару..." value="<?= htmlspecialchars($search) ?>">
                <input type="number" name="min_qty" placeholder="Мин. кол-во порций" value="<?= $minQty > 0 ? $minQty : '' ?>">
                <div class="filter-actions">
                    <button type="submit" class="btn-search">Применить</button>
                    <a href="/" class="reset-link">Сбросить</a>
                </div>
            </form>
        </div>
    </div>

    <?php if ($userRole === 'admin'): ?>
        <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 25px; border: 1px solid #dee2e6; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
            <h3 style="margin-top: 0; border-bottom: none; display: flex; align-items: center; gap: 10px;">
                <span style="font-size: 24px;">📊</span> Экспорт отчетов по продажам
            </h3>
            
            <form id="reportForm" method="GET" style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
                
                <div style="flex: 1; min-width: 180px;">
                    <label style="display: block; font-size: 13px; font-weight: bold; color: #495057; margin-bottom: 8px;">С даты:</label>
                    <input type="date" name="date_from" id="date_from" 
                           min="<?= $dateLimits['min'] ?>" 
                           max="<?= $dateLimits['max'] ?>" 
                           value="<?= htmlspecialchars($_GET['date_from'] ?? '') ?>" 
                           style="margin-bottom: 0; border: 1px solid #ced4da;">
                </div>
                
                <div style="flex: 1; min-width: 180px;">
                    <label style="display: block; font-size: 13px; font-weight: bold; color: #495057; margin-bottom: 8px;">По дату:</label>
                    <input type="date" name="date_to" id="date_to" 
                           min="<?= $dateLimits['min'] ?>" 
                           max="<?= $dateLimits['max'] ?>" 
                           value="<?= htmlspecialchars($_GET['date_to'] ?? '') ?>" 
                           style="margin-bottom: 0; border: 1px solid #ced4da;">
                </div>

                <div style="display: flex; gap: 10px; flex-shrink: 0;">
                    <button type="button" onclick="downloadReport('/report/csv')" 
                            style="background: #28a745; color: white; border: none; padding: 13px 18px; margin: 0; border-radius: 4px; font-weight: bold; white-space: nowrap; width: auto;">
                        Скачать CSV
                    </button>
                    
                    <button type="button" onclick="downloadReport('/report/excel')" 
                            style="background: #1d6f42; color: white; border: none; padding: 13px 18px; margin: 0; border-radius: 4px; font-weight: bold; white-space: nowrap; width: auto;">
                        Скачать Excel
                    </button>
                    
                    <button type="button" onclick="downloadReport('/report/pdf')" 
                            style="background: #dc3545; color: white; border: none; padding: 13px 18px; margin: 0; border-radius: 4px; font-weight: bold; white-space: nowrap; width: auto;">
                        Скачать PDF
                    </button>
                </div>
            </form>

            <script>
                const dateFromInput = document.getElementById('date_from');
                const dateToInput = document.getElementById('date_to');

                dateFromInput.addEventListener('change', function() {
                    if (this.value) dateToInput.min = this.value;
                });
                dateToInput.addEventListener('change', function() {
                    if (this.value) dateFromInput.max = this.value;
                });

                function downloadReport(baseUrl) {
                    const dateFrom = dateFromInput.value;
                    const dateTo = dateToInput.value;
                    if (dateFrom && dateTo && dateFrom > dateTo) {
                        alert("Ошибка: Дата начала не может быть позже даты окончания!");
                        return;
                    }
                    let url = baseUrl + '?';
                    if (dateFrom) url += 'date_from=' + dateFrom + '&';
                    if (dateTo) url += 'date_to=' + dateTo;
                    window.location.href = url;
                }
            </script>
        </div>
    <?php endif; ?>
    <h3><?= $userRole === 'admin' ? 'Все заказы ресторана (Панель Админа)' : 'Ваши заказы' ?></h3>
    <table>
        <tr>
            <th>Дата</th>
            <?php if ($userRole === 'admin'): ?>
                <th>Клиент</th>
            <?php endif; ?>
            <th>Блюдо</th>
            <th>Повар</th>
            <th style="width: 80px;">Кол-во</th>
            <th>Статус</th>
            <th style="width: 150px;">Действия</th>
        </tr>
        <?php if (!empty($orders)): ?>
            <?php foreach ($orders as $row): ?>
                <tr>
                    <td><?= htmlspecialchars($row['order_date']) ?></td>
                    
                    <?php if ($userRole === 'admin'): ?>
                        <td><strong><?= htmlspecialchars($row['client_name']) ?></strong></td>
                    <?php endif; ?>
                    
                    <td><?= htmlspecialchars($row['dish']) ?></td>
                    <td><?= htmlspecialchars($row['chef']) ?></td>
                    <td><?= $row['quantity'] ?></td>
                    
                    <td>
                        <?php if ($userRole === 'admin' && $row['status'] !== 'Отменен'): ?>
                            <form action="/order/status" method="POST" class="admin-status-form">
                                <input type="hidden" name="order_id" value="<?= $row['id'] ?>">
                                <select name="status">
                                    <option value="Новый" <?= $row['status'] === 'Новый' ? 'selected' : '' ?>>Новый</option>
                                    <option value="Готовится" <?= $row['status'] === 'Готовится' ? 'selected' : '' ?>>Готовится</option>
                                    <option value="Выполнен" <?= $row['status'] === 'Выполнен' ? 'selected' : '' ?>>Выполнен</option>
                                </select>
                                <button type="submit">OK</button>
                            </form>
                        <?php else: ?>
                            <span class="status-badge status-<?= $row['status'] ?>"><?= $row['status'] ?></span>
                        <?php endif; ?>
                    </td>
                    
                    <td style="text-align: center;">
                        <?php 
                        $canCancel = ($userRole === 'admin' && $row['status'] !== 'Отменен') 
                                  || ($row['status'] === 'Новый');
                        ?>

                        <?php if ($canCancel): ?>
                             <form action="/order/cancel" method="POST" style="margin:0;">
                                 <input type="hidden" name="order_id" value="<?= $row['id'] ?>">
                                 <button type="submit" class="btn-cancel" onclick="return confirm('Вы уверены, что хотите отменить этот заказ?');">
                                     <?= $userRole === 'admin' ? 'Снять заказ' : 'Отменить' ?>
                                 </button>
                             </form>
                        <?php else: ?>
                             <span style="color: gray; font-size: 12px;">Недоступно</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="<?= $userRole === 'admin' ? '8' : '7' ?>" style="text-align: center;">Заказов не найдено.</td>
            </tr>
        <?php endif; ?>
    </table>

    <?php if ($userRole === 'admin'): ?>
        <details>
            <summary style="cursor:pointer; font-weight:bold; color:#007bff;">Показать справочники (Меню и Персонал)</summary>
            <div style="margin-top: 15px;">
                <h3>Справочник: Меню ресторана</h3>
                <table>
                    <tr><th>Название блюда</th><th>Остаток</th><th>Цена</th></tr>
                    <?php foreach ($menu as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars($item['title']) ?></td>
                            <td><strong><?= $item['portions_left'] ?> шт.</strong></td>
                            <td><?= $item['price'] ?> руб.</td>
                        </tr>
                    <?php endforeach; ?>
                </table>

                <h3>Справочник: Персонал (Повара)</h3>
                <table>
                    <tr><th>Имя сотрудника</th><th>Должность</th></tr>
                    <?php foreach ($chefs as $chef): ?>
                        <tr>
                            <td><?= htmlspecialchars($chef['name']) ?></td>
                            <td><?= htmlspecialchars($chef['category']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </details>
    <?php endif; ?>

</div>

</body>
</html>