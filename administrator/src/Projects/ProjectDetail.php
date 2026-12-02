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
 * One project's page: the project, its description, members, milestones and tasks.
 * Rows are plain arrays of display text, built by ProjectService.
 */
final class ProjectDetail
{
    /**
     * @param  list<array{name: string, roles: string, department: string, jobTitle: string}>  $members
     * @param  list<array{sdpId: string, id: string, title: string, status: string, owner: string, startAt: ?int, endAt: ?int, percent: ?int, taskCount: int}>  $milestones
     * @param  list<RequestTask>  $tasks
     * @param  array<string, int>  $stats  milestones, milestonesDone, tasks, tasksDone, tasksOverdue
     */
    public function __construct(
        public readonly Project $project,
        public readonly string $description,
        public readonly array $members,
        public readonly array $milestones,
        public readonly array $tasks,
        public readonly array $stats = []
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'project'     => $this->project->toArray(),
            'description' => $this->description,
            'members'     => $this->members,
            'milestones'  => $this->milestones,
            'tasks'       => array_map(static fn (RequestTask $t): array => $t->toArray(), $this->tasks),
            'stats'       => $this->stats,
        ];
    }

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            Project::fromArray((array) ($a['project'] ?? [])),
            (string) ($a['description'] ?? ''),
            array_values((array) ($a['members'] ?? [])),
            array_values((array) ($a['milestones'] ?? [])),
            array_map(static fn (array $t): RequestTask => RequestTask::fromArray($t), array_values((array) ($a['tasks'] ?? []))),
            array_map('intval', (array) ($a['stats'] ?? []))
        );
    }
}
