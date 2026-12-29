<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToCampus;
use Database\Factories\FeeStructureFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['campus_id', 'programme_id', 'academic_year', 'year_of_study', 'semester', 'name', 'is_active'])]
class FeeStructure extends Model
{
    /** @use HasFactory<FeeStructureFactory> */
    use Auditable, BelongsToCampus, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'year_of_study' => 'integer',
            'semester' => 'integer',
        ];
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(FeeStructureItem::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * The total of the compulsory charges, which is what each student is invoiced.
     */
    public function mandatoryTotalCents(): int
    {
        return (int) $this->items()->where('is_optional', false)->sum('amount_cents');
    }
}
