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
 * Counts of one user's requests for the Dashboard: open and on-hold service requests and
 * incidents, by age and by priority (read row by row), and resolved and closed requests
 * (counted by ServiceDesk Plus, without reading them, so the Dashboard stays fast for users with a
 * long history).
 */
final class RequestStats
{
    /** Buckets the Dashboard counts from the rows it reads. */
    public const BUCKETS = ['open', 'on_hold'];

    /**
     * The open bucket by status, for the Dashboard's Open, Assigned and In Progress tiles
     * (counted in the same arrays as the buckets).
     */
    public const STAGES = ['stage_open', 'stage_assigned', 'stage_in_progress'];

    /**
     * @param  array<string, int>      $service    bucket => count, plus "total"
     * @param  array<string, int>      $incident   bucket => count, plus "total"
     * @param  bool                    $truncated  More open or on-hold requests exist than were counted
     * @param  array<string, array{incident: ?int, service: ?int, total: ?int}>  $counted
     *         resolved / closed => counts by SDP; null where SDP gave no count
     * @param  array<string, int>      $age        AGE_BUCKETS => requests of every status
     * @param  list<array{name: string, count: int, other: bool}>  $priority  in natural order (see topPriorities())
     * @param  array{named: list<array{name: string, count: int}>, other: int, none: int}|array{}  $category
     *         requests of every status per category: the most frequent first, the rest added up,
     *         and those without a category (see topCategories())
     * @param  bool  $chartsTruncated  The charts count only the newest requests of some status
     */
    public function __construct(
        public readonly array $service,
        public readonly array $incident,
        public readonly bool $truncated,
        public readonly array $counted = [],
        public readonly array $age = [],
        public readonly array $priority = [],
        public readonly array $category = [],
        public readonly bool $chartsTruncated = false
    ) {
    }

    /**
     * A copy with the counts of the resolved and closed buckets.
     *
     * @param  array<string, array{incident: ?int, service: ?int, total: ?int}>  $counted
     */
    public function withCounted(array $counted): self
    {
        return new self($this->service, $this->incident, $this->truncated, $counted, $this->age, $this->priority, $this->category, $this->chartsTruncated);
    }

    /**
     * Open and on-hold requests counted by bucket and type (the Dashboard figures), and every row
     * given, whatever its status, counted by age (from created_time), priority and category (the
     * charts "My Requests by Category / Age / Priority").
     *
     * @param  list<array<string, mixed>>  $requests  SDP request list rows (any order, any status)
     */
    public static function fromSdp(array $requests, bool $truncated, ?int $now = null, bool $chartsTruncated = false): self
    {
        $now      ??= time();
        $empty    = self::empty();
        $service  = $empty;
        $incident = $empty;
        $age      = array_fill_keys(self::AGE_BUCKETS, 0);
        $priority = [];
        $cats     = [];

        foreach ($requests as $r) {
            $bucket = self::bucket(SdpFields::name($r, 'status'));
            $stage  = self::stage(SdpFields::name($r, 'status'));

            // Resolved, closed and canceled requests are counted by SDP for the figures; here they
            // only count in the charts below.
            if (\in_array($bucket, self::BUCKETS, true)) {
                if (self::isServiceRequest($r)) {
                    self::add($service, $bucket, $stage);
                } else {
                    self::add($incident, $bucket, $stage);
                }
            }

            $created = SdpFields::timestamp($r, 'created_time');

            if ($created !== null) {
                $age[self::ageBucket($now - $created)]++;
            }

            $name            = mb_substr(SdpFields::name($r, 'priority'), 0, 60);
            $priority[$name] = ($priority[$name] ?? 0) + 1;

            $cat        = mb_substr(trim(SdpFields::name($r, 'category')), 0, 80);
            $cats[$cat] = ($cats[$cat] ?? 0) + 1;
        }

        return new self($service, $incident, $truncated, [], $age, self::topPriorities($priority), self::topCategories($cats), $chartsTruncated);
    }

    /** @param array<string, int> $counts */
    private static function add(array &$counts, string $bucket, ?string $stage): void
    {
        $counts[$bucket]++;
        $counts['total']++;

        if ($stage !== null) {
            $counts[$stage]++;
        }
    }

    /** Age buckets of open requests, youngest first. */
    public const AGE_BUCKETS = ['week', 'month', 'quarter', 'older'];

    /** Most priorities shown; the rest are added up under "other". */
    private const MAX_PRIORITIES = 6;

    public static function ageBucket(int $seconds): string
    {
        return match (true) {
            $seconds < 7 * 86400  => 'week',
            $seconds < 30 * 86400 => 'month',
            $seconds < 90 * 86400 => 'quarter',
            default               => 'older',
        };
    }

    /** Usual SDP priority names, in their natural order (lower case). */
    public const PRIORITY_ORDER = ['low', 'normal', 'medium', 'high', 'urgent', 'critical'];

    /**
     * The six most frequent priorities, shown in their natural order (Low, Normal, Medium, High,
     * Urgent, Critical, then other names alphabetically), so a priority keeps its place and colour
     * when counts change; then requests without a priority (name ""), then the rest as "other".
     *
     * @param  array<string, int>  $counts
     *
     * @return list<array{name: string, count: int, other: bool}>
     */
    private static function topPriorities(array $counts): array
    {
        $none = (int) ($counts[''] ?? 0);
        unset($counts['']);
        arsort($counts);

        $kept  = \array_slice($counts, 0, self::MAX_PRIORITIES, true);
        $other = array_sum($counts) - array_sum($kept);

        uksort($kept, static function ($a, $b): int {
            $ra = array_search(mb_strtolower(trim((string) $a)), self::PRIORITY_ORDER, true);
            $rb = array_search(mb_strtolower(trim((string) $b)), self::PRIORITY_ORDER, true);

            return [$ra === false ? 99 : $ra, mb_strtolower((string) $a)] <=> [$rb === false ? 99 : $rb, mb_strtolower((string) $b)];
        });

        $out = [];

        foreach ($kept as $name => $count) {
            $out[] = ['name' => (string) $name, 'count' => $count, 'other' => false];
        }

        if ($none > 0) {
            $out[] = ['name' => '', 'count' => $none, 'other' => false];
        }

        if ($other > 0) {
            $out[] = ['name' => '', 'count' => $other, 'other' => true];
        }

        return $out;
    }

