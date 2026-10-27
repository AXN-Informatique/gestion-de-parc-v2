<?php

declare(strict_types=1);

namespace App\View\Components\Admin\Buttons\Actions;

use BladeUIKitBootstrap\Components\Buttons\Actions\Edit as Base;

class Edit extends Base
{
    protected function onAttributesSet(): void
    {
        $this->icon ??= 'edit';
    }
}
