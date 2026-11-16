<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LendingSetting extends Model
{
    protected $table = 'lending_settings';

    protected $fillable = [
        'loan_duration_days',
        'max_active_loans',
        'daily_fine_rate',
        'timezone',
    ];

    protected function casts(): array
    {
        return [
            'loan_duration_days' => 'integer',
            'max_active_loans' => 'integer',
            'daily_fine_rate' => 'integer',
        ];
    }

    public static function current(): self
    {
        $setting = self::first();

        if (! $setting) {
            $setting = self::create([
                'loan_duration_days' => 7,
                'max_active_loans' => 3,
                'daily_fine_rate' => 1000,
                'timezone' => 'Asia/Jakarta',
            ]);
        }

        return $setting;
    }
}
