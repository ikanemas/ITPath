<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AssessmentController extends Controller
{
    public function start(): RedirectResponse{
        $user = auth()->user();

        $attempt = $user->attempts()->where('status','in_progress')->latest()->first();

        if(!$attempt){
            $attempt = $user->attempts()->create([
                'status'=>'in_progress', 'started_at'=>now(),
            ]);
        }
        return redirect()->route('assessment.take',['attempt' => $attempt->id]);
    }
}
