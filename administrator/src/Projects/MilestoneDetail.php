<?php

/**
 * @license GNU General Public License version 2 or later
 */

namespace SdpPortal\Component\ServiceDeskPlus\Administrator\Projects;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use SdpPortal\Component\ServiceDeskPlus\Administrator\Requests\RequestTask;

/**
 * One milestone's page: the milestone (as on the project page), its project, description and tasks.
 */
final class MilestoneDetail
{
    /**
     * @param  array{sdpId: string, id: string, title: string, status: string, owner: string, startAt: ?int, endAt: ?int, percent: ?int, taskCount: int}  $milestone
     * @param  list<RequestTask>  $tasks
     */
    public function __construct(
        public readonly string $projectId,
        public readonly string $projectTitle,
        public readonly array $milestone,
        public readonly string $priority,
        public readonly ?int $actualStartAt,
        public readonly ?int $actualEndAt,
        public readonly string $description,
        public readonly array $tasks
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['tasks' => array_map(static fn (RequestTask $t): array => $t->toArray(), $this->tasks)] + get_object_vars($this);
    }

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        $int = static fn (string $k): ?int => isset($a[$k]) ? (int) $a[$k] : null;

        return new self(
            (string) ($a['projectId'] ?? ''),
            (string) ($a['projectTitle'] ?? ''),
            (array) ($a['milestone'] ?? []),
            (string) ($a['priority'] ?? ''),
            $int('actualStartAt'),
            $int('actualEndAt'),
            (string) ($a['description'] ?? ''),
            array_map(static fn (array $t): RequestTask => RequestTask::fromArray($t), array_values((array) ($a['tasks'] ?? [])))
        );
    }
}
