<?php

namespace App\Support;

/**
 * Turns a stored image value into a URL, so product and logo images can live in different places:
 *   "https://..."          used as it is (any CDN)
 *   "cld:folder/name"      Cloudinary public id, resized and optimised (needs CLOUDINARY_CLOUD_NAME in .env)
 *   "images/products/x.svg" a file under public/
 * Returns null when there is nothing to show; the UI then draws a placeholder tile.
 */
class ImageUrl
{
    public static function resolve(?string $value, int $width = 400): ?string
    {
        if (blank($value)) {
            return null;
        }
        if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
            return $value;
        }
        if (str_starts_with($value, 'cld:')) {
            $cloud = config('vendigo.cloudinary.cloud_name');

            return $cloud ? "https://res.cloudinary.com/{$cloud}/image/upload/f_auto,q_auto,w_{$width}/".substr($value, 4) : null;
        }

        return is_file(public_path($value)) ? asset($value) : null;
    }
}
