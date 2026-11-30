<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExportRecord extends Model
{
    protected $table = 'lobster_exports';

    protected $fillable = [
        'user_id',
        'season',
        'file_name',
        'created_at',
        'download_count',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
