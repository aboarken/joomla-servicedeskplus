<?php

/**
 * @license GNU General Public License version 2 or later
 */

namespace SdpPortal\Component\ServiceDeskPlus\Tests\Unit\Projects;

use Psr\Log\NullLogger;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Api\Transport\TransportResponse;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Identity\Identity;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Projects\ProjectNotFound;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Projects\ProjectService;
use SdpPortal\Component\ServiceDeskPlus\Tests\Support\ArrayCache;
use SdpPortal\Component\ServiceDeskPlus\Tests\Support\FakeTransport;
use SdpPortal\Component\ServiceDeskPlus\Tests\Support\RecordingAudit;
use SdpPortal\Component\ServiceDeskPlus\Tests\Support\SdpTestCase;

final class ProjectServiceTest extends SdpTestCase
{
    private RecordingAudit $audit;

    private function service(): ProjectService
    {
        $client = $this->client(static function (string $method, string $url): TransportResponse {
            $members = static fn (string ...$ids): TransportResponse => FakeTransport::json(['members' => array_map(
                static fn (string $id): array => ['id' => '30' . $id, 'is_active' => true, 'user' => ['id' => $id, 'name' => 'User ' . $id, 'department' => $id === '501' ? ['name' => 'IT'] : null, 'jobtitle' => $id === '501' ? 'Engineer' : null], 'role' => ['name' => 'Role of ' . $id]],
                $ids
            )]);
            $inactive = FakeTransport::json(['members' => [['is_active' => false, 'user' => ['id' => '501', 'name' => 'User 501'], 'role' => ['name' => 'Gone']]]]);

            return match ((string) parse_url($url, PHP_URL_PATH)) {
                '/api/v3/projects' => FakeTransport::json(['projects' => [
                    ['id' => '1', 'title' => 'Member', 'owner' => ['id' => '900'], 'status' => ['name' => 'Open'], 'percentage_completion' => '40.4'],
                    ['id' => '2', 'title' => 'Owner', 'owner' => ['id' => '501'], 'status' => ['name' => 'Completed']],
                    ['id' => '3', 'title' => 'Other', 'owner' => ['id' => '502']],
                    ['id' => '4', 'title' => 'Members unreadable', 'owner' => ['id' => '900']],
                    ['id' => '5', 'title' => 'Inactive member', 'owner' => ['id' => '900']],
                ], 'list_info' => ['has_more_rows' => false]]),
                '/api/v3/projects/1/members' => $members('501', '900'),
                '/api/v3/projects/2/members' => $members('900'),
                '/api/v3/projects/3/members' => $members('502'),
                '/api/v3/projects/3'                 => FakeTransport::json(['project' => ['id' => '3', 'title' => 'Other', 'owner' => ['id' => '502'], 'description' => 'secret']]),
                '/api/v3/projects/1'                 => FakeTransport::json(['project' => ['id' => '1', 'title' => 'Member', 'owner' => ['id' => '900', 'name' => 'Tom'], 'type' => ['name' => 'Maintenance'], 'estimated_hours' => '45.50', 'description' => '<p>Plan &amp; build</p>']]),
                '/api/v3/projects/1/milestones'      => FakeTransport::json(['milestones' => [
                    // The display IDs run the other way round from the internal IDs: the shown ones count.
                    ['id' => '9', 'display_id' => '45', 'title' => 'Launch'],
                    ['id' => '11', 'display_id' => '42', 'title' => 'Design', 'status' => ['name' => 'Open'], 'estimated_hours' => '12'],
                    ['id' => '12', 'deleted' => true],
                    ['id' => '100', 'display_id' => '41', 'title' => 'Kick-off'],
                ]]),
                '/api/v3/projects/1/milestones/11'   => FakeTransport::json(['milestone' => ['id' => '11', 'title' => 'Design', 'status' => ['name' => 'Open'], 'project' => ['id' => '1'], 'description' => 'Draw it']]),
                // A server that does not check the parent: project 3's milestone answers under project 1 too.
                '/api/v3/projects/1/milestones/31'   => FakeTransport::json(['milestone' => ['id' => '31', 'title' => 'Secret']]),
                '/api/v3/projects/1/milestones/31/tasks' => FakeTransport::json(['tasks' => [['id' => '311', 'title' => 'Secret task']]]),
                '/api/v3/projects/7'                 => FakeTransport::json(['response_status' => ['status' => 'failed']], 403),
                '/api/v3/projects/3/milestones/31'   => FakeTransport::json(['milestone' => ['id' => '31', 'title' => 'Secret', 'project' => ['id' => '3']]]),
                '/api/v3/projects/1/milestones/11/tasks' => FakeTransport::json(['tasks' => [
                    ['id' => '112', 'title' => 'Review', 'status' => ['name' => 'Open'], 'percentage_completion' => '50'],
                    ['id' => '111', 'title' => 'Sketch', 'status' => ['name' => 'Closed']],
                ]]),
                '/api/v3/projects/1/tasks'           => FakeTransport::json(['tasks' => [['id' => '21', 'title' => 'Order', 'type' => ['name' => 'Purchase'], 'status' => ['name' => 'Open']]]]),
                '/api/v3/projects/5/members'         => $inactive,
                '/api/v3/projects/4/members' => FakeTransport::json(['response_status' => ['status' => 'failed']], 500),
                default                              => FakeTransport::json(['response_status' => ['status' => 'failed']], 404),
            };
        });

        $this->audit = new RecordingAudit();

        return new ProjectService(static fn () => $client, new ArrayCache(), $this->audit, new NullLogger(), $this->audit);
    }

