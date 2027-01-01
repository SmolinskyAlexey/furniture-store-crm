<?php



// Инициализация переменных
$current_shift_id = \Models\Shifts::getCurrentShiftId( \System\Auth::$auth_user['id'] );
// Получаем URI и чистим его для сравнения
$current_url = trim($_SERVER['REQUEST_URI'],"\n\r\t\v\x00\/");
 
$isWarehouseOrRootAdmin = ( !empty(\System\Auth::$auth_user["isWarehouseAdmin"]) || !empty(\System\Auth::$auth_user["isRootAdmin"]) );



// 1. Конфигурация меню
$menu_config = [
    
	// Основные разделы
    [
        'url' => '/',
        'page' => 'home',
        'icon' => '🏠',
        'text_key' => 'home',
        'condition' => true // Всегда true для основных разделов
    ],
	
    // 'Новый заказ' - специальный случай, зависит от текущей смены
    [
        'type' => 'special_link',
        'page' => 'new-order',
        'icon' => '🛒',
        'text_key' => 'new_order',
        'condition' => !empty($current_shift_id),
        'onclick' => "window.showUniversalModal(`orders`,0);"
    ],
    [
        'url' => '/orders/',
        'page' => 'orders',
        'icon' => '📋',
        'text_key' => 'acrchieve_orders',
        'condition' => true
    ],
    [
        'url' => '/catalog/',
        'page' => 'catalog',
        'icon' => '📦',
        'text_key' => 'vitrina',
        'condition' => true
    ],
    [
        'url' => '/clients/',
        'page' => 'clients',
        'icon' => '👤',
        'text_key' => 'clients',
        'condition' => true
    ],
    [
        'url' => '/shifts/',
        'page' => 'shifts',
        'icon' => '🕒',
        'text_key' => 'shifts',
        'condition' => true
    ],
    [
        'url' => '/ai-assistant/',
        'page' => 'ai-assistant',
        'icon' => '🤖',
        'text_key' => 'ai_assistant',
        'condition' => true
    ],




    // --- Блок "Warehouse Admin" ---
    [
        'type' => 'block_title',
        'icon' => '⚙️',
        'text_key' => 'warehouse_block',
        'condition' => $isWarehouseOrRootAdmin
    ],
    [
        'url' => '/supplier_requests/',
        'page' => 'supplier-requests',
        'icon' => '- ',
        'text_key' => 'supplier_requests',
        'condition' => $isWarehouseOrRootAdmin,
        'class' => 'admin-block-menu-item'
    ],
	
	
	
	
    // ... (Остальные пункты блока 'Warehouse Admin': refunds, write_offs, stock_transfers, contractors, categories, attributes)
    [
        'url' => '/refunds/',
        'page' => 'refunds',
        'icon' => '- ',
        'text_key' => 'refunds',
        'condition' => $isWarehouseOrRootAdmin,
        'class' => 'admin-block-menu-item'
    ],
    [
        'url' => '/write_offs/',
        'page' => 'write_offs',
        'icon' => '- ',
        'text_key' => 'write_offs',
        'condition' => $isWarehouseOrRootAdmin,
        'class' => 'admin-block-menu-item'
    ],
    [
        'url' => '/stock_transfers/',
        'page' => 'stock_transfers',
        'icon' => '- ',
        'text_key' => 'stock_transfers',
        'condition' => $isWarehouseOrRootAdmin,
        'class' => 'admin-block-menu-item'
    ],
    [
        'url' => '/contractors/',
        'page' => 'contractors',
        'icon' => '- ',
        'text_key' => 'contractors',
        'condition' => $isWarehouseOrRootAdmin,
        'class' => 'admin-block-menu-item'
    ],
    [
        'url' => '/categories/',
        'page' => 'categories',
        'icon' => '- ',
        'text_key' => 'categories',
        'condition' => $isWarehouseOrRootAdmin,
        'class' => 'admin-block-menu-item'
    ],
    [
        'url' => '/attributes/',
        'page' => 'attributes',
        'icon' => '- ',
        'text_key' => 'attributes',
        'condition' => $isWarehouseOrRootAdmin,
        'class' => 'admin-block-menu-item'
    ],




    // --- Блок "Root Admin" ---
    [
        'type' => 'block_title',
        'icon' => '⚙️',
        'text_key' => 'admin_block',
        'condition' => !empty(\System\Auth::$auth_user["isRootAdmin"])
    ],
    [
        'url' => '/overhead_expenses/',
        'page' => 'overhead_expenses',
        'icon' => '- ',
        'text_key' => 'overhead_expenses',
        'condition' => !empty(\System\Auth::$auth_user["isRootAdmin"]),
        'class' => 'admin-block-menu-item'
    ],
	
	
	
	
    // ... (Остальные пункты блока 'Root Admin': reports, warehouses, services, users, team_users)
    [
        'url' => '/reports/',
        'page' => 'reports',
        'icon' => '- ',
        'text_key' => 'reports',
        'condition' => !empty(\System\Auth::$auth_user["isRootAdmin"]),
        'class' => 'admin-block-menu-item'
    ],
    [
        'url' => '/warehouses/',
        'page' => 'warehouses',
        'icon' => '- ',
        'text_key' => 'warehouses',
        'condition' => !empty(\System\Auth::$auth_user["isRootAdmin"]),
        'class' => 'admin-block-menu-item'
    ],
    [
        'url' => '/services/',
        'page' => 'services',
        'icon' => '- ',
        'text_key' => 'services',
        'condition' => !empty(\System\Auth::$auth_user["isRootAdmin"]),
        'class' => 'admin-block-menu-item'
    ],
    [
        'url' => '/client_sources/',
        'page' => 'client_sources',
        'icon' => '- ',
        'text_key' => 'client_sources',
        'condition' => !empty(\System\Auth::$auth_user["isRootAdmin"]),
        'class' => 'admin-block-menu-item'
    ],
    [
        'url' => '/users/',
        'page' => 'users',
        'icon' => '- ',
        'text_key' => 'users',
        'condition' => !empty(\System\Auth::$auth_user["isRootAdmin"]),
        'class' => 'admin-block-menu-item'
    ],
    [
        'url' => '/users_login_log/',
        'page' => 'users_login_log',
        'icon' => '- ',
        'text_key' => 'users_login_log',
        'condition' => !empty(\System\Auth::$auth_user["isRootAdmin"]),
        'class' => 'admin-block-menu-item'
    ],
    [
        'url' => '/team_users/',
        'page' => 'team_users',
        'icon' => '- ',
        'text_key' => 'team_users',
        'condition' => !empty(\System\Auth::$auth_user["isRootAdmin"]),
        'class' => 'admin-block-menu-item'
    ],




    // --- Блок "Developer" ---
    [
        'type' => 'block_title',
        'icon' => '⚙️',
        'text_key' => 'dev_block',
        'condition' => !empty(\System\Auth::$auth_user["isDeveloper"])
    ],
    [
        'url' => '/debug-log-viewer/',
        'page' => 'debug-log-viewer',
        'icon' => '- ',
        'text_key' => 'debug_log',
        'condition' => !empty(\System\Auth::$auth_user["isDeveloper"]),
        'class' => 'admin-block-menu-item'
    ],
    [
        'url' => '/translations/',
        'page' => 'translations',
        'icon' => '- ',
        'text_key' => 'translations',
        'condition' => !empty(\System\Auth::$auth_user["isDeveloper"]),
        'class' => 'admin-block-menu-item'
    ],
    [
        'url' => '/db_changes_log/',
        'page' => 'db_changes_log',
        'icon' => '- ',
        'text_key' => 'db_changes_log',
        'condition' => !empty(\System\Auth::$auth_user["isRootAdmin"]),
        'class' => 'admin-block-menu-item'
    ],
    [
        'url' => '/import/',
        'page' => 'import',
        'icon' => '- ',
        'text_key' => 'import',
        'condition' => !empty(\System\Auth::$auth_user["isDeveloper"]),
        'class' => 'admin-block-menu-item'
    ],
];



