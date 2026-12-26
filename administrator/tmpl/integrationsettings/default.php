<?php

/**
 * @license GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Security\SecretProvider;
use SdpPortal\Component\ServiceDeskPlus\Administrator\View\AdminUi;

/** @var \SdpPortal\Component\ServiceDeskPlus\Administrator\View\Integrationsettings\HtmlView $this */

$this->getDocument()->getWebAssetManager()
    ->useScript('keepalive')
    ->useScript('form.validate');

$secretLabel = match ($this->secretSource) {
    SecretProvider::SOURCE_ENV    => 'COM_SERVICEDESKPLUS_SETTINGS_SECRET_ENV',
    SecretProvider::SOURCE_JOOMLA => 'COM_SERVICEDESKPLUS_SETTINGS_SECRET_JOOMLA',
    default                       => 'COM_SERVICEDESKPLUS_SETTINGS_SECRET_NONE',
};

// Tab (and fieldset of forms/settings.xml) => its label.
$tabs = [
    'connection' => 'COM_SERVICEDESKPLUS_SETTINGS_FIELDSET_CONNECTION',
    'requests'   => 'COM_SERVICEDESKPLUS_SETTINGS_FIELDSET_REQUESTS',
    'approvals'  => 'COM_SERVICEDESKPLUS_SETTINGS_FIELDSET_APPROVALS',
    'users'      => 'COM_SERVICEDESKPLUS_SETTINGS_FIELDSET_USERS',
    'limits'     => 'COM_SERVICEDESKPLUS_SETTINGS_FIELDSET_LIMITS',
    'system'     => 'COM_SERVICEDESKPLUS_SETTINGS_FIELDSET_SYSTEM',
];
?>
<form action="<?php echo Route::_('index.php?option=com_servicedeskplus&view=integrationsettings'); ?>"
      method="post" name="adminForm" id="adminForm" class="form-validate" autocomplete="off"
      aria-label="<?php echo $this->escape(Text::_('COM_SERVICEDESKPLUS_SETTINGS_TITLE')); ?>">

    <?php if (!$this->isHttps) : ?>
        <?php echo AdminUi::alert('warning', Text::_('COM_SERVICEDESKPLUS_SETTINGS_WARN_HTTP')); ?>
    <?php endif; ?>

    <?php if ($this->insecureTls) : ?>
        <?php echo AdminUi::alert('danger', Text::_('COM_SERVICEDESKPLUS_SETTINGS_WARN_NO_VERIFY')); ?>
    <?php elseif ($this->isPinned) : ?>
        <?php echo AdminUi::alert('success', Text::_('COM_SERVICEDESKPLUS_SETTINGS_PINNED')); ?>
    <?php endif; ?>

    <?php if ($this->secretSource !== SecretProvider::SOURCE_ENV) : ?>
        <?php echo AdminUi::alert('info', Text::_('COM_SERVICEDESKPLUS_SETTINGS_HINT_ENV_SECRET')); ?>
    <?php endif; ?>

    <?php // One tab per group of settings, in a white card, as Joomla's own configuration pages. ?>
    <div class="main-card">
        <?php echo HTMLHelper::_('uitab.startTabSet', 'sdpSettings', ['active' => 'connection', 'recall' => true, 'breakpoint' => 768]); ?>

        <?php foreach ($tabs as $name => $labelKey) : ?>
            <?php echo HTMLHelper::_('uitab.addTab', 'sdpSettings', $name, Text::_($labelKey)); ?>
            <?php if ($name === 'connection') : ?>
                <fieldset class="options-form">
                    <legend><?php echo Text::_('COM_SERVICEDESKPLUS_SETTINGS_STATUS'); ?></legend>
                    <dl class="row mb-0">
                        <dt class="col-sm-3"><?php echo Text::_('COM_SERVICEDESKPLUS_SETTINGS_KEY_STATUS'); ?></dt>
                        <dd class="col-sm-9"><?php echo $this->hasServiceKey
                            ? AdminUi::badge('bg-success', 'icon-check', Text::_('COM_SERVICEDESKPLUS_SETTINGS_KEY_STORED'))
                            : AdminUi::badge('bg-danger', 'icon-times', Text::_('COM_SERVICEDESKPLUS_SETTINGS_KEY_MISSING')); ?></dd>
                        <dt class="col-sm-3"><?php echo Text::_('COM_SERVICEDESKPLUS_SETTINGS_SECRET_SOURCE'); ?></dt>
                        <dd class="col-sm-9 mb-0"><?php echo Text::_($secretLabel); ?></dd>
                    </dl>
                </fieldset>
            <?php endif; ?>
            <fieldset class="options-form">
                <legend><?php echo Text::_($labelKey); ?></legend>
                <?php echo $this->form->renderFieldset($name); ?>
            </fieldset>
            <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php endforeach; ?>

        <?php echo HTMLHelper::_('uitab.endTabSet'); ?>
    </div>

    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
