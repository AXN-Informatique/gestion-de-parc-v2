<?php

declare(strict_types=1);

namespace App\View\Components\Admin\Buttons\Actions;

use BladeUIKitBootstrap\Components\Buttons\Actions\Enabled as Base;

class Enabled extends Base
{
    protected function onAttributesSet(): void
    {
        $this->icon ??= 'check';
    }
}
