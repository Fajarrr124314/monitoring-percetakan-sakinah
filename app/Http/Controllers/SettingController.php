<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use App\Services\NotaLayoutBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(NotaLayoutBuilder $notaBuilder): View
    {
        $settings = Setting::current();
        $notaConfig = $settings->notaConfig();
        $sampleOrder = Order::with(['customer', 'items'])->latest('id')->first();
        $previewPages = $sampleOrder ? $notaBuilder->build($sampleOrder, $settings, now('Asia/Jakarta')) : [];

        return view('settings.index', [
            'settings' => $settings,
            'notaConfig' => $notaConfig,
            'logoUrl' => $settings->logoPublicUrl(),
            'logoDataUri' => $settings->logoDataUri(),
            'sigLeftUrl' => $settings->signaturePublicUrl('left'),
            'sigRightUrl' => $settings->signaturePublicUrl('right'),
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
            'nota_letter_spacing' => 'nullable|numeric|min:-0.5|max:2',
            'nota_line_height' => 'nullable|numeric|min:1|max:1.8',
            'nota_default_orientation' => 'nullable|in:landscape,fanfold11,portrait',
            'nota_offset_x_pt' => 'nullable|integer|min:-45|max:45',
            'nota_offset_y_pt' => 'nullable|integer|min:-45|max:45',
            'nota_logo_offset_x_pt' => 'nullable|integer|min:-80|max:80',
            'nota_logo_offset_y_pt' => 'nullable|integer|min:-80|max:80',
            'nota_header_offset_x_pt' => 'nullable|integer|min:-80|max:80',
            'nota_header_offset_y_pt' => 'nullable|integer|min:-80|max:80',
            'nota_element_offsets' => 'nullable|string|max:2000',
            'nota_text_overrides' => 'nullable|string|max:4000',
            'nota_hidden_elements' => 'nullable|string|max:2000',
            'nota_custom_texts' => 'nullable|string|max:6000',
            'nota_doc_title' => 'nullable|string|max:40',
            'nota_signature_left' => 'nullable|string|max:40',
            'nota_signature_right' => 'nullable|string|max:40',
            'nota_signature_scale' => 'nullable|numeric|min:0.5|max:2.2',
            'nota_signature_offset_x_pt' => 'nullable|integer|min:-120|max:120',
            'nota_signature_offset_y_pt' => 'nullable|integer|min:-120|max:120',
            'dotmatrix_printer_name' => 'nullable|string|max:120',
            'dotmatrix_paper' => 'nullable|in:9.5x11,9.5x5.5',
            'dotmatrix_quality' => 'nullable|in:draft,nlq',
        ]);

        $decodedElemOffsets = json_decode((string) ($data['nota_element_offsets'] ?? '{}'), true);
        $cleanElemOffsets = [];
        if (is_array($decodedElemOffsets)) {
            foreach ($decodedElemOffsets as $gKey => $gVal) {
                if (is_string($gKey) && is_array($gVal) && Setting::isSafeCustomLayoutKey($gKey)) {
                    $cleanElemOffsets[$gKey] = [
                        'x' => max(-250, min(250, (int) ($gVal['x'] ?? 0))),
                        'y' => max(-250, min(250, (int) ($gVal['y'] ?? 0))),
                    ];
                }
            }
        }

        $decodedOverrides = json_decode((string) ($data['nota_text_overrides'] ?? '{}'), true);
        $cleanOverrides = [];
        if (is_array($decodedOverrides)) {
            foreach ($decodedOverrides as $oKey => $oVal) {
                if (is_string($oKey) && is_string($oVal)) {
                    $cleanOverrides[$oKey] = mb_substr($oVal, 0, 200);
                }
            }
        }

        $decodedHidden = json_decode((string) ($data['nota_hidden_elements'] ?? '[]'), true);
        $cleanHidden = [];
        if (is_array($decodedHidden)) {
            foreach ($decodedHidden as $hKey) {
                if (is_string($hKey) && $hKey !== '' && Setting::isSafeCustomLayoutKey($hKey)) {
                    $cleanHidden[] = $hKey;
                }
            }
        }

        $decodedCustomTexts = json_decode((string) ($data['nota_custom_texts'] ?? '[]'), true);
        $cleanCustomTexts = [];
        if (is_array($decodedCustomTexts)) {
            foreach ($decodedCustomTexts as $ct) {
                if (! is_array($ct) || empty($ct['id'])) {
                    continue;
                }
                $cleanCustomTexts[] = [
                    'id' => preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) $ct['id']),
                    'target' => ($ct['target'] ?? 'nota') === 'sj' ? 'sj' : 'nota',
                    'field' => (string) ($ct['field'] ?? 'custom'),
                    'text' => mb_substr((string) ($ct['text'] ?? ''), 0, 200),
                    'x' => max(0, min(650, (float) ($ct['x'] ?? 40))),
                    'y' => max(0, min(800, (float) ($ct['y'] ?? 40))),
                    'size' => max(6.0, min(18.0, (float) ($ct['size'] ?? 8.5))),
                    'bold' => (bool) ($ct['bold'] ?? false),
                ];
            }
        }

        $currentCfg = Setting::current()->notaConfig();

        $notaConfig = [
            'font_family' => $data['nota_font_family'] ?? 'sans',
            'font_scale' => (float) ($data['nota_font_scale'] ?? 1.0),
            'letter_spacing' => (float) ($data['nota_letter_spacing'] ?? 0.0),
            'line_height' => (float) ($data['nota_line_height'] ?? 1.25),
            'default_orientation' => $data['nota_default_orientation'] ?? 'landscape',
            'offset_x_pt' => (int) ($data['nota_offset_x_pt'] ?? 0),
            'offset_y_pt' => (int) ($data['nota_offset_y_pt'] ?? 0),
            'logo_offset_x_pt' => (int) ($data['nota_logo_offset_x_pt'] ?? 0),
            'logo_offset_y_pt' => (int) ($data['nota_logo_offset_y_pt'] ?? 0),
            'header_offset_x_pt' => (int) ($data['nota_header_offset_x_pt'] ?? 0),
            'header_offset_y_pt' => (int) ($data['nota_header_offset_y_pt'] ?? 0),
            'element_offsets' => $cleanElemOffsets,
            'text_overrides' => $cleanOverrides,
            'hidden_elements' => array_values(array_unique($cleanHidden)),
            'custom_texts' => $cleanCustomTexts,
            'show_header_kop' => $request->boolean('nota_show_header_kop'),
            'show_logo' => $request->boolean('nota_show_logo'),
            'show_tagline' => $request->boolean('nota_show_tagline'),
            'show_customer_address' => $request->boolean('nota_show_customer_address'),
            'show_terbilang' => $request->boolean('nota_show_terbilang'),
            'show_signatures' => $request->boolean('nota_show_signatures'),
            'show_digital_signatures' => $request->boolean('nota_show_digital_signatures'),
            'show_footer_notes' => $request->boolean('nota_show_footer_notes'),
            'doc_title' => trim((string) ($data['nota_doc_title'] ?? '')) ?: 'Invoice',
            'signature_left' => trim((string) ($data['nota_signature_left'] ?? '')) ?: 'Petugas',
            'signature_right' => trim((string) ($data['nota_signature_right'] ?? '')) ?: 'Penerima',
            'signature_left_path' => $currentCfg['signature_left_path'] ?? null,
            'signature_right_path' => $currentCfg['signature_right_path'] ?? null,
            'signature_scale' => (float) ($data['nota_signature_scale'] ?? ($currentCfg['signature_scale'] ?? 1.0)),
            'signature_offset_x_pt' => (int) ($data['nota_signature_offset_x_pt'] ?? ($currentCfg['signature_offset_x_pt'] ?? 0)),
            'signature_offset_y_pt' => (int) ($data['nota_signature_offset_y_pt'] ?? ($currentCfg['signature_offset_y_pt'] ?? 0)),
            'dotmatrix_printer_name' => trim((string) ($data['dotmatrix_printer_name'] ?? '')) ?: 'EPSON LX-310',
            'dotmatrix_paper' => ($data['dotmatrix_paper'] ?? '9.5x5.5') === '9.5x11' ? '9.5x11' : '9.5x5.5',
            'dotmatrix_quality' => ($data['dotmatrix_quality'] ?? 'nlq') === 'draft' ? 'draft' : 'nlq',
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
            'logo' => 'required|image|mimes:png,jpg,jpeg,webp|max:2048',
        ], [
            'logo.required' => 'Pilih file logo terlebih dahulu.',
            'logo.image' => 'File harus berupa gambar PNG, JPG, atau WEBP.',
            'logo.mimes' => 'Format file logo harus PNG, JPG/JPEG, atau WEBP.',
            'logo.max' => 'Ukuran file logo maksimal 2 MB.',
            'logo.uploaded' => 'Gagal mengupload file logo (pastikan ukuran tidak melebihi batas server).',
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

        $filename = $this->storeUploadedImage($file, $dir, 'logo-nota-'.time());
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

    public function uploadSignature(Request $request, string $side): RedirectResponse
    {
        $side = $side === 'right' ? 'right' : 'left';
        $label = $side === 'right' ? 'Penerima' : 'Petugas';

        $request->validate([
            'signature' => 'required|image|mimes:png,jpg,jpeg,webp|max:2048',
        ], [
            'signature.required' => "Pilih file TTD {$label} terlebih dahulu.",
            'signature.image' => 'File TTD harus berupa gambar PNG, JPG, atau WEBP.',
            'signature.mimes' => 'Format file TTD harus PNG, JPG/JPEG, atau WEBP.',
            'signature.max' => 'Ukuran file TTD maksimal 2 MB.',
            'signature.uploaded' => 'Gagal mengupload file TTD (pastikan ukuran tidak melebihi batas server).',
        ]);

        $file = $request->file('signature');
        $dir = public_path('uploads');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $settings = Setting::current();
        $cfg = $settings->notaConfig();
        $key = $side === 'right' ? 'signature_right_path' : 'signature_left_path';

        if (! empty($cfg[$key]) && is_file(public_path($cfg[$key]))) {
            @unlink(public_path($cfg[$key]));
        }

        $filename = $this->storeUploadedImage($file, $dir, "ttd-{$side}-".time());

        $cfg[$key] = 'uploads/'.$filename;
        $settings->update(['nota_config' => $cfg]);

        return back()->with('success', "TTD Digital {$label} berhasil diupload.");
    }

    /** Simpan gambar upload dan konversi WEBP ke PNG agar kompatibel di Browser, DomPDF, dan printer ESC/P. */
    private function storeUploadedImage(UploadedFile $file, string $dir, string $baseName): string
    {
        $ext = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'png');
        $mime = strtolower((string) $file->getMimeType());

        if (($ext === 'webp' || $mime === 'image/webp') && function_exists('imagecreatefromwebp') && function_exists('imagepng')) {
            $img = @imagecreatefromwebp($file->getRealPath());
            if ($img !== false) {
                imagealphablending($img, false);
                imagesavealpha($img, true);
                $pngName = $baseName.'.png';
                imagepng($img, $dir.DIRECTORY_SEPARATOR.$pngName);
                imagedestroy($img);

                return $pngName;
            }
        }

        $safeExt = in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true) ? $ext : 'png';
        $filename = $baseName.'.'.$safeExt;
        $file->move($dir, $filename);

        return $filename;
    }

    public function resetSignature(string $side): RedirectResponse
    {
        $side = $side === 'right' ? 'right' : 'left';
        $label = $side === 'right' ? 'Penerima' : 'Petugas';

        $settings = Setting::current();
        $cfg = $settings->notaConfig();
        $key = $side === 'right' ? 'signature_right_path' : 'signature_left_path';

        if (! empty($cfg[$key]) && is_file(public_path($cfg[$key]))) {
            @unlink(public_path($cfg[$key]));
        }

        $cfg[$key] = null;
        $settings->update(['nota_config' => $cfg]);

        return back()->with('success', "TTD Digital {$label} berhasil dihapus.");
    }
}
