<?php

/**
 * @license GNU General Public License version 2 or later
 */

namespace SdpPortal\Component\ServiceDeskPlus\Administrator\View\Usermappings;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Pagination\Pagination;
use Joomla\CMS\Toolbar\ToolbarHelper;
use SdpPortal\Component\ServiceDeskPlus\Administrator\View\AdminUi;
use Joomla\Registry\Registry;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Model\UsermappingsModel;

final class HtmlView extends BaseHtmlView
{
    /** @var list<object> */
    public array $items = [];

    public Pagination $pagination;

    public Registry $state;

    public ?Form $filterForm = null;

    /** @var array<string, mixed> */
    public array $activeFilters = [];

    /** Users waiting for approval (found by e-mail). */
    public int $pending = 0;

    public function display($tpl = null): void
    {
        /** @var UsermappingsModel $model */
        $model = $this->getModel();

        $this->items         = $model->getItems() ?: [];
        $this->pagination    = $model->getPagination();
        $this->state         = $model->getState();
        $this->filterForm    = $model->getFilterForm() ?: null;
        $this->activeFilters = $model->getActiveFilters();
        $this->pending       = $model->countPending();

        $this->addToolbar();

        parent::display($tpl);
    }

    private function addToolbar(): void
    {
        ToolbarHelper::title(Text::_('COM_SERVICEDESKPLUS_MAPPINGS_TITLE'), 'users');

        $toolbar = $this->getDocument()->getToolbar();

        $toolbar->addNew('usermap.add');

        // Joomla's own "Actions" menu for the selected rows.
        $actions = $toolbar->dropdownButton('status-group', 'JTOOLBAR_CHANGE_STATUS')
            ->toggleSplit(false)
            ->icon('icon-ellipsis-h')
            ->buttonClass('btn btn-action')
            ->listCheck(true)
            ->getChildToolbar();

        $actions->standardButton('confirm', 'COM_SERVICEDESKPLUS_MAPPING_CONFIRM', 'usermap.confirm')
            ->icon('icon-check')
            ->listCheck(true);

        $actions->standardButton('suspend', 'COM_SERVICEDESKPLUS_MAPPING_SUSPEND', 'usermap.suspend')
            ->icon('icon-lock')
            ->listCheck(true);

        $actions->standardButton('rematch', 'COM_SERVICEDESKPLUS_MAPPING_REMATCH', 'usermap.rematch')
            ->icon('icon-refresh')
            ->listCheck(true);

        // Leaves the component for the administrator dashboard.
        $toolbar->linkButton('cancel', 'JTOOLBAR_CLOSE')
            ->url('index.php')
            ->buttonClass('btn btn-danger')
            ->icon('icon-times');

        $toolbar->preferences('com_servicedeskplus');
        $toolbar->help('', false, AdminUi::HELP_URL);
    }
}
