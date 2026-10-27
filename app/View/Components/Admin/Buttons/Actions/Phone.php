<?php

declare(strict_types=1);

namespace App\View\Components\Admin\Buttons\Actions;

use BladeUIKitBootstrap\Components\Buttons\Actions\Phone as Base;

class Phone extends Base
{
    protected function onAttributesSet(): void
    {
        $this->icon ??= 'phone-arrow-up-right';
    }
}
