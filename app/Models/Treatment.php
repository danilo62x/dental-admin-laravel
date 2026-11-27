<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Treatment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'patient_id',
        'dentist_id',
        'title',
        'status',
        'total',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function dentist(): BelongsTo
    {
        return $this->belongsTo(Dentist::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(TreatmentItem::class);
    }

    public function recalculateTotal(): void
    {
        $total = $this->items()->get()->sum(
            fn (TreatmentItem $item) => $item->quantity * (float) $item->unit_price
        );

        $this->total = $total;
        $this->saveQuietly();
    }
}
