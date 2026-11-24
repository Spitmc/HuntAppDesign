<?php

declare(strict_types=1);

namespace App\Service;

final class ImageDataUri
{
    public static function fromBlob(mixed $blob): ?string
    {
        if (is_resource($blob)) {
            if (0 !== ftell($blob)) {
                rewind($blob);
            }
            $blob = stream_get_contents($blob);
        }

        if (!is_string($blob) || '' === $blob) {
            return null;
        }

        $imageInfo = @getimagesizefromstring($blob);
        $mimeType = $imageInfo['mime'] ?? 'image/jpeg';

        return 'data:'.$mimeType.';base64,'.base64_encode($blob);
    }
}
