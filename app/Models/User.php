<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Contracts\Auth\MustVerifyEmail;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;

class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    use HasFactory, Notifiable;

    /**
     * Send the email verification notification.
     *
     * @return void
     */
    public function sendEmailVerificationNotification()
    {
        $this->notify(new \App\Notifications\VerifyEmail);
    }

    /**
     * Send the password reset notification.
     *
     * @param  string 
     * @return void
     */
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new \App\Notifications\ResetPasswordNotification($token));
    }
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'pricing_tier_id',
        'name',
        'email',
        'password',
        'balance',
        'is_admin',
        'company_name',
        'phone',
        'account_type',
        'is_verified_company',
        'email_verified_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, 
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }


    /**
     * Get the orders for the user.
     */
    public function pricingTier()
    {
        return $this->belongsTo(PricingTier::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function depositRequests()
    {
        return $this->hasMany(DepositRequest::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public static function refundOrder(Order $order, string $description): float
    {
        return \DB::transaction(function () use ($order, $description) {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            $amount = (float) ($lockedOrder->price_at_purchase ?? $lockedOrder->service->price);

            if ($amount <= 0 || $lockedOrder->isTerminal()) {
                return 0.0;
            }

            $alreadyRefunded = Transaction::where('type', 'refund')
                ->where(function ($query) use ($lockedOrder) {
                    $query->where('refund_order_id', $lockedOrder->id)
                        ->orWhere(function ($query) use ($lockedOrder) {
                            $query->where('reference_type', Order::class)
                                ->where('reference_id', $lockedOrder->id);
                        });
                })->exists();

            if ($alreadyRefunded) {
                return 0.0;
            }

            $user = static::query()->lockForUpdate()->findOrFail($lockedOrder->user_id);
            $transaction = $user->credit($amount, $description, $lockedOrder);
            $transaction->forceFill(['refund_order_id' => $lockedOrder->id])->save();

            return $amount;
        });
    }

    public function adjustBalance(float $amount, string $description): Transaction
    {
        return \DB::transaction(function () use ($amount, $description) {
            $user = static::query()->lockForUpdate()->findOrFail($this->id);
            if (! is_finite($amount) || $amount == 0 || round($amount, 2) != $amount
                || (float) $user->balance + $amount < 0) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'amount' => 'Introduce un importe válido que no deje el saldo negativo.',
                ]);
            }

            return $amount > 0
                ? $user->addBalance($amount, 'deposit', $description)
                : $user->subtractBalance(-$amount, $description);
        });
    }

    public function credit(float $amount, string $description, $reference = null)
    {
        return \DB::transaction(function () use ($amount, $description, $reference) {
            $this->increment('balance', $amount);

            return $this->transactions()->create([
                'amount' => $amount,
                'description' => $description,
                'reference_type' => $reference ? get_class($reference) : null,
                'reference_id' => $reference ? $reference->id : null,
                'type' => ($reference instanceof \App\Models\DepositRequest) ? 'deposit' : 'refund',
            ]);
        });
    }
    
    public function addBalance(float $amount, string $type, string $description, $reference = null)
    {
         return \DB::transaction(function () use ($amount, $type, $description, $reference) {
            $this->increment('balance', $amount);

            return $this->transactions()->create([
                'type' => $type,
                'amount' => $amount,
                'description' => $description,
                'reference_type' => $reference ? get_class($reference) : null,
                'reference_id' => $reference ? $reference->id : null,
            ]);
        });
    }

    public function subtractBalance(float $amount, string $description, $reference = null)
    {
         return \DB::transaction(function () use ($amount, $description, $reference) {
            $user = static::query()->lockForUpdate()->findOrFail($this->id);
            if (! $user->is_admin && $user->balance < $amount) {
                throw new \Exception('Saldo insuficiente');
            }
            $this->decrement('balance', $amount);

            return $this->transactions()->create([
                'type' => 'purchase',
                'amount' => -$amount, 'description' => $description,
                'reference_type' => $reference ? get_class($reference) : null,
                'reference_id' => $reference ? $reference->id : null,
            ]);
        });
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() === 'admin') {
            return $this->is_admin;
        }

        return true;
    }
}