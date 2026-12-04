<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index() : View
    {
        $username = Auth::user()->name;
        return view('admin.dashboard', compact('username'));
    }
}
