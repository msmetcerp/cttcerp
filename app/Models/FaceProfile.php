<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FaceProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'version',
        'model_name',
        'status',
        'enrollment_reason',
        'twin_disambiguation_required',
        'reference_photo_encrypted_path',
        'consent_version',
        'consented_at',
        'consented_by_user_id',
        'approved_by_warden_id',
        'approved_at',
    ];

    protected $casts = [
        'version' => 'integer',
        'twin_disambiguation_required' => 'boolean',
        'consented_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function consentedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'consented_by_user_id');
    }

    public function approvedByWarden(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_warden_id');
    }

    public function embeddings(): HasMany
    {
        return $this->hasMany(FaceEmbedding::class, 'face_profile_id');
    }

    public function centroidEmbedding(): HasOne
    {
        return $this->hasOne(FaceEmbedding::class, 'face_profile_id')->where('is_centroid', true);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if ($this->reference_photo_encrypted_path) {
            return '/media/' . ltrim($this->reference_photo_encrypted_path, '/');
        }

        return null;
    }

    public function getPosePhotoUrl(string $poseType): ?string
    {
        $pose = strtolower(trim($poseType));
        $path = "biometrics/student_{$this->student_id}_v{$this->version}_{$pose}.jpg";
        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            return "/media/{$path}";
        }

        if ($this->reference_photo_encrypted_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($this->reference_photo_encrypted_path)) {
            return '/media/' . ltrim($this->reference_photo_encrypted_path, '/');
        }

        return null;
    }
}
