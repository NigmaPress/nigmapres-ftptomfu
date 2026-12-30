<?php

declare(strict_types=1);

// ВАЖНО: перед запуском замените пароли и настройки Telegram.
// Пароли хранятся в открытом виде (сравнение через hash_equals),
// поэтому задайте длинные уникальные значения.
return [
    'users' => [
        'admin' => 'CHANGE_ME_ADMIN_PASSWORD',
        'viewer' => 'CHANGE_ME_VIEWER_PASSWORD',
    ],
    'telegram_bot_token' => '',
    'telegram_chat_id' => '',
    'timezone' => 'Asia/Yekaterinburg',
    'force_https' => true,
    'idle_timeout' => 1800,
    'absolute_timeout' => 28800,
];
