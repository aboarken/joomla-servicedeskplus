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
                echo $field('COM_SERVICEDESKPLUS_PROJECT_PROGRESS', $project->percent !== null
                    ? '<progress class="sdp-progress" max="100" value="' . $project->percent . '">' . $project->percent . '%</progress> ' . $project->percent . '%'
                    : '—');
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

        <section class="sdp-panel">
            <div class="sdp-panel-head"><h2 class="sdp-panel-title"><?php echo Text::_('COM_SERVICEDESKPLUS_DESCRIPTION'); ?></h2></div>
            <div class="sdp-panel-body sdp-text sdp-prose" data-sdp-expand data-sdp-more="<?php echo $this->escape(Text::_('COM_SERVICEDESKPLUS_SHOW_MORE')); ?>" data-sdp-less="<?php echo $this->escape(Text::_('COM_SERVICEDESKPLUS_SHOW_LESS')); ?>"><?php echo nl2br($this->escape($item->description !== '' ? $item->description : '—')); ?></div>
        </section>

        <section class="sdp-panel">
            <div class="sdp-panel-head">
                <h2 class="sdp-panel-title"><?php echo Text::_('COM_SERVICEDESKPLUS_PROJECT_MILESTONES'); ?></h2>
            </div>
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
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_PROJECT_START'); ?></th>
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_PROJECT_END'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($item->milestones as $m) : ?>
                            <tr>
                                <td class="sdp-nowrap"><?php echo $plain((string) $m['id']); ?></td>
                                <td class="sdp-text"><?php echo $plain((string) $m['title']); ?></td>
                                <td><?php echo $text((string) $m['owner']); ?></td>
                                <td><?php echo Ui::badge((string) $m['status']); ?></td>
                                <td class="sdp-nowrap"><?php echo $date(isset($m['startAt']) ? (int) $m['startAt'] : null); ?></td>
                                <td class="sdp-nowrap"><?php echo $date(isset($m['endAt']) ? (int) $m['endAt'] : null); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="sdp-panel">
            <div class="sdp-panel-head">
                <h2 class="sdp-panel-title"><?php echo Text::_('COM_SERVICEDESKPLUS_TASKS'); ?></h2>
                <?php if ($item->tasks !== []) : ?>
                    <span class="sdp-panel-count"><?php echo Text::plural('COM_SERVICEDESKPLUS_TASKS_N', \count($item->tasks)); ?></span>
                <?php endif; ?>
            </div>
            <?php if ($item->tasks === []) : ?>
                <div class="sdp-panel-body sdp-empty"><?php echo Text::_('COM_SERVICEDESKPLUS_NO_TASKS'); ?></div>
            <?php else : ?>
                <div class="sdp-table-wrap">
                    <table class="sdp-table sdp-request-tasks">
                        <caption class="visually-hidden"><?php echo Text::_('COM_SERVICEDESKPLUS_TASKS'); ?></caption>
                        <thead>
                            <tr>
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_TASK_ID'); ?></th>
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_TASK_TITLE'); ?></th>
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_TASK_TYPE'); ?></th>
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_TASK_OWNER'); ?></th>
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_STATUS'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($item->tasks as $task) : ?>
                            <tr>
                                <td><?php echo $plain($task->id); ?></td>
                                <td class="sdp-text"><?php echo $plain($task->title); ?></td>
                                <td><?php echo $plain($task->type); ?></td>
                                <td><?php echo $text($task->owner); ?></td>
                                <td><?php echo Ui::badge($task->status); ?></td>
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
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_PROJECT_ROLES'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($item->members as $member) : ?>
                            <tr>
                                <td><?php echo $plain((string) $member['name']); ?></td>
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
