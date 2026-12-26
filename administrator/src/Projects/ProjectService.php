<?php

/**
 * @license GNU General Public License version 2 or later
 */

namespace SdpPortal\Component\ServiceDeskPlus\Administrator\Projects;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Psr\Log\LoggerInterface;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Api\SdpClient;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Api\SdpException;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Audit\AuditCounterInterface;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Audit\AuditLogInterface;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Cache\UserCacheInterface;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Identity\Identity;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Requests\RequestTask;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Security\DecisionLock;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Support\HtmlText;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Support\SdpFields;

/**
 * My Projects: the ServiceDesk Plus projects the user owns or is a member of, read-only.
 *
 * Access follows ServiceDesk Plus: a project is shown only when the user's ServiceDesk Plus
 * account is its owner or is listed in its members (GET /api/v3/projects/{id}/members),
 * with the roles ServiceDesk Plus gives them there. Every project page checks this again; for any
 * other project the answer is "not found", the same as for a project that does not exist.
 */
final class ProjectService
{
    /** Projects read from ServiceDesk Plus; membership is checked on each. */
    public const MAX_PROJECTS = 200;

    /** Shown as the role of the project's owner when the member list gives none. */
    public const ROLE_OWNER = 'Owner';

    /** Bump when Project or ProjectDetail change shape, so older cache entries are ignored. */
    private const CACHE_VERSION = 'v11';

    private const FATAL = [SdpException::NETWORK, SdpException::AUTH, SdpException::NOT_CONFIGURED];

    /** Keys of a member row that may hold the member: "user" in the API documentation. */
    private const MEMBER_KEYS = ['user', 'member', 'technician'];

    /**
     * @param  \Closure(): SdpClient  $clientFactory
     */
    /**
     * Project pages a user may ask for per hour that turn out not to be theirs (or not to exist).
     * After that, such pages answer "not found" without asking ServiceDesk Plus; the user's own
     * projects keep opening.
     */
    public const MAX_MISSES_PER_HOUR = 30;

    /**
     * @param  \Closure(): SdpClient       $clientFactory
     * @param  AuditCounterInterface|null  $counter      counts the user's refused project pages (null: no limit)
     * @param  DecisionLock|null           $lock         one project read per user at a time (null: no lock)
     * @param  int                         $concurrency  ServiceDesk Plus reads sent at once (Integration Settings)
     */
    public function __construct(
        private readonly \Closure $clientFactory,
        private readonly UserCacheInterface $cache,
        private readonly AuditLogInterface $audit,
        private readonly LoggerInterface $logger,
        private readonly ?AuditCounterInterface $counter = null,
        private readonly ?DecisionLock $lock = null,
        private readonly int $concurrency = SdpClient::DEFAULT_CONCURRENCY
    ) {
    }

    /**
     * Run $work for this user alone: parallel page loads of one user wait for the first, and then
     * find its result in the cache instead of asking ServiceDesk Plus again.
     *
     * @template T
     * @param  \Closure(): T  $work
     * @return T
     */
    private function alone(Identity $identity, \Closure $work): mixed
    {
        return $this->lock !== null ? $this->lock->run('projects:' . $identity->joomlaUserId, $work) : $work();
    }

    /** A project page that is not the user's: remembered for the cache time, and counted. */
    private function refuse(Identity $identity, string $cacheKey, string $projectId): never
    {
        $this->audit->record($identity->joomlaUserId, 'project.view', AuditLogInterface::RESULT_DENIED, null, null, 'project:' . $projectId);
        $this->cache->set($identity, $cacheKey, ['notFound' => true]);

        throw new ProjectNotFound();
    }

    /** Whether the user asked for too many project pages that were not theirs in the last hour. */
    private function tooManyMisses(Identity $identity): bool
    {
        return $this->counter !== null && $this->counter->countSince(
            $identity->joomlaUserId,
            'project.view',
            new \DateTimeImmutable('-1 hour', new \DateTimeZone('UTC')),
            [AuditLogInterface::RESULT_DENIED]
        ) >= self::MAX_MISSES_PER_HOUR;
    }

    /**
     * @return list<Project>
     *
     * @throws SdpException
     */
    public function listForUser(Identity $identity): array
    {
        return $this->alone($identity, fn (): array => $this->readList($identity));
    }

