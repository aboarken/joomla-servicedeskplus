<?php

/**
 * @license GNU General Public License version 2 or later
 */

namespace SdpPortal\Component\ServiceDeskPlus\Administrator\Support;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Readers for SDP v3 field shapes: lookup objects {id, name} and dates {value: epoch ms, display_value}.
 */
final class SdpFields
{
    /** @param array<string, mixed> $entity */
    public static function name(array $entity, string $key): string
    {
        $value = $entity[$key] ?? null;

        if (\is_array($value)) {
            $value = $value['name'] ?? '';
        }

        return \is_scalar($value) ? trim((string) $value) : '';
    }

    /** @param array<string, mixed> $entity */
    public static function id(array $entity, string $key): ?string
    {
        $value = $entity[$key] ?? null;
        $id    = \is_array($value) ? ($value['id'] ?? null) : null;

        return \is_scalar($id) && preg_match('/^[0-9]{1,20}$/D', (string) $id) ? (string) $id : null;
    }

    /**
     * A 0–100 percentage field (number, numeric string or {value}), or null when missing.
     *
     * @param array<string, mixed> $entity
     */
    public static function percent(array $entity, string $key = 'percentage_completion'): ?int
    {
        $value = $entity[$key] ?? null;
        $value = \is_array($value) ? ($value['value'] ?? null) : $value;

        return is_numeric($value) ? max(0, min(100, (int) round((float) $value))) : null;
    }

    /**
     * Hours field such as "estimated_hours" ("45", "12.50", 45 or {value}), formatted without
     * trailing zeros ("45", "12.5"); null when missing or not a number.
     *
     * @param array<string, mixed> $entity
     */
    public static function hours(array $entity, string $key): ?string
    {
        $value = $entity[$key] ?? null;
        $value = \is_array($value) ? ($value['value'] ?? null) : $value;

        if (!is_numeric($value) || (float) $value < 0) {
            return null;
        }

        return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    }

    /**
     * A task's "estimated_effort" ({days, hours, minutes, display_value}) as ServiceDesk Plus
     * shows it, for example "4 Days 2 Hrs 55 Mins"; null when not set ("-" or all zero).
     *
     * @param array<string, mixed> $entity
     */
    public static function effort(array $entity, string $key = 'estimated_effort'): ?string
    {
        $value = $entity[$key] ?? null;

        if (!\is_array($value)) {
            return null;
        }

        $parts = array_map(static fn (string $k): int => is_numeric($value[$k] ?? null) ? (int) $value[$k] : 0, ['days', 'hours', 'minutes']);

        if (array_sum($parts) === 0) {
            return null;
        }

        $display = \is_scalar($value['display_value'] ?? null) ? trim((string) $value['display_value']) : '';

        if ($display !== '' && $display !== '-') {
            return $display;
        }

        [$d, $h, $m] = $parts;

        return trim(($d ? $d . ' d ' : '') . ($h ? $h . ' h ' : '') . ($m ? $m . ' min' : ''));
    }

    /**
     * Sort key for an ID as shown (for example "41" or "MS-41"): its number, compared as a number
     * (shorter is smaller), then the ServiceDesk Plus ID. Sorting by it gives 9, 41, 42, 100.
     *
     * @return array{int, string, int, string}
     */
    public static function idOrder(string $shown, string $sdpId = ''): array
    {
        $digits = ltrim((string) preg_replace('/\D+/', '', $shown), '0');

        if ($digits === '') {
            $digits = $sdpId !== '' ? $sdpId : $shown;
        }

        return [\strlen($digits), $digits, \strlen($sdpId), $sdpId];
    }

    /** Statuses after which a task or milestone counts as finished (100 %). */
    public static function isFinishedStatus(string $status): bool
    {
        return \in_array(mb_strtolower(trim($status)), ['closed', 'completed', 'resolved', 'done'], true);
    }

    /**
     * The number ServiceDesk Plus shows for a record: its display ID where the build has one
     * (a plain value or {value, display_value}), otherwise its ID.
     *
     * @param array<string, mixed> $entity
     */
    public static function displayId(array $entity): string
    {
        $display = $entity['display_id'] ?? null;

        if (\is_array($display)) {
            $display = $display['display_value'] ?? $display['value'] ?? null;
        }

        if (\is_scalar($display) && trim((string) $display) !== '') {
            return trim((string) $display);
        }

        return self::string($entity, 'id');
    }

    /** @param array<string, mixed> $entity */
    public static function string(array $entity, string $key): string
    {
        $value = $entity[$key] ?? '';

        return \is_scalar($value) ? (string) $value : '';
    }

    /**
     * Unix timestamp (seconds) of an SDP date field, or null.
     *
     * @param array<string, mixed> $entity
     */
    public static function timestamp(array $entity, string $key): ?int
    {
        $value = $entity[$key] ?? null;
        $ms    = \is_array($value) ? ($value['value'] ?? null) : $value;

        if (!\is_scalar($ms) || !preg_match('/^[0-9]{10,16}$/D', (string) $ms)) {
            return null;
        }

        $ms = (int) $ms;

        return $ms > 0 ? intdiv($ms, 1000) : null;
    }
}
