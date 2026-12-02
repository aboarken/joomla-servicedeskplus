<?php

/**
 * @license GNU General Public License version 2 or later
 */

namespace SdpPortal\Component\ServiceDeskPlus\Administrator\Requests;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects


use Psr\Log\LoggerInterface;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Api\SdpClient;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Api\SdpException;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Cache\UserCacheInterface;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Identity\Identity;

/**
 * The tasks of a request, for the request page (GET /api/v3/requests/{id}/tasks).
 *
 * Only the ID, title, type, owner and status of each task are kept: a task's description and
 * other fields are written for technicians and are never read into the portal.
 *
 * The caller must have checked that the user may see the request. A request without tasks,
 * or tasks that cannot be read, give an empty list.
 */
final class RequestTasksReader
{
    /**
     * @param  \Closure(): SdpClient  $clientFactory
     */
    public function __construct(
        private readonly \Closure $clientFactory,
        private readonly UserCacheInterface $cache,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * In the order ServiceDesk Plus lists them (at most one page of 100).
     *
     * @return list<RequestTask>
     *
     * @throws SdpException  network, authentication and configuration problems
     */
    public function forRequest(Identity $identity, string $requestId): array
    {
        $requestId = SdpClient::id($requestId);
        $cacheKey  = 'request_tasks:v2:' . $requestId;
        $cached    = $this->cache->get($identity, $cacheKey);

        if ($cached !== null) {
            return array_map(static fn (array $t) => RequestTask::fromArray($t), $cached);
        }

        try {
            $rows = ($this->clientFactory)()->getRequestTasks($requestId);
        } catch (SdpException $e) {
            if (\in_array($e->getKind(), [SdpException::NETWORK, SdpException::AUTH, SdpException::NOT_CONFIGURED], true)) {
                throw $e;
            }

            // Requests without tasks may answer "not found" instead of an empty list.
            if ($e->getKind() !== SdpException::NOT_FOUND) {
                $this->logger->warning(\sprintf('Tasks of request %s could not be read (%s)', $requestId, $e->getKind()));
            }

            return [];
        }

        $tasks = array_values(array_filter(array_map(static fn (array $row): ?RequestTask => RequestTask::fromSdp($row), $rows)));

        $this->cache->set($identity, $cacheKey, array_map(static fn (RequestTask $t) => $t->toArray(), $tasks));

        return $tasks;
    }
}
