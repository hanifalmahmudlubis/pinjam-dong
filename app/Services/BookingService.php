<?php

namespace App\Services;

use App\Enums\AssetType;
use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\Booking;
use App\Models\User;
use App\Notifications\BookingUpdated;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya tempat pinjaman dibuat dan statusnya berubah.
 *
 * Hak akses diperiksa BookingPolicy; di sini hanya aturan jadwal dan status.
 */
class BookingService
{
    /** Kendaraan dan alat boleh diambil sedikit lebih awal dari jadwalnya. */
    private const EARLY_HANDOVER_MINUTES = 60;

    public function __construct(private AvailabilityService $availability) {}

    /** @param array<string, mixed> $data */
    public function submit(User $user, Asset $asset, array $data): Booking
    {
        return DB::transaction(function () use ($user, $asset, $data) {
            // Harus kueri pertama: pembacaan sesudah kunci ini pasti melihat data terbaru.
            $asset = Asset::query()->lockForUpdate()->findOrFail($asset->id);
            $from = CarbonImmutable::parse($data['starts_at']);
            $to = CarbonImmutable::parse($data['ends_at']);
            $quantity = $asset->type === AssetType::Tool ? (int) ($data['quantity'] ?? 1) : 1;

            $this->checkRules($asset, $from, $to, $quantity, $data);
            $this->checkSchedule($asset, $from, $to, $quantity);

            $booking = $asset->bookings()->create([
                'user_id' => $user->id,
                'purpose' => $data['purpose'],
                'notes' => $data['notes'] ?? null,
                'destination' => $asset->type === AssetType::Vehicle ? $data['destination'] : null,
                'attendees' => $asset->type === AssetType::Tool ? null : ($data['attendees'] ?? null),
                'quantity' => $quantity,
                'starts_at' => $from,
                'ends_at' => $to,
                'status' => $asset->requires_approval ? BookingStatus::Pending : BookingStatus::Approved,
            ]);
            $this->log($booking, $user);

            if ($asset->requires_approval) {
                Notification::send($this->approversFor($booking), new BookingUpdated(
                    $booking,
                    'Pengajuan baru menunggu keputusan',
                    "{$user->name} mengajukan {$asset->name}, {$booking->slotLabel()}.",
                ));
            }

            return $booking;
        });
    }

    public function approve(Booking $booking, User $actor, ?string $note = null): Booking
    {
        return $this->transition($booking, $actor, [BookingStatus::Pending], BookingStatus::Approved, $note, function (Booking $b) use ($actor, $note) {
            if ($b->starts_at->isPast()) {
                $this->refuse('status', 'Jam mulai sudah lewat, pengajuan ini tidak bisa disetujui lagi.');
            }
            $b->fill(['decided_by' => $actor->id, 'decided_at' => now(), 'decision_note' => $note]);
            $this->notifyRequester($b, 'Pengajuanmu disetujui');
        });
    }

    public function reject(Booking $booking, User $actor, string $note): Booking
    {
        return $this->transition($booking, $actor, [BookingStatus::Pending], BookingStatus::Rejected, $note, function (Booking $b) use ($actor, $note) {
            $b->fill(['decided_by' => $actor->id, 'decided_at' => now(), 'decision_note' => $note]);
            $this->notifyRequester($b, 'Pengajuanmu ditolak', "Alasan: $note");
        });
    }

    public function cancel(Booking $booking, User $actor, ?string $note = null): Booking
    {
        return $this->transition($booking, $actor, [BookingStatus::Pending, BookingStatus::Approved], BookingStatus::Cancelled, $note, function (Booking $b) use ($actor, $note) {
            if ($b->user_id !== $actor->id) {
                $this->notifyRequester($b, 'Pinjamanmu dibatalkan admin', $note ? "Alasan: $note" : '');
            }
        });
    }