// 2. Генерация HTML + Вывод всего сайдбара
echo '	
    <div class="sidebar">

        <div class="sidebar-header">
            <a href="/logout/" class="sidebar-logout" title="Выход" aria-label="Выход"><i class="fa-solid fa-right-from-bracket"></i></a>

            <h2 class="store-name">'. \System\Auth::$auth_user['display_name'] .'</h2>
            <div class="user-info">
                <div class="user-details">
                    <div class="user-name">'. \System\Auth::$auth_user['user_login'] .'</div>
                </div>
            </div>

        </div>

        <nav class="sidebar-nav" onclick="if (event.target.closest(\'a\')) document.body.classList.remove(\'menu-open\')">
            '. render_menu($menu_config, $current_url) .'
        </nav>

        <br>
        <br>

        <div class="sidebar-footer">
            <button type="button" class="menu-item sidebar-collapse-btn" onclick="window.toggleSidebarCollapsed()">
                <span class="menu-icon"></span>
                <span class="menu-text">Свернуть меню</span>
            </button>

        </div>
    </div>
    <button type="button" class="mobile-menu-btn" aria-label="Меню" onclick="document.body.classList.toggle(\'menu-open\')"><i class="fas fa-bars"></i></button>
    <div class="mobile-menu-backdrop" onclick="document.body.classList.remove(\'menu-open\')"></div>
    <script>
    // Свёрнутое меню (компьютер): значки с подсказками; выбор помнится в этом браузере
    window.toggleSidebarCollapsed = function (force) {
        var on = typeof force === "boolean" ? force : !document.body.classList.contains("sidebar-collapsed");
        document.body.classList.toggle("sidebar-collapsed", on);
        document.querySelectorAll(".sidebar .menu-item, .sidebar .admin-block-menu-item").forEach(function (a) {
            var t = a.querySelector(".menu-text");
            if (on && t) a.title = t.textContent.trim(); else a.removeAttribute("title");
        });
        var b = document.querySelector(".sidebar-collapse-btn .menu-text");
        if (b) b.textContent = on ? "Развернуть меню" : "Свернуть меню";
        if (typeof force !== "boolean") { try { localStorage.setItem("sidebarCollapsed", on ? "1" : "0"); } catch (e) {} }
    };
    try { if (localStorage.getItem("sidebarCollapsed") === "1") window.toggleSidebarCollapsed(true); } catch (e) {}
    </script>
