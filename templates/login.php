<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noimageindex">
    <meta name="referrer" content="no-referrer">
    <title>Вход · Файлы сканера</title>
    <link rel="stylesheet" href="./assets/style.css?v=3">
</head>
<body class="login-page">
    <div class="background-glow background-glow-one" aria-hidden="true"></div>
    <div class="background-glow background-glow-two" aria-hidden="true"></div>
    <main class="auth-shell">
        <section class="auth-card" aria-labelledby="login-title">
            <div class="auth-card-top">
                <div class="auth-lock" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M7 8V3h10v5M7 17H5a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                        <path d="M7 14h10v7H7zM17 11h.01"></path>
                    </svg>
                </div>
                <h1 id="login-title">Файлы сканера</h1>
            </div>

            <?php if ($loginError !== null): ?>
                <div class="alert" role="alert"><?= escape($loginError) ?></div>
            <?php endif; ?>

            <form action="./" method="post" class="login-form">
                <input type="hidden" name="action" value="login">
                <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
                <label class="form-field">
                    <span>Логин</span>
                    <span class="input-wrap">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>
                        <input type="text" name="username" autocomplete="username" maxlength="150" placeholder="Введите логин" required autofocus>
                    </span>
                </label>
                <label class="form-field">
                    <span>Пароль</span>
                    <span class="input-wrap">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3"></path></svg>
                        <input type="password" name="password" autocomplete="current-password" maxlength="4096" placeholder="Введите пароль" required>
                    </span>
                </label>
                <button type="submit" class="button button-primary button-wide">Войти</button>
            </form>
        </section>
    </main>
</body>
</html>
