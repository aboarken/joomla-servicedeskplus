<?php

/**
 * @license GNU General Public License version 2 or later
 */

namespace SdpPortal\Component\ServiceDeskPlus\Tests\Unit\Settings;

use PHPUnit\Framework\TestCase;
use SdpPortal\Component\ServiceDeskPlus\Administrator\Settings\Settings;

final class SettingsTest extends TestCase
{
    public function testDarkModeFollowsTheSiteTemplateByDefault(): void
    {
        self::assertSame('auto', (new Settings([]))->darkMode());
        self::assertSame('auto', (new Settings([]))->toFormData()['dark_mode']);
    }

    public function testDarkModeKeepsAKnownChoiceAndIgnoresAnythingElse(): void
    {
        foreach (['auto', 'system', 'light', 'dark'] as $mode) {
            self::assertSame($mode, (new Settings(['dark_mode' => $mode]))->darkMode());
        }

        self::assertSame('auto', (new Settings(['dark_mode' => 'purple']))->darkMode());
        self::assertSame('auto', (new Settings(['dark_mode' => '']))->darkMode());
    }
}
