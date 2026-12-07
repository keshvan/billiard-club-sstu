<?php

namespace App\Livewire\BilliardTables;

use App\Enums\BookingStatus;
use App\Livewire\Concerns\AuthorizesAdmin;
use App\Models\BilliardTable;
use App\Models\Booking;
use Livewire\Component;

class BilliardTableShow extends Component
{
    use AuthorizesAdmin;

    public BilliardTable $billiardTable;

    public function mount(BilliardTable $billiardTable)
    {
        $this->billiardTable = $billiardTable->load(['hall', 'gameType']);
    }

    public function render()
    {
        $this->authorizeAdmin();

        $now = now();
        $bookings = Booking::query()->where('billiard_table_id', $this->billiardTable->id)
            ->where('status', BookingStatus::Confirmed)
            ->with('user')
            ->orderBy('starts_at');

        $current = (clone $bookings)->where('starts_at', '<=', $now)->where('ends_at', '>', $now)->first();
        $next = $bookings->where('starts_at', '>', $now)->first();

        return view('livewire.billiard-tables.billiard-table-show', compact('current', 'next'));
    }
}
