<?php
defined('PATH') or die;
$escape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
$account = \System\Auth::$auth_user['display_name'] ?? \System\Auth::$auth_user['user_login'] ?? '';
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Подключить <?php echo $escape($client); ?> — Furniture</title>
    <style nonce="<?php echo $escape($styleNonce); ?>">
        :root{color-scheme:light;font-family:system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:#173b5b;background:#eef3f8}
        *{box-sizing:border-box}
        body{min-height:100vh;min-height:100svh;margin:0;display:grid;place-items:center;padding:32px 20px}
        .consent{width:min(100%,560px)}
        .brand{display:flex;align-items:center;gap:12px;margin:0 0 20px 6px;font-size:18px;font-weight:700;letter-spacing:-.3px}
        .brand-mark{display:grid;place-items:center;width:44px;height:44px;background:#fff;border:1px solid #d8e3ee;border-radius:10px;color:#d82940}
        svg{width:23px;height:23px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round;flex-shrink:0}
        .card{background:#fff;border:1px solid #d8e3ee;border-radius:16px;box-shadow:0 16px 42px rgba(20,64,99,.09);padding:34px}
        .eyebrow{margin:0 0 10px;color:#c72138;font-size:12px;font-weight:750;letter-spacing:1.2px;text-transform:uppercase}
        h1{margin:0;font-size:29px;line-height:1.2;letter-spacing:-.7px;color:#143a5b}
        .intro{margin:14px 0 0;color:#587087;font-size:15px;line-height:1.6}
        .application{display:flex;align-items:center;gap:12px;margin:24px 0;padding:15px 17px;border:1px solid #e1e9f1;border-radius:10px;background:#f7f9fc}
        .app-icon{display:grid;place-items:center;width:40px;height:40px;border:1px solid #d9e4ee;border-radius:10px;background:#fff;color:#315c78;font-size:18px;font-weight:700}
        .label{display:block;margin-bottom:3px;font-size:12px;color:#657c90}
        .app-name{font-size:15px;font-weight:650;overflow-wrap:anywhere}
        .account{margin:0 0 20px;color:#587087;font-size:13px;overflow-wrap:anywhere}
        h2{margin:0 0 12px;font-size:14px;font-weight:650}
        .permission{display:flex;align-items:flex-start;gap:11px;padding:15px;border:1px solid #d9e9e2;border-radius:10px;background:#f4faf7}
        .permission svg{width:20px;height:20px;color:#23825d;margin-top:1px}
        .permission strong{display:block;font-size:14px;font-weight:650;line-height:1.5;color:#275540}
        .permission p{margin:3px 0 0;color:#587367;font-size:13px;line-height:1.5}
        .restriction{margin:13px 0 0;color:#61778b;font-size:13px;line-height:1.55}
        .actions{display:flex;justify-content:flex-end;gap:12px;margin-top:28px;padding-top:24px;border-top:1px solid #e8eef4}
        button{min-height:46px;border:1px solid transparent;border-radius:8px;padding:11px 18px;font:650 14px system-ui,sans-serif;cursor:pointer}
        .allow{background:#d82940;color:#fff;box-shadow:0 3px 7px rgba(216,41,64,.13)}
        .allow:hover{background:#bd2035}
        .deny{background:#fff;color:#395b76;border-color:#cfdce7}
        .deny:hover{background:#f4f7fb}
        button:focus-visible{outline:3px solid #70a6d6;outline-offset:3px}
        .footer{display:flex;align-items:flex-start;justify-content:center;gap:7px;margin:18px 12px 0;font-size:12px;line-height:1.55;color:#687f93;text-align:center}
        .footer svg{width:14px;height:14px;margin-top:2px}
        @media(max-width:520px){body{padding:20px 14px}.card{padding:26px 22px;border-radius:12px}h1{font-size:25px}.brand{margin-bottom:16px}.actions{flex-direction:column-reverse}.actions button{width:100%}}
    </style>
</head>
<body>
<main class="consent">
    <div class="brand"><span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 13V6a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v7M5 11H3v8h18v-8h-2M5 13h14M5 19v2m14-2v2"/></svg></span>Furniture CRM</div>
    <section class="card" aria-labelledby="consent-title">
        <p class="eyebrow">Подключение AI-помощника</p>
        <h1 id="consent-title">Подключить <?php echo $escape($client); ?></h1>
        <p class="intro">Разрешите приложению читать разрешённые данные вашей мебельной CRM от вашего имени.</p>
        <div class="application"><span class="app-icon" aria-hidden="true"><?php echo $escape(substr($client,0,1)); ?></span><div><span class="label">Приложение запрашивает доступ</span><span class="app-name"><?php echo $escape($client); ?></span></div></div>
        <?php if ($account !== ''): ?><p class="account">Аккаунт Furniture: <strong><?php echo $escape($account); ?></strong></p><?php endif; ?>
        <h2>Что будет доступно</h2>
        <div class="permission"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg><div><strong>Просмотр каталога товаров</strong><p>Товары, цены и остатки по складам — только чтение.</p></div></div>
        <p class="restriction">Изменение заказов, оплат и других данных недоступно. Контакты клиентов не передаются. Другие подключения сохранятся.</p>
        <form method="post">
            <?php if ($canBusiness ?? false): ?>
            <div class="permission" style="margin-top:16px">
                <label><input type="checkbox" name="business_read" value="1" <?php echo ($businessRequested ?? false) ? 'checked required' : ''; ?>>
                <strong>Дополнительно: чтение заказов<?php echo ($canCash ?? false) ? ', кассы' : ''; ?> и сверки</strong>
                <p><?php echo $escape($businessScopeLabel ?? ''); ?></p>
                <p>Бизнес-доступ v1. Суммы, даты, статусы, товары, услуги и ID записей — только чтение. Без этой отметки разрешается только каталог. Старые токены не расширяются автоматически.</p></label>
            </div>
            <?php endif; ?>
            <input type="hidden" name="consent_nonce" value="<?php echo $escape($nonce); ?>">
            <div class="actions"><button class="deny" name="decision" value="deny" type="submit" formnovalidate>Отмена</button><button class="allow" name="decision" value="allow" type="submit">Разрешить чтение</button></div>
        </form>
    </section>
    <p class="footer"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg><span>Доступ можно отозвать в разделе «Подключения AI-помощников» в Furniture.</span></p>
</main>
</body>
</html>
