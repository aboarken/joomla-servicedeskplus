<?php

/**
 * @license GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Router\Route;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Projects\ProjectService;
use SdpPortal\Component\ServiceDeskPlus\Site\View\Ui;

/** @var \SdpPortal\Component\ServiceDeskPlus\Site\View\Projects\HtmlView $this */

// Layouts from the component, unless the site template overrides them (html/layouts/com_servicedeskplus).
$layoutOptions = ['component' => 'com_servicedeskplus', 'client' => 0];

$date  = static fn (?int $ts): string => $ts ? HTMLHelper::_('date', gmdate('Y-m-d H:i:s', $ts), Text::_('DATE_FORMAT_LC4')) : '—';
$text  = fn (string $v): string => $v !== '' ? $this->escape($v) : '—';
$roles = fn (array $r): string => $r === [] ? '—' : $this->escape(implode(', ', array_map(
    static fn (string $role): string => $role === ProjectService::ROLE_OWNER ? Text::_('COM_SERVICEDESKPLUS_PROJECT_ROLE_OWNER') : $role,
    $r
)));
$shows = [
    'active' => ['COM_SERVICEDESKPLUS_PROJECTS_SHOW_ACTIVE', 'blue'],
    'all'    => ['COM_SERVICEDESKPLUS_PROJECTS_SHOW_ALL', 'slate'],
    'done'   => ['COM_SERVICEDESKPLUS_PROJECTS_SHOW_DONE', 'green'],
];
$sorts = [
    'id_desc'    => 'COM_SERVICEDESKPLUS_PROJECTS_SORT_ID_DESC',
    'end_asc'    => 'COM_SERVICEDESKPLUS_PROJECTS_SORT_END_ASC',
    'start_desc' => 'COM_SERVICEDESKPLUS_PROJECTS_SORT_START_DESC',
    'title_asc'  => 'COM_SERVICEDESKPLUS_PROJECTS_SORT_TITLE_ASC',
];
?>
<div class="com-servicedeskplus sdp-projects" data-sdp-root="projects">
    <?php if ($this->showPageHeading) : ?>
        <div class="sdp-head">
            <h1 class="h2"><?php echo $this->escape($this->pageHeading); ?></h1>
        </div>
    <?php endif; ?>

    <?php // Filters are applied on change, the search on Enter (media/js/filters.js). ?>
    <form class="sdp-toolbar" method="get" data-sdp-filters autocomplete="off" role="search" action="<?php echo Route::_('index.php?option=com_servicedeskplus&view=projects'); ?>">
        <div class="sdp-field--search">
            <label class="sdp-label" for="sdp-search"><?php echo Text::_('COM_SERVICEDESKPLUS_SEARCH'); ?></label>
            <input class="sdp-input" type="search" id="sdp-search" name="search" maxlength="100" enterkeyhint="search"
                   value="<?php echo $this->escape($this->search); ?>"
                   placeholder="<?php echo $this->escape(Text::_('COM_SERVICEDESKPLUS_PROJECTS_SEARCH_HINT')); ?>">
        </div>
        <div>
            <label class="sdp-label" for="sdp-show"><?php echo Text::_('COM_SERVICEDESKPLUS_STATUS'); ?></label>
            <select class="sdp-input" id="sdp-show" name="show">
                <?php foreach ($shows as $value => [$label]) : ?>
                    <option value="<?php echo $value; ?>" <?php echo $value === $this->show ? 'selected' : ''; ?>><?php echo Text::_($label); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="sdp-label" for="sdp-sort"><?php echo Text::_('COM_SERVICEDESKPLUS_SORT'); ?></label>
            <select class="sdp-input" id="sdp-sort" name="sort">
                <?php foreach ($sorts as $value => $label) : ?>
                    <option value="<?php echo $value; ?>" <?php echo $value === $this->sort ? 'selected' : ''; ?>><?php echo Text::_($label); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>

    <?php
    $cards = [];

    if ($this->totals !== []) {
        foreach ($shows as $value => [$label, $tone]) {
            $cards[] = ['label' => Text::_($label), 'count' => $this->totals[$value] ?? 0, 'url' => $this->showUrl($value), 'tone' => $tone, 'active' => $this->show === $value];
        }
    }

    echo (new FileLayout('summary', null, $layoutOptions))->render(['cards' => $cards, 'label' => Text::_('COM_SERVICEDESKPLUS_STATUS')]);
    ?>

    <?php if ($this->error !== '') : ?>
        <div class="sdp-alert sdp-tone-red" role="alert"><?php echo $this->escape($this->error); ?></div>
    <?php else : ?>
        <section class="sdp-panel">
            <?php if ($this->items === []) : ?>
                <p class="sdp-panel-body sdp-empty"><?php echo Text::_('COM_SERVICEDESKPLUS_PROJECTS_NONE'); ?></p>
            <?php else : ?>
                <div class="sdp-table-wrap">
                    <table class="sdp-table sdp-projects-table">
                        <caption class="visually-hidden"><?php echo Text::_('COM_SERVICEDESKPLUS_PROJECTS_TITLE'); ?></caption>
                        <thead>
                            <tr>
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_ID'); ?></th>
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_PROJECT_TITLE'); ?></th>
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_STATUS'); ?></th>
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_PROJECT_OWNER'); ?></th>
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_PROJECT_MY_ROLE'); ?></th>
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_PROJECT_PROGRESS'); ?></th>
                                <th scope="col"><?php echo Text::_('COM_SERVICEDESKPLUS_PROJECT_END'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($this->items as $item) :
                            $url = Route::_('index.php?option=com_servicedeskplus&view=project&id=' . rawurlencode($item->id));
                            ?>
                            <tr>
                                <td class="sdp-id"><a href="<?php echo $url; ?>"><?php echo $this->escape($item->displayId); ?></a></td>
                                <td class="sdp-text"><a href="<?php echo $url; ?>"><?php echo $this->escape($item->title !== '' ? $item->title : Text::_('COM_SERVICEDESKPLUS_PROJECT_UNTITLED')); ?></a></td>
                                <td><?php echo Ui::badge($item->status); ?></td>
                                <td><?php echo $text($item->owner); ?></td>
                                <td><?php echo $roles($item->myRoles); ?></td>
                                <td class="sdp-nowrap"><?php if ($item->percent !== null) : ?><progress class="sdp-progress" max="100" value="<?php echo $item->percent; ?>"><?php echo $item->percent; ?>%</progress> <?php echo $item->percent; ?>%<?php else : ?>—<?php endif; ?></td>
                                <td class="sdp-nowrap"><?php echo $date($item->endAt); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
        <p class="sdp-note"><?php echo Text::_('COM_SERVICEDESKPLUS_PROJECTS_NOTE'); ?></p>
    <?php endif; ?>

    <?php echo (new FileLayout('pagination', null, $layoutOptions))->render(['page' => $this->page, 'pages' => $this->pages, 'url' => fn (int $p): string => $this->pageUrl($p)]); ?>
</div>
