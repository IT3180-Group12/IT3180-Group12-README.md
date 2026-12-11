<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class CartController extends Controller
{
    public function __invoke(): View
    {
        return view('cart.index', [
            'title' => __('Cart'),
        ]);
    }
}