    /** @return list<Project> */
    private function readList(Identity $identity): array
    {
        $cacheKey = 'projects:' . self::CACHE_VERSION . ':list';
        $cached   = $this->cache->get($identity, $cacheKey);

        if ($cached !== null) {
            return array_map(static fn (array $p) => Project::fromArray($p), $cached);
        }

        $me      = $identity->sdpUserId();
        $client  = ($this->clientFactory)();
        $rows    = array_values(array_filter(
            $client->listAllProjects(self::MAX_PROJECTS),
            static fn (array $p): bool => (bool) preg_match('/^[1-9][0-9]{0,19}$/D', SdpFields::string($p, 'id'))
                && !filter_var($p['deleted'] ?? false, FILTER_VALIDATE_BOOLEAN)
        ));
        $members = $client->getProjectPartMany(array_map(static fn (array $p): string => SdpFields::string($p, 'id'), $rows), 'members', $this->concurrency);
        $mine    = [];

        foreach ($rows as $row) {
            $id   = SdpFields::string($row, 'id');
            $list = $members[$id] ?? [];

            if ($list instanceof SdpException) {
                if (\in_array($list->getKind(), self::FATAL, true)) {
                    throw $list;
                }

                // Without the member list only ownership can be checked.
                if ($list->getKind() !== SdpException::NOT_FOUND) {
                    $this->logger->warning(\sprintf('Members of project %s could not be read (%s)', $id, $list->getKind()));
                }

                $list = [];
            }

            $roles = $this->rolesOf($row, $list, $me);

            if ($roles !== null) {
                $mine[] = Project::fromSdp($row, $roles);
            }
        }

        $this->cache->set($identity, $cacheKey, array_map(static fn (Project $p): array => $p->toArray(), $mine));

        return $mine;
    }

    /**
     * @throws ProjectNotFound  when the project does not exist or the user is not its owner or a member
     * @throws SdpException
     */
    public function getForUser(Identity $identity, string $projectId): ProjectDetail
    {
        try {
            $projectId = SdpClient::id($projectId);
        } catch (\InvalidArgumentException) {
            throw new ProjectNotFound();
        }

        return $this->alone($identity, fn (): ProjectDetail => $this->readDetail($identity, $projectId));
    }

    private function readDetail(Identity $identity, string $projectId): ProjectDetail
    {
        $cacheKey = 'project:' . self::CACHE_VERSION . ':' . $projectId;
        $cached   = $this->cache->get($identity, $cacheKey);

        if ($cached !== null) {
            // A refusal is remembered too, so asking again costs ServiceDesk Plus nothing.
            if (($cached['notFound'] ?? false) === true) {
                throw new ProjectNotFound();
            }

            return ProjectDetail::fromArray($cached);
        }

        // Past the limit, only projects of the user's own list are still looked up (the list is
        // cached, and read here without taking the user's lock a second time).
        if ($this->tooManyMisses($identity) && !\in_array($projectId, array_map(static fn (Project $p): string => $p->id, $this->readList($identity)), true)) {
            throw new ProjectNotFound();
        }

        $client = ($this->clientFactory)();

        try {
            $project = $client->getProject($projectId);
        } catch (SdpException $e) {
            if (\in_array($e->getKind(), self::FATAL, true)) {
                throw $e;
            }

            // Missing, or one the API technician may not read: the same answer as "not yours".
            $this->refuse($identity, $cacheKey, $projectId);
        }

        $members = $this->part($client, $projectId, 'members');
        $roles   = $this->rolesOf($project, $members, $identity->sdpUserId());

        if ($roles === null) {
            $this->refuse($identity, $cacheKey, $projectId);
        }

        $milestoneRows = array_values(array_filter(
            $this->part($client, $projectId, 'milestones'),
            static fn (array $row): bool => !filter_var($row['deleted'] ?? false, FILTER_VALIDATE_BOOLEAN)
                && (bool) preg_match('/^[1-9][0-9]{0,19}$/D', SdpFields::string($row, 'id'))
        ));

        $milestoneTasks = $this->milestoneTasks($client, $projectId, array_map(static fn (array $r): string => SdpFields::string($r, 'id'), $milestoneRows));
        $milestones     = [];

        foreach ($milestoneRows as $row) {
            $milestones[] = self::milestoneRow($row, $milestoneTasks[SdpFields::string($row, 'id')] ?? []);
        }

        // By the ID shown on the page (the display ID where there is one), smallest first: 41, 42, 43.
        usort($milestones, static fn (array $a, array $b): int => SdpFields::idOrder($a['id'], $a['sdpId']) <=> SdpFields::idOrder($b['id'], $b['sdpId']));

        $memberRows = [];

        foreach ($members as $row) {
            $member = $this->memberOf($row);

            if ($member !== null && SdpFields::name($member, 'name') !== '') {
                $memberRows[] = [
                    'name'       => SdpFields::name($member, 'name'),
                    'roles'      => implode(', ', self::roleNames($row)),
                    // The member's user record carries "department" ({name}) and "jobtitle".
                    'department' => SdpFields::name($member, 'department'),
                    'jobTitle'   => trim(SdpFields::string($member, 'jobtitle') !== '' ? SdpFields::string($member, 'jobtitle') : SdpFields::string($member, 'job_title')),
                ];
            }
        }

        // Tasks are shown on each milestone's page; the project page only uses them for its progress.
        $tasks = $milestoneTasks !== [] ? array_merge(...array_values($milestoneTasks)) : [];
        $info  = Project::fromSdp($project, $roles);

        $detail = new ProjectDetail(
            // Without a percentage from ServiceDesk Plus, the project's progress is that of its milestones' tasks.
            $info->percent === null ? $info->withPercent(self::progressOf($tasks, $info->status, null)) : $info,
            HtmlText::toPlain(SdpFields::string($project, 'description')),
            $memberRows,
            $milestones,
            [],
            [
                'milestones'     => \count($milestones),
                'milestonesDone' => \count(array_filter($milestones, static fn (array $m): bool => SdpFields::isFinishedStatus($m['status']))),
                'tasks'          => \count($tasks),
                'tasksDone'      => \count(array_filter($tasks, static fn (RequestTask $t): bool => $t->isFinished())),
                'tasksOverdue'   => \count(array_filter($tasks, static fn (RequestTask $t): bool => $t->overdue)),
            ]
        );

        $this->cache->set($identity, $cacheKey, $detail->toArray());

        return $detail;
    }

