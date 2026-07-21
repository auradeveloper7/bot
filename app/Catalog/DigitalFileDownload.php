<?php

namespace App\Catalog;

/**
 * Opaque download handle for future order delivery — no public URL.
 */
final readonly class DigitalFileDownload
{
    /**
     * @param  resource  $stream
     */
    public function __construct(
        public mixed $stream,
        public string $downloadName,
        public string $mimeType,
        public int $sizeBytes,
    ) {}
}
