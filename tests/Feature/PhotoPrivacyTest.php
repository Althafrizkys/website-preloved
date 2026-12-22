<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductMedia;
use App\Models\User;
use App\Services\VideoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhotoPrivacyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
    }

    public function test_foto_barang_disimpan_tanpa_metadata_dan_tetap_tegak(): void
    {
        $media = $this->uploadProduct($this->photoWithLocation(400, 200))->media()->firstOrFail();

        $stored = Storage::disk('public')->get($media->media_url);
        $this->assertStringNotContainsString('LOKASI-RUMAH', $stored);
        $this->assertStringNotContainsString("Exif\0\0", $stored);
        // Orientasi 6: gambar mendatar yang harus diputar 90 derajat searah jarum jam, jadi merah di kiri pindah ke atas.
        [$width, $height] = getimagesizefromstring($stored);
        $this->assertSame([200, 400], [$width, $height]);
        $this->assertRed($stored, 100, 50);
        $this->assertSame(strlen($stored), $media->file_size);
    }

    public function test_foto_barang_punya_thumbnail_webp_yang_dipakai_di_kartu(): void
    {
        $product = $this->uploadProduct($this->photoWithLocation(3000, 1500));
        $media = $product->media()->firstOrFail();

        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($media->media_url));
        $this->assertSame([1000, 2000], [$width, $height]);

        $info = getimagesizefromstring(Storage::disk('public')->get($media->thumbnail_url));
        $this->assertSame([400, 800, 'image/webp'], [$info[0], $info[1], $info['mime']]);

        $this->get(route('home'))->assertSee($media->thumbnail_url)->assertDontSee($media->media_url);
    }

    public function test_thumbnail_ikut_terhapus_bersama_barang(): void
    {
        $product = $this->uploadProduct($this->photoWithLocation(100, 50));
        $this->assertCount(2, Storage::disk('public')->allFiles('products'));

        $this->delete(route('products.destroy', $product))->assertSessionHasNoErrors();

        $this->assertSame([], Storage::disk('public')->allFiles('products'));
    }

    public function test_transparansi_png_tetap_ada(): void
    {
        $image = imagecreatetruecolor(20, 20);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        ob_start();
        imagepng($image);

        $media = $this->uploadProduct(UploadedFile::fake()->createWithContent('logo.png', ob_get_clean()))->media()->firstOrFail();

        foreach ([$media->media_url, $media->thumbnail_url] as $path) {
            $stored = imagecreatefromstring(Storage::disk('public')->get($path));
            $this->assertSame(127, imagecolorsforindex($stored, imagecolorat($stored, 5, 5))['alpha']);
        }
    }

    public function test_foto_dengan_resolusi_berlebihan_ditolak(): void
    {
        // PNG kecil yang mengaku berukuran 20000 x 20000 piksel.
        $header = 'IHDR'.pack('NNCCCCC', 20000, 20000, 8, 2, 0, 0, 0);
        $png = "\x89PNG\r\n\x1a\n".pack('N', 13).$header.pack('N', crc32($header));
        $user = $this->createUser();

        $this->actingAs($user)
            ->post(route('products.store'), $this->productData(UploadedFile::fake()->createWithContent('besar.png', $png)))
            ->assertSessionHasErrors('photos.0');
        $this->actingAs($user)
            ->put(route('profile.update'), ['name' => 'Penjual', 'profile_photo' => UploadedFile::fake()->createWithContent('besar.png', $png)])
            ->assertSessionHasErrors('profile_photo');
    }

    public function test_video_barang_disimpan_tanpa_metadata_dan_ukurannya_tetap(): void
    {
        $box = fn (string $type, string $content) => pack('N', strlen($content) + 8).$type.$content;
        $location = $box('udta', $box("\xA9xyz", '-6.3227+107.3376/'));
        $video = $box('ftyp', 'isom'.pack('N', 512).'isommp42')
            .$box('moov', $box('mvhd', str_repeat("\0", 100)).$box('trak', $box('tkhd', str_repeat("\1", 84)).$location).$location)
            .$box('mdat', 'ISI-VIDEO');

        $media = $this->uploadVideo('video.mp4', $video);

        $stored = Storage::disk('public')->get($media->media_url);
        $this->assertSame(strlen($video), strlen($stored));
        $this->assertStringNotContainsString('107.3376', $stored);
        $this->assertStringNotContainsString('udta', $stored);
        $this->assertStringEndsWith('ISI-VIDEO', $stored);

        // Video lama dibersihkan lewat perintah, dan aman dijalankan berulang kali.
        Storage::disk('public')->put($media->media_url, $video);
        $this->artisan('seklov:rapikan-video')->expectsOutput('1 video dibersihkan, 0 gagal.');
        $this->assertSame($stored, Storage::disk('public')->get($media->media_url));
        $this->artisan('seklov:rapikan-video')->expectsOutput('0 video dibersihkan, 0 gagal.');
        $this->assertCount(1, array_filter(Storage::disk('public')->allFiles('products'), fn ($path) => str_contains($path, '.mp4')));
    }

    public function test_metadata_webm_dihapus_dan_video_rusak_tetap_utuh(): void
    {
        $element = fn (string $id, string $content) => $id.pack('J', (1 << 56) | strlen($content)).$content;
        $header = $element("\x1A\x45\xDF\xA3", "\x42\x82\x84webm");
        $file = tempnam(sys_get_temp_dir(), 'video');

        foreach (['LOKASI-RUMAH', str_repeat('LOKASI-RUMAH', 50)] as $tags) {
            $video = $header.$element("\x18\x53\x80\x67", $element("\x12\x54\xC3\x67", $tags).$element("\x1F\x43\xB6\x75", 'ISI-VIDEO'));
            file_put_contents($file, $video);

            $this->assertTrue((new VideoService)->clean($file));
            $this->assertSame(strlen($video), strlen(file_get_contents($file)));
            $this->assertStringNotContainsString('LOKASI', file_get_contents($file));
            $this->assertStringEndsWith('ISI-VIDEO', file_get_contents($file));
            $this->assertFalse((new VideoService)->clean($file));
        }

        foreach (['', 'bukan video sama sekali', pack('N', 9999).'moovxx'] as $broken) {
            file_put_contents($file, $broken);
            $this->assertFalse((new VideoService)->clean($file));
            $this->assertSame($broken, file_get_contents($file));
        }

        unlink($file);
    }

    public function test_foto_profil_dan_wishlist_disimpan_tanpa_metadata(): void
    {
        $user = $this->createUser();
        $category = Category::create(['category_name' => 'Buku']);

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Penjual',
            'profile_photo' => $this->photoWithLocation(100, 50),
        ])->assertSessionHasNoErrors();
        $this->post(route('wishlist.store'), [
            'item_name' => 'Kamus',
            'category_id' => $category->category_id,
            'condition' => config('seklov.products.conditions')[0],
            'budget' => 50000,
            'durasi' => 7,
            'image' => $this->photoWithLocation(100, 50),
        ])->assertSessionHasNoErrors();

        foreach ([$user->fresh()->profile_photo, $user->wishlistRequests()->firstOrFail()->image] as $path) {
            $stored = Storage::disk('public')->get($path);
            $this->assertStringNotContainsString('LOKASI-RUMAH', $stored);
            $this->assertSame(50, getimagesizefromstring($stored)[0]);
        }
    }

    public function test_perintah_rapikan_foto_membersihkan_foto_lama(): void
    {
        $product = $this->uploadProduct($this->photoWithLocation(100, 50));
        $media = $product->media()->firstOrFail();
        $disk = Storage::disk('public');
        $old = $this->photoWithLocation(100, 50)->getContent();

        // Keadaan sebelum perbaikan ini: foto mentah dan belum ada thumbnail.
        $disk->delete($media->thumbnail_url);
        $media->update(['thumbnail_url' => null]);
        $disk->put($media->media_url, $old);
        $disk->put('profiles/lama.jpg', $old);
        $product->seller->update(['profile_photo' => 'profiles/lama.jpg']);
        $disk->put('wishlists/lama.jpg', $old);
        $product->seller->wishlistRequests()->create([
            'category_id' => $product->category_id,
            'item_name' => 'Kamus',
            'condition' => $product->condition,
            'budget' => 50000,
            'image' => 'wishlists/lama.jpg',
            'expired_at' => now()->addWeek(),
            'status' => 'aktif',
        ]);
        // File yang sudah hilang tidak boleh menghentikan perintah.
        $product->media()->create(['media_type' => 'foto', 'media_url' => 'products/hilang.jpg', 'file_size' => 1, 'display_order' => 2]);

        $this->artisan('seklov:rapikan-foto')->assertSuccessful();

        $this->assertStringNotContainsString('LOKASI-RUMAH', $disk->get($media->media_url));
        $this->assertStringNotContainsString('LOKASI-RUMAH', $disk->get('profiles/lama.jpg'));
        $this->assertStringNotContainsString('LOKASI-RUMAH', $disk->get('wishlists/lama.jpg'));
        $this->assertTrue($disk->exists($media->fresh()->thumbnail_url));

        // Dijalankan lagi tidak mengompres ulang foto yang sudah bersih.
        $clean = $disk->get($media->media_url);
        $this->artisan('seklov:rapikan-foto')->assertSuccessful();
        $this->assertSame($clean, $disk->get($media->media_url));
    }

    private function uploadVideo(string $name, string $content): ProductMedia
    {
        $product = $this->uploadProduct($this->photoWithLocation(100, 50), ['video' => UploadedFile::fake()->createWithContent($name, $content)]);

        return $product->media()->where('media_type', 'video')->firstOrFail();
    }

    private function uploadProduct(UploadedFile $photo, array $extra = []): Product
    {
        $this->actingAs($this->createUser())
            ->post(route('products.store'), $this->productData($photo) + $extra)
            ->assertSessionHasNoErrors();

        return Product::query()->latest('product_id')->firstOrFail();
    }

    private function productData(UploadedFile $photo): array
    {
        return [
            'product_name' => 'Kamera analog',
            'price' => 500000,
            'category_id' => Category::firstOrCreate(['category_name' => 'Elektronik'])->category_id,
            'condition' => config('seklov.products.conditions')[0],
            'stock' => 1,
            'is_negotiable' => 1,
            'description' => str_repeat('Kondisi terawat dan berfungsi normal. ', 5),
            'photos' => [$photo],
        ];
    }

    private function createUser(array $attributes = []): User
    {
        static $counter = 0;
        $counter++;

        return User::forceCreate(array_merge([
            'name' => 'Penjual '.$counter,
            'email' => 'seller'.$counter.'@example.test',
            'password' => 'password',
            'campus' => 'UNSIKA',
            'cohort' => '2024',
            'is_verified' => true,
            'role' => 'user',
        ], $attributes));
    }

    /** JPEG setengah merah setengah biru dengan EXIF berisi orientasi 6, keterangan, dan arah lintang GPS. */
    private function photoWithLocation(int $width, int $height): UploadedFile
    {
        $image = imagecreatetruecolor($width, $height);
        imagefilledrectangle($image, 0, 0, intdiv($width, 2), $height, imagecolorallocate($image, 255, 0, 0));
        imagefilledrectangle($image, intdiv($width, 2), 0, $width, $height, imagecolorallocate($image, 0, 0, 255));
        ob_start();
        imagejpeg($image);
        $jpeg = ob_get_clean();

        $description = "LOKASI-RUMAH\0";
        $tiff = "MM\0*".pack('N', 8)
            .pack('n', 3)
            .pack('nnNN', 0x010E, 2, strlen($description), 50)
            .pack('nnNnn', 0x0112, 3, 1, 6, 0)
            .pack('nnNN', 0x8825, 4, 1, 64)
            .pack('N', 0)
            .$description."\0"
            .pack('n', 1).pack('nnN', 1, 2, 2)."S\0\0\0".pack('N', 0);
        $exif = "Exif\0\0".$tiff;

        return UploadedFile::fake()->createWithContent(
            'foto.jpg',
            substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2),
        );
    }

    private function assertRed(string $bytes, int $x, int $y): void
    {
        $image = imagecreatefromstring($bytes);
        $color = imagecolorsforindex($image, imagecolorat($image, $x, $y));
        $this->assertGreaterThan(200, $color['red']);
        $this->assertLessThan(60, $color['blue']);
    }
}
