<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceRecord extends Model
{
    protected $table = 'recommender_invoices';

    protected $fillable = [
        'user_id',
        'stripe_invoice_id',
        'amount',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function forUser(User $user)
    {
        return self::where('user_id', $user->id)->orderBy('created_at', 'desc')->get();
    }
}
