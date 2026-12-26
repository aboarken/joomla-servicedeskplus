<?php

/**
 * @license GNU General Public License version 2 or later
 */

namespace SdpPortal\Component\ServiceDeskPlus\Tests\Unit\Requests;

use Psr\Log\NullLogger;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Api\Transport\TransportResponse;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Identity\Identity;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Requests\RequestQuery;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Requests\RequestService;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Requests\RequestStats;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Security\RateLimiter;
use SdpPortal\Component\ServiceDeskPlus\Site\View\Ui;
use SdpPortal\Component\ServiceDeskPlus\Tests\Support\ArrayCache;
use SdpPortal\Component\ServiceDeskPlus\Tests\Support\FakeTransport;
use SdpPortal\Component\ServiceDeskPlus\Tests\Support\RecordingAudit;
use SdpPortal\Component\ServiceDeskPlus\Tests\Support\SdpTestCase;

final class RequestStatusTest extends SdpTestCase
{
    private const STATUSES = ['Open', 'Assigned', 'In Progress', 'On Hold', 'Resolved', 'Closed', 'Canceled'];

    public function testAssignedAndInProgressCountAsOpen(): void
    {
        self::assertSame('open', RequestStats::bucket('Assigned'));
        self::assertSame('open', RequestStats::bucket(' in progress '));
        self::assertSame('on_hold', RequestStats::bucket('On Hold'));
        self::assertSame('canceled', RequestStats::bucket('Canceled'));
        self::assertSame('red', Ui::tone('Canceled'));
        self::assertNotContains('Canceled', RequestQuery::activeOf(self::STATUSES));
        self::assertSame('blue', Ui::tone('In Progress'));
        self::assertSame(['Open', 'Assigned', 'In Progress'], RequestQuery::activeOf(self::STATUSES));
    }

    public function testMyRequestsShowsOpenAssignedAndInProgressByDefault(): void
    {
        $status = RequestQuery::statusFromInput(null, self::STATUSES);
        $query  = new RequestQuery(status: $status, allowedStatuses: self::STATUSES);

        self::assertSame(RequestQuery::ACTIVE, $query->status);
        self::assertSame(['Open', 'Assigned', 'In Progress'], $query->statuses());
        self::assertSame(['Open', 'Assigned', 'In Progress'], $query->withCategory('Hardware')->statuses());
    }

    public function testEachStatusCanStillBeChosenAlone(): void
    {
        self::assertSame(['Assigned'], (new RequestQuery(status: 'Assigned', allowedStatuses: self::STATUSES))->statuses());
        self::assertSame([], (new RequestQuery(status: RequestQuery::statusFromInput('all', self::STATUSES), allowedStatuses: self::STATUSES))->statuses());
        // A status that is not configured falls back to all statuses.
        self::assertSame([], (new RequestQuery(status: 'Secret', allowedStatuses: self::STATUSES))->statuses());
    }

    public function testWithoutAnOpenStatusTheDefaultIsAllStatuses(): void
    {
        self::assertSame('', RequestQuery::statusFromInput(null, ['Resolved', 'Closed']));
        self::assertSame('', (new RequestQuery(status: RequestQuery::ACTIVE, allowedStatuses: ['Resolved', 'Closed']))->status);
    }

    private function service(\Closure $handler): RequestService
    {
        $client = $this->client($handler);
        $audit  = new RecordingAudit();

        return new RequestService(static fn () => $client, new ArrayCache(), $audit, new RateLimiter($audit), new NullLogger(), self::STATUSES, 10);
    }

    /** @return list<array<string, mixed>> */
    private static function rows(): array
    {
        return [
            ['id' => '1', 'subject' => 'A', 'requester' => ['id' => '501'], 'status' => ['name' => 'Open']],
            ['id' => '2', 'subject' => 'B', 'requester' => ['id' => '501'], 'status' => ['name' => 'Assigned']],
            ['id' => '3', 'subject' => 'C', 'requester' => ['id' => '501'], 'status' => ['name' => 'In Progress']],
            ['id' => '4', 'subject' => 'D', 'requester' => ['id' => '501'], 'status' => ['name' => 'Closed']],
        ];
    }

    public function testTheDefaultListSearchesTheThreeStatusesAtOnce(): void
    {
        $service = $this->service(static fn (): TransportResponse => FakeTransport::json(['requests' => self::rows(), 'list_info' => ['has_more_rows' => false, 'total_count' => 4]]));
        $query   = new RequestQuery(status: RequestQuery::ACTIVE, allowedStatuses: self::STATUSES);

        $result = $service->listForUser(Identity::matched(7, '501'), $query);
        $sent   = FakeTransport::inputData($this->transport->sent[0])['list_info']['search_criteria'];

        self::assertSame(['field' => 'requester.id', 'condition' => 'is', 'value' => '501'], $sent[0]);
        self::assertSame(['Open', 'Assigned', 'In Progress'], $sent[1]['values']);
        // A row of another status (the server ignored the criterion) is not shown.
        self::assertSame(['1', '2', '3'], array_map(static fn ($r): string => $r->id, $result->items));
    }

