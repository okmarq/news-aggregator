<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Lightweight UUID <-> BINARY(16) helper for MySQL.
 *
 * Storage: BINARY(16) (raw UUID bytes) for compactness and index performance.
 * API: UUID strings for readability and interoperability.
 */
final class BinaryUuid
{
    private function __construct() {}

    public static function generateUuid(): string
    {
        // UUIDv7 is time-ordered, so B-Tree locality is much better than v4.
        return (string) Str::uuid7();
    }

    public static function generateBinary(): string
    {
        return self::toBinary(self::generateUuid());
    }

    public static function isUuid(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }

        return (bool) preg_match(
            '/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$/',
            $value
        );
    }

    /**
     * @return string raw 16-byte binary
     */
    public static function toBinary(string $uuid): string
    {
        $hex = strtolower(str_replace('-', '', trim($uuid)));
        if (strlen($hex) !== 32 || !ctype_xdigit($hex)) {
            throw new \InvalidArgumentException('Invalid UUID format.');
        }

        $bin = hex2bin($hex);
        if ($bin === false || strlen($bin) !== 16) {
            throw new \InvalidArgumentException('Invalid UUID bytes.');
        }

        return $bin;
    }

    public static function toUuid(string $binary): string
    {
        // If it's already a UUID string, return as-is.
        if (strlen($binary) === 36 && self::isUuid($binary)) {
            return strtolower($binary);
        }

        if (strlen($binary) !== 16) {
            throw new \InvalidArgumentException('Binary UUID must be 16 bytes.');
        }

        $hex = bin2hex($binary);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12)
        );
    }
}
