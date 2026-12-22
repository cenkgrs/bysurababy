<?php

// Yeni kopyada .env yoktur. Kurulumun başlayabilmesi için örnek dosyadan, kopyaya özel anahtarla oluşturulur.
// Dolu bir APP_KEY'e asla dokunulmaz: kayıtlı ödeme anahtarları onunla şifrelidir.
(static function (string $root): void {
    $source = is_file("$root/.env") ? "$root/.env" : "$root/.env.example";
    $env = is_file($source) ? (string) file_get_contents($source) : '';

    if (preg_match('/^APP_KEY=\s*$/m', $env)) {
        $key = 'base64:'.base64_encode(random_bytes(32));
        @file_put_contents("$root/.env", preg_replace('/^APP_KEY=\s*$/m', "APP_KEY=$key", $env, 1), LOCK_EX);
    }
})(dirname(__DIR__));
