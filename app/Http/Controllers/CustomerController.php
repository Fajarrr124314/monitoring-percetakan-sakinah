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

    public function suratJalan(Customer $customer): View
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

        return view('orders.surat-jalan', [
            'customer' => $customer,
            'orders' => $orders,
            'settings' => $settings,
            'logoDataUri' => $settings->logoDataUri(),
            'contactPhone' => $contactPhone,
            'sjNumber' => 'SJ-'.str_pad((string) $customer->id, 4, '0', STR_PAD_LEFT).'-'.now('Asia/Jakarta')->format('ymd'),
            'totalItemsCount' => $orders->sum(fn ($o) => $o->items->count()),
            'rawEscpUrl' => route('customers.surat-jalan.raw-escp', $customer),
            'rawPreviewUrl' => route('customers.surat-jalan.raw-preview', $customer),
            'rawWindowsUrl' => route('customers.surat-jalan.raw-windows', $customer),
        ]);
    }

    public function rawSuratJalanPreview(Customer $customer, EscpRawPrinter $escp)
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
        $res = $escp->formatSuratJalan($orders, $customer, $settings, $sjNo, $contactPhone, $sender);

        return view('orders.raw-preview', [
            'title' => 'Pratinjau RAW Surat Jalan — '.$sjNo,
            'subtitle' => ($customer->name ?? '-').' · ESC/P 10 CPI (80 Kolom)',
            'payload' => $res,
            'filename' => $sjNo,
            'rawEscpUrl' => route('customers.surat-jalan.raw-escp', $customer),
            'rawWindowsUrl' => route('customers.surat-jalan.raw-windows', $customer),
            'backUrl' => route('customers.surat-jalan', $customer),
        ]);
    }

    public function rawSuratJalanEscp(Customer $customer, EscpRawPrinter $escp): JsonResponse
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
        $res = $escp->formatSuratJalan($orders, $customer, $settings, $sjNo, $contactPhone, $sender);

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
        $res = $escp->formatSuratJalan($orders, $customer, $settings, $sjNo, $contactPhone, $sender);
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
