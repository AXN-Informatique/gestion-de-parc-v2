<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Profile;

use Illuminate\Contracts\View\View;

class NotificationsController
{
    public function __invoke(): View
    {
        return view('admin.profile.notifications');
    }
}
