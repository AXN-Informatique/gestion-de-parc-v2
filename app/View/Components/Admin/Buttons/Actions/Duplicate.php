<?php

declare(strict_types=1);

namespace App\View\Components\Admin\Buttons\Actions;

use BladeUIKitBootstrap\Components\Buttons\Actions\Duplicate as Base;

class Duplicate extends Base
{
    protected function onAttributesSet(): void
    {
        $this->icon ??= 'clone';
    }
}
