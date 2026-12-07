<?php

/**
 * @license GNU General Public License version 2 or later
 */

namespace SdpPortal\Component\ServiceDeskPlus\Site\View\Dashboard;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Api\SdpException;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Approvals\ApprovalModule;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Requests\RequestQuery;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Requests\RequestStats;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Users\UserProfile;
use SdpPortal\Component\ServiceDeskPlus\Site\Model\DashboardModel;
use SdpPortal\Component\ServiceDeskPlus\Site\View\MenuPageTrait;

/**
 * Dashboard: the user's details, summary cards, charts of their requests (by status, age and
 * priority), then
 * three columns side by side: open and on-hold requests by type, approvals by type and decisions,
 * and loans. Each part follows the permission of its own page and fails on its own.
 */
final class HtmlView extends BaseHtmlView
{
    use MenuPageTrait;

    public bool $showRequests = false;

    public ?RequestStats $requests = null;

    public string $requestsError = '';

    /** @var list<string> Statuses counted as open (Open, Assigned, In Progress), as configured */
    public array $openStatuses = [];

    /**
     * The My Requests tiles: bucket or stage => [language key, tone]. Open, Assigned and In
     * Progress get a tile each when the status filter has more than one of them; otherwise one
     * Open tile counts them all.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public function requestTiles(): array
    {
        $stages = [
            'stage_open'        => ['COM_SERVICEDESKPLUS_DASHBOARD_OPEN', 'blue'],
            'stage_assigned'    => ['COM_SERVICEDESKPLUS_DASHBOARD_ASSIGNED', 'purple'],
            'stage_in_progress' => ['COM_SERVICEDESKPLUS_DASHBOARD_IN_PROGRESS', 'teal'],
        ];
        $open = \count($this->openStatuses) > 1
            ? array_intersect_key($stages, $this->statusNames)
            : ['open' => ['COM_SERVICEDESKPLUS_DASHBOARD_OPEN', 'blue']];

        return $open + [
            'on_hold'  => ['COM_SERVICEDESKPLUS_DASHBOARD_ON_HOLD', 'amber'],
            'resolved' => ['COM_SERVICEDESKPLUS_DASHBOARD_RESOLVED', 'green'],
            'closed'   => ['COM_SERVICEDESKPLUS_DASHBOARD_CLOSED', 'slate'],
            'canceled' => ['COM_SERVICEDESKPLUS_DASHBOARD_CANCELED', 'red'],
        ];
    }

    /**
     * What the Open figures include, e.g. "Open, Assigned, In Progress"; '' when only one status.
     */
    public function openIncludes(): string
    {
        return \count($this->openStatuses) > 1 ? implode(', ', $this->openStatuses) : '';
    }

    /** @var array<string, string> request bucket => status name of the My Requests filter */
    public array $statusNames = [];

    public bool $canCreate = false;

    public bool $showApprovals = false;

    /** @var array<string, int> module => waiting approvals, plus "total" */
    public array $approvals = [];

    /** @var list<string> */
    public array $approvalModules = [];

    /** @var array{approved: int|null, rejected: int|null} */
    public array $decisions = ['approved' => null, 'rejected' => null];

    public string $approvalsError = '';

    public bool $showLoans = false;

    public int $loansTotal = 0;

    public int $loansDueSoon = 0;

    public int $loansOverdue = 0;

    /** Returned loans; null when the loan history could not be read */
    public ?int $loansReturned = null;

    public string $loansError = '';

    /** The user's own ServiceDesk Plus record (department, job title, employee ID, name). */
    public ?UserProfile $profile = null;

    /** Joomla name of the user, shown when ServiceDesk Plus has no name. */
    public string $userName = '';

    public function display($tpl = null): void
    {
        /** @var DashboardModel $model */
        $model = $this->getModel();

        $this->showRequests      = $model->can('sdp.request.view');
        $this->canCreate         = $model->can('sdp.request.create');
        $this->showApprovals     = $model->can('sdp.approval.view');
        $this->showLoans         = $model->can('sdp.asset.view');

        // Each part fails on its own: one unavailable list does not hide the others.
        if ($this->showRequests) {
            try {
                $this->requests = $model->getRequestStats();

                foreach ($model->getRequestStatuses() as $status) {
                    $this->statusNames[RequestStats::bucket($status)] ??= $status;

                    if (($stage = RequestStats::stage($status)) !== null) {
                        $this->statusNames[$stage] ??= $status;
                    }
                }

                $this->openStatuses = RequestQuery::activeOf($model->getRequestStatuses());
            } catch (SdpException $e) {
                $this->requestsError = Text::_($e->getLanguageKey());
            }
        }

        if ($this->showApprovals) {
            $this->decisions = $model->getDecisionCounts();

            try {
                $this->approvalModules = $model->getApprovalModules();
                $this->approvals       = array_fill_keys([...ApprovalModule::ALL, 'total'], 0);

                foreach ($model->getPendingApprovals() as $approval) {
                    $this->approvals[$approval->module] = ($this->approvals[$approval->module] ?? 0) + 1;
                    $this->approvals['total']++;
                }
            } catch (SdpException $e) {
                $this->approvalsError = Text::_($e->getLanguageKey());
            }
        }

        if ($this->showLoans) {
            try {
                $now = time();

                foreach ($model->getLoans() as $loan) {
                    $this->loansTotal++;
                    $this->loansDueSoon += $loan->isDueSoon($now) ? 1 : 0;
                    $this->loansOverdue += $loan->isOverdue($now) ? 1 : 0;
                }
            } catch (SdpException $e) {
                $this->loansError = Text::_($e->getLanguageKey());
            }

            // The loan history is a separate read: if it fails, the card shows "—" for it only.
            if ($this->loansError === '') {
                try {
                    $this->loansReturned = $model->getReturnedLoanCount();
                } catch (SdpException) {
                    $this->loansReturned = null;
                }
            }
        }

        // Header: never blocks the page; shown when ServiceDesk Plus gives the record.
        $this->profile  = $model->getProfile();
        $this->userName = (string) Factory::getApplication()->getIdentity()->name;

        $document = $this->getDocument();
        $this->prepareMenuPage('dashboard', 'COM_SERVICEDESKPLUS_DASHBOARD_TITLE');
        $document->setMetaData('robots', 'noindex, nofollow');
        $document->getWebAssetManager()->getRegistry()->addExtensionRegistryFile('com_servicedeskplus');
        $document->getWebAssetManager()->useStyle('com_servicedeskplus.portal')->useScript('com_servicedeskplus.theme');

        parent::display($tpl);
    }

    /**
     * Link to a portal page, e.g. url('requests&status=all').
     */
    public function url(string $viewAndQuery): string
    {
        return Route::_('index.php?option=com_servicedeskplus&view=' . $viewAndQuery);
    }

    /**
     * My Requests filtered on the status of a bucket (all statuses when the filter has no status
     * for it), and optionally on a request type (RequestQuery::TYPE_*).
     */
    public function statusUrl(string $bucket, string $type = ''): string
    {
        // Open counts Open, Assigned and In Progress: the same filter on My Requests.
        $status = $bucket === 'open' && isset($this->statusNames[$bucket])
            ? RequestQuery::ACTIVE
            : (isset($this->statusNames[$bucket]) ? rawurlencode($this->statusNames[$bucket]) : 'all');

        return $this->url('requests&status=' . $status . ($type !== '' ? '&type=' . rawurlencode($type) : ''));
    }
}
