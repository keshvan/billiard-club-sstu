<?php

namespace App\Livewire\Bookings;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Http\Response;
use Livewire\Attributes\Locked;
use Livewire\Component;

class GuestBookingShow extends Component
{
    #[Locked]
    public string $bookingReference;

    public function mount(string $booking): void
    {
        $this->bookingReference = $booking;
    }

    public function render()
    {
        $booking = Booking::query()->guestAccessEnabled()
            ->where('reference_code', $this->bookingReference)
            ->with(['billiardTable.hall', 'billiardTable.gameType'])
            ->firstOrFail();

        $now = now();
        $linkExpiresAt = $booking->ends_at->copy()->addHours(24);
        abort_if($now->greaterThanOrEqualTo($linkExpiresAt), 404);

        $status = $booking->status;
        if ($status === BookingStatus::Pending
            && ($booking->starts_at <= $now || $booking->expires_at?->lessThanOrEqualTo($now))) {
            $status = BookingStatus::Expired;
        }

        return view('livewire.bookings.guest-booking-show', [
            'booking' => $booking,
            'status' => $status,
            'linkExpiryLabel' => $linkExpiresAt->format('d.m.Y в H:i'),
        ])->response(function (Response $response): void {
            $response->withHeaders([
                'Cache-Control' => 'private, no-store',
                'Referrer-Policy' => 'no-referrer',
                'X-Robots-Tag' => 'noindex, nofollow',
            ]);
        });
    }
}
