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
     * Afterthought's identity table, namespaced inside the shared database.
     */
    protected $table = 'afterthought_users';

    /**
     * Sign-in goes through the shared Albert Pass WorkOS application only, so
     * `password` is never set by the app and no WorkOS credentials are stored.
     */
    protected $fillable = [
        'name',
        'email',
        'workos_user_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'trial_ends_at' => 'datetime',
        ];
    }

    public function profile()
    {
        return $this->hasOne(Profile::class, 'user_id');
    }

    /**
     * Every signed-in user has a profile row (plan, timezone, import limit).
     * It is created on first sign-in and read by the plan-limit checks.
     */
    public function ensureProfile(): Profile
    {
        return Profile::firstOrCreate(
            ['user_id' => $this->id],
            ['timezone' => 'UTC', 'plan' => 'free', 'import_limit' => 1],
        );
    }

    public function sources()
    {
        return $this->hasMany(Source::class, 'user_id');
    }

    public function calendarEvents()
    {
        return $this->hasMany(CalendarEvent::class, 'user_id');
    }

    public function inboxMessages()
    {
        return $this->hasMany(InboxMessage::class, 'user_id');
    }

    public function tasks()
    {
        return $this->hasMany(Task::class, 'user_id');
    }

    public function rules()
    {
        return $this->hasMany(Rule::class, 'user_id');
    }

    public function suggestions()
    {
        return $this->hasMany(Suggestion::class, 'user_id');
    }

    public function actions()
    {
        return $this->hasMany(Action::class, 'user_id');
    }

    public function reminders()
    {
        return $this->hasMany(Reminder::class, 'user_id');
    }

    /**
     * Pro means a Stripe subscription is active: unlimited imports, scheduled
     * rule runs, exports, and reminders. Everything else is Free.
     */
    public function isPro(): bool
    {
        return $this->ensureProfile()->plan === 'pro';
    }
}
