<?php

/**
 * @license GNU General Public License version 2 or later
 */

namespace SdpPortal\Component\ServiceDeskPlus\Site\View;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Small helpers shared by the portal templates (badges in the portal's own design).
 */
final class Ui
{
    /**
     * Colour ("tone") of a ServiceDesk Plus status: request statuses (Open, Assigned, In Progress, On Hold, Resolved,
     * Closed, Canceled), project statuses (Completed) and approval statuses (Pending, Approved, Rejected).
     */
    public static function tone(string $status): string
    {
        $s = mb_strtolower(trim($status));

        return match (true) {
            \in_array($s, ['open', 'assigned', 'in progress', 'inprogress'], true) => 'blue',
            \in_array($s, ['on hold', 'onhold'], true)                           => 'amber',
            $s === 'resolved', $s === 'completed', str_contains($s, 'approved') => 'green',
            $s === 'closed'                                                       => 'slate',
            \in_array($s, ['canceled', 'cancelled'], true),
            str_contains($s, 'reject'), str_contains($s, 'denied')                => 'red',
            str_contains($s, 'pending'), str_contains($s, 'waiting')              => 'purple',
            default                                                               => 'muted',
        };
    }

    /**
     * Badge with the status text, coloured by tone(); "—" when empty.
     */
    public static function badge(string $text, ?string $tone = null): string
    {
        if (trim($text) === '') {
            return '—';
        }

        return '<span class="sdp-badge sdp-tone-' . ($tone ?? self::tone($text)) . '">'
            . htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</span>';
    }

    /**
     * Progress bar with its percentage ("—" when unknown). Uses the <progress> element, so no style attribute.
     */
    public static function progress(?int $percent): string
    {
        if ($percent === null) {
            return '—';
        }

        $percent = max(0, min(100, $percent));

        return '<span class="sdp-nowrap"><progress class="sdp-progress" max="100" value="' . $percent . '">' . $percent . '%</progress> ' . $percent . '%</span>';
    }
}
