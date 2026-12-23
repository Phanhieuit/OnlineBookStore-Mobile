<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>Đặt lại mật khẩu — BookStore</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #f3f5f8; color: #17263c; font: 16px/1.5 system-ui, sans-serif; }
        main { width: 100%; max-width: 440px; padding: 32px; border-radius: 16px; background: white; box-shadow: 0 12px 40px #17263c12; }
        h1 { margin: 0 0 8px; font-size: 26px; }
        p { color: #566477; }
        label { display: block; margin-top: 18px; font-weight: 600; }
        input, button { width: 100%; min-height: 46px; padding: 10px 12px; border: 1px solid #b6bfcc; border-radius: 8px; font: inherit; }
        input { margin-top: 6px; }
        input:focus-visible, button:focus-visible { outline: 3px solid #93b4e5; outline-offset: 2px; }
        button { margin-top: 24px; border: 0; background: #173b68; color: white; font-weight: 600; cursor: pointer; }
        button:disabled { opacity: .65; cursor: wait; }
        .hint { margin: 6px 0 0; font-size: 14px; }
        #message { margin-top: 20px; color: #a52626; overflow-wrap: anywhere; }
        #message.success { color: #176b43; }
        #message:empty { display: none; }
    </style>
</head>
<body>
<main>
    <h1>Đặt lại mật khẩu</h1>
    <p>Chọn mật khẩu mới cho tài khoản BookStore của bạn.</p>
    <form id="reset-form" action="{{ route('api.reset-password', [], false) }}" method="post">
        <input type="hidden" name="token" value="{{ $token }}">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ $email }}" autocomplete="email" required readonly>
        <label for="password">Mật khẩu mới</label>
        <input id="password" type="password" name="password" autocomplete="new-password" minlength="8" aria-describedby="password-hint" required>
        <p id="password-hint" class="hint">Ít nhất 8 ký tự, gồm chữ và số.</p>
        <label for="password-confirmation">Nhập lại mật khẩu mới</label>
        <input id="password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required>
        <button type="submit">Lưu mật khẩu mới</button>
    </form>
    <p id="message" role="status" aria-live="polite"></p>
    <noscript>Vui lòng bật JavaScript để đặt lại mật khẩu.</noscript>
</main>
<script>
    const form = document.getElementById('reset-form');
    const message = document.getElementById('message');
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = form.querySelector('button');
        button.disabled = true;
        message.textContent = '';
        message.className = '';
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify(Object.fromEntries(new FormData(form))),
            });
            const result = await response.json();
            if (response.ok) {
                message.className = 'success';
                message.textContent = result.message;
                form.reset();
                form.hidden = true;
            } else {
                const errors = Object.values(result.errors || {}).flat();
                message.textContent = errors.length ? errors.join(' ') : (result.message || 'Không thể đặt lại mật khẩu. Vui lòng thử lại.');
            }
        } catch {
            message.textContent = 'Không thể kết nối máy chủ. Vui lòng thử lại.';
        } finally {
            button.disabled = false;
        }
    });
</script>
</body>
</html>
