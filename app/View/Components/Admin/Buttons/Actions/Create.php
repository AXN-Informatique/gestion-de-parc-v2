<?php

declare(strict_types=1);

namespace App\View\Components\Admin\Buttons\Actions;

use BladeUIKitBootstrap\Components\Buttons\Actions\Create as Base;

class Create extends Base
{
    protected function onAttributesSet(): void
    {
        $this->icon ??= 'plus';
    }
}
