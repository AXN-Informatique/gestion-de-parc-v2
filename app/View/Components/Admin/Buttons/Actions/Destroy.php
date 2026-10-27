<?php

declare(strict_types=1);

namespace App\View\Components\Admin\Buttons\Actions;

use BladeUIKitBootstrap\Components\Buttons\Actions\Destroy as Base;

class Destroy extends Base
{
    protected function onAttributesSet(): void
    {
        $this->icon ??= 'trash';
    }
}
