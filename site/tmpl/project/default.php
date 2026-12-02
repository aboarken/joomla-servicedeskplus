<?php

/**
 * @license GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Projects\ProjectService;
use SdpPortal\Component\ServiceDeskPlus\Site\View\Ui;

/** @var \SdpPortal\Component\ServiceDeskPlus\Site\View\Project\HtmlView $this */

$date  = static fn (?int $ts): string => $ts ? HTMLHelper::_('date', gmdate('Y-m-d H:i:s', $ts), Text::_('DATE_FORMAT_LC4')) : '—';
$text  = fn (string $v): string => $this->escape($v !== '' ? $v : Text::_('COM_SERVICEDESKPLUS_UNASSIGNED'));
$plain = fn (string $v): string => $v !== '' ? $this->escape($v) : '—';
$field = static fn (string $labelKey, string $html): string => '<div><dt>' . Text::_($labelKey) . '</dt><dd>' . $html . '</dd></div>';
$item  = $this->item;
?>
<div class="com-servicedeskplus sdp-project" data-sdp-root="project">
    <a class="sdp-back" href="<?php echo Route::_('index.php?option=com_servicedeskplus&view=projects'); ?>"><span class="sdp-arrow" aria-hidden="true">&larr;</span> <?php echo Text::_('COM_SERVICEDESKPLUS_BACK_TO_PROJECTS'); ?></a>

    <?php if ($item === null) : ?>
        <div class="sdp-alert sdp-tone-red" role="alert"><?php echo $this->escape($this->error); ?></div>
    <?php else :
        $project = $item->project;
        ?>
        <div class="sdp-head">
            <div>
                <h1 class="h2"><?php echo $this->escape($project->title !== '' ? $project->title : Text::_('COM_SERVICEDESKPLUS_PROJECT_UNTITLED')); ?></h1>
                <div class="sdp-head-meta">
                    <span><?php echo Text::sprintf('COM_SERVICEDESKPLUS_PROJECT_ID_N', $this->escape($project->displayId)); ?></span>
                    <?php echo Ui::badge($project->status); ?>
                </div>
            </div>
        </div>

        <section class="sdp-panel">
            <div class="sdp-panel-head"><h2 class="sdp-panel-title"><?php echo Text::_('COM_SERVICEDESKPLUS_DETAILS'); ?></h2></div>
            <dl class="sdp-fields">
                <?php
                $myRoles = array_map(static fn (string $r): string => $r === ProjectService::ROLE_OWNER ? Text::_('COM_SERVICEDESKPLUS_PROJECT_ROLE_OWNER') : $r, $project->myRoles);

                echo $field('COM_SERVICEDESKPLUS_STATUS', Ui::badge($project->status));
                echo $field('COM_SERVICEDESKPLUS_PROJECT_OWNER', $text($project->owner));
                echo $field('COM_SERVICEDESKPLUS_PROJECT_MY_ROLE', $plain(implode(', ', $myRoles)));
                echo $field('COM_SERVICEDESKPLUS_PRIORITY', $plain($project->priority));
                echo $field('COM_SERVICEDESKPLUS_PROJECT_TYPE', $plain($project->type));
                echo $field('COM_SERVICEDESKPLUS_PROJECT_PROGRESS', Ui::progress($project->percent));
                if ($project->estimatedHours !== null) {
                    echo $field('COM_SERVICEDESKPLUS_ESTIMATED_HOURS', $this->escape($project->estimatedHours));
                }

                echo $field('COM_SERVICEDESKPLUS_PROJECT_START', $date($project->startAt));
                echo $field('COM_SERVICEDESKPLUS_PROJECT_END', $date($project->endAt));

                if ($project->actualStartAt) {
                    echo $field('COM_SERVICEDESKPLUS_PROJECT_ACTUAL_START', $date($project->actualStartAt));
                }

                if ($project->actualEndAt) {
                    echo $field('COM_SERVICEDESKPLUS_PROJECT_ACTUAL_END', $date($project->actualEndAt));
                }
                ?>
            </dl>
        </section>

        <?php
        // Statistics: progress, milestones and their tasks, members.
        $st    = $item->stats;
        $n     = static fn (string $k): int => (int) ($st[$k] ?? 0);
        $cards = [
            ['COM_SERVICEDESKPLUS_PROJECT_PROGRESS', $project->percent !== null ? $project->percent . '%' : '—', 'blue',
                $project->estimatedHours !== null ? Text::sprintf('COM_SERVICEDESKPLUS_MILESTONE_STAT_HOURS', $this->escape($project->estimatedHours)) : ''],
            ['COM_SERVICEDESKPLUS_PROJECT_MILESTONES', (string) $n('milestones'), 'purple', Text::sprintf('COM_SERVICEDESKPLUS_PROJECT_STAT_N_DONE', $n('milestonesDone'))],
            ['COM_SERVICEDESKPLUS_TASKS', (string) $n('tasks'), 'teal', Text::sprintf('COM_SERVICEDESKPLUS_PROJECT_STAT_N_DONE', $n('tasksDone'))],
            ['COM_SERVICEDESKPLUS_MILESTONE_STAT_OVERDUE', (string) $n('tasksOverdue'), $n('tasksOverdue') ? 'red' : 'muted', ''],
            ['COM_SERVICEDESKPLUS_PROJECT_MEMBERS', (string) \count($item->members), 'slate', ''],
        ];
        ?>
        <div class="sdp-tiles sdp-tiles--stats" role="list" aria-label="<?php echo $this->escape(Text::_('COM_SERVICEDESKPLUS_PROJECT_STATS')); ?>">
            <?php foreach ($cards as [$labelKey, $value, $tone, $sub]) : ?>
                <div class="sdp-tile sdp-tone-<?php echo $tone; ?>" role="listitem">
                    <div class="sdp-tile-main">
                        <span class="sdp-tile-value"><?php echo $this->escape($value); ?></span>
                        <span class="sdp-tile-label"><?php echo Text::_($labelKey); ?></span>
                        <?php if ($sub !== '') : ?>
                            <span class="sdp-tile-sub"><?php echo $sub; ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <section class="sdp-panel">
            <div class="sdp-panel-head"><h2 class="sdp-panel-title"><?php echo Text::_('COM_SERVICEDESKPLUS_DESCRIPTION'); ?></h2></div>
            <div class="sdp-panel-body sdp-text sdp-prose" data-sdp-expand data-sdp-more="<?php echo $this->escape(Text::_('COM_SERVICEDESKPLUS_SHOW_MORE')); ?>" data-sdp-less="<?php echo $this->escape(Text::_('COM_SERVICEDESKPLUS_SHOW_LESS')); ?>"><?php echo nl2br($this->escape($item->description !== '' ? $item->description : '—')); ?></div>
        </section>

        <section class="sdp-panel">
            <div class="sdp-panel-head">
                <h2 class="sdp-panel-title"><?php echo Text::_('COM_SERVICEDESKPLUS_PROJECT_MILESTONES'); ?></h2>
            </div>
            <?php $showHours = array_filter(array_column($item->milestones, 'hours'), static fn ($h): bool => $h !== null) !== []; ?>
            <?php if ($item->milestones === []) : ?>
                <div class="sdp-panel-body sdp-empty"><?php echo Text::_('COM_SERVICEDESKPLUS_PROJECT_NO_MILESTONES'); ?></div>
            <?php else : ?>
                <div class="sdp-table-wrap">
                    <table class="sdp-table sdp-project-milestones">
                        <caption class="visually-hidden"><?php echo Text::_('COM_SERVICEDESKPLUS_PROJECT_MILESTONES'); ?></caption>
                        <thead>
                            <tr>
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_ID'); ?></th>
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_TASK_TITLE'); ?></th>
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_TASK_OWNER'); ?></th>
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_STATUS'); ?></th>
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_PROJECT_PROGRESS'); ?></th>
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_TASKS'); ?></th>
                                <?php if ($showHours) : ?>
                                    <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_ESTIMATED_HOURS'); ?></th>
                                <?php endif; ?>
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_PROJECT_END'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($item->milestones as $m) :
                            $mUrl = ($m['sdpId'] ?? '') !== ''
                                ? Route::_('index.php?option=com_servicedeskplus&view=milestone&project_id=' . rawurlencode($project->id) . '&id=' . rawurlencode((string) $m['sdpId']))
                                : '';
                            $link = static fn (string $html): string => $mUrl !== '' ? '<a href="' . $mUrl . '">' . $html . '</a>' : $html;
                            ?>
                            <tr>
                                <td class="sdp-nowrap sdp-id"><?php echo $link($plain((string) $m['id'])); ?></td>
                                <td class="sdp-text"><?php echo $link($plain((string) $m['title'])); ?></td>
                                <td><?php echo $text((string) $m['owner']); ?></td>
                                <td><?php echo Ui::badge((string) $m['status']); ?></td>
                                <td><?php echo Ui::progress(isset($m['percent']) ? (int) $m['percent'] : null); ?></td>
                                <td><?php echo (int) ($m['taskCount'] ?? 0); ?></td>
                                <?php if ($showHours) : ?>
                                    <td><?php echo $plain((string) ($m['hours'] ?? '')); ?></td>
                                <?php endif; ?>
                                <td class="sdp-nowrap"><?php echo $date(isset($m['endAt']) ? (int) $m['endAt'] : null); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>


        <section class="sdp-panel">
            <div class="sdp-panel-head"><h2 class="sdp-panel-title"><?php echo Text::_('COM_SERVICEDESKPLUS_PROJECT_MEMBERS'); ?></h2></div>
            <?php if ($item->members === []) : ?>
                <div class="sdp-panel-body sdp-empty"><?php echo Text::_('COM_SERVICEDESKPLUS_PROJECT_NO_MEMBERS'); ?></div>
            <?php else : ?>
                <div class="sdp-table-wrap">
                    <table class="sdp-table sdp-project-members">
                        <caption class="visually-hidden"><?php echo Text::_('COM_SERVICEDESKPLUS_PROJECT_MEMBERS'); ?></caption>
                        <thead>
                            <tr>
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_PROJECT_MEMBER'); ?></th>
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_PROJECT_MEMBER_DEPARTMENT'); ?></th>
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_PROJECT_MEMBER_JOB_TITLE'); ?></th>
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_PROJECT_ROLES'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($item->members as $member) : ?>
                            <tr>
                                <td><?php echo $plain((string) $member['name']); ?></td>
                                <td><?php echo $plain((string) ($member['department'] ?? '')); ?></td>
                                <td><?php echo $plain((string) ($member['jobTitle'] ?? '')); ?></td>
                                <td><?php echo $plain((string) $member['roles']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>
