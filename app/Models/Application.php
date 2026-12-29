<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToCampus;
use App\Support\KcseGrade;
use Database\Factories\ApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'campus_id',
    'user_id',
    'programme_id',
    'intake',
    'status',
    'date_of_birth',
    'gender',
    'national_id',
    'phone',
    'address',
    'guardian_name',
    'guardian_phone',
    'previous_school',
    'kcse_grade',
    'kcse_year',
    'fee_cents',
    'fee_paid_at',
    'fee_reference',
    'submitted_at',
    'decided_at',
    'decided_by',
    'decision_note',
    'student_id',
])]
class Application extends Model
{
    /** @use HasFactory<ApplicationFactory> */
    use Auditable, BelongsToCampus, HasFactory;

    /**
     * Documents every application must carry before it can be submitted.
     *
     * @var list<string>
     */
    public const REQUIRED_DOCUMENTS = ['national_id', 'certificate'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'date_of_birth' => 'date',
            'kcse_year' => 'integer',
            'fee_cents' => 'integer',
            'fee_paid_at' => 'datetime',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    public function isDraft(): bool
    {
        return $this->status === ApplicationStatus::Draft;
    }

    public function isFeeOutstanding(): bool
    {
        return $this->fee_cents > 0 && $this->fee_paid_at === null;
    }

    public function canBeShortlisted(): bool
    {
        return $this->status === ApplicationStatus::Submitted && ! $this->isFeeOutstanding();
    }

    public function canBeAccepted(): bool
    {
        return in_array($this->status, [ApplicationStatus::Submitted, ApplicationStatus::Shortlisted], true)
            && ! $this->isFeeOutstanding();
    }

    public function canBeRejected(): bool
    {
        return in_array($this->status, [ApplicationStatus::Submitted, ApplicationStatus::Shortlisted], true);
    }

    public function hasLetter(): bool
    {
        return in_array($this->status, [ApplicationStatus::Accepted, ApplicationStatus::Converted], true);
    }

    /**
     * Whether the applicant's KCSE grade meets the programme's minimum. Null when the programme sets none.
     */
    public function meetsCriteria(): ?bool
    {
        $minimum = $this->programme->min_kcse_grade;

        if ($minimum === null) {
            return null;
        }

        return $this->kcse_grade !== null && KcseGrade::meets($this->kcse_grade, $minimum);
    }

    /**
     * The required documents that have not been uploaded yet.
     *
     * @return list<string>
     */
    public function missingDocuments(): array
    {
        $uploaded = $this->documents()->pluck('type')->all();

        return array_values(array_diff(self::REQUIRED_DOCUMENTS, $uploaded));
    }
}
