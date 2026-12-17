<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VisitorCounter extends Model
{
    protected $fillable = [
        'counter_key',
        'visits_count',
    ];

    protected function casts(): array
    {
        return [
            'visits_count' => 'integer',
        ];
    }
}
