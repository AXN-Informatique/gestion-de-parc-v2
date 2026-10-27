<?php

declare(strict_types=1);

namespace App\View\Components\Admin\Buttons\Actions;

use BladeUIKitBootstrap\Components\Buttons\Actions\Restore as Base;

class Restore extends Base
{
    protected function onAttributesSet(): void
    {
        $this->icon ??= 'sync';
    }
}
