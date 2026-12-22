<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Menghapus metadata video (lokasi GPS, model HP, waktu rekam) tanpa mengubah gambar dan suaranya.
 *
 * Bagian metadata ditimpa di tempat dengan blok kosong berukuran sama, karena video menyimpan posisi
 * datanya sebagai alamat byte. Jadi server tidak perlu ffmpeg dan video tidak di-encode ulang.
 */
class VideoService
{
    /** Bagian MP4/MOV yang hanya berisi metadata. */
    private const MP4_METADATA = ['udta', 'meta', 'uuid'];

    private const WEBM_SEGMENT = "\x18\x53\x80\x67";

    private const WEBM_TAGS = "\x12\x54\xC3\x67";

    /**
     * Bersihkan video yang sudah tersimpan. False kalau tidak ada yang perlu diubah.
     */
    public function cleanStored(string $path): bool
    {
        $disk = Storage::disk('public');
        $temporary = $path.'.tmp';

        // Dikerjakan di salinan dulu supaya video lama tidak rusak kalau prosesnya terputus.
        if (! $disk->copy($path, $temporary)) {
            throw new RuntimeException('Video gagal disalin.');
        }

        if (! $this->clean($disk->path($temporary))) {
            $disk->delete($temporary);

            return false;
        }

        if (! $disk->move($temporary, $path)) {
            throw new RuntimeException('Video gagal disimpan.');
        }

        return true;
    }

    /**
     * Timpa metadata di file ini. True kalau ada yang dihapus.
     */
    public function clean(string $file): bool
    {
        $handle = fopen($file, 'r+b');

        if ($handle === false) {
            throw new RuntimeException('Video tidak bisa dibuka.');
        }

        try {
            $size = (int) fstat($handle)['size'];

            return $this->read($handle, 0, 4) === "\x1A\x45\xDF\xA3"
                ? $this->cleanWebm($handle, 0, $size)
                : $this->cleanMp4($handle, 0, $size);
        } catch (RuntimeException $exception) {
            Log::warning('Metadata video tidak bisa dibersihkan seluruhnya: '.$exception->getMessage());

            return false;
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  resource  $handle
     */
    private function cleanMp4($handle, int $position, int $end): bool
    {
        $changed = false;

        while ($position + 8 <= $end) {
            ['size' => $size, 'type' => $type] = unpack('Nsize/a4type', $this->read($handle, $position, 8));
            $header = 8;

            if ($size === 1) {
                $size = unpack('J', $this->read($handle, $position + 8, 8))[1];
                $header = 16;
            } elseif ($size === 0) {
                $size = $end - $position;
            }

            if ($size < $header || $size > $end - $position) {
                throw new RuntimeException('Struktur MP4 tidak valid.');
            }

            if (in_array($type, self::MP4_METADATA, true)) {
                $this->write($handle, $position + 4, 'free');
                $this->blank($handle, $position + $header, $size - $header);
                $changed = true;
            } elseif (in_array($type, ['moov', 'trak'], true)) {
                $changed = $this->cleanMp4($handle, $position + $header, $position + $size) || $changed;
            }

            $position += $size;
        }

        return $changed;
    }

    /**
     * @param  resource  $handle
     */
    private function cleanWebm($handle, int $position, int $end): bool
    {
        $changed = false;

        while ($position + 2 <= $end) {
            $idLength = $this->vintLength($this->read($handle, $position, 1));
            $id = $this->read($handle, $position, $idLength);
            $first = $this->read($handle, $position + $idLength, 1);
            $sizeLength = $this->vintLength($first);
            $size = ord($first) & (0xFF >> $sizeLength);

            foreach (str_split(substr($this->read($handle, $position + $idLength, $sizeLength), 1)) as $byte) {
                $size = ($size << 8) | ord($byte);
            }

            $content = $position + $idLength + $sizeLength;

            // Semua bit ukuran bernilai 1 berarti "sampai akhir file".
            if ($size === (1 << (7 * $sizeLength)) - 1) {
                $size = $end - $content;
            }

            if ($size > $end - $content) {
                throw new RuntimeException('Struktur WebM tidak valid.');
            }

            if ($id === self::WEBM_SEGMENT) {
                return $this->cleanWebm($handle, $content, $content + $size);
            }

            if ($id === self::WEBM_TAGS) {
                $total = $content + $size - $position;
                // Elemen Void: ukuran 1 byte untuk blok pendek, 8 byte untuk sisanya.
                $void = $total < 129 ? "\xEC".chr(0x80 | ($total - 2)) : "\xEC".pack('J', (1 << 56) | ($total - 9));
                $this->write($handle, $position, $void);
                $this->blank($handle, $position + strlen($void), $total - strlen($void));
                $changed = true;
            }

            $position = $content + $size;
        }

        return $changed;
    }

    private function vintLength(string $byte): int
    {
        for ($length = 1; $length <= 8; $length++) {
            if (ord($byte) & (0x100 >> $length)) {
                return $length;
            }
        }

        throw new RuntimeException('Struktur WebM tidak valid.');
    }

    /**
     * @param  resource  $handle
     */
    private function read($handle, int $position, int $length): string
    {
        fseek($handle, $position);
        $bytes = (string) fread($handle, $length);

        if (strlen($bytes) !== $length) {
            throw new RuntimeException('File video terpotong.');
        }

        return $bytes;
    }

    /**
     * @param  resource  $handle
     */
    private function write($handle, int $position, string $bytes): void
    {
        fseek($handle, $position);

        if (fwrite($handle, $bytes) !== strlen($bytes)) {
            throw new RuntimeException('File video tidak bisa ditulis.');
        }
    }

    /**
     * @param  resource  $handle
     */
    private function blank($handle, int $position, int $length): void
    {
        while ($length > 0) {
            $chunk = min($length, 65536);
            $this->write($handle, $position, str_repeat("\0", $chunk));
            $position += $chunk;
            $length -= $chunk;
        }
    }
}
