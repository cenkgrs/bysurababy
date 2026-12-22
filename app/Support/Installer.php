<?php

namespace App\Support;

use App\Models\Admin;
use Database\Seeders\ContentSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Kurulum adımları; hem /kurulum sihirbazı hem `php artisan store:install` kullanır. */
class Installer
{
    private static ?bool $installed = null;

    public static function marker(): string
    {
        return storage_path('app/installed');
    }

    public static function installed(): bool
    {
        return self::$installed ??= is_file(self::marker()) || app()->runningUnitTests();
    }

    /** @return array<string,bool> */
    public static function requirements(): array
    {
        $checks = ['PHP 8.2 veya üzeri' => PHP_VERSION_ID >= 80200];

        foreach (['pdo_mysql', 'mbstring', 'openssl', 'curl', 'fileinfo', 'gd', 'dom'] as $extension) {
            $checks["PHP eklentisi: $extension"] = extension_loaded($extension);
        }

        foreach (['storage', 'bootstrap/cache', 'public/uploads'] as $dir) {
            $checks["Yazılabilir klasör: $dir"] = is_writable(base_path($dir));
        }

        $checks['Yazılabilir dosya: .env'] = is_writable(is_file(base_path('.env')) ? base_path('.env') : base_path());

        return $checks;
    }

    /** Bağlantıyı bu istek için ayarlar ve sınar. */
    public static function connect(array $db): void
    {
        config(['database.default' => 'mysql', 'database.connections.mysql' => array_merge(config('database.connections.mysql'), [
            'url' => null, 'host' => $db['host'], 'port' => $db['port'], 'database' => $db['database'],
            'username' => $db['username'], 'password' => (string) ($db['password'] ?? ''),
        ])]);
        DB::purge('mysql');
        DB::connection()->getPdo();
    }

    /** @param array{store_name:string,admin_name:string,admin_email:string,admin_password:string,demo?:bool} $data */
    public static function run(array $data): void
    {
        if (is_file(self::marker())) {
            throw new RuntimeException('Mağaza zaten kurulu.');
        }

        Artisan::call('migrate', ['--force' => true]);

        // Seeder ve ayarlar kurulu mağaza varsayar.
        self::$installed = true;

        DB::transaction(function () use ($data) {
            app(Settings::class)->set(['store_name' => $data['store_name'], 'contact_email' => $data['admin_email']]);
            app(ContentSeeder::class)->run();

            if ($data['demo'] ?? false) {
                app(DemoSeeder::class)->run();
            }

            Admin::updateOrCreate(['email' => $data['admin_email']], ['name' => $data['admin_name'], 'password' => $data['admin_password']]);
        });

        file_put_contents(self::marker(), now()->toIso8601String());
    }

    /** .env içindeki değerleri günceller, olmayanı ekler. */
    public static function writeEnv(array $values): void
    {
        $path = base_path('.env');
        $env = is_file($path) ? file_get_contents($path) : file_get_contents(base_path('.env.example'));

        foreach ($values as $key => $value) {
            $value = (string) $value;
            if (preg_match('/[\r\n]/', $value)) {
                throw new RuntimeException("$key satır sonu içeremez.");
            }
            // Boşluk, # ve $ gibi karakterler tırnak içinde güvenle saklanır.
            $line = $key.'='.(preg_match('/^[\w.:\/\-]*$/', $value) ? $value : '"'.addcslashes($value, '"\\$').'"');
            $env = preg_match("/^$key=.*$/m", $env)
                ? preg_replace_callback("/^$key=.*$/m", fn () => $line, $env)
                : rtrim($env)."\n$line\n";
        }

        if (file_put_contents($path, $env, LOCK_EX) === false) {
            throw new RuntimeException('.env dosyası yazılamadı.');
        }
    }
}
