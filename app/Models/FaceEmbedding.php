<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FaceEmbedding extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'face_profile_id',
        'student_id',
        'qdrant_point_id',
        'pose_type',
        'is_centroid',
        'embedding_encrypted',
        'kms_key_id',
        'quality_score',
        'blur_laplacian',
        'yaw_deg',
        'pitch_deg',
        'created_at',
    ];

    protected $casts = [
        'is_centroid' => 'boolean',
        'quality_score' => 'decimal:4',
        'blur_laplacian' => 'decimal:2',
        'yaw_deg' => 'decimal:2',
        'pitch_deg' => 'decimal:2',
        'created_at' => 'datetime',
    ];

    public function faceProfile(): BelongsTo
    {
        return $this->belongsTo(FaceProfile::class, 'face_profile_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
