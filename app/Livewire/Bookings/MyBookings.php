<?php

namespace App\Livewire\Bookings;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Livewire\Component;
use Livewire\WithPagination;

class MyBookings extends Component
{
    use WithPagination;

    public function cancel(int $bookingId): void
    {
        $now = now();
        $cancelled = Booking::query()
            ->where('user_id', auth()->id())
            ->whereKey($bookingId)
            ->cancellable($now)
            ->update([
                'status' => BookingStatus::Cancelled->value,
                'cancelled_at' => $now,
                'expires_at' => null,
            ]);

        if ($cancelled) {
            session()->flash('success', 'Бронирование отменено.');
            return;
        }

        session()->flash('error', 'Это бронирование больше нельзя отменить.');
    }

    public function render()
    {
        Booking::query()->where('user_id', auth()->id())->expiredPending(now())
            ->update(['status' => BookingStatus::Expired->value]);

        $bookings = Booking::query()
            ->where('user_id', auth()->id())
            ->with(['billiardTable.hall', 'billiardTable.gameType'])
            ->orderByDesc('starts_at')
            ->paginate(10);

        return view('livewire.bookings.my-bookings', compact('bookings'));
    }
}
