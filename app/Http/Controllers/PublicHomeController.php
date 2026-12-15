<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

/**
 * Public site at the root, and the application home once a session is open.
 */
class PublicHomeController extends Controller
{
    /**
     * Shows the public pages to a visitor and the dashboard to a signed-in user.
     */
    public function __invoke(): View
    {
        if (auth()->check()) {
            return view('welcome');
        }

        return view('public.home');
    }
}
