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

        return \is_scalar($id) && preg_match('/^[0-9]{1,20}$/', (string) $id) ? (string) $id : null;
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

        if (!\is_scalar($ms) || !preg_match('/^[0-9]{10,16}$/', (string) $ms)) {
            return null;
        }

        $ms = (int) $ms;

        return $ms > 0 ? intdiv($ms, 1000) : null;
    }
}
