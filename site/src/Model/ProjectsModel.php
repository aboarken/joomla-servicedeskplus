<?php

/**
 * @license GNU General Public License version 2 or later
 */

namespace SdpPortal\Component\ServiceDeskPlus\Site\Model;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\MVC\Model\BaseModel;

final class ProjectsModel extends BaseModel
{
    use SiteServicesTrait;

    /**
     * The projects the user owns or is a member of in ServiceDesk Plus.
     *
     * @return list<\SdpPortal\Component\ServiceDeskPlus\Administrator\Projects\Project>
     *
     * @throws \SdpPortal\Component\ServiceDeskPlus\Administrator\Api\SdpException
     */
    public function getItems(): array
    {
        return $this->sdp()->getProjectService()->listForUser($this->identity());
    }
}
