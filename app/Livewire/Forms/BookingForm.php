<?php

namespace App\Livewire\Forms;

use App\Enums\BookingStatus;
use App\Models\BilliardTable;
use App\Models\Booking;
use App\Models\BookingPrice;
use App\Models\Hall;
use App\Rules\PhoneNumber;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class BookingForm extends Component
{
    public ?int $hallId = null;
    public ?int $tableId = null;

    public string $bookingDate = '';
    public string $startTime = '';
    public int $durationHours = 1;

    public string $guest_name = '';
    public string $guest_phone = '';
    public string $guest_email = '';

    #[Locked]
    public ?float $totalPrice = null;

    public function mount(): void
    {
        $this->bookingDate = now()->format('Y-m-d');
        $this->startTime = '12:00';

        $tableId = filter_var(request()->query('table'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($tableId !== false) {
            $table = BilliardTable::query()->where('is_active', true)->find($tableId);
            if ($table !== null) {
                $this->hallId = $table->hall_id;
                $this->tableId = $table->id;
                $this->recalculate();
            }
        }
    }

    protected function rules(): array
    {
        $rules = [
            'hallId' => 'required|exists:halls,id',
            'tableId' => [
                'required',
                Rule::exists('billiard_tables', 'id')->where(fn ($query) => $query
                    ->where('hall_id', $this->hallId)
                    ->where('is_active', true)),
            ],
            'bookingDate' => 'required|date_format:Y-m-d',
            'startTime' => 'required|date_format:H:i',
            'durationHours' => 'required|integer|min:1|max:8',
        ];

        if (Auth::guest()) {
            $rules += [
                'guest_name' => ['required', 'string', 'max:255'],
                'guest_phone' => ['required', new PhoneNumber],
                'guest_email' => ['required', 'email', 'max:255'],
            ];
        }

        return $rules;
    }

    protected function messages(): array
    {
        return [
            'guest_name.required' => 'Укажите ваше имя.',
            'guest_name.max' => 'Имя должно содержать не более 255 символов.',
            'guest_phone.required' => 'Укажите номер телефона.',
            'guest_email.required' => 'Укажите email.',
            'guest_email.email' => 'Введите корректный email.',
            'guest_email.max' => 'Email должен содержать не более 255 символов.',
        ];
    }

    public function updatedHallId(): void
    {
        $this->tableId = null;
        $this->recalculate();
    }

    public function updatedTableId(): void { $this->recalculate(); }
    public function updatedBookingDate(): void { $this->recalculate(); }
    public function updatedStartTime(): void { $this->recalculate(); }
    public function updatedDurationHours(): void { $this->recalculate(); }

    public function recalculate(): void
    {
        $this->resetValidation('startTime');
        $this->totalPrice = null;

        if (!$this->tableId || !$this->bookingDate || !$this->startTime
            || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->bookingDate)
            || !preg_match('/^\d{2}:\d{2}$/', $this->startTime)
            || $this->durationHours < 1 || $this->durationHours > 8) {
            return;
        }

        try {
            $startDateTime = Carbon::createFromFormat('!Y-m-d H:i', "{$this->bookingDate} {$this->startTime}");
        } catch (\Throwable) {
            return;
        }

        if (!$startDateTime || $startDateTime->format('Y-m-d H:i') !== "{$this->bookingDate} {$this->startTime}") {
            return;
        }

        $table = BilliardTable::query()
            ->whereKey($this->tableId)
            ->where('hall_id', $this->hallId)
            ->where('is_active', true)
            ->first();
        if (!$table) {
            return;
        }

        if ($startDateTime->lessThanOrEqualTo(now())) {
            $this->addError('startTime', 'Выберите время начала в будущем.');
            return;
        }

        $endDateTime = $startDateTime->copy()->addHours($this->durationHours);
        $this->totalPrice = BookingPrice::calculate($table, $startDateTime, $endDateTime);

        if ($this->totalPrice === null) {
            $this->addError('startTime', 'Тарифы не покрывают всё выбранное время.');
        }
    }

    public function save(): void
    {
        $this->guest_name = trim($this->guest_name);
        $this->guest_phone = trim($this->guest_phone);
        $this->guest_email = trim($this->guest_email);
        $validated = $this->validate();
        $userId = Auth::id();
        $guestContact = array_intersect_key($validated, array_flip(['guest_name', 'guest_phone', 'guest_email']));
        $this->resetValidation('startTime');

        $startDateTime = Carbon::createFromFormat('!Y-m-d H:i', "{$this->bookingDate} {$this->startTime}");
        $endDateTime = $startDateTime->copy()->addHours($this->durationHours);

        $result = DB::transaction(function () use ($startDateTime, $endDateTime, $userId, $guestContact): Booking|string {
            $table = BilliardTable::query()
                ->whereKey($this->tableId)
                ->where('hall_id', $this->hallId)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (!$table) {
                return 'unavailable';
            }

            $now = now();
            if ($startDateTime->lessThanOrEqualTo($now)) {
                return 'past';
            }

            Booking::query()->where('billiard_table_id', $table->id)->expiredPending($now)
                ->update(['status' => BookingStatus::Expired->value]);

            $conflict = Booking::query()
                ->where('billiard_table_id', $table->id)
                ->overlapping($startDateTime, $endDateTime)
                ->exists();

            if ($conflict) {
                return 'conflict';
            }

            $this->totalPrice = BookingPrice::calculate($table, $startDateTime, $endDateTime);
            if ($this->totalPrice === null) {
                return 'no_tariff';
            }
            if ($this->totalPrice > 99999999.99) {
                return 'price_limit';
            }

            return Booking::create([
                'billiard_table_id' => $table->id,
                'user_id' => $userId,
                'starts_at' => $startDateTime,
                'ends_at' => $endDateTime,
                'status' => BookingStatus::Pending,
                'expires_at' => $now->copy()->addMinutes(30)->min($startDateTime),
                'total_price' => $this->totalPrice,
            ] + $guestContact);
        }, attempts: 3);

        if (is_string($result)) {
            $message = match ($result) {
                'conflict' => 'Этот стол уже забронирован на выбранное время.',
                'unavailable' => 'Выбранный стол больше недоступен.',
                'past' => 'Выберите время начала в будущем.',
                'no_tariff' => 'Тарифы не покрывают всё выбранное время.',
                'price_limit' => 'Стоимость превышает допустимую сумму бронирования.',
            };
            $this->addError($result === 'unavailable' ? 'tableId' : 'startTime', $message);
            return;
        }

        session()->flash('success', 'Бронь создана! Ожидайте подтверждения.');

        if ($userId === null) {
            $this->redirectRoute('guest-bookings.show', ['booking' => $result->referenceCode()]);

            return;
        }

        $this->redirectRoute('my-bookings.index');
    }
    public function render()
    {
        return view('livewire.bookings.booking-form', [
            'halls' => Hall::orderBy('name')->get(),
            'tables' => $this->hallId ? BilliardTable::where('hall_id', $this->hallId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
             : collect(),
        ]);
    }
}
