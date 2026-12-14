<?php

namespace App\Livewire\Forms;

use App\Enums\BookingStatus;
use App\Models\BarItem;
use App\Models\BilliardTable;
use App\Models\Booking;
use App\Models\BookingPrice;
use App\Models\Hall;
use App\Models\TableSchedule;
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

    #[Locked]
    public array $order = [];

    public function mount(): void
    {
        $next = now()->startOfHour()->addHour();
        $this->bookingDate = $next->format('Y-m-d');
        $this->startTime = $next->format('H:i');

        $tableId = filter_var(request()->query('table'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($tableId !== false) {
            $table = BilliardTable::query()->where('is_active', true)->find($tableId);
            if ($table !== null) {
                $this->hallId = $table->hall_id;
                $this->tableId = $table->id;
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
        $this->order = [];
        $this->resetValidation(['order', 'tableId', 'startTime']);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['bookingDate', 'startTime', 'durationHours', 'tableId'], true)) {
            $this->resetValidation(['startTime', 'tableId', $property]);
        }
    }

    public function changeQuantity(int $id, int $delta): void
    {
        $this->resetValidation('order');
        $quantity = ($this->order[$id]['quantity'] ?? 0) + ($delta > 0 ? 1 : -1);
        if ($quantity <= 0) {
            unset($this->order[$id]);
            return;
        }

        $item = BarItem::find($id);
        if (!$item || !Hall::find($this->hallId)?->has_bar) {
            unset($this->order[$id]);
            $this->addError('order', 'Позиция больше недоступна.');
            return;
        }

        $this->order[$id] = $this->orderLine($item, min(99, $quantity));
    }

    private function orderLine(BarItem $item, int $quantity): array
    {
        return [
            'id' => $item->id,
            'name' => $item->name,
            'unit_cents' => (int) round($item->price * 100),
            'quantity' => $quantity,
        ];
    }

    private function barTotal(): float
    {
        return collect($this->order)->sum(fn ($line) => $line['unit_cents'] * $line['quantity']) / 100;
    }

    private function start(): ?Carbon
    {
        $value = "{$this->bookingDate} {$this->startTime}";
        if ($this->durationHours < 1 || $this->durationHours > 8 || !Carbon::canBeCreatedFromFormat($value, 'Y-m-d H:i')) {
            return null;
        }

        $start = Carbon::createFromFormat('!Y-m-d H:i', $value);

        return $start && $start->format('Y-m-d H:i') === $value ? $start : null;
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
            $tablePrice = $this->totalPrice;
            if ($this->order) {
                $hall = Hall::whereKey($table->hall_id)->lockForUpdate()->first();
                if (!$hall?->has_bar) {
                    $this->order = [];
                    return 'menu_changed';
                }
                $items = BarItem::whereKey(array_keys($this->order))->lockForUpdate()->get()->keyBy('id');
                $current = [];
                foreach ($this->order as $id => $line) {
                    if ($items->has($id)) {
                        $current[$id] = $this->orderLine($items[$id], $line['quantity']);
                    }
                }
                if ($current !== $this->order) {
                    $this->order = $current;
                    return 'menu_changed';
                }
                $this->totalPrice = round($tablePrice + $this->barTotal(), 2);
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
                'price_breakdown' => $this->order ? ['table' => $tablePrice, 'bar' => array_values($this->order)] : null,
            ] + $guestContact);
        }, attempts: 3);

        if (is_string($result)) {
            if ($result === 'menu_changed') {
                $this->addError('order', 'Меню изменилось. Проверьте состав заказа и итоговую стоимость.');
                return;
            }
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
        $halls = Hall::orderBy('name')->get();
        $hall = $halls->find($this->hallId);
        $tables = $hall ? $hall->billiardTables()->with('gameType')->where('is_active', true)->orderBy('name')->get() : collect();
        $start = $this->start();
        $availability = $slots = [];
        $this->totalPrice = null;
        if ($start && $hall) {
            $schedule = new TableSchedule($hall->id, $tables, $start, $this->durationHours);
            foreach ($tables as $table) {
                $interval = $schedule->interval($table, $start);
                $availability[$table->id] = $interval;
                if ($table->id === $this->tableId) {
                    $slots = $schedule->slots($table, $start);
                    if ($interval['price'] !== null) {
                        $this->totalPrice = round($interval['price'] + $this->barTotal(), 2);
                    }
                }
            }
        }

        return view('livewire.bookings.booking-form', [
            'halls' => $halls,
            'tables' => $tables,
            'availability' => $availability,
            'slots' => $slots,
            'end' => $start?->copy()->addHours($this->durationHours),
            'menu' => $hall?->has_bar ? BarItem::orderBy('name')->get() : null,
            'barTotal' => $this->barTotal(),
        ]);
    }
}
