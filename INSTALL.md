# FTP для твоего сканера или МФУ — установка на хост (VPS или shared-хостинг)

Пакет только для обычного хостинга: без OSPanel-файлов, журналов, попыток входа и пользовательских файлов. Токены и пароли в `config.php` заменены на заглушки — перед запуском их нужно прописать.

## Что внутри

- `public_html/` — web-root сайта (только эта папка должна быть доступна из интернета);
- `config.php` — пользователи, Telegram-бот, часовой пояс и таймауты;
- `templates/` — HTML-шаблоны страниц входа и списка файлов;
- `files/` — пустая папка, куда складываются документы;
- `storage/` — пустая папка для журнала событий и счётчика попыток входа.

База данных и Composer не нужны.

## Требования

- PHP 8.1+ (рекомендуется 8.3), расширения `session`, `json`; для уведомлений в Telegram — `curl`.
- HTTPS: по умолчанию включён принудительный редирект на HTTPS (`force_https => true`). Исключения — только `localhost`, `printer.dom`, `*.local`, `*.test`.
- Права на запись для веб-сервера в `storage/` и `files/`.
- Папки `config.php`, `templates/`, `storage/`, `files/` должны лежать **на уровень выше** `public_html` и быть недоступны из интернета.

---

## Вариант 1. VPS (Ubuntu 24.04 / Debian 12)

Понадобятся домен, направленный на IP VPS, открытые порты 80/443 и HTTPS-сертификат.

### 1. Пакеты

```bash
sudo apt update
sudo apt install -y nginx php8.3-fpm php8.3-cli php8.3-curl curl unzip
```

Для Ubuntu 22.04 сначала подключите PHP 8.3:

```bash
sudo apt update
sudo apt install -y software-properties-common
sudo add-apt-repository ppa:ondrej/php
sudo apt update
sudo apt install -y nginx php8.3-fpm php8.3-cli php8.3-curl curl unzip
```

### 2. Загрузите файлы

Распакуйте архив так, чтобы `index.php` оказался в `/var/www/scanner/public_html`:

```bash
sudo mkdir -p /var/www/scanner
sudo unzip scanner.zip -d /var/www/scanner
# если архив распаковался с вложенной папкой scanner/, перенесите её содержимое:
# sudo mv /var/www/scanner/scanner/* /var/www/scanner/ && sudo rmdir /var/www/scanner/scanner
```

Пример загрузки с локального компьютера:

```bash
scp scanner.zip root@ВАШ_IP:/var/www/scanner/
```

### 3. Права доступа

```bash
cd /var/www/scanner
sudo chown -R root:www-data .
sudo find . -type d -exec chmod 755 {} \;
sudo find . -type f -exec chmod 644 {} \;
sudo chown -R www-data:www-data storage files
sudo chmod -R 775 storage files
```

### 4. Настройте PHP-FPM

Для долгих скачиваний больших файлов в `/etc/php/8.3/fpm/php.ini`:

```ini
max_execution_time = 0
```

В `/etc/php/8.3/fpm/pool.d/www.conf`:

```ini
request_terminate_timeout = 0
```

Перезапустите PHP-FPM:

```bash
sudo systemctl restart php8.3-fpm
```

### 5. Nginx

Создайте `/etc/nginx/sites-available/scanner`:

```nginx
server {
    listen 80;
    server_name scanner.example.com;

    root /var/www/scanner/public_html;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_read_timeout 3600;
        fastcgi_buffering off;
    }

    location ~ /\. {
        deny all;
    }
}
```

Замените `scanner.example.com` на свой домен, включите сайт и проверьте конфигурацию:

```bash
sudo ln -s /etc/nginx/sites-available/scanner /etc/nginx/sites-enabled/scanner
sudo nginx -t
sudo systemctl reload nginx
```

### 6. HTTPS

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d scanner.example.com
```

### 7. Проверка

Откройте `https://scanner.example.com`, войдите и положите тестовый файл в `/var/www/scanner/files/` — он должен появиться в списке. Проверьте «Открыть», «Скачать» и удаление под `admin`.

---

## Вариант 2. Обычный хостинг (cPanel / ISPmanager / Beget и т.п.)

Нужен тариф с PHP 8.1+ (лучше 8.3), SSL и доступом к папке на уровень выше сайта.

1. Загрузите `scanner.zip` в корневую папку аккаунта (обычно `/home/логин/` или `/www/логин/`), где уже лежит `public_html`.
2. Распакуйте архив так, чтобы:
   - `public_html/index.php`, `public_html/assets/`, `public_html/.htaccess` оказались в папке сайта (`public_html`);
   - `config.php`, `templates/`, `storage/`, `files/` — на уровень выше `public_html`, рядом с ней.
3. В панели хостинга выберите PHP 8.3 и включите расширение `curl` (для Telegram).
4. Выставьте права `775` (или `755`, если хостинг работает от вашего пользователя) на `storage/` и `files/`.
5. Включите HTTPS. Если домен должен открываться без сертификата на время теста, поставьте в `config.php`:

   ```php
   'force_https' => false,
   ```

6. Пропишите пароли и Telegram в `config.php` (см. ниже), откройте сайт и войдите.

Если хостинг не даёт положить файлы выше `public_html`, разместите сайт на VPS или поддомене с отдельной папкой — структуру нельзя менять без правки кода.

---

## Настройка `config.php`

В пакете лежат заглушки:

```php
return [
    'users' => [
        'admin' => 'CHANGE_ME_ADMIN_PASSWORD',
        'viewer' => 'CHANGE_ME_VIEWER_PASSWORD',
    ],
    'telegram_bot_token' => '',
    'telegram_chat_id' => '',
    'timezone' => 'Asia/Yekaterinburg',
    'force_https' => true,
    'idle_timeout' => 1800,       // бездействие, сек (30 мин)
    'absolute_timeout' => 28800,  // максимум сессии, сек (8 ч)
];
```

- Замените `CHANGE_ME_ADMIN_PASSWORD` и `CHANGE_ME_VIEWER_PASSWORD` на длинные уникальные пароли.
- `admin` может удалять файлы, `viewer` — только смотреть и скачивать.
- Для Telegram-уведомлений укажите `telegram_bot_token` и `telegram_chat_id`; если они пустые, уведомления просто не отправляются.
- Пароли хранятся в конфиге как есть (сравнение через `hash_equals`) — не коммитьте `config.php` в публичные репозитории и не отдавайте архив с заполненным конфигом посторонним.
- При входе, открытии/скачивании и удалении файлов отправляется уведомление в Telegram. Если `curl` или токен недоступны, сайт продолжает работать, а ошибка пишется в `storage/events.log`.

## Куда складывать отсканированные файлы

В папку `files/` в корне проекта (рядом с `public_html`, не внутрь неё). Она должна быть доступна на запись и сканеру/скрипту, и веб-серверу. Список файлов обновляется при перезагрузке страницы.

## Полезно знать

- **Безопасность:** не открывайте из интернета `config.php`, `storage/` и `files/` — web-root должен указывать строго на `public_html`.
- **Резервные копии:** достаточно копировать `config.php`, `files/` и при желании `storage/events.log`.
- **Обновление:** замените `public_html/`, `templates/` и при необходимости `config.php`, не трогая `files/` и `storage/`.
- **Если после входа сразу выкидывает:** проверьте права на `storage/`, системную папку сессий PHP и что сайт открывается по тому же домену/HTTPS, на который перенаправляет `force_https`.
- **Проверка синтаксиса:** `php -l config.php public_html/index.php templates/files.php templates/login.php`.
