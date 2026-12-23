<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Invoices\InvoiceException;
use App\Services\Invoices\InvoiceService;
use App\Services\Notifier;
use App\Services\Payments\IyzicoGateway;
use App\Support\Settings;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/** Ayar sayfalarının tamamı config/store.php tanımlarından üretilir. */
class SettingsController extends Controller
{
    public function __construct(private Settings $settings) {}

    public function show(string $group)
    {
        abort_unless($definition = config("store.groups.$group"), 404);

        return view('admin.settings.index', ['key' => $group, 'group' => $definition]);
    }

    public function save(Request $request, string $group)
    {
        abort_unless($definition = config("store.groups.$group"), 404);

        $fields = array_merge(...array_values($definition['sections']));
        $rules = $labels = [];

        foreach ($fields as $key => $field) {
            $labels[$key] = $field['label'];
            $rules[$key] = $field['rules'] ?? match ($field['type']) {
                'bool' => 'nullable|boolean',
                'money' => 'nullable|numeric|min:0|max:9999999',
                'number' => 'nullable|integer',
                'email' => 'nullable|email|max:150',
                'url' => 'nullable|url:http,https|max:300',
                'color' => 'required|regex:/^#[0-9a-fA-F]{6}$/',
                'image' => 'nullable|'.Uploads::RULES,
                'select' => ['required', Rule::in(array_keys(Settings::options($field)))],
                'icon' => ['required', Rule::in(array_keys(config('store.icons')))],
                'textarea' => 'nullable|string|max:5000',
                'code' => 'nullable|string|max:20000',
                default => 'nullable|string|max:255',
            };

            if ($field['type'] === 'money' && is_string($request->input($key))) {
                $request->merge([$key => str_replace(',', '.', $request->input($key))]);
            }
            if ($field['type'] === 'password' && is_string($request->input($key))) {
                $request->merge([$key => trim($request->input($key))]);
            }
        }

        $input = $request->validate($rules, [], $labels);
        $values = [];

        foreach ($fields as $key => $field) {
            if ($field['type'] === 'image') {
                if ($file = $request->file($key)) {
                    Uploads::delete($this->settings->get($key));
                    $values[$key] = Uploads::store($file, 'site');
                } elseif ($request->boolean($key.'_remove')) {
                    Uploads::delete($this->settings->get($key));
                    $values[$key] = '';
                }
            } elseif ($field['type'] === 'bool') {
                $values[$key] = $request->boolean($key) ? '1' : '0';
            } elseif ($field['type'] === 'password') {
                // Kayıtlı değer forma basılmaz; boş bırakılan alan "değiştirme" demektir.
                if ($request->boolean($key.'_remove')) {
                    $values[$key] = '';
                } elseif (($input[$key] ?? '') !== '') {
                    $values[$key] = $input[$key];
                }
            } else {
                $values[$key] = $input[$key] ?? '';
            }
        }

        $this->settings->set($values);

        return back()->with('success_message', 'Ayarlar kaydedildi');
    }

    public function test(string $service, IyzicoGateway $iyzico)
    {
        if ($service === 'iyzico') {
            [$ok, $message] = $iyzico->test();
        } elseif ($service === 'eposta') {
            $to = Auth::guard('admin')->user()->email;
            $error = setting('smtp_host') ? Notifier::test($to) : 'Önce SMTP bilgilerini girip kaydedin.';
            [$ok, $message] = [$error === null, $error ?? "Deneme e-postası $to adresine gönderildi."];
        } elseif ($service === 'fatura') {
            try {
                $company = app(InvoiceService::class)->driver()->company(true);
                [$ok, $message] = [true, "Bağlantı çalışıyor. Faturalar şu firma adına kesilir: $company[name] ($company[tax_no])."];
            } catch (InvoiceException $e) {
                [$ok, $message] = [false, $e->getMessage()];
            }
        } else {
            abort(404);
        }

        return back()->with($ok ? 'success_message' : 'error_message', $message);
    }

    /** Metin düzenleyiciden eklenen görseller. */
    public function upload(Request $request)
    {
        $request->validate(['files' => 'required|array|max:10', 'files.*' => Uploads::RULES]);

        $files = array_map(fn ($file) => upload_url(Uploads::store($file, 'icerik')), array_values($request->file('files')));

        return ['success' => true, 'files' => $files];
    }
}
