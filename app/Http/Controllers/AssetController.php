<?php

namespace App\Http\Controllers;

use App\Enums\AssetType;
use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Http\Requests\AssetRequest;
use App\Models\Asset;
use App\Models\User;
use App\Services\AvailabilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'jenis' => ['nullable', Rule::enum(AssetType::class)],
            'cari' => ['nullable', 'string', 'max:100'],
        ]);

        return view('assets.index', [
            'type' => $data['jenis'] ?? null,
            'search' => $data['cari'] ?? null,
            'assets' => Asset::with('manager')
                ->when(! $request->user()->isAdmin(), fn ($q) => $q->active())
                ->when($data['jenis'] ?? null, fn ($q, $type) => $q->where('type', $type))
                ->when($data['cari'] ?? null, fn ($q, $term) => $q->whereAny(['name', 'code', 'location'], 'like', "%$term%"))
                ->orderByDesc('is_active')->orderBy('type')->orderBy('name')
                ->paginate(24)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Asset(['type' => AssetType::Room]));
    }

    public function store(AssetRequest $request): RedirectResponse
    {
        Asset::create($request->validated());

        return redirect()->route('assets.index')->with('success', 'Aset ditambahkan.');
    }

    public function edit(Asset $asset): View
    {
        return $this->form($asset);
    }

    public function update(AssetRequest $request, Asset $asset, AvailabilityService $availability): RedirectResponse
    {
        DB::transaction(function () use ($request, $asset, $availability) {
            // Kunci yang sama dengan pengajuan, supaya stok tidak turun saat ada yang sedang mengajukan.
            $locked = Asset::query()->lockForUpdate()->findOrFail($asset->id);
            $data = $request->validated();

            if ($data['type'] !== $locked->type->value && $locked->bookings()->exists()) {
                throw ValidationException::withMessages(['type' => 'Jenis tidak bisa diubah karena aset ini sudah punya riwayat pinjaman.']);
            }
            $lastEnd = $locked->bookings()->blocking()->max('ends_at');
            if ($lastEnd && $data['quantity'] < $locked->quantity) {
                $now = now();
                $out = (int) $locked->bookings()->where('status', BookingStatus::CheckedOut)->sum('quantity');
                $peak = max($out, $availability->peakUsage($locked, $now, $now->copy()->addMinute()->max($lastEnd)));
                if ($data['quantity'] < $peak) {
                    throw ValidationException::withMessages(['quantity' => "Sudah ada jadwal yang memakai $peak unit bersamaan."]);
                }
            }
            $locked->update($data);
        });

        return redirect()->route('assets.index')->with('success', 'Perubahan aset disimpan.');
    }

    private function form(Asset $asset): View
    {
        return view('assets.form', [
            'asset' => $asset,
            'managers' => User::where('is_active', true)->whereNot('role', UserRole::Employee)
                // Penanggung jawab lama tetap ditampilkan supaya tidak terhapus diam-diam saat disimpan.
                ->when($asset->manager_id, fn ($q, $id) => $q->orWhere('id', $id))
                ->orderBy('name')->get(),
        ]);
    }
}
