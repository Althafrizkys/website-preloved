<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Foto dibuka utuh di memori saat diproses, jadi file kecil yang mengaku beresolusi raksasa ditolak lebih dulu.
 */
class PhotoResolution implements ValidationRule
{
    private const MAX_PIXELS = 50_000_000;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $size = $value instanceof UploadedFile && $value->isValid() ? @getimagesize($value->getRealPath()) : false;

        if ($size !== false && $size[0] * $size[1] > self::MAX_PIXELS) {
            $fail('Resolusi foto terlalu besar. Maksimal 50 megapiksel.');
        }
    }
}
