<?php

namespace App\Models;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** An issued course-completion certificate (never deleted; revocable). */
class Certificate extends Model
{
    protected $primaryKey = 'certificate_id';

    protected $fillable = [
        'certificate_no', 'verification_code', 'student_id', 'course_id', 'enrollment_id', 'user_id',
        'student_name', 'student_code', 'course_code', 'course_name', 'lessons_completed',
        'completed_at', 'issued_at', 'issued_by', 'status', 'revoked_at', 'revoked_by', 'revoke_reason',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
        'issued_at' => 'datetime',
        'revoked_at' => 'datetime',
        'lessons_completed' => 'integer',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id', 'student_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id', 'course_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    public function isValid(): bool
    {
        return $this->status === 'valid';
    }

    public static function newVerificationCode(): string
    {
        do {
            $code = strtoupper(Str::random(4).'-'.Str::random(4).'-'.Str::random(4));
        } while (static::where('verification_code', $code)->exists());

        return $code;
    }

    public static function nextNumber(): string
    {
        $year = now()->year;
        $last = static::where('certificate_no', 'like', "SPI-{$year}-%")->orderByDesc('certificate_no')->value('certificate_no');
        $n = $last ? ((int) substr($last, -6)) + 1 : 1;

        return sprintf('SPI-%d-%06d', $year, $n);
    }

    /** Public page anyone can open (from the QR code) to check the certificate. */
    public function verifyUrl(): string
    {
        return route('certificates.verify', $this->verification_code);
    }

    /** QR code pointing at the verification page, as inline SVG markup. */
    public function qrSvg(int $size = 160): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size, 1), new SvgImageBackEnd));
        $svg = $writer->writeString($this->verifyUrl());

        return preg_replace('/^<\?xml[^>]*\?>\s*/', '', $svg);
    }
}
