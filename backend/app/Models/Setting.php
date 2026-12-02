<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function get(string $key, $default = null)
    {
        $row = self::where('key', $key)->first();
        return $row ? $row->value : $default;
    }

    public static function set(string $key, $value): void
    {
        self::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /** 0 = same day, 1 = one day before, 2 = two days before. */
    public static function reminderDaysBefore(): int
    {
        return self::normalizeReminderDays((int) self::get('reminder_days_before', 2));
    }

    public static function normalizeReminderDays(int $days): int
    {
        if ($days < 0) {
            return 0;
        }

        return min($days, 2);
    }

    /**
     * Appointments to remind: today through today + the lead time.
     * A lead of 2 days covers the same day and 1–2 days before. Each appointment is reminded once.
     *
     * @return array{0: string, 1: string}
     */
    public static function reminderDateRange(): array
    {
        $days = self::reminderDaysBefore();

        return [now()->toDateString(), now()->addDays($days)->toDateString()];
    }
}
