<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $settings = Setting::current();
        return view('settings.index', [
            'settings' => $settings,
            'logoUrl' => $settings->logoPublicUrl(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'business_name' => 'required|string|max:150',
            'address' => 'nullable|string|max:300',
            'phone' => 'nullable|string|max:60',
            'email' => 'nullable|string|max:120',
            'tagline' => 'nullable|string|max:180',
            'footer_note' => 'nullable|string|max:350',
            'thanks_note' => 'nullable|string|max:350',
            'order_prefix' => 'required|string|max:10',
            'default_tax_percent' => 'required|numeric|min:0|max:100',
        ]);

        Setting::current()->update($data);
        return back()->with('success', 'Pengaturan nota dan usaha berhasil disimpan.');
    }

    public function uploadLogo(Request $request): RedirectResponse
    {
        $request->validate([
            'logo' => 'required|image|mimes:png,jpg,jpeg|max:1024',
        ], [
            'logo.required' => 'Pilih file logo terlebih dahulu.',
            'logo.image' => 'File harus berupa gambar PNG atau JPG.',
            'logo.max' => 'Ukuran file logo maksimal 1 MB.',
        ]);

        $file = $request->file('logo');
        $dir = public_path('uploads');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $settings = Setting::current();
        if ($settings->logo_path && is_file(public_path($settings->logo_path))) {
            @unlink(public_path($settings->logo_path));
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = 'logo-nota-' . time() . '.' . $ext;
        $file->move($dir, $filename);

        $settings->update(['logo_path' => 'uploads/' . $filename]);
        return back()->with('success', 'Logo nota berhasil diperbarui.');
    }

    public function resetLogo(): RedirectResponse
    {
        $settings = Setting::current();
        if ($settings->logo_path && is_file(public_path($settings->logo_path))) {
            @unlink(public_path($settings->logo_path));
        }
        $settings->update(['logo_path' => null]);
        return back()->with('success', 'Logo nota dikembalikan ke logo bawaan Percetakan Sakinah.');
    }
}
