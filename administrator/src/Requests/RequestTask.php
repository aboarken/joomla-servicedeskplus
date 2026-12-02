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
    /** Closed, completed or resolved. */
    public function isFinished(): bool
    {
        return SdpFields::isFinishedStatus($this->status);
    }

    /**
     * The tasks of a GET .../tasks answer, without deleted ones, by the ID shown, smallest first.
     *
     * @param  list<array<string, mixed>>  $rows
     *
     * @return list<self>
     */
    public static function listFromSdp(array $rows): array
    {
        $tasks = array_values(array_filter(array_map(static fn (array $row): ?self => self::fromSdp($row), $rows)));
        usort($tasks, static fn (self $a, self $b): int => SdpFields::idOrder($a->id) <=> SdpFields::idOrder($b->id));

        return $tasks;
    }

    /**
     * A task row of GET .../tasks; null for a deleted task. Only these eight fields are kept.
     *
     * @param array<string, mixed> $row
     */
    public static function fromSdp(array $row): ?self
    {
        if (filter_var($row['deleted'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return null;
        }

        $status   = SdpFields::name($row, 'status');
        $percent  = SdpFields::percent($row);
        $finished = SdpFields::isFinishedStatus($status);
        $due      = SdpFields::timestamp($row, 'due_by_time') ?? SdpFields::timestamp($row, 'scheduled_end_time');

        // ServiceDesk Plus's own "overdue" flag where it sends one; otherwise past its due date and not finished.
        $overdue = !$finished && (\array_key_exists('overdue', $row)
            ? filter_var($row['overdue'], FILTER_VALIDATE_BOOLEAN)
            : ($due !== null && $due < time()));

        return new self(
            SdpFields::displayId($row),
            trim(SdpFields::string($row, 'title')),
            SdpFields::name($row, 'type') !== '' ? SdpFields::name($row, 'type') : SdpFields::name($row, 'task_type'),
            SdpFields::name($row, 'owner'),
            $status,
            // A finished task without a percentage counts as done.
            $percent ?? ($finished ? 100 : null),
            SdpFields::effort($row),
            $overdue
        );
    }

    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly string $type,
        public readonly string $owner,
        public readonly string $status,
        public readonly ?int $percent = null,
        public readonly ?string $estimatedEffort = null,
        public readonly bool $overdue = false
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
            isset($a['estimatedEffort']) ? (string) $a['estimatedEffort'] : null,
            (bool) ($a['overdue'] ?? false)
        );
    }
}
