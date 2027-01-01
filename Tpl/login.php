<?php
defined('PATH') or die;
?>


<div class="login-wrapper">
	
	<form class="login-form" method="post">
		
		<h2><?php echo \System\Lang::getText('enter_in_system'); ?></h2>

		<input type="hidden" name="action" value="login" />
        <input type="hidden" name="mcp_oauth" value="<?php echo htmlspecialchars(\Controllers\API\OAuth::loginTicket($_GET['mcp_oauth'] ?? null), ENT_QUOTES, 'UTF-8'); ?>" />
        <input type="hidden" name="return" value="<?php echo ($_GET['return'] ?? '') === 'ai-assistant' ? 'ai-assistant' : ''; ?>" />

		<label for="user"><?php echo \System\Lang::getText('login'); ?></label>
		<input type="text" id="user" name="login" class="input-field" placeholder="<?php echo \System\Lang::getText('enter_login'); ?>" required />

		<label for="pass"><?php echo \System\Lang::getText('password'); ?></label>
		<input type="password" id="pass" name="pass" class="input-field" placeholder="<?php echo \System\Lang::getText('enter_password'); ?>" required />

		<button type="submit" class="big-button"><?php echo \System\Lang::getText('enter'); ?></button>

		<div id="errorBox" role="alert" hidden><?php echo \System\Lang::getText('error_bad_login_or_password'); ?></div>
		
	</form>
	
</div>


