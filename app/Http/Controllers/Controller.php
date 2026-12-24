<?php

namespace App\Http\Controllers;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
abstract class Controller
{
   // Gives every controller $this->authorize() so object-level checks go through
    // the Policies in app/Policies (docs/security.md §2).
    use AuthorizesRequests;
}
