<?php

/**
 * @license GNU General Public License version 2 or later
 */

namespace SdpPortal\Component\ServiceDeskPlus\Administrator\Assets;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Reads values from SDP JSON by dot path ("user.id", "udf_fields.udf_date1").
 */
final class AssetPath
{
    /** @param array<string, mixed> $data */
    public static function get(array $data, string $path): mixed
    {
        if ($path === '') {
            return null;
        }

        $value = $data;

        foreach (explode('.', $path) as $part) {
            if (!\is_array($value) || !\array_key_exists($part, $value)) {
                return null;
            }

            $value = $value[$part];
        }

        return $value;
    }

    /**
     * Scalar text of a value. Lookup objects ({id, name}) give their name.
     *
     * @param array<string, mixed> $data
     */
    public static function text(array $data, string $path): string
    {
        $value = self::get($data, $path);

        if (\is_array($value)) {
            $value = $value['name'] ?? $value['display_value'] ?? $value['value'] ?? null;
        }

        return \is_scalar($value) ? trim((string) $value) : '';
    }

    /**
     * Unix timestamp of a date value: {value: epoch ms} or a bare epoch ms.
     *
     * @param array<string, mixed> $data
     */
    public static function timestamp(array $data, string $path): ?int
    {
        $value = self::get($data, $path);
        $ms    = \is_array($value) ? ($value['value'] ?? null) : $value;

        if (!\is_scalar($ms) || !preg_match('/^[0-9]{10,16}$/D', (string) $ms)) {
            return null;
        }

        $ms = (int) $ms;

        return $ms > 0 ? intdiv($ms, 1000) : null;
    }

    /**
     * Text of the first path that has one.
     *
     * @param array<string, mixed> $data
     * @param list<string>         $paths
     */
    public static function firstText(array $data, array $paths): string
    {
        foreach ($paths as $path) {
            $value = self::text($data, $path);

            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    /**
     * Timestamp of the first path that has one.
     *
     * @param array<string, mixed> $data
     * @param list<string>         $paths
     */
    public static function firstTimestamp(array $data, array $paths): ?int
    {
        foreach ($paths as $path) {
            $value = self::timestamp($data, $path);

            if ($value !== null) {
                return $value;
            }
        }

        return null;
    }
}
