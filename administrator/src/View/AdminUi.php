<?php

/**
 * @license GNU General Public License version 2 or later
 */

namespace SdpPortal\Component\ServiceDeskPlus\Administrator\View;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;

/**
 * Small pieces of the administrator pages, in the markup of Joomla's own backend (Atum template).
 */
final class AdminUi
{
    /** Project page opened by the toolbar's Help button. */
    public const HELP_URL = 'https://github.com/aboarken/joomla-servicedeskplus#readme';

    private const ICONS = [
        'info'    => ['icon-info-circle', 'INFO'],
        'success' => ['icon-check-circle', 'MESSAGE'],
        'warning' => ['icon-exclamation-triangle', 'WARNING'],
        'danger'  => ['icon-exclamation-circle', 'ERROR'],
    ];

    /**
     * A notice as Joomla's backend shows them: the type's icon (named for screen readers), then the text.
     *
     * @param  string  $type  info, success, warning or danger
     * @param  string  $html  the notice, already escaped where needed
     */
    public static function alert(string $type, string $html): string
    {
        [$icon, $label] = self::ICONS[$type] ?? self::ICONS['info'];
        $type           = isset(self::ICONS[$type]) ? $type : 'info';

        return '<div class="alert alert-' . $type . '">'
            . '<span class="' . $icon . '" aria-hidden="true"></span>'
            . '<span class="visually-hidden">' . Text::_($label) . '</span> '
            . $html . '</div>';
    }

    /**
     * A status badge with Joomla's icon for it in front of the text.
     *
     * @param  string  $class  Bootstrap badge colours, e.g. "bg-success"
     * @param  string  $icon   Joomla icon class, e.g. "icon-check"
     * @param  string  $text   the label, already translated
     */
    public static function badge(string $class, string $icon, string $text): string
    {
        return '<span class="badge ' . $class . '"><span class="' . $icon . '" aria-hidden="true"></span> '
            . htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</span>';
    }
}
