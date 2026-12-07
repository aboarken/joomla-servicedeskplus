<?php

/**
 * @license GNU General Public License version 2 or later
 */

namespace SdpPortal\Component\ServiceDeskPlus\Site\View\Project;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Api\SdpException;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Projects\ProjectDetail;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Projects\ProjectNotFound;
use SdpPortal\Component\ServiceDeskPlus\Site\Model\ProjectModel;

final class HtmlView extends BaseHtmlView
{
    public ?ProjectDetail $item = null;

    public string $error = '';

    public function display($tpl = null): void
    {
        /** @var ProjectModel $model */
        $model = $this->getModel();

        try {
            $this->item = $model->getItem();
            $this->getDocument()->setTitle($this->item->project->title !== '' ? $this->item->project->title : Text::_('COM_SERVICEDESKPLUS_PROJECTS_TITLE'));
        } catch (ProjectNotFound) {
            // Same answer for "does not exist" and "not a member".
            Factory::getApplication()->setHeader('status', '404', true);
            $this->error = Text::_('COM_SERVICEDESKPLUS_PROJECT_NOT_FOUND');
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
