<?php

/**
 * @license GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Router\Route;
use SdpPortal\Component\ServiceDeskPlus\Site\View\Ui;

/** @var \SdpPortal\Component\ServiceDeskPlus\Site\View\Milestone\HtmlView $this */

// Layouts from the component, unless the site template overrides them (html/layouts/com_servicedeskplus).
$layoutOptions = ['component' => 'com_servicedeskplus', 'client' => 0];

$date  = static fn (?int $ts): string => $ts ? HTMLHelper::_('date', gmdate('Y-m-d H:i:s', $ts), Text::_('DATE_FORMAT_LC4')) : '—';
$text  = fn (string $v): string => $this->escape($v !== '' ? $v : Text::_('COM_SERVICEDESKPLUS_UNASSIGNED'));
$plain = fn (string $v): string => $v !== '' ? $this->escape($v) : '—';
$field = static fn (string $labelKey, string $html): string => '<div><dt>' . Text::_($labelKey) . '</dt><dd>' . $html . '</dd></div>';
$item  = $this->item;
$back  = $item !== null ? $item->projectId : $this->projectId;
$m     = $item !== null ? $item->milestone : [];
?>
<div class="com-servicedeskplus sdp-milestone" data-sdp-root="milestone">
    <a class="sdp-back" href="<?php echo Route::_($back !== '' ? 'index.php?option=com_servicedeskplus&view=project&id=' . rawurlencode($back) : 'index.php?option=com_servicedeskplus&view=projects'); ?>"><span class="sdp-arrow" aria-hidden="true">&larr;</span> <?php echo Text::_($back !== '' ? 'COM_SERVICEDESKPLUS_BACK_TO_PROJECT' : 'COM_SERVICEDESKPLUS_BACK_TO_PROJECTS'); ?></a>

    <?php if ($item === null) : ?>
        <div class="sdp-alert sdp-tone-red" role="alert"><?php echo $this->escape($this->error); ?></div>
    <?php else : ?>
        <div class="sdp-head">
            <div>
                <h1 class="h2"><?php echo $this->escape((string) ($m['title'] ?? '') !== '' ? (string) $m['title'] : Text::_('COM_SERVICEDESKPLUS_PROJECT_UNTITLED')); ?></h1>
                <div class="sdp-head-meta">
                    <span><?php echo Text::sprintf('COM_SERVICEDESKPLUS_MILESTONE_ID_N', $this->escape((string) ($m['id'] ?? ''))); ?></span>
                    <span><?php echo Text::sprintf('COM_SERVICEDESKPLUS_MILESTONE_OF_PROJECT', $this->escape($item->projectTitle !== '' ? $item->projectTitle : $item->projectId)); ?></span>
                    <?php echo Ui::badge((string) ($m['status'] ?? '')); ?>
                </div>
            </div>
        </div>

        <section class="sdp-panel">
            <div class="sdp-panel-head"><h2 class="sdp-panel-title"><?php echo Text::_('COM_SERVICEDESKPLUS_DETAILS'); ?></h2></div>
            <dl class="sdp-fields">
                <?php
                echo $field('COM_SERVICEDESKPLUS_STATUS', Ui::badge((string) ($m['status'] ?? '')));
                echo $field('COM_SERVICEDESKPLUS_TASK_OWNER', $text((string) ($m['owner'] ?? '')));
                echo $field('COM_SERVICEDESKPLUS_PRIORITY', $plain($item->priority));
                echo $field('COM_SERVICEDESKPLUS_PROJECT_PROGRESS', Ui::progress(isset($m['percent']) ? (int) $m['percent'] : null));
                if (($m['hours'] ?? null) !== null) {
                    echo $field('COM_SERVICEDESKPLUS_ESTIMATED_HOURS', $this->escape((string) $m['hours']));
                }

                echo $field('COM_SERVICEDESKPLUS_PROJECT_START', $date(isset($m['startAt']) ? (int) $m['startAt'] : null));
                echo $field('COM_SERVICEDESKPLUS_PROJECT_END', $date(isset($m['endAt']) ? (int) $m['endAt'] : null));

                if ($item->actualStartAt) {
                    echo $field('COM_SERVICEDESKPLUS_PROJECT_ACTUAL_START', $date($item->actualStartAt));
                }

                if ($item->actualEndAt) {
                    echo $field('COM_SERVICEDESKPLUS_PROJECT_ACTUAL_END', $date($item->actualEndAt));
                }
                ?>
            </dl>
        </section>

        <section class="sdp-panel">
            <div class="sdp-panel-head"><h2 class="sdp-panel-title"><?php echo Text::_('COM_SERVICEDESKPLUS_DESCRIPTION'); ?></h2></div>
            <div class="sdp-panel-body sdp-text sdp-prose" data-sdp-expand data-sdp-more="<?php echo $this->escape(Text::_('COM_SERVICEDESKPLUS_SHOW_MORE')); ?>" data-sdp-less="<?php echo $this->escape(Text::_('COM_SERVICEDESKPLUS_SHOW_LESS')); ?>"><?php echo nl2br($this->escape($item->description !== '' ? $item->description : '—')); ?></div>
        </section>

        <?php echo (new FileLayout('tasks', null, $layoutOptions))->render(['tasks' => $item->tasks]); ?>
    <?php endif; ?>
</div>
