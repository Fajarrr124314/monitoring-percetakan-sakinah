<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\PriceTier;
use App\Models\Setting;
use App\Services\EscpRawPrinter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $priceTiers = PriceTier::orderBy('sort_order')->orderBy('id')->get();
        $customers = Customer::with('priceTier')
            ->withCount('orders')
            ->when($q !== '', fn ($qry) => $qry->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%"))
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        $businessName = Setting::current()->business_name;

        return view('customers.index', compact('customers', 'q', 'businessName', 'priceTiers'));
    }

    private function resolveTtdFlag(Request $request, Setting $settings): bool
    {
        $ttd = $request->query('ttd');
        if ($ttd !== null && $ttd !== '') {
            return in_array(strtolower((string) $ttd), ['1', 'true', 'yes', 'on'], true);
        }

        return (bool) ($settings->notaConfig()['show_digital_signatures'] ?? true);
    }

    public function suratJalan(Request $request, Customer $customer): View
    {
        $orders = $customer->orders()
            ->with('items')
            ->where('status', '!=', 'batal')
            ->latest('order_date')
            ->latest('id')
            ->limit(15)
            ->get();

        $settings = Setting::current();
        $contactPhone = trim((string) ($customer->phone ?: ($orders->first()?->contact_phone ?? '')));
        $withTtd = $this->resolveTtdFlag($request, $settings);
        $ttdQuery = ['ttd' => $withTtd ? '1' : '0'];

        return view('orders.surat-jalan', [
            'customer' => $customer,
            'orders' => $orders,
            'settings' => $settings,
            'logoDataUri' => $settings->logoPublicUrl(),
            'contactPhone' => $contactPhone,
            'sjNumber' => 'SJ-'.str_pad((string) $customer->id, 4, '0', STR_PAD_LEFT).'-'.now('Asia/Jakarta')->format('ymd'),
            'totalItemsCount' => $orders->sum(fn ($o) => $o->items->count()),
            'withTtd' => $withTtd,
            'rawEscpUrl' => route('customers.surat-jalan.raw-escp', array_merge(['customer' => $customer->id], $ttdQuery)),
            'rawPreviewUrl' => route('customers.surat-jalan.raw-preview', array_merge(['customer' => $customer->id], $ttdQuery)),
            'rawWindowsUrl' => route('customers.surat-jalan.raw-windows', array_merge(['customer' => $customer->id], $ttdQuery)),
        ]);
    }

    public function rawSuratJalanPreview(Request $request, Customer $customer, EscpRawPrinter $escp)
    {
        $orders = $customer->orders()
            ->with('items')
            ->where('status', '!=', 'batal')
            ->latest('order_date')
            ->latest('id')
            ->limit(15)
            ->get();

        $settings = Setting::current();
        $contactPhone = trim((string) ($customer->phone ?: ($orders->first()?->contact_phone ?? '')));
        $sjNo = 'SJ-'.str_pad((string) $customer->id, 4, '0', STR_PAD_LEFT).'-'.now('Asia/Jakarta')->format('ymd');
        $sender = auth()->user()?->name ?? 'Admin';
        $withTtd = $this->resolveTtdFlag($request, $settings);
        $ttdQuery = ['ttd' => $withTtd ? '1' : '0'];
        $res = $escp->formatSuratJalan($orders, $customer, $settings, $sjNo, $contactPhone, $sender, $withTtd);

        return view('orders.raw-preview', [
            'title' => 'Pratinjau RAW Surat Jalan — '.$sjNo,
            'subtitle' => ($customer->name ?? '-').' · ESC/P 10 CPI (80 Kolom)',
            'payload' => $res,
            'filename' => $sjNo,
            'rawEscpUrl' => route('customers.surat-jalan.raw-escp', array_merge(['customer' => $customer->id], $ttdQuery)),
            'rawWindowsUrl' => route('customers.surat-jalan.raw-windows', array_merge(['customer' => $customer->id], $ttdQuery)),
            'backUrl' => route('customers.surat-jalan', array_merge(['customer' => $customer->id], $ttdQuery)),
        ]);
    }

    public function rawSuratJalanEscp(Request $request, Customer $customer, EscpRawPrinter $escp): JsonResponse
    {
        $orders = $customer->orders()
            ->with('items')
            ->where('status', '!=', 'batal')
            ->latest('order_date')
            ->latest('id')
            ->limit(15)
            ->get();

        $settings = Setting::current();
        $contactPhone = trim((string) ($customer->phone ?: ($orders->first()?->contact_phone ?? '')));
        $sjNo = 'SJ-'.str_pad((string) $customer->id, 4, '0', STR_PAD_LEFT).'-'.now('Asia/Jakarta')->format('ymd');
        $sender = auth()->user()?->name ?? 'Admin';
        $withTtd = $this->resolveTtdFlag($request, $settings);
        $res = $escp->formatSuratJalan($orders, $customer, $settings, $sjNo, $contactPhone, $sender, $withTtd);

        return response()->json([
            'ok' => true,
            'filename' => $sjNo,
            'printer' => $res['printer'],
            'paper' => $res['paper'],
            'quality' => $res['quality'],
            'base64' => $res['base64'],
            'preview' => $res['preview'],
            'logo_preview' => $res['logo_preview'] ?? null,
        ]);
    }

    public function printSuratJalanWindows(Request $request, Customer $customer, EscpRawPrinter $escp): RedirectResponse
    {
        $orders = $customer->orders()
            ->with('items')
            ->where('status', '!=', 'batal')
            ->latest('order_date')
            ->latest('id')
            ->limit(15)
            ->get();

        $settings = Setting::current();
        $contactPhone = trim((string) ($customer->phone ?: ($orders->first()?->contact_phone ?? '')));
        $sjNo = 'SJ-'.str_pad((string) $customer->id, 4, '0', STR_PAD_LEFT).'-'.now('Asia/Jakarta')->format('ymd');
        $sender = auth()->user()?->name ?? 'Admin';
        $target = trim((string) $request->input('printer_name', $settings->notaConfig()['dotmatrix_printer_name'] ?? 'EPSON LX-310'));
        $withTtd = $this->resolveTtdFlag($request, $settings);
        $res = $escp->formatSuratJalan($orders, $customer, $settings, $sjNo, $contactPhone, $sender, $withTtd);
        $send = $escp->sendToWindowsShare($res['raw'], $target);

        return back()->with($send['ok'] ? 'success' : 'error', $send['message']);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'phone' => 'nullable|string|max:50',
            'price_tier_id' => 'nullable|integer|exists:price_tiers,id',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);

        $customer = Customer::create($data);
        ActivityLog::record('customer', 'create', "Menambahkan pelanggan {$customer->name}", $customer, $customer->name);

        return back()->with('success', 'Pelanggan berhasil ditambahkan.');
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'phone' => 'nullable|string|max:50',
            'price_tier_id' => 'nullable|integer|exists:price_tiers,id',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);

        $customer->update($data);
        ActivityLog::record('customer', 'update', "Memperbarui pelanggan {$customer->name}", $customer, $customer->name);

        return back()->with('success', 'Data pelanggan diperbarui.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        if ($customer->orders()->exists()) {
            return back()->with('error', 'Pelanggan masih memiliki order sehingga tidak bisa dihapus.');
        }
        $name = $customer->name;
        $customer->delete();
        ActivityLog::record('customer', 'delete', "Menghapus pelanggan {$name}", null, $name);

        return back()->with('success', 'Pelanggan dihapus.');
    }
}
