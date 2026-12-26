<?php

/**
 * @license GNU General Public License version 2 or later
 */

namespace SdpPortal\Component\ServiceDeskPlus\Site\View\Milestone;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Api\SdpException;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Projects\MilestoneDetail;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Projects\ProjectNotFound;
use SdpPortal\Component\ServiceDeskPlus\Site\Model\MilestoneModel;

final class HtmlView extends BaseHtmlView
{
    public ?MilestoneDetail $item = null;

    public string $error = '';

    /** Project of the address, for the back link when the milestone cannot be shown. */
    public string $projectId = '';

    public function display($tpl = null): void
    {
        /** @var MilestoneModel $model */
        $model = $this->getModel();
        $id    = Factory::getApplication()->getInput()->getString('project_id', '');

        $this->projectId = preg_match('/^[0-9]{1,20}$/D', $id) ? $id : '';

        try {
            $this->item = $model->getItem();
            $this->getDocument()->setTitle((string) ($this->item->milestone['title'] ?? '') ?: Text::_('COM_SERVICEDESKPLUS_PROJECT_MILESTONES'));
        } catch (ProjectNotFound) {
            // Same answer for "does not exist" and "not a member of its project".
            Factory::getApplication()->setHeader('status', '404', true);
            $this->error = Text::_('COM_SERVICEDESKPLUS_MILESTONE_NOT_FOUND');
        } catch (SdpException $e) {
            $this->error = Text::_($e->getLanguageKey());
        }

        $document = $this->getDocument();
        $document->setMetaData('robots', 'noindex, nofollow');
        $document->getWebAssetManager()->getRegistry()->addExtensionRegistryFile('com_servicedeskplus');
        $document->getWebAssetManager()->useStyle('com_servicedeskplus.portal')->useScript('com_servicedeskplus.theme')->useScript('com_servicedeskplus.expand');

        parent::display($tpl);
    }
}
