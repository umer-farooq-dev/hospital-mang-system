<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A payment at the cashier ("Reçu"), with one running number for the whole hospital.
 */
class Receipt extends Model
{
    protected $table = 'receipts';

    protected $fillable = ['receipt_number', 'cash_session_id', 'cash_counter_id', 'user_id', 'patient_id', 'payment_method', 'amount',
        'amount_received', 'change_given', 'cheque_number', 'cheque_drawer', 'voided_at', 'void_reason', 'voided_by',
        'void_requested_at', 'void_requested_by', 'void_request_reason'];

    protected $casts = [
        'receipt_number' => 'string',
        'payment_method' => 'integer',
        'amount' => 'float',
        'amount_received' => 'float',
        'change_given' => 'float',
        'voided_at' => 'datetime',
    ];

    public function lines(): HasMany
    {
        return $this->hasMany(ReceiptLine::class);
    }

    public function refund(): HasOne
    {
        return $this->hasOne(Refund::class)->where('partial', false);
    }

    /** 'valid', 'voided' or 'refunded'. */
    public function getStatusAttribute(): string
    {
        return $this->voided_at ? 'voided' : ($this->refund ? 'refunded' : 'valid');
    }

    public function voidRequester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'void_requested_by');
    }

    public function getVoidReasonNameAttribute(): ?string
    {
        return MasterListItem::label(Refund::REASON_LIST, $this->void_reason);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(CashSession::class, 'cash_session_id');
    }

    public function counter(): BelongsTo
    {
        return $this->belongsTo(CashCounter::class, 'cash_counter_id');
    }

    public function payments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ReceiptPayment::class)->orderBy('id');
    }

    /** "Espèces", or "Espèces 5 000 + Orange Money 5 000" when paid with two methods. */
    public function getPaymentMethodNameAttribute(): ?string
    {
        $payments = $this->payments;
        if ($payments->count() > 1) {
            return $payments->map(fn ($p) => PaymentMethod::label($p->payment_method).' '.formatMoney($p->amount))->implode(' + ');
        }

        return PaymentMethod::label($this->payment_method);
    }

    /** Next running number: one more than the last, never below the start number in settings. */
    /** REC-2027-00001: counts again from 1 (or the start number of the settings) every year. */
    public static function nextNumber(): string
    {
        $start = (int) Setting::where('key', 'receipt_start_number')->value('value');

        return \App\Utils\DocumentNumber::next('receipt', self::class, 'receipt_number', max($start, 1));
    }
}
