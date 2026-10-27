<?php

declare(strict_types=1);

namespace App\View\Components\Admin\Buttons\Actions;

use BladeUIKitBootstrap\Components\Buttons\Actions\Preview as Base;

class Preview extends Base
{
    protected function onAttributesSet(): void
    {
        $this->icon ??= 'eye';
    }
}
