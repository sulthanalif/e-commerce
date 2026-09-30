<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasUlids;

    protected $fillable = [
        'order_number', 'user_id', 'sales_id', 'affiliate_id', 'guest_email', 'access_token', 'address_id',
        'voucher_id', 'voucher_code', 'voucher_discount',
        'shipping_voucher_id', 'shipping_voucher_code', 'shipping_voucher_discount',
        'total_product_price', 'shipping_cost', 'tax_amount', 'service_fee', 'grand_total',
        'status', 'payment_method', 'tracking_number',
        'courier', 'courier_service', 'estimated_days',
        'shipper_order_id', 'shipper_awb', 'pickup_requested_at',
        'shipper_destination_area_id', 'shipper_rate_id',
        'shipper_tracking_events',
        'payment_proof', 'notes',
        'midtrans_snap_token', 'midtrans_order_id', 'midtrans_transaction_id', 'midtrans_payment_type',
        'midtrans_payment_details', 'selected_midtrans_method',
        'faspay_bill_no', 'faspay_trx_id', 'faspay_redirect_url', 'faspay_payment_channel', 'faspay_channel', 'faspay_expired_at',
        'receiver_name', 'receiver_phone', 'shipping_address',
        'paid_at', 'processed_at', 'shipped_at', 'completed_at', 'cancelled_at',
    ];

    protected $appends = ['status_label', 'payment_deadline'];

    protected $casts = [
        'total_product_price' => 'decimal:2',
        'shipping_cost'       => 'decimal:2',
        'tax_amount'          => 'decimal:2',
        'service_fee'         => 'decimal:2',
        'grand_total'         => 'decimal:2',
        'voucher_discount'          => 'decimal:2',
        'shipping_voucher_discount' => 'decimal:2',
        'paid_at'                   => 'datetime',
        'processed_at'             => 'datetime',
        'shipped_at'               => 'datetime',
        'completed_at'             => 'datetime',
        'cancelled_at'             => 'datetime',
        'pickup_requested_at'      => 'datetime',
        'shipper_tracking_events'   => 'array',
        'midtrans_payment_details'  => 'array',
        'faspay_expired_at'         => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $order) {
            $order->access_token ??= bin2hex(random_bytes(32)); // 256-bit entropy, safe untuk guest link
        });
    }

    public const STATUSES = [
        'pending'    => 'Menunggu Pembayaran',
        'reviewing'  => 'Sedang Ditinjau',
        'paid'       => 'Pembayaran Dikonfirmasi',
        'processing' => 'Diproses',
        'shipping'   => 'Dikirim',
        'completed'  => 'Selesai',
        'cancelled'  => 'Dibatalkan',
    ];

    public const VALID_TRANSITIONS = [
        'pending'    => ['reviewing', 'paid', 'cancelled'],
        'reviewing'  => ['paid', 'cancelled'],
        'paid'       => ['processing', 'cancelled'],
        'processing' => ['shipping', 'cancelled'],
        'shipping'   => ['completed'],
        'completed'  => [],
        'cancelled'  => [],
    ];

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::VALID_TRANSITIONS[$this->status] ?? []);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sales(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sales_id');
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function shippingVoucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class, 'shipping_voucher_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at');
    }

    public function voucherUsage(): HasMany
    {
        return $this->hasMany(VoucherUsage::class);
    }

    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }

    public function affiliateCommission(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(AffiliateCommission::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getPaymentDeadlineAttribute(): ?string
    {
        if (! in_array($this->status, ['pending', 'reviewing'])) {
            return null;
        }
        return $this->created_at->addHours(24)->toIso8601String();
    }
}
