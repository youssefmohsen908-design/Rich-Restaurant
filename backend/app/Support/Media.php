<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Image handling shared by banners and products.
 * An image is stored either as a relative key on the media disk (uploaded from the device)
 * or as a full https:// URL (pasted link). Both render through url().
 *
 * The media disk is `public` (local volume) on one server, or `s3-public` (object storage + CDN)
 * when several servers share the uploads. Keys are identical on both, so switching needs no DB change.
 */
class Media
{
    public const RULES_FILE = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'mimetypes:image/jpeg,image/png,image/webp,image/gif', 'max:4096', 'dimensions:max_width=4000,max_height=4000'];
    public const RULES_URL = ['nullable', 'url:https', 'max:2000'];

    /** Larger images are rejected before decoding to bound memory use. */
    private const MAX_REENCODE_PIXELS = 12_000_000;

    public static function disk(): string
    {
        return (string) config('rich.media_disk', 'public');
    }

    public static function isLocal(): bool
    {
        return config('filesystems.disks.' . static::disk() . '.driver') === 'local';
    }

    public static function isExternal(?string $path): bool
    {
        return $path !== null && str_starts_with($path, 'https://');
    }

    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (str_starts_with($path, '/media/catalog/')) {
            return asset(ltrim($path, '/'));
        }
        if (static::isExternal($path)) {
            return $path;
        }

        $path = ltrim($path, '/');

        // Local volume: served by nginx at /storage. Object storage: the CDN URL (MEDIA_CDN_URL).
        return static::isLocal() ? asset('storage/' . $path) : Storage::disk(static::disk())->url($path);
    }

    public static function catalogSrcset(?string $path): ?string
    {
        if (! is_string($path) || ! str_starts_with($path, '/media/catalog/') || ! str_ends_with($path, '.webp')) {
            return null;
        }
        // Density candidate descriptors are recalculated from the actual stored dimensions (including portrait images).
        $full = ltrim($path, '/');
        $small = substr($full, 0, -5) . '-480.webp';
        $sizes = config('catalog_assets');
        return isset($sizes[$full], $sizes[$small])
            ? asset($small) . ' ' . $sizes[$small] . 'w, ' . asset($full) . ' ' . $sizes[$full] . 'w'
            : null;
    }

    public static function delete(?string $path): void
    {
        if ($path && ! str_starts_with($path, '/media/catalog/') && ! static::isExternal($path)) {
            try {
                Storage::disk(static::disk())->delete($path);
            } catch (Throwable $e) {
                // A leftover file is harmless; a failed storage call must not break saving the product.
                report($e);
            }
        }
    }

    /**
     * Works out the image value to save, from the form fields
     * `image` (file), `image_url` (link) and `remove_image` (checkbox).
     * The old uploaded file is removed when it gets replaced.
     */
    public static function resolve(Request $request, ?string $current, string $directory): ?string
    {
        if ($request->hasFile('image')) {
            try {
                $new = static::store($request->file('image'), $directory);
            } catch (Throwable $e) {
                report($e);
                throw ValidationException::withMessages(['image' => __('تعذّر رفع الصورة الآن. حاول مرة أخرى بعد قليل.')]);
            }
            static::delete($current);

            return $new;
        }

        $link = trim((string) $request->input('image_url', ''));
        if ($link !== '') {
            if ($link !== $current) {
                static::delete($current);
            }

            return $link;
        }

        if ($request->boolean('remove_image')) {
            static::delete($current);

            return null;
        }

        return $current;
    }

    /**
     * Saves an uploaded image under a random name. JPEG/PNG/WebP files are decoded, shrunk to a sensible size for the web
     * (see maxSide) and re-encoded, which drops EXIF/GPS data and any payload hidden after the image data;
     * GIFs become static PNGs.
     */
    private static function store(UploadedFile $file, string $directory): string
    {
        $disk = Storage::disk(static::disk());

        if ($clean = static::reencode($file, $directory)) {
            [$bytes, $ext] = $clean;

            return static::put($disk, $directory, $bytes, $ext);
        }

        throw new RuntimeException('The image could not be safely decoded. Use JPEG, PNG, WebP or GIF below 12 megapixels.');
    }

    private static function put($disk, string $directory, string $bytes, string $ext): string
    {
        $key = trim($directory, '/') . '/' . Str::random(40) . '.' . $ext;
        if ($disk->put($key, $bytes) === false) {
            throw new RuntimeException('Could not write the image to the media disk.');
        }

        return $key;
    }

    /** Longest side (px) kept for an image of this folder: big enough for retina screens, small enough to load fast. */
    public static function maxSide(string $directory): int
    {
        return match (trim($directory, '/')) {
            'banners' => 1800,
            'products' => 1100,
            default => 1200,
        };
    }

    /** @return array{0:string,1:string}|null  [bytes, extension], or null to store the original file */
    private static function reencode(UploadedFile $file, string $directory): ?array
    {
        $path = $file->getRealPath();
        $size = $path ? @getimagesize($path) : false;
        if (! $path || ! $size) {
            return null;
        }

        return static::encode((string) file_get_contents($path), (string) $file->getMimeType(), $size, static::maxSide($directory), $path);
    }

    /**
     * Decodes JPEG/PNG/WebP bytes, applies the EXIF rotation, shrinks to $maxSide and encodes again.
     *
     * @param  array  $size        result of getimagesize()
     * @param  string|null $exifSource  file path (or data:// URI) to read the EXIF orientation from
     * @return array{0:string,1:string}|null  [bytes, extension], or null when the image cannot or should not be re-encoded
     */
    private static function encode(string $data, string $mime, array $size, int $maxSide, ?string $exifSource = null): ?array
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $level = ob_get_level();

        try {
            if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true) || $size[0] * $size[1] > self::MAX_REENCODE_PIXELS) {
                return null;
            }

            $img = @imagecreatefromstring($data);
            if ($img === false) {
                return null;
            }

            if ($mime === 'image/jpeg' && $exifSource !== null && function_exists('exif_read_data')) {
                $angle = match ((int) (@exif_read_data($exifSource)['Orientation'] ?? 1)) {
                    3 => 180, 6 => -90, 8 => 90, default => 0,
                };
                if ($angle !== 0 && ($rotated = imagerotate($img, $angle, 0)) !== false) {
                    $img = $rotated;
                }
            }

            // Keep transparency while scaling.
            if ($mime !== 'image/jpeg') {
                imagealphablending($img, false);
                imagesavealpha($img, true);
            }

            $w = imagesx($img);
            $h = imagesy($img);
            if (max($w, $h) > $maxSide) {
                $scaled = $w >= $h
                    ? imagescale($img, $maxSide, -1, IMG_BICUBIC)
                    : imagescale($img, max(1, (int) round($w * $maxSide / $h)), $maxSide, IMG_BICUBIC);
                if ($scaled !== false) {
                    $img = $scaled;
                    if ($mime !== 'image/jpeg') {
                        imagealphablending($img, false);
                        imagesavealpha($img, true);
                    }
                }
            }

            ob_start();
            $ok = false;
            $ext = 'jpg';
            if (in_array($mime, ['image/png', 'image/gif'], true)) {
                $ok = imagepng($img, null, 6);
                $ext = 'png';
            } elseif ($mime === 'image/webp') {
                $ok = imagewebp($img, null, 82);
                $ext = 'webp';
            } else {
                imageinterlace($img, true);   // progressive JPEG: shows a blurry preview while it loads
                $ok = imagejpeg($img, null, 82);
            }
            $bytes = (string) ob_get_clean();
            unset($img);

            return $ok && $bytes !== '' ? [$bytes, $ext] : null;
        } catch (Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }

            return null;   // caller rejects the original
        }
    }

    // ------------------------------------------------------------------------------------------------------------
    // Importing images that were linked from another website (rich:localize-images)
    // ------------------------------------------------------------------------------------------------------------

    private const IMPORT_MAX_BYTES = 10_485_760;   // 10 MB
    private const IMPORT_MAX_REDIRECTS = 3;

    /** Downloads the bytes of an https:// image. Only public hosts are contacted (no localhost / private networks). */
    public static function download(string $url): string
    {
        for ($hop = 0; $hop <= self::IMPORT_MAX_REDIRECTS; $hop++) {
            $ips = static::publicAddresses($url);
            $host = (string) parse_url($url, PHP_URL_HOST);

            try {
                $response = Http::timeout(25)->connectTimeout(8)
                    ->withOptions([
                        'allow_redirects' => false,
                        'progress' => static function ($total, $downloaded): void {
                            if (max($total, $downloaded) > self::IMPORT_MAX_BYTES) {
                                throw new RuntimeException('The image is larger than 10 MB.');
                            }
                        },
                        // Connect to the address that was just checked, so the name cannot resolve somewhere else a moment later.
                        'curl' => [CURLOPT_RESOLVE => ["{$host}:443:{$ips[0]}"]],
                    ])
                    ->withHeaders(['Accept' => 'image/*', 'User-Agent' => 'RichCafe-ImageImport/1.0'])
                    ->get($url);
            } catch (ConnectionException $e) {
                throw new RuntimeException('Could not reach ' . $host . '.');
            }

            if (in_array($response->status(), [301, 302, 303, 307, 308], true) && $response->header('Location') !== '') {
                $url = (string) $response->header('Location');
                continue;
            }
            if (! $response->successful()) {
                throw new RuntimeException('The server answered HTTP ' . $response->status() . '.');
            }
            $body = $response->body();
            if ($body === '' || strlen($body) > self::IMPORT_MAX_BYTES) {
                throw new RuntimeException('The image is empty or larger than 10 MB.');
            }

            return $body;
        }

        throw new RuntimeException('Too many redirects.');
    }

    /**
     * Validates that $url is a plain https:// address on a public host and returns the host's IP addresses.
     *
     * @return list<string>
     */
    public static function publicAddresses(string $url): array
    {
        $parts = parse_url($url);
        if (! $parts || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
            || (isset($parts['port']) && (int) $parts['port'] !== 443)) {
            throw new RuntimeException('Only plain https:// addresses (port 443) are allowed.');
        }

        $host = trim((string) $parts['host'], '[]');
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        if ($ips === []) {
            throw new RuntimeException("The address {$host} could not be resolved.");
        }
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)) {
                throw new RuntimeException("{$host} points to a private or reserved address.");
            }
        }

        return array_values($ips);
    }

    /**
     * Stores downloaded image bytes on the media disk (validated, shrunk, re-encoded, random name) and returns the key.
     *
     * @throws RuntimeException when the bytes are not a usable image
     */
    public static function storeBytes(string $bytes, string $directory): string
    {
        $size = @getimagesizefromstring($bytes);
        $mime = $size['mime'] ?? '';
        if (! $size || ! in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
            throw new RuntimeException('The file is not a JPEG, PNG, WebP or GIF image.');
        }
        if ($size[0] > 6000 || $size[1] > 6000) {
            throw new RuntimeException('The image is larger than 6000 px.');
        }

        $disk = Storage::disk(static::disk());
        $clean = static::encode($bytes, $mime, $size, static::maxSide($directory), 'data://' . $mime . ';base64,' . base64_encode($bytes));
        if ($clean) {
            return static::put($disk, $directory, $clean[0], $clean[1]);
        }

        throw new RuntimeException('The image could not be safely decoded.');
    }
}