    public function testOnlyProjectsTheUserOwnsOrIsAMemberOfAreListed(): void
    {
        $projects = $this->service()->listForUser(Identity::matched(7, '501'));

        self::assertSame(['Member', 'Owner'], array_map(static fn ($p): string => $p->title, $projects));
        self::assertSame(['Role of 501'], $projects[0]->myRoles);
        self::assertSame([ProjectService::ROLE_OWNER], $projects[1]->myRoles);
        self::assertSame(40, $projects[0]->percent);
        self::assertTrue($projects[1]->isDone());
    }

    public function testAProjectOfOthersIsNotFoundAndTheAttemptIsAudited(): void
    {
        $service = $this->service();

        try {
            $service->getForUser(Identity::matched(7, '501'), '3');
            self::fail('Expected ProjectNotFound');
        } catch (ProjectNotFound) {
        }

        self::assertSame(['project.view denied project:3'], $this->audit->lines());
        self::assertNotContains('/api/v3/projects/3/tasks', array_map(static fn (array $c): string => (string) parse_url($c['url'], PHP_URL_PATH), $this->transport->sent));
    }

    public function testTheProjectPageOfAMemberHasItsPartsAndPlainTextDescription(): void
    {
        $detail = $this->service()->getForUser(Identity::matched(7, '501'), '1');

        self::assertSame('Plan & build', $detail->description);
        self::assertSame('Maintenance', $detail->project->type);
        self::assertSame('45.5', $detail->project->estimatedHours);
        self::assertSame(['12', null, null], [$detail->milestones[1]['hours'], $detail->milestones[0]['hours'], $detail->milestones[2]['hours']]);
        // By the ID shown, smallest first.
        self::assertSame(['41', '42', '45'], array_column($detail->milestones, 'id'));
        // No percentage from ServiceDesk Plus: the average of its tasks (100 % closed, 50 %).
        self::assertSame(75, $detail->milestones[1]['percent']);
        self::assertSame('11', $detail->milestones[1]['sdpId']);
        // Tasks are listed on the milestone pages, not on the project page; they are counted there.
        self::assertSame([], $detail->tasks);
        self::assertSame(['milestones' => 3, 'milestonesDone' => 0, 'tasks' => 2, 'tasksDone' => 1, 'tasksOverdue' => 0], $detail->stats);
        self::assertSame([
            ['name' => 'User 501', 'roles' => 'Role of 501', 'department' => 'IT', 'jobTitle' => 'Engineer'],
            ['name' => 'User 900', 'roles' => 'Role of 900', 'department' => '', 'jobTitle' => ''],
        ], $detail->members);
    }

    public function testAnInvalidIdIsNotFound(): void
    {
        $this->expectException(ProjectNotFound::class);
        $this->service()->getForUser(Identity::matched(7, '501'), '1 OR 1=1');
    }

