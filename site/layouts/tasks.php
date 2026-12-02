<?php

/**
 * Tasks panel (request, project and milestone pages): task ID, title, type, owner, status,
 * progress and, when any task has one, the estimated effort; with the number of tasks, or
 * "No tasks." when there are none.
 *
 * $displayData['tasks']: list of \SdpPortal\Component\ServiceDeskPlus\Administrator\Requests\RequestTask
 *
 * @license GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use SdpPortal\Component\ServiceDeskPlus\Site\View\Ui;

/** @var list<\SdpPortal\Component\ServiceDeskPlus\Administrator\Requests\RequestTask> $tasks */
$tasks = $displayData['tasks'] ?? [];
$effort = array_filter($tasks, static fn ($t): bool => $t->estimatedEffort !== null) !== [];
$e     = static fn (string $v): string => htmlspecialchars($v !== '' ? $v : '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<section class="sdp-panel">
    <div class="sdp-panel-head">
        <h2 class="sdp-panel-title"><?php echo Text::_('COM_SERVICEDESKPLUS_TASKS'); ?></h2>
        <?php if ($tasks !== []) : ?>
            <span class="sdp-panel-count"><?php echo Text::plural('COM_SERVICEDESKPLUS_TASKS_N', \count($tasks)); ?></span>
        <?php endif; ?>
    </div>
    <?php if ($tasks === []) : ?>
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
                        <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_PROJECT_PROGRESS'); ?></th>
                        <?php if ($effort) : ?>
                            <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_ESTIMATED_EFFORT'); ?></th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($tasks as $task) : ?>
                    <tr>
                        <td><?php echo $e($task->id); ?></td>
                        <td class="sdp-text"><?php echo $e($task->title); ?></td>
                        <td><?php echo $e($task->type); ?></td>
                        <td><?php echo $task->owner !== '' ? $e($task->owner) : Text::_('COM_SERVICEDESKPLUS_UNASSIGNED'); ?></td>
                        <td><?php echo Ui::badge($task->status); ?></td>
                        <td><?php echo Ui::progress($task->percent); ?></td>
                        <?php if ($effort) : ?>
                            <td class="sdp-nowrap"><?php echo $e((string) $task->estimatedEffort); ?></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
