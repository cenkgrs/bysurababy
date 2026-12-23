<?php

namespace App\Console\Commands;

use FilesystemIterator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ZipArchive;

class StorePackage extends Command
{
    protected $signature = 'store:package {--output= : Zip dosyasının yolu}';

    protected $description = 'Müşteriye teslim edilecek kurulum paketini (zip) hazırlar';

    /** Bu mağazaya ait veya yalnızca geliştirmede gereken dosyalar pakete girmez. */
    private const EXCLUDE = [
        '.git', '.github', '.gitignore', '.env', '.idea', '.vscode', 'node_modules', 'dist', 'tests', 'phpunit.xml', '.phpunit.cache', '.phpunit.result.cache',
        'package.json', 'package-lock.json', 'build-assets.js', 'public/scss', 'app/Console/Commands/SampleReviews.php', 'app/Console/Commands/SampleBrand.php', 'public/uploads/demo/marka', 'storage/app/installed',
    ];

    public function handle(): int
    {
        if (! class_exists(ZipArchive::class)) {
            $this->error('PHP zip eklentisi gerekli.');

            return self::FAILURE;
        }

        $output = $this->option('output') ?: base_path('dist/magaza-'.now()->format('Y-m-d').'.zip');
        File::ensureDirectoryExists(dirname($output));
        File::delete($output);

        $zip = new ZipArchive;
        if ($zip->open($output, ZipArchive::CREATE) !== true) {
            $this->error("Zip açılamadı: $output");

            return self::FAILURE;
        }

        $root = base_path();
        $files = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            fn ($file) => ! $this->excluded(str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1)), $file->isDir()),
        ), RecursiveIteratorIterator::SELF_FIRST);

        $count = 0;
        foreach ($files as $file) {
            $path = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
            if ($file->isDir()) {
                $zip->addEmptyDir($path);
            } else {
                $zip->addFile($file->getPathname(), $path);
                $count++;
            }
        }
        $zip->close();

        $this->info("$count dosya paketlendi: $output (".round(filesize($output) / 1048576, 1).' MB)');
        $this->line('Müşterinin sunucusuna açın ve tarayıcıdan /kurulum adresine gidin.');

        return self::SUCCESS;
    }

    private function excluded(string $path, bool $directory): bool
    {
        if (in_array($path, self::EXCLUDE) || str_ends_with($path, '.DS_Store') || preg_match('/^\.env\.(?!example$)/', $path)) {
            return true;
        }

        // Müşteri yüklemeleri, oturumlar, loglar ve önbellek: klasör kalır, içeriği gitmez.
        if (preg_match('#^public/uploads/[^/]+#', $path)) {
            return ! preg_match('#^public/uploads/(demo(/|$)|\.htaccess$|\.gitignore$)#', $path);
        }

        return ! $directory && preg_match('#^(storage|bootstrap/cache)/#', $path) && basename($path) !== '.gitignore';
    }
}
