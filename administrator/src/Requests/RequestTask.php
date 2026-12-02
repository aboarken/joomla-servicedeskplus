<?php

/**
 * @license GNU General Public License version 2 or later
 */

namespace SdpPortal\Component\ServiceDeskPlus\Administrator\Requests;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use SdpPortal\Component\ServiceDeskPlus\Administrator\Support\SdpFields;

/**
 * One task of a request, project or milestone: ID, title, type, owner, status, progress and estimated effort.
 */
final class RequestTask
{
    /**
     * A task row of GET .../tasks; null for a deleted task. Only these seven fields are kept.
     *
     * @param array<string, mixed> $row
     */
    public static function fromSdp(array $row): ?self
    {
        if (filter_var($row['deleted'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return null;
        }

        $status  = SdpFields::name($row, 'status');
        $percent = SdpFields::percent($row);

        return new self(
            SdpFields::displayId($row),
            trim(SdpFields::string($row, 'title')),
            SdpFields::name($row, 'type') !== '' ? SdpFields::name($row, 'type') : SdpFields::name($row, 'task_type'),
            SdpFields::name($row, 'owner'),
            $status,
            // A finished task without a percentage counts as done.
            $percent ?? (SdpFields::isFinishedStatus($status) ? 100 : null),
            SdpFields::effort($row)
        );
    }

    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly string $type,
        public readonly string $owner,
        public readonly string $status,
        public readonly ?int $percent = null,
        public readonly ?string $estimatedEffort = null
    ) {
    }

    /** @return array<string, string|int|null> */
    public function toArray(): array
    {
        return get_object_vars($this);
    }

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            (string) ($a['id'] ?? ''),
            (string) ($a['title'] ?? ''),
            (string) ($a['type'] ?? ''),
            (string) ($a['owner'] ?? ''),
            (string) ($a['status'] ?? ''),
            isset($a['percent']) ? (int) $a['percent'] : null,
            isset($a['estimatedEffort']) ? (string) $a['estimatedEffort'] : null
        );
    }
}
