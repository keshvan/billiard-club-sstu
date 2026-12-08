<?php

use App\Livewire\BilliardTables\BilliardTableIndex;
use App\Livewire\BilliardTables\BilliardTableShow;
use App\Livewire\Bookings\BookingIndex;
use App\Livewire\Bookings\GuestBookingShow;
use App\Livewire\Bookings\MyBookings;
use App\Livewire\Forms\BookingForm;
use App\Livewire\Halls\HallIndex;
use App\Livewire\Halls\HallShow;
use App\Livewire\Tariffs\TariffIndex;
use App\Models\Tariff;
use App\Livewire\Map\MapViewer;
use App\Livewire\Bar\BarIndex;
use App\Livewire\Halls\HallEditor;
use Illuminate\Support\Facades\Route;
use App\Livewire\Bar\BarItemIndex;

Route::view('/', 'welcome');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::get('book', BookingForm::class)
    ->name('booking.form');

Route::get('/guest-bookings/{booking}', GuestBookingShow::class)
    ->where('booking', 'BC-[A-Z0-9]{10}')
    ->middleware('throttle:30,1')
    ->name('guest-bookings.show');

Route::get('/my-bookings', MyBookings::class)->middleware('auth')->name('my-bookings.index');

Route::get('/bookings', BookingIndex::class)->middleware('auth', 'admin')->name('bookings.index');

Route::get('/halls', HallIndex::class)->name('halls.index');
Route::get('/halls/{hall}', HallShow::class)->name('halls.show');

Route::get('/tables', BilliardTableIndex::class)->name('billiard-tables.index');
Route::get('/tables/{billiardTable}', BilliardTableShow::class)
    ->middleware(['auth', 'admin'])->name('billiard-tables.show');

Route::get('/tariffs', TariffIndex::class)->name('tariffs.index');
Route::get('/tariffs/{tariff}', fn (Tariff $tariff) => redirect()->route('tariffs.index', ['hall' => $tariff->hall_id]))
    ->name('tariffs.show');
    
Route::get('/map', MapViewer::class)->name('map');

Route::get('/bar', BarIndex::class)->name('bar.index');

Route::get('/admin/bar', BarItemIndex::class)
    ->middleware(['auth', 'admin'])
    ->name('admin.bar.index');

Route::get('/admin/halls/{hall}/map', HallEditor::class)
    ->middleware(['auth', 'admin'])
    ->name('admin.halls.map');

require __DIR__.'/auth.php';
