<?php

declare(strict_types=1);

namespace App\View\Components\Admin\Buttons\Actions;

use BladeUIKitBootstrap\Components\Buttons\Actions\MoveUp as Base;

class MoveUp extends Base
{
    protected function onAttributesSet(): void
    {
        $this->icon ??= 'arrow-up';
    }
}