    public function checkOut(Booking $booking, User $actor, ?string $note = null): Booking
    {
        return DB::transaction(function () use ($booking, $actor, $note) {
            $asset = Asset::query()->lockForUpdate()->findOrFail($booking->asset_id);

            return $this->transition($booking, $actor, [BookingStatus::Approved], BookingStatus::CheckedOut, $note, function (Booking $b) use ($asset) {
                if (! $asset->type->needsHandover()) {
                    $this->refuse('status', 'Ruang tidak perlu diserahkan.');
                }
                if (now()->lt($b->starts_at->copy()->subMinutes(self::EARLY_HANDOVER_MINUTES))) {
                    $this->refuse('status', 'Penyerahan paling cepat 1 jam sebelum jam mulai.');
                }
                if ($b->ends_at->isPast()) {
                    $this->refuse('status', 'Jam selesai sudah lewat, buat pengajuan baru.');
                }
                $out = (int) $asset->bookings()->where('status', BookingStatus::CheckedOut)->sum('quantity');
                if ($out + $b->quantity > $asset->quantity) {
                    $this->refuse('status', 'Unitnya belum dikembalikan peminjam sebelumnya. Terima dulu pengembaliannya.');
                }
                // Diambil lebih awal: sela sebelum jadwalnya juga harus kosong dari pinjaman orang lain.
                if ($b->starts_at->isFuture() && $this->availability->available($asset, now(), $b->starts_at, except: $b) < $b->quantity) {
                    $this->refuse('status', 'Unitnya masih dijadwalkan untuk peminjam lain sampai jam mulai. Serahkan setelah itu.');
                }
                $b->checked_out_at = now();
            });
        });
    }

    public function receive(Booking $booking, User $actor, ?string $note = null): Booking
    {
        return $this->transition($booking, $actor, [BookingStatus::CheckedOut], BookingStatus::Completed, $note, function (Booking $b) {
            $b->returned_at = now();
        });
    }

    /** Menutup pinjaman yang lewat waktu dan mengingatkan keterlambatan. Dijalankan penjadwal. */
    public function sweep(): void
    {
        $now = now();

        Booking::where('status', BookingStatus::Pending)->where('starts_at', '<=', $now)
            ->eachById(fn (Booking $b) => $this->tryClose($b, BookingStatus::Pending, BookingStatus::Expired, 'Belum diputuskan sampai jam mulai'));

        Booking::with('asset')->where('status', BookingStatus::Approved)->where('ends_at', '<=', $now)
            ->eachById(fn (Booking $b) => $b->asset->type->needsHandover()
                ? $this->tryClose($b, BookingStatus::Approved, BookingStatus::Expired, 'Tidak diambil sampai jam selesai')
                : $this->tryClose($b, BookingStatus::Approved, BookingStatus::Completed));

        Booking::with(['asset', 'user'])->where('status', BookingStatus::CheckedOut)->where('ends_at', '<', $now)->whereNull('overdue_notified_at')
            ->eachById(function (Booking $b) use ($now) {
                // Pembaruan bersyarat: bila dua sapuan berjalan bersamaan, hanya satu yang mengirim.
                $claimed = Booking::whereKey($b->id)->whereNull('overdue_notified_at')
                    ->where('status', BookingStatus::CheckedOut)->update(['overdue_notified_at' => $now]);
                if ($claimed) {
                    Notification::send($this->approversFor($b)->push($b->user)->unique('id'), new BookingUpdated(
                        $b,
                        "{$b->asset->name} belum dikembalikan",
                        "Seharusnya kembali {$b->ends_at->translatedFormat('j M, H.i')}. Peminjam: {$b->user->name}.",
                    ));
                }
            });
    }

    private function tryClose(Booking $booking, BookingStatus $from, BookingStatus $to, ?string $note = null): void
    {
        try {
            $this->transition($booking, null, [$from], $to, $note, function (Booking $b) use ($to, $note) {
                if ($to === BookingStatus::Expired) {
                    $this->notifyRequester($b, 'Pinjamanmu kedaluwarsa', "$note.");
                }
            });
        } catch (ValidationException) {
            // Statusnya sudah diubah orang lain di antara kueri dan kunci; tidak ada yang perlu ditutup.
        }
    }