    public function testAMilestonePageHasItsTasksAndProgressForMembersOnly(): void
    {
        $milestone = $this->service()->getMilestoneForUser(Identity::matched(7, '501'), '1', '11');

        self::assertSame('Design', $milestone->milestone['title']);
        self::assertSame('Draw it', $milestone->description);
        self::assertSame(['Sketch', 'Review'], array_map(static fn ($t): string => $t->title, $milestone->tasks));
        self::assertSame(75, $milestone->milestone['percent']);

        $this->expectException(ProjectNotFound::class);
        $this->service()->getMilestoneForUser(Identity::matched(7, '501'), '3', '31');
    }

    public function testProgressIsTheOwnPercentageOrTheAverageOfTheTasks(): void
    {
        self::assertSame(30, ProjectService::progressOf([], 'Open', 30));
        self::assertNull(ProjectService::progressOf([], 'Open', null));
        self::assertSame(100, ProjectService::progressOf([], 'Closed', null));
    }

    /** @return list<string> paths of the recorded calls */
    private function paths(): array
    {
        return array_map(static fn (array $c): string => (string) parse_url($c['url'], PHP_URL_PATH), $this->transport->sent);
    }

    public function testAMilestoneThatIsNotInTheProjectsOwnListIsNotFound(): void
    {
        $service = $this->service();

        try {
            $service->getMilestoneForUser(Identity::matched(7, '501'), '1', '31');
            self::fail('Expected ProjectNotFound');
        } catch (ProjectNotFound) {
        }

        // Neither the milestone nor its tasks were asked for.
        self::assertNotContains('/api/v3/projects/1/milestones/31', $this->paths());
        self::assertNotContains('/api/v3/projects/1/milestones/31/tasks', $this->paths());
    }

    public function testARefusedProjectIsRememberedAndNotAskedForAgain(): void
    {
        $service = $this->service();
        $me      = Identity::matched(7, '501');

        foreach ([1, 2] as $attempt) {
            try {
                $service->getForUser($me, '3');
                self::fail('Expected ProjectNotFound');
            } catch (ProjectNotFound) {
            }
        }

        self::assertSame(1, \count(array_keys($this->paths(), '/api/v3/projects/3', true)));
        self::assertSame(['project.view denied project:3'], $this->audit->lines());
    }

    public function testAProjectTheApiTechnicianMayNotReadIsNotFoundLikeAMissingOne(): void
    {
        $service = $this->service();

        foreach (['7', '999'] as $id) {
            try {
                $service->getForUser(Identity::matched(7, '501'), $id);
                self::fail('Expected ProjectNotFound');
            } catch (ProjectNotFound) {
            }
        }

        // The same trace for both: one refused page each.
        self::assertSame(['project.view denied project:7', 'project.view denied project:999'], $this->audit->lines());
    }

    public function testAfterTooManyRefusedPagesServiceDeskPlusIsNotAskedAnymore(): void
    {
        $service = $this->service();
        $me      = Identity::matched(7, '501');

        for ($id = 1000; $id < 1000 + ProjectService::MAX_MISSES_PER_HOUR + 5; $id++) {
            try {
                $service->getForUser($me, (string) $id);
            } catch (ProjectNotFound) {
            }
        }

        $asked = array_filter($this->paths(), static fn (string $p): bool => (bool) preg_match('#^/api/v3/projects/1[0-9]{3}$#D', $p));

        self::assertCount(ProjectService::MAX_MISSES_PER_HOUR, $asked);
        self::assertCount(ProjectService::MAX_MISSES_PER_HOUR, $this->audit->rows);
        // The user's own projects still open.
        self::assertSame('Member', $service->getForUser($me, '1')->project->title);
    }

    public function testAnIdWithALineBreakIsNotFound(): void
    {
        $service = $this->service();

        foreach ([["1\n", null], ['1', "11\n"]] as [$project, $milestone]) {
            try {
                $milestone === null
                    ? $service->getForUser(Identity::matched(7, '501'), $project)
                    : $service->getMilestoneForUser(Identity::matched(7, '501'), $project, $milestone);
                self::fail('Expected ProjectNotFound');
            } catch (ProjectNotFound) {
            }
        }

        self::assertSame([], array_filter($this->paths(), static fn (string $p): bool => str_contains($p, "\n")));
    }
}
