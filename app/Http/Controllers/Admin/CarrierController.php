<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Carriers;
use App\Services\Cargo\CargoException;
use App\Services\Cargo\CargoTracker;
use App\Services\Cargo\Drivers\Demo;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

class CarrierController extends Controller
{
    public function index()
    {
        return view('admin.carriers.index', ['carriers' => Carriers::orderBy('name')->get(), 'drivers' => $this->drivers()]);
    }

    public function save(Request $request)
    {
        $carrier = $request->filled('id') ? Carriers::findOrFail($request->integer('id')) : new Carriers;
        $input = $request->validate([
            'name' => 'required|string|max:100',
            'tracking_url' => 'nullable|url:http,https|max:500',
            'legal_name' => 'nullable|string|max:200',
            'tax_no' => ['nullable', 'regex:/^\d{10,11}$/'],
            'driver' => ['nullable', Rule::in(array_keys($this->drivers()))],
            'credentials' => 'nullable|array',
            'credentials.*' => 'nullable|string|max:250',
        ], ['tax_no.regex' => 'Vergi numarası 10 veya 11 rakam olmalı.']);

        // Şifre alanları forma basılmaz; boş bırakılan şifre "değiştirme" demektir. Servis değişince eskisinin bilgileri silinir.
        $driver = $input['driver'] ?? null;
        $old = $carrier->driver === $driver ? $carrier->secrets : [];
        $credentials = [];
        foreach (config("cargo.drivers.$driver.fields", []) as $field => [, $secret]) {
            $value = trim((string) ($input['credentials'][$field] ?? ''));
            $credentials[$field] = $value === '' && $secret ? ($old[$field] ?? '') : $value;
        }

        $carrier->fill([
            'name' => $input['name'], 'tracking_url' => $input['tracking_url'] ?? null, 'legal_name' => $input['legal_name'] ?? null, 'tax_no' => $input['tax_no'] ?? null, 'driver' => $driver,
            'credentials' => array_filter($credentials, fn ($value) => $value !== '') ?: null, 'status' => $request->boolean('status'),
        ])->save();

        return back()->with('success_message', 'Kargo firması kaydedildi')->with('carrier', $carrier->id);
    }

    public function test(Request $request, CargoTracker $tracker, int $id)
    {
        $carrier = Carriers::findOrFail($id);
        $input = $request->validate(['tracking_no' => 'required|string|max:100']);

        try {
            $tracking = $tracker->test($carrier, trim($input['tracking_no']));
        } catch (Throwable $e) {
            if (! $e instanceof CargoException) {
                report($e);
            }

            return back()->with('error_message', $e instanceof CargoException ? $e->getMessage() : 'Firmanın yanıtı okunamadı.')->with('carrier', $id);
        }

        return back()->with('success_message', $tracking
            ? "$carrier->name bağlantısı çalışıyor. Durum: ".config("cargo.states.$tracking->state").', '.count($tracking->movements).' hareket geldi.'
            : "$carrier->name yanıt verdi ama bu numarayı bulamadı.")->with('carrier', $id);
    }

    private function drivers(): array
    {
        return array_filter(config('cargo.drivers'), fn ($key) => $key !== 'deneme' || Demo::allowed(), ARRAY_FILTER_USE_KEY);
    }
}