    /**
     * @param  list<BookingStatus>  $allowed
     * @param  callable(Booking): void  $apply
     */
    private function transition(Booking $booking, ?User $actor, array $allowed, BookingStatus $to, ?string $note, callable $apply): Booking
    {
        return DB::transaction(function () use ($booking, $actor, $allowed, $to, $note, $apply) {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! in_array($locked->status, $allowed, true)) {
                $this->refuse('status', "Pinjaman ini sudah berstatus \"{$locked->status->label()}\". Muat ulang halaman untuk melihat data terbaru.");
            }
            $apply($locked);
            $locked->status = $to;
            $locked->save();
            $this->log($locked, $actor, $note);

            return $locked;
        });
    }

    /** @param array<string, mixed> $data */
    private function checkRules(Asset $asset, CarbonImmutable $from, CarbonImmutable $to, int $quantity, array $data): void
    {
        if (! $asset->is_active) {
            $this->refuse('asset_id', 'Aset ini sedang tidak bisa dipinjam.');
        }
        if ($from->lt(now()->startOfMinute())) {
            $this->refuse('starts_at', 'Jam mulai sudah lewat.');
        }
        $maxDays = config('pinjam.max_advance_days');
        if ($from->gt(now()->addDays($maxDays))) {
            $this->refuse('starts_at', "Pengajuan paling jauh $maxDays hari ke depan.");
        }
        $minMinutes = config('pinjam.min_duration_minutes');
        if ($to->lt($from->addMinutes($minMinutes))) {
            $this->refuse('ends_at', "Jam selesai harus paling sedikit $minMinutes menit setelah jam mulai.");
        }
        if ($asset->max_duration_hours && $to->gt($from->addHours($asset->max_duration_hours))) {
            $this->refuse('ends_at', "{$asset->name} paling lama dipinjam {$asset->max_duration_hours} jam.");
        }
        $maxDuration = config('pinjam.max_duration_days');
        if ($to->gt($from->addDays($maxDuration))) {
            $this->refuse('ends_at', "Satu pinjaman paling lama $maxDuration hari.");
        }
        if ($quantity < 1) {
            $this->refuse('quantity', 'Jumlah paling sedikit 1 unit.');
        }
        if ($asset->type !== AssetType::Tool && $asset->capacity && ($data['attendees'] ?? 0) > $asset->capacity) {
            $this->refuse('attendees', "Kapasitas {$asset->name} hanya {$asset->capacity} orang.");
        }
        if ($asset->type === AssetType::Vehicle && blank($data['destination'] ?? null)) {
            $this->refuse('destination', 'Isi tujuan perjalanan.');
        }
    }

    private function checkSchedule(Asset $asset, CarbonImmutable $from, CarbonImmutable $to, int $quantity): void
    {
        $available = $this->availability->available($asset, $from, $to);

        if ($quantity <= $available) {
            return;
        }
        if ($asset->quantity > 1) {
            $this->refuse('quantity', $available > 0
                ? "Hanya tersisa $available unit pada waktu itu."
                : 'Semua unit sudah dipinjam pada waktu itu.');
        }
        $conflict = $this->availability->conflicts($asset, $from, $to)->first();
        if ($conflict->isOverdue()) {
            $this->refuse('starts_at', "{$asset->name} belum dikembalikan peminjam sebelumnya. Pilih waktu lain atau hubungi penanggung jawabnya.");
        }
        $buffer = $asset->buffer_minutes ? " (ditambah jeda {$asset->buffer_minutes} menit)" : '';
        $this->refuse('starts_at', "{$asset->name} sudah dipakai {$conflict->slotLabel()}$buffer. Pilih waktu lain.");
    }

    /** @return Collection<int, User> */
    private function approversFor(Booking $booking): Collection
    {
        $candidates = User::where('is_active', true)->whereKeyNot($booking->user_id);

        $approvers = $booking->asset->manager_id
            ? (clone $candidates)->whereKey($booking->asset->manager_id)->whereNot('role', UserRole::Employee)->get()
            : (clone $candidates)->where('role', UserRole::Approver)->get();

        return $approvers->isNotEmpty()
            ? $approvers
            : $candidates->where('role', UserRole::Admin)->get();
    }

    private function notifyRequester(Booking $booking, string $title, string $detail = ''): void
    {
        $booking->user->notify(new BookingUpdated(
            $booking, $title, trim("{$booking->asset->name}, {$booking->slotLabel()}. $detail"),
        ));
    }

    private function log(Booking $booking, ?User $actor, ?string $note = null): void
    {
        $booking->logs()->create(['user_id' => $actor?->id, 'status' => $booking->status, 'note' => $note]);
    }

    private function refuse(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
