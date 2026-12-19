<?php

namespace App\Modules\Catalog\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Sends a product photo to Cloudinary (signed upload, done on the server so the secret never reaches the browser)
 * and returns the value stored in products.image_path: "cld:<public_id>", which ImageUrl turns into a resized URL.
 */
class CloudinaryUploader
{
    public function configured(): bool
    {
        return filled(config('vendigo.cloudinary.cloud_name')) && filled(config('vendigo.cloudinary.api_key')) && filled(config('vendigo.cloudinary.api_secret'));
    }

    public function upload(UploadedFile $file): string
    {
        if (! $this->configured()) {
            throw new RuntimeException('Cloudinary is not configured.');
        }

        $cfg = config('vendigo.cloudinary');
        $params = ['folder' => $cfg['folder'], 'timestamp' => time()];
        ksort($params);
        $signature = sha1(urldecode(http_build_query($params)).$cfg['api_secret']);

        $response = Http::timeout(30)->attach('file', $file->get(), $file->getClientOriginalName())
            ->post("https://api.cloudinary.com/v1_1/{$cfg['cloud_name']}/image/upload", $params + ['api_key' => $cfg['api_key'], 'signature' => $signature]);

        if (! $response->successful() || ! $response->json('public_id')) {
            throw new RuntimeException('Cloudinary rejected the upload.');
        }

        return 'cld:'.$response->json('public_id');
    }
}
