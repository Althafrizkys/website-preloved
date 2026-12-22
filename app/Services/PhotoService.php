<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Menyimpan foto tanpa metadata. Foto dari HP biasanya membawa koordinat GPS tempat foto diambil.
 */
class PhotoService
{
    public const MAX_SIDE = 2000;

    private const THUMBNAIL_SIDE = 800;

    /**
     * Simpan foto unggahan yang sudah divalidasi dan kembalikan path-nya di disk public.
     */
    public function store(UploadedFile $file, string $directory): string
    {
        $path = $directory.'/'.Str::uuid().'.'.strtolower((string) $file->extension());
        $this->put($path, $this->clean((string) $file->getContent()));

        return $path;
    }

    /**
     * Buat thumbnail WebP di samping foto aslinya. Null kalau fotonya tidak bisa dibaca.
     */
    public function createThumbnail(string $path): ?string
    {
        $image = $this->decode((string) Storage::disk('public')->get($path));

        if ($image === null) {
            return null;
        }

        $thumbnailPath = preg_replace('/\.\w+$/', '', $path).'-kecil.webp';
        $this->put($thumbnailPath, $this->encode($this->fit($image, self::THUMBNAIL_SIDE), IMAGETYPE_WEBP));

        return $thumbnailPath;
    }

    /**
     * Bersihkan foto yang sudah tersimpan. False kalau tidak ada yang perlu diubah.
     */
    public function cleanStored(string $path): bool
    {
        $disk = Storage::disk('public');
        $original = (string) $disk->get($path);

        // Penanda EXIF di JPEG, PNG, dan WebP, serta XMP yang juga bisa memuat lokasi.
        if (preg_match('/Exif\0\0|eXIf|EXIF|ns\.adobe\.com\/xap|XML:com\.adobe\.xmp|XMP /', $original) !== 1) {
            return false;
        }

        $clean = $this->clean($original);

        if ($clean === $original) {
            return false;
        }

        // Ditulis ke file sementara dulu supaya foto lama tidak rusak kalau prosesnya terputus.
        $this->put($path.'.tmp', $clean);

        if (! $disk->move($path.'.tmp', $path)) {
            throw new RuntimeException('Foto gagal disimpan.');
        }

        return true;
    }

    /**
     * Simpan ulang isi gambar saja, sehingga EXIF dan metadata lain hilang.
     */
    private function clean(string $bytes): string
    {
        $type = getimagesizefromstring($bytes)[2] ?? null;

        // GIF dan BMP tidak membawa EXIF, dan menyimpan ulang GIF akan menghilangkan animasinya.
        if (! in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return $bytes;
        }

        $image = $this->decode($bytes);

        if ($image === null) {
            Log::warning('Foto disimpan apa adanya karena tidak bisa diproses.');

            return $bytes;
        }

        return $this->encode($this->fit($image, self::MAX_SIDE), $type);
    }

    private function decode(string $bytes): ?GdImage
    {
        $image = @imagecreatefromstring($bytes);

        if ($image === false) {
            return null;
        }

        imagepalettetotruecolor($image);

        // Diperkecil sebelum diputar supaya hemat memori.
        return $this->turnUpright($this->fit($image, self::MAX_SIDE), $bytes);
    }

    /**
     * Arah foto dari kamera HP dicatat di EXIF, jadi gambarnya diputar sebelum EXIF dibuang.
     */
    private function turnUpright(GdImage $image, string $bytes): GdImage
    {
        if (! function_exists('exif_read_data') || ! str_starts_with($bytes, "\xFF\xD8")) {
            return $image;
        }

        $stream = fopen('php://temp', 'r+b');
        fwrite($stream, $bytes);
        rewind($stream);
        $exif = @exif_read_data($stream);
        fclose($stream);

        $orientation = (int) ($exif['Orientation'] ?? 1);

        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        } elseif ($orientation === 4) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }

        $angle = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => 270,
            default => 0,
        };

        return $angle === 0 ? $image : imagerotate($image, $angle, 0);
    }

    private function fit(GdImage $image, int $maxSide): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = $maxSide / max($width, $height);

        if ($scale >= 1) {
            return $image;
        }

        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));
        $resized = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($resized, false);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $resized;
    }

    private function encode(GdImage $image, int $type): string
    {
        imagesavealpha($image, true);
        ob_start();

        try {
            $encoded = match ($type) {
                IMAGETYPE_JPEG => imagejpeg($image, null, 85),
                IMAGETYPE_PNG => imagepng($image),
                IMAGETYPE_WEBP => imagewebp($image, null, 82),
            };
        } finally {
            $bytes = (string) ob_get_clean();
        }

        if (! $encoded || $bytes === '') {
            throw new RuntimeException('Foto gagal diproses.');
        }

        return $bytes;
    }

    private function put(string $path, string $bytes): void
    {
        if (! Storage::disk('public')->put($path, $bytes)) {
            throw new RuntimeException('Foto gagal disimpan.');
        }
    }
}
