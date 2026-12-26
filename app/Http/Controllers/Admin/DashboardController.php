<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attempt;
use App\Models\Career;
use App\Models\Information;
use App\Models\SFIP60;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                'Registered users' => User::query()->count(),
                'Completed assessments' => Attempt::query()->where('status', 'completed')->count(),
                'In progress' => Attempt::query()->where('status', 'in_progress')->count(),
                'Active careers' => Career::query()->where('is_active', true)->count(),
            ],
            'recentAttempts' => Attempt::query()->with(['user', 'result'])->latest('id')->limit(8)->get(),
            'questionCount' => SFIP60::query()->where('is_active', true)->count(),
            'informationCount' => Information::query()->count(),
        ]);
    }
}