    /** Categories shown by name (all of them in practice); any beyond are added up. */
    public const MAX_CATEGORIES = 40;

    /**
     * @param  array<string, int>  $counts  category name ('' = none) => requests
     *
     * @return array{named: list<array{name: string, count: int}>, other: int, none: int}
     */
    private static function topCategories(array $counts): array
    {
        $none = (int) ($counts[''] ?? 0);
        unset($counts['']);

        // Most requests first; equal counts by name, so the order does not change between loads.
        uksort($counts, static fn ($a, $b): int => [$counts[$b], mb_strtolower((string) $a)] <=> [$counts[$a], mb_strtolower((string) $b)]);

        $named = [];

        foreach (\array_slice($counts, 0, self::MAX_CATEGORIES, true) as $name => $count) {
            $named[] = ['name' => (string) $name, 'count' => $count];
        }

        return ['named' => $named, 'other' => array_sum($counts) - array_sum(array_column($named, 'count')), 'none' => $none];
    }

    public static function bucket(string $status): string
    {
        return match (mb_strtolower(trim($status))) {
            // Assigned and In Progress are open requests someone is working on.
            'open', 'assigned', 'in progress', 'inprogress' => 'open',
            'on hold', 'onhold'                             => 'on_hold',
            'resolved'                                      => 'resolved',
            'closed'                                        => 'closed',
            'canceled', 'cancelled'                         => 'canceled',
            default                                         => 'other',
        };
    }

    /**
     * Which of the open statuses (STAGES) a status is; null for every other status.
     */
    public static function stage(string $status): ?string
    {
        return match (mb_strtolower(trim($status))) {
            'open'                      => 'stage_open',
            'assigned'                  => 'stage_assigned',
            'in progress', 'inprogress' => 'stage_in_progress',
            default                     => null,
        };
    }

    /**
     * Service request or incident: SDP's is_service_request flag, else the template's
     * is_service_template, else whether a service category is set.
     *
     * @param array<string, mixed> $r
     */
    public static function isServiceRequest(array $r): bool
    {
        return self::serviceFlag($r) ?? (\is_array($r['service_category'] ?? null) && ($r['service_category']['id'] ?? null) !== null);
    }

    /**
     * SDP's own service request flag (is_service_request, else the template's
     * is_service_template), or null when the row has neither.
     *
     * @param array<string, mixed> $r
     */
    public static function serviceFlag(array $r): ?bool
    {
        if (\array_key_exists('is_service_request', $r)) {
            return filter_var($r['is_service_request'], FILTER_VALIDATE_BOOLEAN);
        }

        if (\is_array($r['template'] ?? null) && \array_key_exists('is_service_template', $r['template'])) {
            return filter_var($r['template']['is_service_template'], FILTER_VALIDATE_BOOLEAN);
        }

        return null;
    }

    /** @return array<string, int> */
    private static function empty(): array
    {
        return array_fill_keys([...self::BUCKETS, ...self::STAGES, 'total'], 0);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'service'   => $this->service,
            'incident'  => $this->incident,
            'truncated' => $this->truncated,
            'counted'   => $this->counted,
            'age'       => $this->age,
            'priority'  => $this->priority,
            'category'  => $this->category,
            'chartsTruncated' => $this->chartsTruncated,
        ];
    }

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            array_map('intval', (array) ($a['service'] ?? [])) + self::empty(),
            array_map('intval', (array) ($a['incident'] ?? [])) + self::empty(),
            (bool) ($a['truncated'] ?? false),
            array_map(
                static fn ($c): array => [
                    'incident' => isset($c['incident']) ? (int) $c['incident'] : null,
                    'service'  => isset($c['service']) ? (int) $c['service'] : null,
                    'total'    => isset($c['total']) ? (int) $c['total'] : null,
                ],
                array_filter((array) ($a['counted'] ?? []), 'is_array')
            ),
            array_map('intval', (array) ($a['age'] ?? [])) + array_fill_keys(self::AGE_BUCKETS, 0),
            array_values(array_map(
                static fn (array $p): array => ['name' => (string) ($p['name'] ?? ''), 'count' => (int) ($p['count'] ?? 0), 'other' => (bool) ($p['other'] ?? false)],
                array_filter((array) ($a['priority'] ?? []), 'is_array')
            )),
            self::categoryFromArray($a['category'] ?? null),
            (bool) ($a['chartsTruncated'] ?? false)
        );
    }

    /**
     * @return array{named: list<array{name: string, count: int}>, other: int, none: int}|array{}
     *         empty when the saved results have no categories
     */
    private static function categoryFromArray(mixed $t): array
    {
        if (!\is_array($t) || !\is_array($t['named'] ?? null)) {
            return [];
        }

        return [
            'named'      => array_values(array_map(
                static fn (array $n): array => ['name' => (string) ($n['name'] ?? ''), 'count' => (int) ($n['count'] ?? 0)],
                array_filter($t['named'], 'is_array')
            )),
            'other'      => (int) ($t['other'] ?? 0),
            'none'       => (int) ($t['none'] ?? 0),
        ];
    }
}
