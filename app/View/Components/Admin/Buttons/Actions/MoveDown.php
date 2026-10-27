<?php

declare(strict_types=1);

namespace App\View\Components\Admin\Buttons\Actions;

use BladeUIKitBootstrap\Components\Buttons\Actions\MoveDown as Base;

class MoveDown extends Base
{
    protected function onAttributesSet(): void
    {
        $this->icon ??= 'arrow-down';
    }
}
