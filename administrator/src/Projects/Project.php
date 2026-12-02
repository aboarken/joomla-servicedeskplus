<?php

/**
 * @license GNU General Public License version 2 or later
 */

namespace SdpPortal\Component\ServiceDeskPlus\Administrator\Projects;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects


use SdpPortal\Component\ServiceDeskPlus\Administrator\Support\SdpFields;

/**
 * A project as listed on My Projects, with the user's own roles in it.
 */
final class Project
{
    /**
     * @param  list<string>  $myRoles  the user's roles in the project ("Owner" when they own it)
     */
    public function __construct(
        public readonly string $id,
        public readonly string $displayId,
        public readonly string $title,
        public readonly string $status,
        public readonly string $owner,
        public readonly string $priority,
        public readonly string $type,
        public readonly ?int $startAt,
        public readonly ?int $endAt,
        public readonly ?int $actualStartAt,
        public readonly ?int $actualEndAt,
        public readonly ?int $percent,
        public readonly array $myRoles,
        public readonly ?string $estimatedHours = null
    ) {
    }

    public function withPercent(?int $percent): self
    {
        $a            = $this->toArray();
        $a['percent'] = $percent;

        return self::fromArray($a);
    }

    /** Completed, Closed and Canceled projects are done; every other status is active. */
    public function isDone(): bool
    {
        return \in_array(mb_strtolower($this->status), ['completed', 'closed', 'canceled', 'cancelled'], true);
    }

    /**
     * @param  array<string, mixed>  $p
     * @param  list<string>          $myRoles
     */
    public static function fromSdp(array $p, array $myRoles): self
    {
        return new self(
            SdpFields::string($p, 'id'),
            SdpFields::displayId($p),
            trim(SdpFields::string($p, 'title')),
            SdpFields::name($p, 'status'),
            SdpFields::name($p, 'owner'),
            SdpFields::name($p, 'priority'),
            // "type" in the API documentation; "project_type" in some builds.
            SdpFields::name($p, 'type') !== '' ? SdpFields::name($p, 'type') : SdpFields::name($p, 'project_type'),
            SdpFields::timestamp($p, 'scheduled_start_time'),
            SdpFields::timestamp($p, 'scheduled_end_time'),
            SdpFields::timestamp($p, 'actual_start_time'),
            SdpFields::timestamp($p, 'actual_end_time'),
            SdpFields::percent($p) ?? SdpFields::percent($p, 'percent_completion'),
            $myRoles,
            SdpFields::hours($p, 'estimated_hours')
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return get_object_vars($this);
    }

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        $int = static fn (string $k): ?int => isset($a[$k]) ? (int) $a[$k] : null;

        return new self(
            (string) ($a['id'] ?? ''),
            (string) ($a['displayId'] ?? ''),
            (string) ($a['title'] ?? ''),
            (string) ($a['status'] ?? ''),
            (string) ($a['owner'] ?? ''),
            (string) ($a['priority'] ?? ''),
            (string) ($a['type'] ?? ''),
            $int('startAt'),
            $int('endAt'),
            $int('actualStartAt'),
            $int('actualEndAt'),
            $int('percent'),
            array_values(array_map('strval', (array) ($a['myRoles'] ?? []))),
            isset($a['estimatedHours']) ? (string) $a['estimatedHours'] : null
        );
    }
}
