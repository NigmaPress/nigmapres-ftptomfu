<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noimageindex">
    <meta name="referrer" content="no-referrer">
    <title>Файлы сканера · Scanner Control</title>
    <link rel="stylesheet" href="./assets/style.css?v=5">
</head>
<body class="dashboard-page">
    <div class="background-glow background-glow-one" aria-hidden="true"></div>
    <div class="background-glow background-glow-two" aria-hidden="true"></div>
    <div class="page-shell">
        <header class="topbar">
            <div class="brand">
                <div class="brand-mark brand-mark-small" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M7 8V3h10v5M7 17H5a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                        <path d="M7 14h10v7H7zM17 11h.01"></path>
                    </svg>
                </div>
                <div>
                    <span class="brand-title">SCANNER <span>CONTROL</span></span>
                    <span class="brand-subtitle">Панель управления документами</span>
                </div>
            </div>
            <div class="topbar-actions">
                <div class="account-badge">
                    <div class="account-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>
                    </div>
                    <div>
                        <strong><?= escape((string) ($_SESSION['username'] ?? '')) ?></strong>
                        <span><?= $isAdmin ? 'Администратор' : 'Пользователь' ?></span>
                    </div>
                </div>
                <form action="./" method="post">
                    <input type="hidden" name="action" value="logout">
                    <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
                    <button type="submit" class="button button-quiet" title="Выйти">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3M15 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4"></path></svg>
                        <span>Выйти</span>
                    </button>
                </form>
            </div>
        </header>

        <main class="dashboard-main">
            <section class="files-heading">
                <div>
                    <p class="eyebrow"><span class="eyebrow-line"></span> Архив документов</p>
                    <h1>Файлы <span>сканера</span></h1>
                    <p>Полученные документы доступны для просмотра и скачивания.</p>
                </div>
                <div class="heading-device" aria-hidden="true">
                    <div class="heading-device-orbit"></div>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M7 8V3h10v5M7 17H5a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                        <path d="M7 14h10v7H7zM17 11h.01"></path>
                    </svg>
                    <span class="floating-document floating-document-one">PDF</span>
                    <span class="floating-document floating-document-two">FILE</span>
                </div>
            </section>

            <section class="stats-grid" aria-label="Сводка">
                <article class="stat-card">
                    <div class="stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6"></path><path d="M8 13h8M8 17h5"></path></svg>
                    </div>
                    <div class="stat-content"><span>Всего файлов</span><strong><?= count($files) ?></strong></div>
                    <span class="stat-caption">В архиве</span>
                </article>
                <article class="stat-card">
                    <div class="stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="8" ry="3"></ellipse><path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"></path></svg>
                    </div>
                    <div class="stat-content"><span>Общий размер</span><strong><?= formatSize((int) $totalSize) ?></strong></div>
                    <span class="stat-caption">На диске</span>
                </article>
                <article class="stat-card">
                    <div class="stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><path d="m9 12 2 2 4-4"></path></svg>
                    </div>
                    <div class="stat-content"><span>Ваш доступ</span><strong class="stat-role"><?= $isAdmin ? 'Администратор' : 'Пользователь' ?></strong></div>
                    <span class="stat-caption">Защищено</span>
                </article>
            </section>

            <?php if (is_array($notice)): ?>
                <div class="notice notice-<?= ($notice['type'] ?? null) === 'success' ? 'success' : 'error' ?>" role="status">
                    <?= escape((string) ($notice['message'] ?? '')) ?>
                </div>
            <?php endif; ?>

            <section class="file-panel<?= $isAdmin ? ' is-admin' : '' ?>" aria-label="Список файлов">
                <div class="file-panel-titlebar">
                    <div>
                        <p class="panel-kicker">Библиотека</p>
                        <h2>Полученные документы</h2>
                    </div>
                    <span class="counter-pill"><?= fileCountLabel(count($files)) ?></span>
                </div>

                <?php if ($files === []): ?>
                    <div class="empty-state">
                        <div class="empty-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M9 15h6"></path></svg>
                        </div>
                        <h3>Файлов пока нет</h3>
                        <p>Когда сканер отправит документы,<br>они появятся здесь автоматически.</p>
                    </div>
                <?php else: ?>
                    <div class="file-panel-header">
                        <span>Имя файла</span>
                        <span>Действия</span>
                    </div>
                    <ul class="file-list">
                        <?php foreach ($files as $file): ?>
                            <?php $extension = strtoupper((string) pathinfo($file['name'], PATHINFO_EXTENSION)); ?>
                            <li class="file-row">
                                <div class="file-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6"></path></svg>
                                    <span><?= escape(substr($extension ?: 'FILE', 0, 4)) ?></span>
                                </div>
                                <div class="file-info">
                                    <span class="file-name" title="<?= escape($file['name']) ?>"><?= escape($file['name']) ?></span>
                                    <span class="file-meta">
                                        <span><?= formatSize($file['size']) ?></span>
                                        <i aria-hidden="true"></i>
                                        <time datetime="<?= date('c', $file['modified']) ?>"><?= date('d.m.Y H:i', $file['modified']) ?></time>
                                    </span>
                                </div>
                                <div class="file-actions">
                                    <a class="button button-open" href="./?open=<?= rawurlencode($file['name']) ?>">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        Открыть
                                    </a>
                                    <a class="button button-download" href="./?download=<?= rawurlencode($file['name']) ?>">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M5 21h14"></path></svg>
                                        Скачать
                                    </a>
                                    <?php if ($isAdmin): ?>
                                        <form action="./" method="post" data-confirm-file="<?= escape($file['name']) ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
                                            <input type="hidden" name="file" value="<?= escape($file['name']) ?>">
                                            <button type="submit" class="button button-delete" title="Удалить файл">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 15H6L5 6M10 11v5M14 11v5"></path></svg>
                                                <span>Удалить</span>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </main>
        <footer class="dashboard-footer">
            <span>Доступ по паролю</span>
            <span>SCANNER CONTROL · <?= date('Y') ?></span>
        </footer>
    </div>
    <?php if ($isAdmin): ?>
        <div id="delete-dialog" class="confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="delete-dialog-title" aria-describedby="delete-dialog-description" hidden>
            <div class="confirm-dialog-card">
                <div class="confirm-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M19 6l-1 15H6L5 6M10 11v5M14 11v5"></path></svg>
                </div>
                <h2 id="delete-dialog-title">Удалить файл?</h2>
                <p id="delete-dialog-description">Файл будет удалён без возможности восстановления.</p>
                <strong id="delete-file-name"></strong>
                <div class="confirm-actions">
                    <button type="button" class="button button-modal-cancel" data-close-dialog>Отмена</button>
                    <button type="button" class="button button-modal-delete" id="confirm-delete">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 15H6L5 6"></path></svg>
                        Удалить
                    </button>
                </div>
            </div>
        </div>
        <script src="./assets/app.js?v=3" defer></script>
    <?php endif; ?>
</body>
</html>
