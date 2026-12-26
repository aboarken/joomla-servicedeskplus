<?php

/**
 * @license GNU General Public License version 2 or later
 */

namespace SdpPortal\Component\ServiceDeskPlus\Administrator\Requests;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Validated list parameters for "My requests". Anything unexpected falls back to a default.
 */
final class RequestQuery
{
    public const PAGE_SIZE = 20;
    public const MAX_PAGE  = 500;
    public const SORTS     = ['created' => 'created_time', 'updated' => 'last_updated_time'];

    /** Status selected when "My Requests" is opened without a status in the URL. */
    public const DEFAULT_STATUS = 'Open';

    /** URL value of the "All statuses" filter option. */
    public const ALL_STATUSES = 'all';

    /**
     * URL value of the "Open, Assigned and In Progress" filter option: every configured status
     * that counts as open (RequestStats::bucket() gives "open"). The default of My Requests.
     */
    public const ACTIVE = 'active';

    /** URL values of the request type filter ("" is all types). */
    public const TYPE_SERVICE  = 'service';
    public const TYPE_INCIDENT = 'incident';
    public const TYPES         = [self::TYPE_SERVICE, self::TYPE_INCIDENT];

    public readonly int $page;
    public readonly string $search;
    public readonly string $status;
    public readonly string $sort;
    public readonly string $direction;
    public readonly string $type;
    public readonly string $category;

    /** @var list<string> The configured statuses, to resolve ACTIVE. */
    private readonly array $allowed;

    /**
     * @param  list<string>  $allowedStatuses
     */
    public function __construct(
        int $page = 1,
        string $search = '',
        string $status = '',
        string $sort = 'created',
        string $direction = 'desc',
        array $allowedStatuses = [],
        public readonly int $limit = self::PAGE_SIZE,
        string $type = '',
        string $category = ''
    ) {
        $this->page      = max(1, min(self::MAX_PAGE, $page));
        $search          = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $search) ?? '');
        $this->search    = mb_substr($search, 0, 100);
        $this->allowed   = array_values(array_map('strval', $allowedStatuses));
        $this->status    = \in_array($status, $allowedStatuses, true) || ($status === self::ACTIVE && self::activeOf($allowedStatuses) !== []) ? $status : '';
        $this->sort      = isset(self::SORTS[$sort]) ? $sort : 'created';
        $this->direction = $direction === 'asc' ? 'asc' : 'desc';
        $this->type      = \in_array($type, self::TYPES, true) ? $type : '';
        $category        = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $category) ?? '');
        $this->category  = mb_substr($category, 0, 100);
    }

    /**
     * The status names searched for: one status, the open ones for ACTIVE, none for all.
     *
     * @return list<string>
     */
    public function statuses(): array
    {
        return match ($this->status) {
            ''           => [],
            self::ACTIVE => self::activeOf($this->allowed),
            default      => [$this->status],
        };
    }

    /**
     * Whether an SDP request row has one of the selected statuses. True for all statuses, and for
     * rows that do not say their status (SDP's own search already filtered them).
     *
     * @param array<string, mixed> $request
     */
    public function matchesStatus(array $request): bool
    {
        $wanted = $this->statuses();
        $status = \is_array($request['status'] ?? null) ? (string) ($request['status']['name'] ?? '') : (string) ($request['status'] ?? '');

        if ($wanted === [] || $status === '') {
            return true;
        }

        foreach ($wanted as $name) {
            if (strcasecmp($name, $status) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * The configured statuses that count as open (Open, Assigned, In Progress, ...).
     *
     * @param  list<string>  $allowedStatuses
     *
     * @return list<string>
     */
    public static function activeOf(array $allowedStatuses): array
    {
        return array_values(array_filter($allowedStatuses, static fn (string $s): bool => RequestStats::bucket($s) === 'open'));
    }

    /**
     * Whether an SDP request row has the selected type. True for all types, and for rows that do
     * not say their type (SDP's own search already filtered them).
     *
     * @param array<string, mixed> $request
     */
    public function matchesType(array $request): bool
    {
        $flag = RequestStats::serviceFlag($request);

        return $this->type === '' || $flag === null || $flag === ($this->type === self::TYPE_SERVICE);
    }

    /**
     * Status filter from the raw URL value: null (absent) gives the default status,
     * "all" or "" gives all statuses, anything else is checked against the allowed list later.
     *
     * @param  list<string>  $allowedStatuses
     */
    public static function statusFromInput(?string $raw, array $allowedStatuses): string
    {
        if ($raw === null) {
            return self::defaultStatus($allowedStatuses);
        }

        return $raw === self::ALL_STATUSES ? '' : $raw;
    }

    /**
     * The default filter: ACTIVE (Open, Assigned, In Progress, ...) when the configured list has
     * an open status, else '' (all statuses).
     *
     * @param  list<string>  $allowedStatuses
     */
    public static function defaultStatus(array $allowedStatuses): string
    {
        return self::activeOf($allowedStatuses) !== [] ? self::ACTIVE : '';
    }

    /** The same query for another category ('' = all categories), on page 1. */
    public function withCategory(string $category): self
    {
        return new self(1, $this->search, $this->status, $this->sort, $this->direction, $this->allowed, $this->limit, $this->type, $category);
    }

    public function sortField(): string
    {
        return self::SORTS[$this->sort];
    }

    public function startIndex(): int
    {
        return ($this->page - 1) * $this->limit + 1;
    }

    public function isIdSearch(): bool
    {
        return preg_match('/^#?[0-9]{1,20}$/D', $this->search) === 1;
    }

    public function searchId(): string
    {
        return ltrim($this->search, '#');
    }

    public function cacheKey(): string
    {
        return 'requests:' . hash('sha256', json_encode([$this->page, $this->search, $this->statuses(), $this->sort, $this->direction, $this->limit, $this->type, $this->category]));
    }
}
