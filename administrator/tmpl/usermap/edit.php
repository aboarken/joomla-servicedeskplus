<?php

/**
 * @license GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use SdpPortal\Component\ServiceDeskPlus\Administrator\View\AdminUi;

/** @var \SdpPortal\Component\ServiceDeskPlus\Administrator\View\Usermap\HtmlView $this */

$this->getDocument()->getWebAssetManager()
    ->useScript('keepalive')
    ->useScript('form.validate');

$mapping = $this->mapping;
$action  = 'index.php?option=com_servicedeskplus&view=usermap&layout=edit'
    . ($mapping ? '&joomla_user_id=' . $mapping->joomlaUserId : '');
?>
<form action="<?php echo Route::_($action); ?>" method="post" name="adminForm" id="adminForm" class="form-validate" autocomplete="off"
      aria-label="<?php echo $this->escape(Text::_('COM_SERVICEDESKPLUS_MAPPING_EDIT_TITLE')); ?>">

    <?php // A white card with one tab, as Joomla's own edit pages. ?>
    <div class="main-card">
        <?php echo HTMLHelper::_('uitab.startTabSet', 'sdpMapping', ['active' => 'mapping', 'recall' => true, 'breakpoint' => 768]); ?>
        <?php echo HTMLHelper::_('uitab.addTab', 'sdpMapping', 'mapping', Text::_('JDETAILS')); ?>

        <?php echo AdminUi::alert('info', Text::_('COM_SERVICEDESKPLUS_MAPPING_EDIT_HELP')); ?>

        <?php if ($mapping) : ?>
            <fieldset class="options-form">
                <legend><?php echo Text::_('COM_SERVICEDESKPLUS_MAPPING_CURRENT'); ?></legend>
                <dl class="row mb-0">
                    <dt class="col-sm-3"><?php echo Text::_('COM_SERVICEDESKPLUS_MAPPING_STATUS'); ?></dt>
                    <dd class="col-sm-9"><?php echo Text::_('COM_SERVICEDESKPLUS_STATUS_' . strtoupper($mapping->status)); ?></dd>
                    <dt class="col-sm-3"><?php echo Text::_('COM_SERVICEDESKPLUS_MAPPING_MAPPED_EMAIL'); ?></dt>
                    <dd class="col-sm-9"><?php echo $this->escape($mapping->email); ?></dd>
                    <dt class="col-sm-3"><?php echo Text::_('COM_SERVICEDESKPLUS_MAPPING_SOURCE'); ?></dt>
                    <dd class="col-sm-9 mb-0"><?php echo Text::_('COM_SERVICEDESKPLUS_SOURCE_' . strtoupper($mapping->source)); ?></dd>
                </dl>
            </fieldset>
        <?php endif; ?>

        <fieldset class="options-form">
            <legend><?php echo Text::_('COM_SERVICEDESKPLUS_SUBMENU_MAPPINGS'); ?></legend>
            <?php echo $this->form->renderFieldset('mapping'); ?>
        </fieldset>

        <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php echo HTMLHelper::_('uitab.endTabSet'); ?>
    </div>

    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
