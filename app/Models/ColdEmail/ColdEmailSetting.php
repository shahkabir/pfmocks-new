<?php

namespace App\Models\ColdEmail;

use Illuminate\Database\Eloquent\Model;

/** Single-row settings for the cold email sender. */
class ColdEmailSetting extends Model
{
    public const DEFAULT_BATCH_SIZE = 20;

    protected $fillable = ['is_enabled', 'batch_size', 'updated_by'];

    protected $casts = [
        'is_enabled' => 'boolean',
        'batch_size' => 'integer',
    ];

    /** The settings row, created switched off on first use. */
    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'is_enabled' => false,
            'batch_size' => self::DEFAULT_BATCH_SIZE,
        ]);
    }
}
