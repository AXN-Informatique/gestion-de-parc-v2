<?php

declare(strict_types=1);

namespace App\View\Components\Admin\Buttons;

use BladeUIKitBootstrap\Components\Buttons\HelpInfo as Base;

class HelpInfo extends Base
{
    protected function onAttributesSet(): void
    {
        $this->icon ??= 'info-circle';
        $this->hideText = true;
    }
}