    /**
     * One milestone of a project, with its tasks. The user must own or be a member of the project:
     * this is checked first, by getForUser().
     *
     * @throws ProjectNotFound  when the project or milestone does not exist or the user may not see it
     * @throws SdpException
     */
    public function getMilestoneForUser(Identity $identity, string $projectId, string $milestoneId): MilestoneDetail
    {
        try {
            $milestoneId = SdpClient::id($milestoneId);
        } catch (\InvalidArgumentException) {
            throw new ProjectNotFound();
        }

        // Membership of the project, checked again (or from the user's own recent check).
        $detail  = $this->getForUser($identity, $projectId);
        $project = $detail->project;

        // Only a milestone that the project's own list holds: the milestone's page is never
        // trusted to say which project it belongs to.
        if (!\in_array($milestoneId, array_column($detail->milestones, 'sdpId'), true)) {
            throw new ProjectNotFound();
        }

        $cacheKey = 'milestone:' . self::CACHE_VERSION . ':' . $project->id . ':' . $milestoneId;
        $cached   = $this->cache->get($identity, $cacheKey);

        if ($cached !== null) {
            return MilestoneDetail::fromArray($cached);
        }

        $client = ($this->clientFactory)();

        try {
            $row = $client->getMilestone($project->id, $milestoneId);
        } catch (SdpException $e) {
            if (\in_array($e->getKind(), self::FATAL, true)) {
                throw $e;
            }

            throw new ProjectNotFound();
        }

        // The milestone must belong to this project.
        $owner = SdpFields::id($row, 'project');

        if (filter_var($row['deleted'] ?? false, FILTER_VALIDATE_BOOLEAN) || ($owner !== null && $owner !== $project->id)) {
            throw new ProjectNotFound();
        }

        $tasks  = $this->milestoneTasks($client, $project->id, [$milestoneId])[$milestoneId] ?? [];
        $detail = new MilestoneDetail(
            $project->id,
            $project->title,
            self::milestoneRow($row, $tasks),
            SdpFields::name($row, 'priority'),
            SdpFields::timestamp($row, 'actual_start_time'),
            SdpFields::timestamp($row, 'actual_end_time'),
            HtmlText::toPlain(SdpFields::string($row, 'description')),
            $tasks
        );

        $this->cache->set($identity, $cacheKey, $detail->toArray());

        return $detail;
    }

