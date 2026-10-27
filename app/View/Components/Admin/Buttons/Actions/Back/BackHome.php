<?php

declare(strict_types=1);

namespace App\View\Components\Admin\Buttons\Actions\Back;

use BladeUIKitBootstrap\Components\Buttons\Actions\Back\BackList as Base;

class BackHome extends Base
{
    protected function onAttributesSet(): void
    {
        $this->outline = true;

        $this->icon ??= 'home';
    }
}
