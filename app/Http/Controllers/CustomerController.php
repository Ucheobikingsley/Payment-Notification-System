<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;

class CustomerController extends Controller
{
    /**
     * Display a listing of customers
     */
    public function index(): JsonResponse
    {
        $customers = Customer::select('id', 'name', 'email', 'balance')->get();
        
        return response()->json($customers);
    }
}
