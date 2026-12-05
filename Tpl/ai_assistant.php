<?php
/** @var array $data from Controllers\AiAssistant::page() */
$e = static fn ($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$endpoint = (string)($data['endpoint'] ?? '');
$access = $data['access'];
$store = $access['store'];
if ($store !== '' && !str_contains($store, '«')) {
	$store = '«' . $store . '»';
}
$kyiv = new \DateTimeZone('Europe/Kyiv');
$when = static fn (int $ts): string => $ts > 0 ? (new \DateTimeImmutable('@' . $ts))->setTimezone($kyiv)->format('d.m.Y H:i') : '—';
$scopeText = match ($access['role']) {
	'root' => 'все салоны и склад',
	'store_admin' => 'салон ' . $store,
	'seller' => 'ваши заказы в салоне ' . $store,
	default => '',
};
?>
<div class="ai-page" id="aiAssistantPage">

	<section class="ai-card ai-hero">
		<p class="ai-lead">Подключите CRM к&nbsp;ChatGPT или Claude и&nbsp;спрашивайте обычными словами: есть ли товар в&nbsp;наличии, сколько оплачено по&nbsp;заказу, сколько денег пришло в&nbsp;кассу.</p>
		<p class="ai-muted">Помощник только читает данные: ничего не&nbsp;создаёт и&nbsp;не&nbsp;меняет. Телефоны и&nbsp;адреса клиентов ему не&nbsp;передаются.</p>

		<h2>Адрес подключения</h2>
		<?php if ($endpoint !== ''): ?>
		<div class="ai-endpoint">
			<code id="aiEndpoint"><?php echo $e($endpoint); ?></code>
			<button type="button" class="btn btn-primary ai-copy" data-copy="<?php echo $e($endpoint); ?>"><i class="fa-solid fa-copy"></i> <span>Копировать</span></button>
		</div>
		<?php else: ?>
		<p class="ai-warning">Адрес подключения не настроен на сервере. Обратитесь к администратору.</p>
		<?php endif; ?>
	</section>

	<section class="ai-card">
		<h2>Как подключить</h2>
		<div class="ai-columns">
			<div class="ai-howto">
				<h3>Claude</h3>
				<ol>
					<li>На сайте claude.ai откройте <b>Настройки → Коннекторы</b> (Settings → Connectors) и нажмите <b>«Добавить свой коннектор»</b> (Add custom connector).</li>
					<li>Название — например, «Мебельная CRM». В поле адреса вставьте адрес выше. Нажмите <b>«Добавить»</b>.</li>
					<li>Нажмите <b>«Подключить»</b> (Connect). Откроется окно входа в CRM — войдите своим логином и паролем.</li>
					<li>На странице доступа отметьте <b>«Дополнительно: чтение заказов…»</b> и нажмите <b>«Разрешить чтение»</b>.</li>
					<li>В новом чате включите коннектор: кнопка <b>«+»</b> или значок настроек под полем ввода → «Мебельная CRM».</li>
				</ol>
			</div>
			<div class="ai-howto">
				<h3>ChatGPT</h3>
				<ol>
					<li>В веб-версии chatgpt.com откройте <b>Plugins</b>, нажмите <b>«+»</b> → <b>Add custom MCP server</b>.</li>
					<li>Вставьте адрес выше, способ входа — <b>OAuth</b>, и создайте подключение.</li>
					<li>Откроется окно входа в CRM — войдите своим логином и паролем.</li>
					<li>Отметьте <b>«Дополнительно: чтение заказов…»</b> и нажмите <b>«Разрешить чтение»</b>.</li>
					<li>Откройте новый чат и выберите «Мебельную CRM» в списке подключений. <a href="https://help.openai.com/en/articles/12584461-connecting-custom-mcp-servers-in-chatgpt" target="_blank" rel="noopener noreferrer">Инструкция OpenAI</a></li>
				</ol>
			</div>
		</div>
		<p class="ai-muted">Если не поставить отметку о заказах, помощник увидит только каталог. Чтобы исправить, отзовите подключение внизу страницы и подключитесь заново. Пункта «свой коннектор» может не быть на бесплатном тарифе. Также работают Grok и Codex.</p>
	</section>

	<section class="ai-card">
		<h2>Что помощник умеет для вас</h2>
		<?php if ($scopeText !== ''): ?><p class="ai-muted">Видит то же, что и вы в CRM: <?php echo $e($scopeText); ?>.</p><?php endif; ?>
		<ul class="ai-abilities">
			<li class="is-on"><b>Каталог.</b> Найти товар по названию, артикулу или штрихкоду; цены и остатки по каждому салону и складу.</li>
			<li class="<?php echo $access['orders'] ? 'is-on' : 'is-off'; ?>"><b>Заказы.</b> Что в заказе, статус, оплаты по датам и способам оплаты, долг клиента, услуги и дата доставки.</li>
			<li class="<?php echo $access['orders'] ? 'is-on' : 'is-off'; ?>"><b>Сверка оплат.</b> Найти заказы, где оплата в заказе не сходится с кассой: нет даты оплаты, другая сумма или способ оплаты.</li>
			<li class="<?php echo $access['cash'] ? 'is-on' : 'is-off'; ?>"><b>Касса.</b> Остаток на начало и конец дня или периода до 31 дня, приходы и расходы по способам оплаты, движения за смену.</li>
		</ul>
		<?php if ($access['role'] === 'seller'): ?>
		<p class="ai-muted">Касса доступна администраторам салонов.</p>
		<?php elseif ($access['role'] === 'catalog'): ?>
		<p class="ai-muted">Ваша учётная запись не привязана к салону, поэтому доступен только каталог. Чтобы видеть заказы, попросите администратора указать ваш салон.</p>
		<?php endif; ?>

		<h3>Примеры вопросов</h3>
		<ul class="ai-examples">
			<li>Есть ли в наличии угловой диван «Верона» и в каком салоне?</li>
			<?php if ($access['orders']): ?>
			<li>Покажи заказ 1250: что в нём, сколько оплачено и какой долг.</li>
			<li>Какие заказы за последнюю неделю требуют сверки оплат?</li>
			<?php endif; ?>
			<?php if ($access['cash']): ?>
			<li>Сколько денег пришло в кассу вчера по способам оплаты и какой остаток на конец дня?</li>
			<li>Покажи приходы и расходы за ноябрь по каждому способу оплаты.</li>
			<?php endif; ?>
		</ul>
	</section>

	<section class="ai-card">
		<h2>Важно знать</h2>
		<ul class="ai-notes">
			<li>Помощник может ошибиться в выводах. Суммы, по которым принимаете решения, сверяйте в CRM.</li>
			<li>Подключение действует 30 дней, потом помощник попросит войти снова. После смены пароля в CRM тоже нужно подключиться заново.</li>
			<li>Не подключайте CRM в чужом аккаунте ChatGPT или Claude: помощник отвечает от вашего имени.</li>
		</ul>
	</section>

	<section class="ai-card" id="connections">
		<h2>Ваши подключения</h2>
		<?php if (!empty($data['connections_error'])): ?>
		<p class="ai-warning">Не удалось загрузить список подключений. Обновите страницу.</p>
		<?php elseif ($data['connections'] === []): ?>
		<p class="ai-muted">Подключений пока нет.</p>
		<?php else: ?>
		<table class="table ai-connections">
			<thead><tr><th>Помощник</th><th>Подключён</th><th>Действует до</th><th></th></tr></thead>
			<tbody>
			<?php foreach ($data['connections'] as $connection): ?>
				<tr>
					<td><?php echo $e($connection['client']); ?></td>
					<td><?php echo $e($when($connection['created_at'])); ?></td>
					<td><?php echo $e($when($connection['expires_at'])); ?></td>
					<td>
						<form method="post" action="/mcp/connections/" onsubmit="return confirm('Отключить <?php echo $e($connection['client']); ?> от CRM?');">
							<input type="hidden" name="nonce" value="<?php echo $e($data['nonce']); ?>">
							<input type="hidden" name="connection_id" value="<?php echo $e($connection['id']); ?>">
							<button type="submit" class="btn btn-outline-danger btn-sm">Отключить</button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p class="ai-muted">Отключение одного помощника не затрагивает другие подключения и данные CRM.</p>
		<?php endif; ?>
	</section>
</div>
<script>
document.querySelectorAll('.ai-copy').forEach(function (button) {
	button.addEventListener('click', function () {
		var text = button.getAttribute('data-copy');
		var label = button.querySelector('span');
		var done = function () { label.textContent = 'Скопировано'; setTimeout(function () { label.textContent = 'Копировать'; }, 2000); };
		if (navigator.clipboard && window.isSecureContext) {
			navigator.clipboard.writeText(text).then(done, function () { window.prompt('Скопируйте адрес:', text); });
		} else {
			window.prompt('Скопируйте адрес:', text);
		}
	});
});
</script>
