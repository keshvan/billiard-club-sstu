<?php

namespace App\Livewire\Bookings;

use App\Enums\AttendanceStatus;
use App\Enums\BookingStatus;
use App\Livewire\Concerns\AuthorizesAdmin;
use App\Models\Booking;
use App\Models\BilliardTable;
use App\Models\Hall;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Livewire\WithPagination;

class BookingIndex extends Component
{
    use WithPagination;
    use AuthorizesAdmin;

    public string $status = '';

    public string $visitDate = '';

    public string $bookingCode = '';

    public string $hallId = '';

    public function updatedBookingCode(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedVisitDate(): void
    {
        $this->resetPage();
    }

    public function updatedHallId(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('bookingCode', 'visitDate', 'status', 'hallId');
        $this->resetPage();
    }

    public function showToday(): void
    {
        $this->visitDate = today()->toDateString();
        $this->status = '';
        $this->bookingCode = '';
        $this->resetPage();
    }

    public function markAttendance(int $bookingId, string $status): void
    {
        $this->authorizeAdmin();
        $attendance = AttendanceStatus::tryFrom($status);
        abort_unless(in_array($attendance, [AttendanceStatus::Arrived, AttendanceStatus::NoShow], true), 422);

        $now = now();
        $marked = Booking::query()->whereKey($bookingId)
            ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::Completed])
            ->where('attendance_status', '!=', $attendance)
            ->when(
                $attendance === AttendanceStatus::NoShow,
                fn ($query) => $query->where('starts_at', '<=', $now),
                fn ($query) => $query->where('starts_at', '<', $now->startOfDay()->addDay()),
            )
            ->update([
                'attendance_status' => $attendance->value,
                'checked_in_at' => $attendance === AttendanceStatus::Arrived ? $now : null,
                'attendance_marked_by' => auth()->id(),
            ]);

        if ($marked) {
            session()->flash('success', 'Отметка о посещении сохранена.');
            return;
        }

        session()->flash('error', 'Для этой брони сейчас нельзя поставить выбранную отметку.');
    }

    public function approve(Booking $booking): void
    {
        $this->authorizeAdmin();

        $result = DB::transaction(function () use ($booking): string {
            $table = BilliardTable::query()
                ->whereKey($booking->billiard_table_id)
                ->lockForUpdate()
                ->firstOrFail();

            $now = now();
            Booking::query()->where('billiard_table_id', $table->id)->expiredPending($now)
                ->update(['status' => BookingStatus::Expired->value]);

            $booking = Booking::query()
                ->whereKey($booking->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($booking->status === BookingStatus::Expired) {
                return 'expired';
            }

            if ($booking->status !== BookingStatus::Pending) {
                return 'not_pending';
            }

            if (!$table->is_active) {
                return 'unavailable';
            }

            $hasConflict = Booking::query()
                ->where('billiard_table_id', $booking->billiard_table_id)
                ->where('id', '!=', $booking->id)
                ->overlapping($booking->starts_at, $booking->ends_at)
                ->exists();

            if ($hasConflict) {
                return 'conflict';
            }

            $booking->status = BookingStatus::Confirmed;
            $booking->confirmed_at = $now;
            $booking->expires_at = null;
            $booking->save();

            return 'approved';
        }, attempts: 3);

        match ($result) {
            'approved' => session()->flash('success', 'Бронирование подтверждено.'),
            'conflict' => session()->flash('error', 'Нельзя подтвердить бронь: это время уже занято.'),
            'expired' => session()->flash('error', 'Срок подтверждения бронирования истёк.'),
            'unavailable' => session()->flash('error', 'Нельзя подтвердить бронь: стол отключён.'),
            default => session()->flash('error', 'Можно подтвердить только ожидающую бронь.'),
        };
    }

    public function reject(Booking $booking): void
    {
        $this->authorizeAdmin();

        $rejected = DB::transaction(function () use ($booking): bool {
            Booking::query()->whereKey($booking->getKey())->expiredPending(now())
                ->update(['status' => BookingStatus::Expired->value]);

            $booking = Booking::query()
                ->whereKey($booking->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($booking->status !== BookingStatus::Pending) {
                return false;
            }

            $booking->status = BookingStatus::Rejected;
            $booking->expires_at = null;
            $booking->save();

            return true;
        });

        if ($rejected) {
            session()->flash('success', 'Бронирование отклонено.');
            return;
        }

        session()->flash('error', 'Можно отклонить только ожидающую бронь.');
    }

    public function revokeGuestLink(int $bookingId): void
    {
        $this->authorizeAdmin();

        $now = now();
        $revoked = Booking::query()->whereKey($bookingId)->guestAccessEnabled()
            ->where('ends_at', '>', $now->copy()->subHours(24))
            ->update(['guest_access_revoked_at' => $now]);

        if ($revoked) {
            session()->flash('success', 'Гостевая ссылка отозвана.');
            return;
        }

        session()->flash('error', 'У этой брони нет гостевой ссылки для отзыва.');
    }

    public function render()
    {
        Booking::query()->expiredPending(now())->update(['status' => BookingStatus::Expired->value]);

        $hasDate = $this->visitDate !== ''
            && Validator::make(['date' => $this->visitDate], ['date' => 'date_format:Y-m-d'])->passes();
        $day = $hasDate ? Date::createFromFormat('!Y-m-d', $this->visitDate) : today();

        $attendanceCounts = Booking::query()->startingOn($day)
            ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::Completed])
            ->groupBy('attendance_status')
            ->selectRaw('attendance_status, COUNT(*) as total')
            ->toBase()->pluck('total', 'attendance_status');
        $arrived = (int) $attendanceCounts->get(AttendanceStatus::Arrived->value, 0);
        $noShow = (int) $attendanceCounts->get(AttendanceStatus::NoShow->value, 0);
        $unmarked = (int) $attendanceCounts->get(AttendanceStatus::Unmarked->value, 0);

        $code = strtoupper(trim($this->bookingCode));
        $searchingByCode = $code !== '';
        $halls = Hall::query()->orderBy('name')->get(['id', 'name']);
        $query = Booking::with(['user', 'billiardTable.hall', 'billiardTable.gameType'])
            ->when($this->hallId !== '', fn ($query) => $query->whereHas('billiardTable', fn ($tables) => $tables
                ->withTrashed()
                ->where('hall_id', filter_var($this->hallId, FILTER_VALIDATE_INT) ?: 0)));
        if ($searchingByCode) {
            $suffix = str_starts_with($code, 'BC-') ? substr($code, 3) : $code;
            if (!preg_match('/\A[A-Z0-9]{1,10}\z/', $suffix)) {
                $query->whereRaw('1 = 0');
            } elseif (strlen($suffix) === 10) {
                $query->where('reference_code', 'BC-'.$suffix);
            } else {
                $query->where('reference_code', 'like', '%'.$suffix);
            }
        } else {
            $query->when($this->status, fn ($q) => $q->where('status', $this->status))
                ->when($hasDate, fn ($q) => $q->startingOn($day));
        }

        $bookings = $query
            ->orderBy($hasDate ? 'starts_at' : 'created_at')
            ->orderBy('id')
            ->paginate(10);

        return view('livewire.bookings.booking-index', compact('bookings', 'halls', 'day', 'arrived', 'noShow', 'unmarked', 'searchingByCode'));
    }
}
