<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['application_id', 'type', 'original_name', 'path', 'mime', 'size_bytes'])]
class ApplicationDocument extends Model
{
    use Auditable;

    public const TYPES = [
        'national_id' => 'National ID or birth certificate',
        'certificate' => 'KCSE certificate or result slip',
        'photo' => 'Passport photo',
        'other' => 'Other supporting document',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