    public function testAServerThatRefusesAListOfValuesIsAskedWithOneCriterionPerStatus(): void
    {
        $service = $this->service(static function (string $method, string $url): TransportResponse {
            $criteria = FakeTransport::inputData(['method' => 'GET', 'url' => $url, 'body' => null])['list_info']['search_criteria'];

            return isset($criteria[1]['values'])
                ? FakeTransport::json(['response_status' => ['status' => 'failed', 'messages' => [['status_code' => 4012, 'message' => 'Invalid input']]]], 400)
                : FakeTransport::json(['requests' => \array_slice(self::rows(), 0, 3), 'list_info' => ['has_more_rows' => false]]);
        });

        $result = $service->listForUser(Identity::matched(7, '501'), new RequestQuery(status: RequestQuery::ACTIVE, allowedStatuses: self::STATUSES));
        $second = FakeTransport::inputData($this->transport->sent[1])['list_info']['search_criteria'][1];

        self::assertCount(2, $this->transport->sent);
        self::assertSame('Open', $second['value']);
        self::assertSame(['Assigned', 'In Progress'], array_column($second['children'], 'value'));
        self::assertSame(['OR', 'OR'], array_column($second['children'], 'logical_operator'));
        self::assertCount(3, $result->items);
    }

    public function testTheDashboardReadsEveryOpenAndOnHoldStatus(): void
    {
        $service = $this->service(static fn (): TransportResponse => FakeTransport::json(['requests' => [], 'list_info' => ['has_more_rows' => false, 'total_count' => 0]]));
        $service->statsForUser(Identity::matched(7, '501'));

        $read = [];

        foreach ($this->transport->sent as $call) {
            $criteria = FakeTransport::inputData($call)['list_info']['search_criteria'];
            $read[]   = $criteria[1]['value'] ?? null;
        }

        foreach (['Open', 'Assigned', 'In Progress', 'On Hold', 'Resolved', 'Closed', 'Canceled'] as $status) {
            self::assertContains($status, $read);
        }
    }

    public function testOpenAssignedAndInProgressAreAlsoCountedOneByOne(): void
    {
        $stats = RequestStats::fromSdp([
            ['status' => ['name' => 'Open'], 'is_service_request' => false],
            ['status' => ['name' => 'Assigned'], 'is_service_request' => true],
            ['status' => ['name' => 'Assigned'], 'is_service_request' => false],
            ['status' => ['name' => 'In Progress'], 'is_service_request' => false],
            ['status' => ['name' => 'On Hold'], 'is_service_request' => true],
        ], false);

        self::assertSame(4, $stats->incident['open'] + $stats->service['open']);
        self::assertSame([1, 0], [$stats->incident['stage_open'], $stats->service['stage_open']]);
        self::assertSame([1, 1], [$stats->incident['stage_assigned'], $stats->service['stage_assigned']]);
        self::assertSame([1, 0], [$stats->incident['stage_in_progress'], $stats->service['stage_in_progress']]);
        self::assertSame(1, $stats->service['on_hold']);
        self::assertNull(RequestStats::stage('On Hold'));
        // The counts survive the cache.
        self::assertSame(2, RequestStats::fromArray($stats->toArray())->incident['stage_open'] + 1);
    }

    public function testTheChartsCountRequestsOfEveryStatusTheFiguresOnlyOpenOnes(): void
    {
        $now   = 1_800_000_000;
        $stats = RequestStats::fromSdp([
            ['status' => ['name' => 'Open'], 'priority' => ['name' => 'High'], 'category' => ['name' => 'Hardware'], 'created_time' => ['value' => (string) (($now - 86400) * 1000)]],
            ['status' => ['name' => 'Closed'], 'priority' => ['name' => 'Low'], 'category' => ['name' => 'Hardware'], 'created_time' => ['value' => (string) (($now - 200 * 86400) * 1000)]],
            ['status' => ['name' => 'Canceled'], 'priority' => ['name' => 'Low'], 'category' => ['name' => 'Network'], 'created_time' => ['value' => (string) (($now - 10 * 86400) * 1000)]],
            ['status' => ['name' => 'Resolved'], 'priority' => ['name' => 'High']],
        ], false, $now, true);

        // Figures: only the open request.
        self::assertSame(1, $stats->incident['total'] + $stats->service['total']);
        // Charts: all four.
        self::assertSame(['week' => 1, 'month' => 1, 'quarter' => 0, 'older' => 1], $stats->age);
        self::assertSame(4, array_sum(array_column($stats->priority, 'count')));
        self::assertSame(['Hardware' => 2, 'Network' => 1], array_column($stats->category['named'], 'count', 'name'));
        self::assertSame(1, $stats->category['none']);
        self::assertTrue(RequestStats::fromArray($stats->toArray())->chartsTruncated);
    }

    public function testACountThatComesWithSomeoneElsesRequestIsNotShown(): void
    {
        // A server that ignores the requester criterion: every count is everyone's, with a row of user 502.
        $service = $this->service(static fn (): TransportResponse => FakeTransport::json([
            'requests'  => [['id' => '9', 'requester' => ['id' => '502'], 'status' => ['name' => 'Closed']]],
            'list_info' => ['has_more_rows' => false, 'total_count' => 4321],
        ]));
        $stats = $service->statsForUser(Identity::matched(7, '501'));

        foreach (['resolved', 'closed', 'canceled'] as $bucket) {
            self::assertNull($stats->counted[$bucket]['total']);
        }

        // And the foreign rows are in no chart or figure.
        self::assertSame(0, array_sum($stats->age) + $stats->incident['total'] + $stats->service['total']);
    }

    public function testACountOfTheUsersOwnRequestsIsShown(): void
    {
        $service = $this->service(static fn (): TransportResponse => FakeTransport::json([
            'requests'  => [['id' => '9', 'requester' => ['id' => '501'], 'status' => ['name' => 'Closed']]],
            'list_info' => ['has_more_rows' => false, 'total_count' => 12],
        ]));

        self::assertSame(12, $service->statsForUser(Identity::matched(7, '501'))->counted['closed']['total']);
    }
}
