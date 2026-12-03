<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use App\Services\NotaLayoutBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(NotaLayoutBuilder $notaBuilder): View
    {
        $settings = Setting::current();
        $sampleOrder = Order::with(['customer', 'items'])->latest('id')->first();
        $previewPages = $sampleOrder ? $notaBuilder->build($sampleOrder, $settings, now('Asia/Jakarta')) : [];

        return view('settings.index', [
            'settings' => $settings,
            'notaConfig' => $settings->notaConfig(),
            'logoUrl' => $settings->logoPublicUrl(),
            'logoDataUri' => $settings->logoDataUri(),
            'previewPages' => $previewPages,
            'sampleOrder' => $sampleOrder,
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
            'nota_font_family' => 'nullable|in:courier,sans,serif',
            'nota_font_scale' => 'nullable|numeric|min:0.8|max:1.25',
            'nota_letter_spacing' => 'nullable|numeric|min:0|max:2',
            'nota_line_height' => 'nullable|numeric|min:1|max:1.8',
            'nota_default_orientation' => 'nullable|in:landscape,portrait',
            'nota_offset_x_pt' => 'nullable|integer|min:-45|max:45',
            'nota_offset_y_pt' => 'nullable|integer|min:-45|max:45',
            'nota_doc_title' => 'nullable|string|max:40',
            'nota_signature_left' => 'nullable|string|max:40',
            'nota_signature_right' => 'nullable|string|max:40',
        ]);

        $notaConfig = [
            'font_family' => $data['nota_font_family'] ?? 'courier',
            'font_scale' => (float) ($data['nota_font_scale'] ?? 1.0),
            'letter_spacing' => (float) ($data['nota_letter_spacing'] ?? 0.35),
            'line_height' => (float) ($data['nota_line_height'] ?? 1.3),
            'default_orientation' => $data['nota_default_orientation'] ?? 'landscape',
            'offset_x_pt' => (int) ($data['nota_offset_x_pt'] ?? 0),
            'offset_y_pt' => (int) ($data['nota_offset_y_pt'] ?? 0),
            'show_header_kop' => $request->boolean('nota_show_header_kop'),
            'show_logo' => $request->boolean('nota_show_logo'),
            'show_tagline' => $request->boolean('nota_show_tagline'),
            'show_customer_address' => $request->boolean('nota_show_customer_address'),
            'show_terbilang' => $request->boolean('nota_show_terbilang'),
            'show_signatures' => $request->boolean('nota_show_signatures'),
            'show_footer_notes' => $request->boolean('nota_show_footer_notes'),
            'doc_title' => trim((string) ($data['nota_doc_title'] ?? '')) ?: 'Faktur',
            'signature_left' => trim((string) ($data['nota_signature_left'] ?? '')) ?: 'Petugas',
            'signature_right' => trim((string) ($data['nota_signature_right'] ?? '')) ?: 'Penerima',
        ];

        Setting::current()->update([
            'business_name' => $data['business_name'],
            'address' => $data['address'] ?? '',
            'phone' => $data['phone'] ?? '',
            'email' => $data['email'] ?? '',
            'tagline' => $data['tagline'] ?? '',
            'footer_note' => $data['footer_note'] ?? '',
            'thanks_note' => $data['thanks_note'] ?? '',
            'order_prefix' => $data['order_prefix'],
            'default_tax_percent' => $data['default_tax_percent'],
            'nota_config' => $notaConfig,
        ]);

        return back()->with('success', 'Pengaturan nota, tata letak, dan font cetak berhasil disimpan.');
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
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $settings = Setting::current();
        if ($settings->logo_path && is_file(public_path($settings->logo_path))) {
            @unlink(public_path($settings->logo_path));
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = 'logo-nota-'.time().'.'.$ext;
        $file->move($dir, $filename);

        $settings->update(['logo_path' => 'uploads/'.$filename]);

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
