<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Enums\BookingStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    private const REFERENCE_ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    protected $hidden = ['guest_access_token_hash'];

    protected $fillable = [
        'billiard_table_id', 'user_id',
        'guest_name', 'guest_phone', 'guest_email',
        'starts_at', 'ends_at',
        'status', 'expires_at', 'confirmed_at', 'cancelled_at',
        'total_price', 'price_breakdown', 'comment',
    ];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'attendance_status' => AttendanceStatus::class,
            'guest_access_revoked_at' => 'datetime',
            'checked_in_at' => 'datetime',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'expires_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'price_breakdown' => 'array',
            'total_price' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Booking $booking): void {
            $booking->reference_code ??= self::generateReferenceCode();
        });
    }

    public function referenceCode(): string
    {
        return $this->reference_code;
    }

    public static function generateReferenceCode(): string
    {
        $code = 'BC-';
        $lastIndex = strlen(self::REFERENCE_ALPHABET) - 1;
        for ($position = 0; $position < 10; $position++) {
            $code .= self::REFERENCE_ALPHABET[random_int(0, $lastIndex)];
        }

        return $code;
    }

    public function scopeOverlapping(Builder $query, CarbonInterface $start, CarbonInterface $end): Builder
    {
        return $query->whereIn('status', BookingStatus::blocking())
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start);
    }

    public function scopeStartingOn(Builder $query, CarbonInterface $day): Builder
    {
        $start = $day->copy()->startOfDay();

        return $query->where('starts_at', '>=', $start)->where('starts_at', '<', $start->copy()->addDay());
    }

    public function scopeGuestAccessEnabled(Builder $query): Builder
    {
        return $query->whereNull('user_id')->whereNotNull('guest_email')->whereNull('guest_access_revoked_at');
    }

    public function hasGuestAccess(): bool
    {
        return $this->user_id === null
            && $this->guest_email !== null
            && $this->guest_access_revoked_at === null
            && $this->ends_at->copy()->addHours(24)->isFuture();
    }

    public function scopeExpiredPending(Builder $query, CarbonInterface $now): Builder
    {
        return $query->where('status', BookingStatus::Pending)
            ->where(fn (Builder $query) => $query
                ->where('expires_at', '<=', $now)
                ->orWhere('starts_at', '<=', $now));
    }

    public function scopeCancellable(Builder $query, CarbonInterface $now): Builder
    {
        return $query->where('starts_at', '>', $now)
            ->where('attendance_status', '!=', AttendanceStatus::Arrived)
            ->where(fn (Builder $query) => $query
                ->where('status', BookingStatus::Confirmed)
                ->orWhere(fn (Builder $query) => $query->where('status', BookingStatus::Pending)
                    ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', $now))));
    }

    public function billiardTable(): BelongsTo
    {
        return $this->belongsTo(BilliardTable::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
