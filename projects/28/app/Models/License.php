<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class License extends Model
{
    protected $table = 'ownpack_licenses';

    // The PRD schema for this table has no created_at/updated_at columns;
    // issued_at and revoked_at carry the timestamps.
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'product_id',
        'license_key',
        'status',
        'issued_at',
        'revoked_at',
        'download_token',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function downloads()
    {
        return $this->hasMany(Download::class, 'license_id');
    }

    public function events()
    {
        return $this->hasMany(LicenseEvent::class, 'license_id')->latest();
    }

    /**
     * Issue a one-time license after a paid Stripe charge: a license key, a
     * tokenized download link that expires, an event row, and the license
     * email. Idempotent per user+product, so a webhook delivered twice does
     * not issue two licenses.
     */
    public static function issue(User $user, Product $product, ?int $actorUserId = null): License
    {
        $license = static::firstOrCreate(
            ['user_id' => $user->id, 'product_id' => $product->id],
            [
                'license_key' => static::generateLicenseKey(),
                'status' => 'active',
                'issued_at' => now(),
                'download_token' => bin2hex(random_bytes(16)),
            ]
        );

        $expiryDays = max(1, (int) Setting::value('download_expiry_days', (string) config('ownpack.download_expiry_days')));

        $license->downloads()->firstOrCreate(
            ['token' => $license->download_token],
            [
                'file_path' => $product->installer_file_path ?? '',
                'expires_at' => now()->addDays($expiryDays),
            ]
        );

        LicenseEvent::record($license, 'issued', $actorUserId);
        $license->sendLicenseEmail();

        return $license;
    }

    /**
     * Revoke: status changes, the download link stops working, and the
     * event is recorded for the audit trail.
     */
    public function revoke(?int $actorUserId = null): void
    {
        $this->status = 'revoked';
        $this->revoked_at = now();
        $this->save();

        LicenseEvent::record($this, 'revoked', $actorUserId);
    }

    /**
     * Reissue: a fresh key and a fresh tokenized link for the same buyer.
     */
    public function reissue(int $actorUserId): License
    {
        $this->license_key = static::generateLicenseKey();
        $this->download_token = bin2hex(random_bytes(16));
        $this->status = 'active';
        $this->revoked_at = null;
        $this->issued_at = now();
        $this->save();

        $expiryDays = max(1, (int) Setting::value('download_expiry_days', (string) config('ownpack.download_expiry_days')));

        // Close the previous link so only the reissued one works.
        $this->downloads()->update(['expires_at' => now()]);

        $this->downloads()->create([
            'token' => $this->download_token,
            'file_path' => $this->product->installer_file_path ?? '',
            'expires_at' => now()->addDays($expiryDays),
        ]);

        LicenseEvent::record($this, 'reissued', $actorUserId);
        $this->sendLicenseEmail();

        return $this;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Delivery email for the license key and download link. Failure is only
     * logged: a mail problem never decides whether the license exists.
     */
    public function sendLicenseEmail(): void
    {
        $template = EmailTemplate::for('license_issued');
        $subject = $template->subject ?? 'Your OwnPack license for {product}';
        $body = $template->body ?? "Your OwnPack license for {product} is active.\n\nLicense key: {license_key}\nDownload link: {download_url}\n\nThis is a one-time license. No subscription, no renewal.";

        $downloadUrl = rtrim((string) config('app.url'), '/').'/download/'.$this->download_token;

        $subject = str_replace(['{product}', '{license_key}'], [$this->product->name, $this->license_key], $subject);
        $body = str_replace(
            ['{product}', '{license_key}', '{download_url}', '{system_requirements}'],
            [
                $this->product->name,
                $this->license_key,
                $downloadUrl,
                $this->product->system_requirements ?? 'Any recent macOS or Linux machine.',
            ],
            $body
        );

        $recipient = $this->user->email;

        try {
            Mail::raw($body, function ($message) use ($subject, $recipient) {
                $message->to($recipient)
                    ->subject($subject);
            });
        } catch (\Throwable $e) {
            Log::warning('OwnPack license email failed: '.$e->getMessage());
        }
    }

    private static function generateLicenseKey(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $groups = [];

        for ($g = 0; $g < 3; $g++) {
            $chunk = '';
            for ($i = 0; $i < 4; $i++) {
                $chunk .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $groups[] = $chunk;
        }

        return 'OWNPACK-'.implode('-', $groups);
    }
}
