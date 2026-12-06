<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCashierRequest;
use App\Http\Requests\Admin\UpdateCashierRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CashierController extends Controller
{
    public function index(): View
    {
        $cashiers = User::query()
            ->select(['id', 'name', 'username', 'role', 'is_active', 'created_at'])
            ->where('role', 'kasir')
            ->orderBy('name')
            ->paginate(20);

        return view('admin.cashiers.index', [
            'cashiers' => $cashiers,
        ]);
    }

    public function create(): View
    {
        return view('admin.cashiers.create');
    }

    public function store(StoreCashierRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $cashier = new User();
        $cashier->role = 'kasir';
        $cashier->name = $validated['name'];
        $cashier->username = $validated['username'];
        $cashier->password = $validated['password'];
        $cashier->is_active = $request->boolean('is_active', true);
        $cashier->save();

        return redirect()
            ->route('admin.cashiers.index')
            ->with('status', 'Akun kasir ' . $cashier->name . ' berhasil ditambahkan.');
    }

    public function edit(int $cashier): View
    {
        $cashierModel = $this->findCashierOrFail($cashier);

        return view('admin.cashiers.edit', [
            'cashier' => $cashierModel,
        ]);
    }

    public function update(UpdateCashierRequest $request, int $cashier): RedirectResponse
    {
        $cashierModel = $this->findCashierOrFail($cashier);
        $validated = $request->validated();

        $cashierModel->name = $validated['name'];
        $cashierModel->username = $validated['username'];
        $cashierModel->is_active = $request->boolean('is_active');

        if (! empty($validated['password'])) {
            $cashierModel->password = $validated['password'];
        }

        $cashierModel->save();

        return redirect()
            ->route('admin.cashiers.index')
            ->with('status', 'Data kasir ' . $cashierModel->name . ' berhasil diperbarui.');
    }

    public function toggleStatus(int $cashier): RedirectResponse
    {
        $cashierModel = $this->findCashierOrFail($cashier);

        $cashierModel->is_active = ! $cashierModel->is_active;
        $cashierModel->save();

        $message = $cashierModel->is_active
            ? 'Akun kasir ' . $cashierModel->name . ' diaktifkan.'
            : 'Akun kasir ' . $cashierModel->name . ' dinonaktifkan.';

        return redirect()
            ->route('admin.cashiers.index')
            ->with('status', $message);
    }

    private function findCashierOrFail(int $id): User
    {
        return User::query()
            ->where('role', 'kasir')
            ->findOrFail($id);
    }
}
