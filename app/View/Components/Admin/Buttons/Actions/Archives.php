<?php

declare(strict_types=1);

namespace App\View\Components\Admin\Buttons\Actions;

use BladeUIKitBootstrap\Components\Buttons\Actions\Archives as Base;

class Archives extends Base
{
    protected function onAttributesSet(): void
    {
        $this->icon ??= 'archive';
    }
}
