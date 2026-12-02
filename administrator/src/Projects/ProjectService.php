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
use SdpPortal\Component\ServiceDeskPlus\Administrator\Audit\AuditLogInterface;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Cache\UserCacheInterface;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Identity\Identity;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Requests\RequestTask;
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
    private const CACHE_VERSION = 'v2';

    private const FATAL = [SdpException::NETWORK, SdpException::AUTH, SdpException::NOT_CONFIGURED];

    /** Keys of a member row that may hold the member: "user" in the API documentation. */
    private const MEMBER_KEYS = ['user', 'member', 'technician'];

    /**
     * @param  \Closure(): SdpClient  $clientFactory
     */
    public function __construct(
        private readonly \Closure $clientFactory,
        private readonly UserCacheInterface $cache,
        private readonly AuditLogInterface $audit,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @return list<Project>
     *
     * @throws SdpException
     */
    public function listForUser(Identity $identity): array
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
            static fn (array $p): bool => (bool) preg_match('/^[1-9][0-9]{0,19}$/', SdpFields::string($p, 'id'))
                && !filter_var($p['deleted'] ?? false, FILTER_VALIDATE_BOOLEAN)
        ));
        $members = $client->getProjectPartMany(array_map(static fn (array $p): string => SdpFields::string($p, 'id'), $rows), 'members');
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

        $cacheKey = 'project:' . self::CACHE_VERSION . ':' . $projectId;
        $cached   = $this->cache->get($identity, $cacheKey);

        if ($cached !== null) {
            return ProjectDetail::fromArray($cached);
        }

        $client = ($this->clientFactory)();

        try {
            $project = $client->getProject($projectId);
        } catch (SdpException $e) {
            if (\in_array($e->getKind(), [SdpException::NOT_FOUND, SdpException::VALIDATION], true)) {
                throw new ProjectNotFound();
            }

            throw $e;
        }

        $members = $this->part($client, $projectId, 'members');
        $roles   = $this->rolesOf($project, $members, $identity->sdpUserId());

        if ($roles === null) {
            $this->audit->record($identity->joomlaUserId, 'project.view', AuditLogInterface::RESULT_DENIED, null, null, 'project:' . $projectId);
            $this->cache->clear($identity, $cacheKey);

            throw new ProjectNotFound();
        }

        $milestones = [];

        foreach ($this->part($client, $projectId, 'milestones') as $row) {
            if (filter_var($row['deleted'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                continue;
            }

            $milestones[] = [
                'id'      => SdpFields::displayId($row),
                'title'   => trim(SdpFields::string($row, 'title')),
                'status'  => SdpFields::name($row, 'status'),
                'owner'   => SdpFields::name($row, 'owner'),
                'startAt' => SdpFields::timestamp($row, 'scheduled_start_time'),
                'endAt'   => SdpFields::timestamp($row, 'scheduled_end_time'),
            ];
        }

        $memberRows = [];

        foreach ($members as $row) {
            $member = $this->memberOf($row);

            if ($member !== null && SdpFields::name($member, 'name') !== '') {
                $memberRows[] = ['name' => SdpFields::name($member, 'name'), 'roles' => implode(', ', self::roleNames($row))];
            }
        }

        $detail = new ProjectDetail(
            Project::fromSdp($project, $roles),
            HtmlText::toPlain(SdpFields::string($project, 'description')),
            $memberRows,
            $milestones,
            array_values(array_filter(array_map(
                static fn (array $row): ?RequestTask => RequestTask::fromSdp($row),
                $this->part($client, $projectId, 'tasks')
            )))
        );

        $this->cache->set($identity, $cacheKey, $detail->toArray());

        return $detail;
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
        if (filter_var($row['deleted'] ?? false, FILTER_VALIDATE_BOOLEAN)
            || (isset($row['is_active']) && !filter_var($row['is_active'], FILTER_VALIDATE_BOOLEAN))) {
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
