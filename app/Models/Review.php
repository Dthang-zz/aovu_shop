<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Review extends Model
{
    public const STATUS_VISIBLE = 1;

    protected $table = 'danh_gias';

    public $timestamps = false;

    protected $fillable = [
        'san_pham_id',
        'tai_khoan_id',
        'chi_tiet_don_hang_id',
        'so_sao',
        'noi_dung',
        'ngay_dang',
        'trang_thai',
        'hinh_anh',
        'hinh_anhs',
        'phan_hoi',
    ];

    protected function casts(): array
    {
        return [
            'san_pham_id' => 'integer',
            'tai_khoan_id' => 'integer',
            'chi_tiet_don_hang_id' => 'integer',
            'so_sao' => 'integer',
            'trang_thai' => 'integer',
            'ngay_dang' => 'datetime',
            'hinh_anhs' => 'array',
        ];
    }

    /**
     * Valid image paths of this review (from hinh_anhs, falling back to legacy hinh_anh).
     *
     * @return array<int, string>
     */
    public function imagePaths(): array
    {
        return self::parseImagePaths($this->getAttribute('hinh_anhs'), $this->getAttribute('hinh_anh'));
    }

    /**
     * @return array<int, string>
     */
    public function imageUrls(): array
    {
        return self::urlsFor($this->imagePaths());
    }

    /**
     * Build public URLs from a raw DB row / model attribute pair.
     *
     * @return array<int, string>
     */
    public static function imageUrlsFromRow(object $row): array
    {
        return self::urlsFor(self::parseImagePaths($row->hinh_anhs ?? null, $row->hinh_anh ?? null));
    }

    /**
     * @return array<int, string>
     */
    public static function parseImagePaths(mixed ...$sources): array
    {
        $paths = [];

        foreach ($sources as $source) {
            if (is_string($source)) {
                $trimmed = trim($source);
                if ($trimmed === '') {
                    continue;
                }
                $decoded = json_decode($trimmed, true);
                $source = is_array($decoded) ? $decoded : [$trimmed];
            }

            if (! is_array($source)) {
                continue;
            }

            foreach ($source as $path) {
                if (is_string($path) && trim($path) !== '' && ! Str::contains($path, '..')) {
                    $paths[] = trim($path);
                }
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * @param  array<int, string>  $paths
     * @return array<int, string>
     */
    private static function urlsFor(array $paths): array
    {
        return array_map(
            fn (string $path): string => Str::startsWith($path, ['http://', 'https://'])
                ? $path
                : Storage::disk('public')->url($path),
            $paths
        );
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'san_pham_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(TaiKhoan::class, 'tai_khoan_id');
    }
}
