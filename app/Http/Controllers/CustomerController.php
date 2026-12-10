<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim($request->string('search')->toString());

        $customers = Customer::withCount('transactions')
            ->withSum('transactions', 'total_amount')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Customers/Index', [
            'customers' => $customers,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function show(Request $request, Customer $customer): Response
    {
        $user = $request->user();

        $transactions = $customer->transactions()
            ->with('user:id,name')
            ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'total_transactions' => $customer->transactions()->count(),
            'total_spent' => (int) $customer->transactions()
                ->where('status', '!=', 'refunded')
                ->sum('total_amount'),
        ];

        return Inertia::render('Customers/Show', [
            'customer' => $customer,
            'transactions' => $transactions,
            'stats' => $stats,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30', 'unique:customers,phone'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama pelanggan wajib diisi.',
            'phone.unique' => 'Nomor HP sudah terdaftar pada pelanggan lain.',
        ]);

        $customer = Customer::create([
            'name' => trim($validated['name']),
            'phone' => isset($validated['phone']) && trim($validated['phone']) !== '' ? trim($validated['phone']) : null,
            'address' => isset($validated['address']) && trim($validated['address']) !== '' ? trim($validated['address']) : null,
            'notes' => isset($validated['notes']) && trim($validated['notes']) !== '' ? trim($validated['notes']) : null,
        ]);

        ActivityLog::record(
            action: 'customer.created',
            description: "Menambahkan pelanggan {$customer->name}",
            userId: $request->user()->id,
            subject: $customer
        );

        return back()->with('success', "Pelanggan {$customer->name} berhasil ditambahkan.");
    }

    public function destroy(Request $request, Customer $customer): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Pemilik Toko yang dapat menghapus data pelanggan.');
        }

        $name = $customer->name;
        $customer->delete();

        ActivityLog::record(
            action: 'customer.deleted',
            description: "Menghapus pelanggan {$name}",
            userId: $request->user()->id
        );

        return redirect()->route('customers.index')
            ->with('success', "Pelanggan {$name} berhasil dihapus.");
    }
}
