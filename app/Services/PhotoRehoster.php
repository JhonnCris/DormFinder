<?php

namespace App\Services;

use App\Models\ListingPhoto;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Copies a photo that was added by link onto our own storage.
 *
 * Why: remote links break (Facebook image links expire), can be swapped for something else later,
 * and track every visitor. The download is locked down because the address comes from a user:
 * https only, no private or internal addresses, size capped, and the bytes must really be an image.
 */
class PhotoRehoster
{
    private const MAX_BYTES = 4 * 1024 * 1024;

    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** Returns true when the photo now lives on our storage. On any problem the original link is kept. */
    public function rehost(ListingPhoto $photo): bool
    {
        if (! $photo->url || $photo->path) return false;

        $bytes = $this->download($photo->url);
        if ($bytes === null) return false;

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        $ext = self::TYPES[$mime] ?? null;
        if (! $ext || ! @getimagesizefromstring($bytes)) return false;

        $path = "listings/{$photo->listing_id}/".bin2hex(random_bytes(8)).".$ext";
        Storage::disk('public')->put($path, $bytes);
        $photo->forceFill(['path' => $path, 'url' => null])->save();

        return true;
    }

    private function download(string $url): ?string
    {
        if (! $this->isSafeUrl($url)) return null;

        try {
            // No redirects: a redirect could point back at an internal address after our check.
            $res = Http::withUserAgent('DormFinderDavao/1.0')->timeout(10)->withoutRedirecting()
                ->withOptions(['stream' => true])->get($url);

            if (! $res->successful()) return null;

            $stream = $res->toPsrResponse()->getBody();
            $data = '';
            while (! $stream->eof()) {
                $data .= $stream->read(65536);
                if (strlen($data) > self::MAX_BYTES) return null;
            }

            return $data ?: null;
        } catch (\Throwable $e) {
            Log::info('Photo download failed: '.$e->getMessage());

            return null;
        }
    }

    public function isSafeUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) return false;
        if (isset($parts['port']) && $parts['port'] !== 443) return false;

        $ips = filter_var($parts['host'], FILTER_VALIDATE_IP) ? [$parts['host']] : (gethostbynamel($parts['host']) ?: []);
        if (! $ips) return false;

        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return false;
        }

        return true;
    }
}
