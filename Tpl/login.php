<?php
defined('PATH') or die;
?>


<div class="login-wrapper" style="min-height:100vh; display:flex; align-items:center; justify-content:center;">
	
	<form class="login-form" method="post" style="width:100%; max-width:360px; background:white; padding:30px; border-radius:12px; box-shadow:0 4px 20px rgba(0,0,0,0.1);">
		
		<h2 style="text-align:center; margin-bottom:25px; color:#667eea;"><?php echo \System\Lang::getText('enter_in_system'); ?></h2>

		<input type="hidden" name="action" value="login" />
        <input type="hidden" name="mcp_oauth" value="<?php echo htmlspecialchars(\Controllers\API\OAuth::loginTicket($_GET['mcp_oauth'] ?? null), ENT_QUOTES, 'UTF-8'); ?>" />
        <input type="hidden" name="return" value="<?php echo ($_GET['return'] ?? '') === 'ai-assistant' ? 'ai-assistant' : ''; ?>" />

		<label for="user" style="font-weight:600; display:block; margin-bottom:5px;"><?php echo \System\Lang::getText('login'); ?></label>
		<input type="text" id="user" name="login" class="input-field" placeholder="<?php echo \System\Lang::getText('enter_login'); ?>" required />

		<label for="pass" style="font-weight:600; display:block; margin:15px 0 5px;"><?php echo \System\Lang::getText('password'); ?></label>
		<input type="password" id="pass" name="pass" class="input-field" placeholder="<?php echo \System\Lang::getText('enter_password'); ?>" required />

		<button type="submit" class="big-button" style="margin-top:20px;"><?php echo \System\Lang::getText('enter'); ?></button>

		<div id="errorBox" style="display:none; color:#f44336; margin-top:15px; text-align:center;"><?php echo \System\Lang::getText('error_bad_login_or_password'); ?></div>
		
	</form>
	
</div>




<?php
self::addJsInline("

	
	
	document.querySelector('.login-form').addEventListener('submit', function (e) {
		e.preventDefault();
		const form = this;
		const formData = new FormData(form);

		fetch('/ajax/auth/', {
			method: 'POST',
			body: formData
		})
		.then(resp => resp.json())
		.then(res => {
			if (res.status === 'ok') {
                const target = res.redirect_url;
                window.location.href = typeof target === 'string' && (target === '/ai-assistant/' || /^\/mcp\/oauth\/authorize\/\?mcp_login=olr_[A-Za-z0-9_-]{43}$/.test(target)) ? target : '/';
			} else {
				document.getElementById('errorBox').style.display = 'block';
                if (res.code === 'oauth_login_expired') document.getElementById('errorBox').textContent = res.error;
				setTimeout(() => {
					document.getElementById('errorBox').style.display = 'none';
				}, 3000);
			}
		})
		.catch(err => {
			console.error('Ошибка запроса:', err);
			document.getElementById('errorBox').style.display = 'block';
		});
	});
	
	
");













