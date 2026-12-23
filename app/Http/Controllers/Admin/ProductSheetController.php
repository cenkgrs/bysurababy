<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MarketplaceListings;
use App\Services\Marketplaces\MarketplaceSync;
use App\Services\ProductSheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/** Excel ile ürün ekleme ve toplu güncelleme: yükle, önizle, onayla. */
class ProductSheetController extends Controller
{
    private const FILES = ['products' => 'urunler', 'stock' => 'stok-fiyat', 'template' => 'urun-sablonu'];

    public function index()
    {
        return view('admin.products.sheet');
    }

    public function download(ProductSheet $sheet, string $type)
    {
        abort_unless($name = self::FILES[$type] ?? null, 404);

        return response()->download($sheet->export($type), $name.($type === 'template' ? '' : '-'.now()->format('Y-m-d')).'.xlsx')->deleteFileAfterSend();
    }

    public function upload(Request $request, ProductSheet $sheet)
    {
        $request->validate(['file' => 'required|file|extensions:xlsx,csv|max:20480'], [
            'file.extensions' => 'Dosya .xlsx veya .csv olmalı. Eski .xls dosyasını Excel\'de "Farklı Kaydet" ile .xlsx yapın.',
        ], ['file' => 'Dosya']);

        $upload = $request->file('file');
        $token = Str::lower(Str::random(32));
        $path = "$token.".strtolower($upload->getClientOriginalExtension());
        $dir = $this->dir();
        $upload->move($dir, $path);

        try {
            $data = $sheet->parse("$dir/$path");
        } finally {
            File::delete("$dir/$path");
        }
        file_put_contents("$dir/$token.json", json_encode($data + ['name' => $upload->getClientOriginalName()], JSON_THROW_ON_ERROR));

        return redirect()->route('admin.products.sheet.preview', $token);
    }

    public function preview(ProductSheet $sheet, string $token)
    {
        if (! $data = $this->read($token)) {
            return redirect()->route('admin.products.sheet')->with('error_message', 'Bu yükleme artık geçerli değil. Dosyayı yeniden yükleyin.');
        }

        return view('admin.products.sheet-preview', ['token' => $token, 'name' => $data['name'], 'total' => count($data['rows'])] + $sheet->preview($data));
    }

    /** Uzun dosya tarayıcıdan parça parça çağrılarak işlenir; barındırmanın süre sınırına takılmaz. */
    public function apply(Request $request, ProductSheet $sheet, string $token)
    {
        $offset = $request->integer('offset');
        $lock = Cache::lock('urun-dosyasi', 120);
        if (! $lock->get()) {
            return response()->json(['message' => 'Başka bir dosya işleniyor. Biraz sonra yeniden deneyin.'], 409);
        }

        try {
            if (! $data = $this->read($token)) {
                return response()->json(['message' => 'Bu yükleme artık geçerli değil. Dosyayı yeniden yükleyin.'], 410);
            }
            $result = $sheet->apply($data, max(0, $offset));
            $result['finished'] = $result['next'] >= count($data['rows']);
            if ($result['finished']) {
                File::delete($this->dir()."/$token.json");
                MarketplaceSync::changed(MarketplaceListings::where('state', 'error')->pluck('product_id')->all());
            }

            return response()->json($result);
        } finally {
            $lock->release();
        }
    }

    private function read(string $token): ?array
    {
        $file = $this->dir()."/$token.json";

        return preg_match('/^[a-z0-9]{32}$/', $token) && is_file($file) ? json_decode(file_get_contents($file), true) : null;
    }

    private function dir(): string
    {
        $dir = storage_path('app/private/imports');
        File::ensureDirectoryExists($dir);
        foreach (File::files($dir) as $file) {
            if ($file->getMTime() < time() - 86400) {
                File::delete($file->getPathname());
            }
        }

        return $dir;
    }
}
