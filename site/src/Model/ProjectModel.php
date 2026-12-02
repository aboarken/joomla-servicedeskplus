<?php

/**
 * @license GNU General Public License version 2 or later
 */

namespace SdpPortal\Component\ServiceDeskPlus\Site\Model;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseModel;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Projects\ProjectDetail;

final class ProjectModel extends BaseModel
{
    use SiteServicesTrait;

    /**
     * Membership is checked inside ProjectService::getForUser() on every call (IDOR protection).
     *
     * @throws \SdpPortal\Component\ServiceDeskPlus\Administrator\Projects\ProjectNotFound
     * @throws \SdpPortal\Component\ServiceDeskPlus\Administrator\Api\SdpException
     */
    public function getItem(): ProjectDetail
    {
        $id = Factory::getApplication()->getInput()->getString('id', '');

        return $this->sdp()->getProjectService()->getForUser($this->identity(), $id);
    }
}
