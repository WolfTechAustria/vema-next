<?php

namespace App\Services;

/**
 * Hebt das Speicherlimit für den laufenden Request an, wenn eine Aufgabe mehr
 * braucht als die am Server üblichen 128 MB (höchstens 1 GB).
 */
class MemoryLimit
{
    private const MEGABYTE = 1024 * 1024;

    public function ensure(int $megabytes): void
    {
        $this->raiseTo($megabytes * self::MEGABYTE);
    }

    /**
     * GD hält Bilder unkomprimiert im Speicher (ca. 5 Byte je Pixel).
     */
    public function ensureForImage(string $path): void
    {
        $size = @getimagesize($path);

        if ($size === false) {
            return;
        }

        $this->raiseTo(memory_get_usage() + (int) ($size[0] * $size[1] * 5 * 1.8) + 32 * self::MEGABYTE);
    }

    private function raiseTo(int $required): void
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        if ($limit !== -1 && $required > $limit) {
            ini_set('memory_limit', (string) min($required, 1024 * self::MEGABYTE));
        }
    }
}
