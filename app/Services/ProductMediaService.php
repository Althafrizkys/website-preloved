<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductMedia;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ProductMediaService
{
    public function __construct(
        private readonly PhotoService $photos,
        private readonly VideoService $videos,
    ) {}

    /**
     * Simpan media baru dan hapus catatan media yang dipilih dalam transaksi pemanggil.
     *
     * @param  list<int>  $deleteIds
     * @param  list<UploadedFile>  $photos
     * @return list<string> Path file lama yang aman dihapus setelah transaksi berhasil.
     */
    public function sync(Product $product, array $deleteIds, array $photos, ?UploadedFile $video): array
    {
        if ($video !== null) {
            $deleteIds = array_merge(
                $deleteIds,
                $product->media()->where('media_type', 'video')->pluck('media_id')->all(),
            );
        }

        $mediaToDelete = $product->media()
            ->whereIn('media_id', array_unique(array_map('intval', $deleteIds)))
            ->get();
        $oldPaths = $this->paths($mediaToDelete);
        $writtenPaths = [];

        try {
            if ($mediaToDelete->isNotEmpty()) {
                $product->media()
                    ->whereIn('media_id', $mediaToDelete->modelKeys())
                    ->delete();
            }

            foreach ($photos as $photo) {
                array_push($writtenPaths, ...$this->storePhoto($product, $photo));
            }

            if ($video !== null) {
                $writtenPaths[] = $this->storeVideo($product, $video);
            }

            $this->reorder($product);
        } catch (Throwable $exception) {
            try {
                $this->deleteFiles($writtenPaths);
            } catch (Throwable $cleanupException) {
                throw new RuntimeException(
                    'Proses media gagal dan file sementara tidak dapat dibersihkan.',
                    previous: $exception,
                );
            }

            throw $exception;
        }

        return $oldPaths;
    }

    /**
     * @return list<string>
     */
    public function pathsForProduct(Product $product): array
    {
        return $this->paths($product->media()->get());
    }

    /**
     * @param  list<string>  $paths
     */
    public function deleteFiles(array $paths): void
    {
        if ($paths !== [] && ! Storage::disk('public')->delete($paths)) {
            throw new RuntimeException('File media barang tidak dapat dihapus dari penyimpanan.');
        }
    }

    /**
     * @param  Collection<int, ProductMedia>  $media
     * @return list<string>
     */
    private function paths(Collection $media): array
    {
        return $media->flatMap(fn (ProductMedia $item) => [$item->media_url, $item->thumbnail_url])->filter()->values()->all();
    }

    /**
     * @return list<string>
     */
    private function storePhoto(Product $product, UploadedFile $file): array
    {
        $written = [$path = $this->photos->store($file, 'products/'.$product->product_id)];

        try {
            if ($thumbnailPath = $this->photos->createThumbnail($path)) {
                $written[] = $thumbnailPath;
            }

            $product->media()->create([
                'media_type' => 'foto',
                'media_url' => $path,
                'thumbnail_url' => $thumbnailPath,
                'file_size' => Storage::disk('public')->size($path),
                'display_order' => 1,
            ]);
        } catch (Throwable $exception) {
            $this->deleteFiles($written);

            throw $exception;
        }

        return $written;
    }

    private function storeVideo(Product $product, UploadedFile $file): string
    {
        $directory = 'products/'.$product->product_id;
        $extension = strtolower((string) $file->extension());
        $filename = Str::uuid().'.'.$extension;
        // Dibersihkan di file sementara, jadi video yang masih memuat lokasi tidak pernah masuk folder publik.
        $this->videos->clean($file->getRealPath());
        $path = Storage::disk('public')->putFileAs($directory, $file, $filename);

        if ($path === false) {
            throw new RuntimeException('File media barang gagal disimpan.');
        }

        try {
            $product->media()->create([
                'media_type' => 'video',
                'media_url' => $path,
                'file_size' => (int) $file->getSize(),
                'display_order' => 1,
            ]);
        } catch (Throwable $exception) {
            $this->deleteFiles([$path]);

            throw $exception;
        }

        return $path;
    }

    private function reorder(Product $product): void
    {
        $media = $product->media()
            ->orderByRaw("CASE WHEN media_type = 'foto' THEN 0 ELSE 1 END")
            ->orderBy('display_order')
            ->orderBy('media_id')
            ->get();

        foreach ($media as $index => $item) {
            $item->update(['display_order' => $index + 1]);
        }
    }
}