';




function render_menu($menu_config, string $current_url): string {
    
	/* Рендерит элемент меню в сайдбаре.
	 *
	 * @param array $item Конфигурация элемента меню.
	 * @param string $current_url Текущий URI страницы (для определения 'active' класса).
	 * @return string HTML-код элемента меню или пустая строка, если условие не выполнено.
	*/
	
	
	$html = [];
	
	foreach ($menu_config as $item) {
		
		
		// Проверяем условие для отображения
		if (!$item['condition']) {
			continue;
		}
		
		$item['type'] = ($item['type'] ?? 'link');
		
		
		switch ($item['type']) {
				
			case 'block_title':
				$html[] = '<br> ' . "\n"; 
				$html[] = '<div class="admin-block-title">';
				$html[] = '<span class="icon">' . htmlspecialchars($item['icon']) . '</span> ' . \System\Lang::getText($item['text_key']);
				$html[] = '</div>' . "\n";
			break;

			case 'separator':
				// Используем <br> или другой разделитель по необходимости
				$html[] = '<br><br>' . "\n"; 
			break;
			
			default:
				
				// Определяем класс ссылки. По умолчанию 'menu-item', или берем из конфигурации.
				$class = ($item['class'] ?? 'menu-item');
				
				// Добавляем 'active' класс, если URL совпадает
				$is_active = (
					(isset($item['url']) && trim($item['url'], '/') === $current_url) || 
					(empty($current_url) && $item['page'] === 'home') // Обработка главной страницы
				) ? ' active' : '';

				$href = $item['url'] ?? '#';
				$onclick = $item['onclick'] ?? '';

				// Для административных блоков, которые используют класс 'admin-block-menu-item',
				// активным должен быть только текущий элемент, а не вся группа.
				if ($class === 'admin-block-menu-item' && !$is_active) {
					$is_active = ''; // Убедимся, что активен только один пункт
				}
				
				// Если это 'special_link', используем 'onclick'
				$link_attr = $item['type'] === 'special_link' 
					? ' href="#" onclick="' . htmlspecialchars($onclick) . '"'
					: ' href="' . htmlspecialchars($href) . '"';


				$html[] = '<a' . $link_attr . ' class="' . $class . $is_active . '" data-page="' . htmlspecialchars($item['page']) . '">';
				$html[] = '<span class="menu-icon">' . htmlspecialchars($item['icon']) . '</span>';
				$html[] = '<span class="menu-text">' . \System\Lang::getText($item['text_key']) . '</span>';
				$html[] = '</a>' . "\n";
				
			break;
			
		}
		
	}
	
	return join("\n", $html);
	
}
























