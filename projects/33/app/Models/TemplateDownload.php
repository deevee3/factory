<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TemplateDownload extends Model
{
    protected $table = 'toolrank_template_downloads';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'order_id',
        'file_name',
        'downloaded_at',
    ];

    protected function casts(): array
    {
        return [
            'downloaded_at' => 'datetime',
        ];
    }

    /**
     * Record a download. The unique (user, order, file) index means repeat
     * downloads of the same file are counted once.
     */
    public static function record(User $user, Order $order, string $fileName): void
    {
        self::updateOrCreate(
            [
                'user_id' => $user->id,
                'order_id' => $order->id,
                'file_name' => $fileName,
            ],
            ['downloaded_at' => now()],
        );
    }
}
