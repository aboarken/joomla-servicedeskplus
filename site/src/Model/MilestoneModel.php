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
use SdpPortal\Component\ServiceDeskPlus\Administrator\Projects\MilestoneDetail;

final class MilestoneModel extends BaseModel
{
    use SiteServicesTrait;

    /**
     * Membership of the project is checked inside ProjectService on every call (IDOR protection).
     *
     * @throws \SdpPortal\Component\ServiceDeskPlus\Administrator\Projects\ProjectNotFound
     * @throws \SdpPortal\Component\ServiceDeskPlus\Administrator\Api\SdpException
     */
    public function getItem(): MilestoneDetail
    {
        $input = Factory::getApplication()->getInput();

        return $this->sdp()->getProjectService()->getMilestoneForUser($this->identity(), $input->getString('project_id', ''), $input->getString('id', ''));
    }
}
