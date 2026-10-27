<?php

declare(strict_types=1);

namespace App\View\Components\Admin\Buttons\Actions;

use BladeUIKitBootstrap\Components\Buttons\Actions\Copy as Base;

class Copy extends Base
{
    protected function onAttributesSet(): void
    {
        $this->icon ??= 'copy';
    }
}
