<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Enums\BookingStatus;
use App\Models\Booking;

Schedule::call(fn () => Booking::query()->expiredPending(now())
    ->update(['status' => BookingStatus::Expired->value]))
    ->name('expire-pending-bookings')
    ->everyMinute();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
