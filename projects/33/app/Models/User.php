<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Cashier\Billable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use Billable, HasFactory, Notifiable;

    /**
     * ToolRank's namespaced identity table: one WorkOS user per row, no
     * local password (sign-in is WorkOS AuthKit only).
     */
    protected $table = 'toolrank_users';

    protected $fillable = [
        'name',
        'email',
        'workos_id',
    ];

    protected $hidden = [
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'trial_ends_at' => 'datetime',
        ];
    }

    public function calculations()
    {
        return $this->hasMany(Calculation::class, 'user_id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'user_id');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'user_id');
    }

    /**
     * The paid order for one of ToolRank's products, if there is one.
     * Access to the template pack and the review is decided here: an order
     * is only access-granting when Stripe marked it paid.
     */
    public function paidOrder(string $product): ?Order
    {
        return $this->orders()
            ->where('product', $product)
            ->where('status', Order::STATUS_PAID)
            ->latest('id')
            ->first();
    }

    public function hasTemplatePack(): bool
    {
        return (bool) $this->paidOrder('template_pack');
    }

    /**
     * The booking a paid rate review created, newest first, excluding
     * cancelled ones.
     */
    public function activeReview(): ?Review
    {
        return $this->reviews()
            ->where('status', '!=', Review::STATUS_CANCELLED)
            ->latest('id')
            ->first();
    }

    /**
     * Plan label shown on Settings and Billing: Free until Stripe pays for a
     * product, then the product the user actually bought.
     */
    public function planName(): string
    {
        if ($this->paidOrder('rate_review')) {
            return 'Rate Review';
        }

        if ($this->paidOrder('template_pack')) {
            return 'Template Pack';
        }

        return 'Free';
    }

    /**
     * Admin = the WorkOS user whose email matches ADMIN_EMAIL (PRD: Admin).
     */
    public function isAdmin(): bool
    {
        $admin = trim((string) config('factory.admin_email'));

        return $admin !== '' && strcasecmp(trim((string) $this->email), $admin) === 0;
    }
}
