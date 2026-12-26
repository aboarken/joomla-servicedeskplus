<?php

/**
 * @license GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Identity\EmailNormalizer;
use SdpPortal\Component\ServiceDeskPlus\Administrator\View\AdminUi;

/** @var \SdpPortal\Component\ServiceDeskPlus\Administrator\View\Usermappings\HtmlView $this */

$this->getDocument()->getWebAssetManager()
    ->useScript('table.columns')
    ->useScript('multiselect');

$listOrder = $this->escape((string) $this->state->get('list.ordering'));
$listDirn  = $this->escape((string) $this->state->get('list.direction'));

// Status => badge colours and Joomla icon.
$badge = [
    'active'    => ['bg-success', 'icon-check'],
    'pending'   => ['bg-info', 'icon-clock'],
    'suspended' => ['bg-danger', 'icon-lock'],
    'unmatched' => ['bg-secondary', 'icon-times'],
    'ambiguous' => ['bg-warning text-dark', 'icon-question-circle'],
];
?>
<form action="<?php echo Route::_('index.php?option=com_servicedeskplus&view=usermappings'); ?>" method="post" name="adminForm" id="adminForm">
    <div class="row">
        <div class="col-md-12">
            <div id="j-main-container" class="j-main-container">
                <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>

                <?php if ($this->pending > 0) : ?>
                    <?php echo AdminUi::alert('info', $this->escape(Text::plural('COM_SERVICEDESKPLUS_MAPPINGS_PENDING_NOTICE', $this->pending))
                        . ' <a class="alert-link" href="' . Route::_('index.php?option=com_servicedeskplus&view=usermappings&filter[status]=pending') . '">'
                        . Text::_('COM_SERVICEDESKPLUS_MAPPINGS_PENDING_SHOW') . '</a>'); ?>
                <?php endif; ?>

                <?php if ($this->items === []) : ?>
                    <?php echo AdminUi::alert('info', Text::_('JGLOBAL_NO_MATCHING_RESULTS')); ?>
                <?php else : ?>
                    <table class="table itemList" id="usermapList">
                        <caption class="visually-hidden">
                            <?php echo Text::_('COM_SERVICEDESKPLUS_MAPPINGS_TITLE'); ?>,
                            <span id="orderedBy"><?php echo Text::_('JGLOBAL_SORTED_BY'); ?> </span>,
                            <span id="filteredBy"><?php echo Text::_('JGLOBAL_FILTERED_BY'); ?></span>
                        </caption>
                        <thead>
                            <tr>
                                <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                                <th scope="col"><?php echo HTMLHelper::_('searchtools.sort', 'COM_SERVICEDESKPLUS_MAPPING_JOOMLA_USER', 'u.name', $listDirn, $listOrder); ?></th>
                                <th scope="col" class="d-none d-md-table-cell"><?php echo Text::_('COM_SERVICEDESKPLUS_MAPPING_JOOMLA_EMAIL'); ?></th>
                                <th scope="col" class="text-center"><?php echo HTMLHelper::_('searchtools.sort', 'COM_SERVICEDESKPLUS_MAPPING_STATUS', 'm.status', $listDirn, $listOrder); ?></th>
                                <th scope="col" class="d-none d-lg-table-cell"><?php echo Text::_('COM_SERVICEDESKPLUS_MAPPING_SOURCE'); ?></th>
                                <th scope="col" class="d-none d-xl-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'COM_SERVICEDESKPLUS_MAPPING_MATCHED_AT', 'm.matched_at', $listDirn, $listOrder); ?></th>
                                <th scope="col" class="d-none d-md-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'COM_SERVICEDESKPLUS_MAPPING_CHECKED_AT', 'm.checked_at', $listDirn, $listOrder); ?></th>
                                <th scope="col" class="w-10"><?php echo HTMLHelper::_('searchtools.sort', 'COM_SERVICEDESKPLUS_MAPPING_SDP_USER_ID', 'm.sdp_user_id', $listDirn, $listOrder); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($this->items as $i => $item) :
                            $editUrl      = Route::_('index.php?option=com_servicedeskplus&view=usermap&layout=edit&joomla_user_id=' . (int) $item->joomla_user_id);
                            $emailChanged = $item->joomla_email !== null && EmailNormalizer::normalize($item->joomla_email) !== $item->email;
                            [$badgeClass, $badgeIcon] = $badge[$item->status] ?? ['bg-secondary', 'icon-question-circle'];
                            ?>
                            <tr class="row<?php echo $i % 2; ?>">
                                <td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, (int) $item->joomla_user_id, false, 'cid', 'cb', $this->escape((string) $item->name)); ?></td>
                                <th scope="row">
                                    <?php if ($item->name === null) : ?>
                                        <em><?php echo Text::sprintf('COM_SERVICEDESKPLUS_MAPPING_DELETED_USER', (int) $item->joomla_user_id); ?></em>
                                    <?php else : ?>
                                        <a href="<?php echo $editUrl; ?>" title="<?php echo Text::_('JACTION_EDIT'); ?> <?php echo $this->escape($item->name); ?>"><?php echo $this->escape($item->name); ?></a>
                                        <div class="small break-word"><?php echo $this->escape($item->username); ?></div>
                                    <?php endif; ?>
                                </th>
                                <td class="d-none d-md-table-cell">
                                    <?php echo $this->escape((string) $item->joomla_email); ?>
                                    <?php // The e-mail the mapping was made with is shown only when it differs from the current one. ?>
                                    <?php if ($emailChanged) : ?>
                                        <div><?php echo AdminUi::badge('bg-warning text-dark', 'icon-exclamation-triangle', Text::_('COM_SERVICEDESKPLUS_MAPPING_EMAIL_CHANGED')); ?></div>
                                        <div class="small"><?php echo Text::_('COM_SERVICEDESKPLUS_MAPPING_MAPPED_EMAIL'); ?>: <?php echo $this->escape($item->email); ?></div>
                                    <?php elseif ($item->joomla_email === null) : ?>
                                        <div class="small"><?php echo Text::_('COM_SERVICEDESKPLUS_MAPPING_MAPPED_EMAIL'); ?>: <?php echo $this->escape($item->email); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center"><?php echo AdminUi::badge($badgeClass, $badgeIcon, Text::_('COM_SERVICEDESKPLUS_STATUS_' . strtoupper($item->status))); ?></td>
                                <td class="d-none d-lg-table-cell"><?php echo Text::_('COM_SERVICEDESKPLUS_SOURCE_' . strtoupper($item->source)); ?></td>
                                <td class="d-none d-xl-table-cell"><?php echo $item->matched_at ? HTMLHelper::_('date', $item->matched_at, 'Y-m-d H:i') : '—'; ?></td>
                                <td class="d-none d-md-table-cell"><?php echo HTMLHelper::_('date', $item->checked_at, 'Y-m-d H:i'); ?></td>
                                <td><?php echo $this->escape((string) $item->sdp_user_id); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>

                    <?php echo $this->pagination->getListFooter(); ?>
                <?php endif; ?>

                <input type="hidden" name="task" value="">
                <input type="hidden" name="boxchecked" value="0">
                <?php echo HTMLHelper::_('form.token'); ?>
            </div>
        </div>
    </div>
</form>