    /**
     * The tasks of each milestone, read at once; a milestone whose tasks cannot be read has none.
     *
     * @param  list<string>  $milestoneIds
     *
     * @return array<string, list<RequestTask>>
     */
    private function milestoneTasks(SdpClient $client, string $projectId, array $milestoneIds): array
    {
        $out = [];

        foreach ($client->getMilestoneTasksMany($projectId, $milestoneIds, $this->concurrency) as $milestoneId => $rows) {
            if ($rows instanceof SdpException) {
                if (\in_array($rows->getKind(), self::FATAL, true)) {
                    throw $rows;
                }

                if ($rows->getKind() !== SdpException::NOT_FOUND) {
                    $this->logger->warning(\sprintf('Tasks of milestone %s of project %s could not be read (%s)', $milestoneId, $projectId, $rows->getKind()));
                }

                $rows = [];
            }

            $out[(string) $milestoneId] = self::tasksOf($rows);
        }

        return $out;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     *
     * @return list<RequestTask>
     */
    private static function tasksOf(array $rows): array
    {
        return RequestTask::listFromSdp($rows);
    }

    /**
     * A milestone as a row of display values.
     *
     * @param  array<string, mixed>  $row
     * @param  list<RequestTask>     $tasks
     *
     * @return array{sdpId: string, id: string, title: string, status: string, owner: string, startAt: ?int, endAt: ?int, percent: ?int, taskCount: int, hours: ?string}
     */
    private static function milestoneRow(array $row, array $tasks): array
    {
        $status = SdpFields::name($row, 'status');

        return [
            'sdpId'     => SdpFields::string($row, 'id'),
            'id'        => SdpFields::displayId($row),
            'title'     => trim(SdpFields::string($row, 'title')),
            'status'    => $status,
            'owner'     => SdpFields::name($row, 'owner'),
            'startAt'   => SdpFields::timestamp($row, 'scheduled_start_time'),
            'endAt'     => SdpFields::timestamp($row, 'scheduled_end_time'),
            'percent'   => self::progressOf($tasks, $status, SdpFields::percent($row)),
            'taskCount' => \count($tasks),
            'hours'     => SdpFields::hours($row, 'estimated_hours'),
        ];
    }

    /**
     * Progress of a milestone or project: the percentage ServiceDesk Plus gives, otherwise the
     * average progress of its tasks (a task without one counts as 0 %, a finished one as 100 %),
     * otherwise 100 % when it is finished; null when nothing tells.
     *
     * @param  list<RequestTask>  $tasks
     */
    public static function progressOf(array $tasks, string $status, ?int $own): ?int
    {
        if ($own !== null) {
            return $own;
        }

        if ($tasks !== []) {
            return (int) round(array_sum(array_map(static fn (RequestTask $t): int => $t->percent ?? 0, $tasks)) / \count($tasks));
        }

        return SdpFields::isFinishedStatus($status) ? 100 : null;
    }

    /**
     * Members, milestones or tasks of a project; problems other than network, sign-in and
     * configuration are logged and give an empty list.
     *
     * @return list<array<string, mixed>>
     */
    private function part(SdpClient $client, string $projectId, string $part): array
    {
        try {
            return $client->getProjectPart($projectId, $part);
        } catch (SdpException $e) {
            if (\in_array($e->getKind(), self::FATAL, true)) {
                throw $e;
            }

            if ($e->getKind() !== SdpException::NOT_FOUND) {
                $this->logger->warning(\sprintf('%s of project %s could not be read (%s)', $part, $projectId, $e->getKind()));
            }

            return [];
        }
    }

    /**
     * The user's roles in the project, or null when they are neither its owner nor a member.
     *
     * @param  array<string, mixed>        $project
     * @param  list<array<string, mixed>>  $members
     *
     * @return list<string>|null
     */
    private function rolesOf(array $project, array $members, string $me): ?array
    {
        $isMember = false;
        $roles    = [];

        foreach ($members as $row) {
            $member = $this->memberOf($row);

            if ($member !== null && SdpFields::string($member, 'id') === $me) {
                $isMember = true;
                $roles    = [...$roles, ...self::roleNames($row)];
            }
        }

        $isOwner = SdpFields::id($project, 'owner') === $me;

        if (!$isMember && !$isOwner) {
            return null;
        }

        if ($isOwner && !\in_array(self::ROLE_OWNER, $roles, true)) {
            array_unshift($roles, self::ROLE_OWNER);
        }

        return array_values(array_unique($roles));
    }

    /**
     * @param  array<string, mixed>  $row
     *
     * @return array<string, mixed>|null
     */
    private function memberOf(array $row): ?array
    {
        // Members that were removed or made inactive in the project no longer count.
        if (
            filter_var($row['deleted'] ?? false, FILTER_VALIDATE_BOOLEAN)
            || (isset($row['is_active']) && !filter_var($row['is_active'], FILTER_VALIDATE_BOOLEAN))
        ) {
            return null;
        }

        foreach (self::MEMBER_KEYS as $key) {
            if (\is_array($row[$key] ?? null) && SdpFields::id($row, $key) !== null) {
                return $row[$key];
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $row
     *
     * @return list<string>
     */
    private static function roleNames(array $row): array
    {
        $roles = $row['roles'] ?? $row['project_roles'] ?? (isset($row['role']) ? [$row['role']] : []);
        $names = [];

        foreach (\is_array($roles) ? $roles : [] as $role) {
            $name = \is_array($role) ? trim((string) ($role['name'] ?? '')) : (\is_scalar($role) ? trim((string) $role) : '');

            if ($name !== '') {
                $names[] = $name;
            }
        }

        return $names;
    }
}
