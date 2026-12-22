<?php

namespace App\Console\Commands;

use App\Support\Installer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Throwable;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class StoreInstall extends Command
{
    protected $signature = 'store:install
        {--url= : Site adresi, ör. http://ecommerce.test}
        {--host= : Veritabanı sunucusu} {--port= : Veritabanı portu} {--database= : Veritabanı adı} {--username= : Veritabanı kullanıcısı}
        {--name= : Mağaza adı} {--admin-name= : Yönetici adı} {--admin-email= : Yönetici e-postası}
        {--demo : Örnek ürün ve bannerları yükle}
        {--env-passwords : Şifreleri STORE_DB_PASSWORD ve STORE_ADMIN_PASSWORD ortam değişkenlerinden oku}';

    protected $description = 'Mağazayı kurar: .env, tablolar, sayfalar ve yönetici hesabı';

    public function handle(): int
    {
        if (Installer::installed()) {
            $this->error('Mağaza zaten kurulu.');

            return self::FAILURE;
        }

        $ask = fn (string $option, string $label, string $default = '') => $this->option($option) ?? text($label, default: $default, required: true);
        // Şifreler komut geçmişine düşmesin diye seçenek olarak alınmaz.
        $secret = fn (string $env, string $label, bool $required) => $this->option('env-passwords') ? (string) getenv($env) : password($label, required: $required);

        $input = [
            'url' => $ask('url', 'Site adresi', 'http://localhost'),
            'host' => $ask('host', 'Veritabanı sunucusu', '127.0.0.1'),
            'port' => $ask('port', 'Veritabanı portu', '3306'),
            'database' => $ask('database', 'Veritabanı adı'),
            'username' => $ask('username', 'Veritabanı kullanıcısı', 'root'),
            'password' => $secret('STORE_DB_PASSWORD', 'Veritabanı şifresi (yoksa boş bırakın)', false),
            'store_name' => $ask('name', 'Mağaza adı', 'Mağazam'),
            'admin_name' => $ask('admin-name', 'Yönetici adı', 'Yönetici'),
            'admin_email' => $ask('admin-email', 'Yönetici e-postası'),
            'admin_password' => $secret('STORE_ADMIN_PASSWORD', 'Yönetici şifresi (en az 8 hane)', true),
        ];
        $input['demo'] = $this->option('demo') || ($this->input->isInteractive() && ! $this->option('env-passwords') && confirm('Örnek ürünler yüklensin mi?'));

        $validator = Validator::make($input, [
            'url' => 'required|url:http,https', 'port' => 'required|integer|between:1,65535', 'store_name' => 'required|max:60',
            'admin_name' => 'required|max:50', 'admin_email' => 'required|email|max:150', 'admin_password' => 'required|min:8',
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        try {
            Installer::connect($input);
            Installer::writeEnv([
                'APP_NAME' => $input['store_name'], 'APP_URL' => rtrim($input['url'], '/'), 'DB_CONNECTION' => 'mysql',
                'DB_HOST' => $input['host'], 'DB_PORT' => $input['port'], 'DB_DATABASE' => $input['database'],
                'DB_USERNAME' => $input['username'], 'DB_PASSWORD' => $input['password'],
            ]);
            Installer::run($input);
        } catch (Throwable $e) {
            $this->error('Kurulum tamamlanamadı: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Kurulum tamamlandı.');
        $this->line('Mağaza: '.$input['url']);
        $this->line('Panel:  '.rtrim($input['url'], '/').'/panel/login');

        return self::SUCCESS;
    }
}
