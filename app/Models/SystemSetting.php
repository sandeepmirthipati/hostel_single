<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemSetting extends Model
{
    /**
     * Only these attributes are ever written, and only by SystemConfigurationService
     * after the key has been checked against its canonical whitelist.
     *
     * @var list<string>
     */
    protected $fillable = [
        'category',
        'key',
        'value',
        'updated_by',
    ];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
