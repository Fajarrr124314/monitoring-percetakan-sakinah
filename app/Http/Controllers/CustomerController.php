<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\PriceTier;
use App\Models\Setting;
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
        ]);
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

        Customer::create($data);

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

        return back()->with('success', 'Data pelanggan diperbarui.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        if ($customer->orders()->exists()) {
            return back()->with('error', 'Pelanggan masih memiliki order sehingga tidak bisa dihapus.');
        }
        $customer->delete();

        return back()->with('success', 'Pelanggan dihapus.');
    }
}
