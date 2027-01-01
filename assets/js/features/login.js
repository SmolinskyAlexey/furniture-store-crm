// Вход: ответ сервера, переход на главную или обратно к подключению ИИ-помощника
document.querySelector('.login-form')?.addEventListener('submit', function (event) {
    event.preventDefault();
    const errorBox = document.getElementById('errorBox');

    fetch('/ajax/auth/', { method: 'POST', body: new FormData(this) })
        .then(response => response.json())
        .then(result => {
            if (result.status === 'ok') {
                const target = result.redirect_url;
                const allowed = typeof target === 'string'
                    && (target === '/ai-assistant/' || /^\/mcp\/oauth\/authorize\/\?mcp_login=olr_[A-Za-z0-9_-]{43}$/.test(target));
                window.location.href = allowed ? target : '/';
                return;
            }
            if (result.code === 'oauth_login_expired') errorBox.textContent = result.error;
            errorBox.hidden = false;
            setTimeout(() => { errorBox.hidden = true; }, 3000);
        })
        .catch(error => {
            console.error('Ошибка запроса:', error);
            errorBox.hidden = false;
        });
});
