<?php

/**
 * @license GNU General Public License version 2 or later
 */

namespace SdpPortal\Component\ServiceDeskPlus\Site\View\Projects;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Api\SdpException;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Projects\Project;
use SdpPortal\Component\ServiceDeskPlus\Site\Model\ProjectsModel;
use SdpPortal\Component\ServiceDeskPlus\Site\View\ListPageTrait;
use SdpPortal\Component\ServiceDeskPlus\Site\View\MenuPageTrait;

/**
 * My Projects: the user's ServiceDesk Plus projects with search, "Show" (active by default, all,
 * completed), sort (newest first by ID by default) and pages, like the other lists.
 */
final class HtmlView extends BaseHtmlView
{
    use MenuPageTrait;
    use ListPageTrait;

    public const SHOWS = ['active', 'all', 'done'];

    public const SORTS = ['id_desc', 'end_asc', 'start_desc', 'title_asc'];

    /** @var list<Project> Projects of the current page */
    public array $items = [];

    /** @var array<string, int> Cards above the list: show => projects (search applied) */
    public array $totals = [];

    public string $error = '';

    public function display($tpl = null): void
    {
        /** @var ProjectsModel $model */
        $model = $this->getModel();

        $this->readListInput(self::SHOWS, self::SORTS);

        try {
            $searched = array_values(array_filter(
                $model->getItems(),
                fn (Project $p): bool => $this->search === '' || $p->displayId === $this->search || $p->id === $this->search
                    || self::matches($this->search, $p->title, $p->owner, $p->type, $p->status)
            ));

            $this->totals = [
                'all'    => \count($searched),
                'active' => \count(array_filter($searched, static fn (Project $p): bool => !$p->isDone())),
                'done'   => \count(array_filter($searched, static fn (Project $p): bool => $p->isDone())),
            ];

            $items = array_values(array_filter($searched, fn (Project $p): bool => match ($this->show) {
                'active' => !$p->isDone(),
                'done'   => $p->isDone(),
                default  => true,
            }));

            usort($items, fn (Project $a, Project $b): int => match ($this->sort) {
                'start_desc' => [$b->startAt ?? 0, $b->title] <=> [$a->startAt ?? 0, $a->title],
                'title_asc'  => strnatcasecmp($a->title, $b->title),
                // Projects without an end date last.
                'end_asc'    => [$a->endAt ?? PHP_INT_MAX, $a->title] <=> [$b->endAt ?? PHP_INT_MAX, $b->title],
                // Newest first: ServiceDesk Plus IDs grow with each new project.
                default      => [\strlen($b->id), $b->id] <=> [\strlen($a->id), $a->id],
            });

            $this->items = $this->pageOf($items);
        } catch (SdpException $e) {
            $this->error = Text::_($e->getLanguageKey());
        }

        $document = $this->getDocument();
        $this->prepareMenuPage('projects', 'COM_SERVICEDESKPLUS_PROJECTS_TITLE');
        $document->setMetaData('robots', 'noindex, nofollow');
        $document->getWebAssetManager()->getRegistry()->addExtensionRegistryFile('com_servicedeskplus');
        $document->getWebAssetManager()->useStyle('com_servicedeskplus.portal')->useScript('com_servicedeskplus.theme')->useScript('com_servicedeskplus.filters');

        parent::display($tpl);
    }

    /** Link to this list with the current filters and a different page. */
    public function pageUrl(int $page): string
    {
        return $this->listUrl('projects', $page, 'active', 'id_desc');
    }

    /** Link to the list with the current search and sort, and the given "Show". */
    public function showUrl(string $show): string
    {
        $params = array_filter([
            'search' => $this->search,
            'show'   => $show !== 'active' ? $show : '',
            'sort'   => $this->sort !== 'id_desc' ? $this->sort : '',
        ], static fn (string $v): bool => $v !== '');

        return Route::_('index.php?option=com_servicedeskplus&view=projects' . ($params !== [] ? '&' . http_build_query($params) : ''));
    }
}
