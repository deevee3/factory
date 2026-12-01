<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeelingLog extends Model
{
    protected $table = 'ft_feeling_logs';

    protected $fillable = [
        'user_id',
        'swap_id',
        'energy',
        'digestion',
        'skin',
        'mood',
        'note',
        'logged_at',
    ];

    protected function casts(): array
    {
        return [
            'energy' => 'integer',
            'digestion' => 'integer',
            'skin' => 'integer',
            'mood' => 'integer',
            'logged_at' => 'datetime',
        ];
    }

    public function swap()
    {
        return $this->belongsTo(Swap::class, 'swap_id');
    }

    /**
     * Average of the four 1-5 scores, for the dashboard trend.
     */
    public function average(): float
    {
        return round((
            $this->energy + $this->digestion + $this->skin + $this->mood
        ) / 4, 1);
    }
}
