<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $q = Customer::query();

        if ($s = $request->query('q')) {
            $q->where(function ($w) use ($s) {
                $w->where('email', 'like', "%{$s}%")
                  ->orWhere('first_name', 'like', "%{$s}%")
                  ->orWhere('last_name', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%");
            });
        }

        if ($sort = $request->query('sort')) {
            [$col, $dir] = array_pad(explode(',', $sort), 2, 'desc');
            if (in_array($col, ['created_at', 'orders_count', 'total_spent_cents', 'email'], true)) {
                $q->orderBy($col, $dir === 'asc' ? 'asc' : 'desc');
            }
        } else {
            $q->orderByDesc('created_at');
        }

        return CustomerResource::collection(
            $q->paginate((int) $request->query('per_page', 25))
        );
    }

    public function show(Customer $customer): CustomerResource
    {
        $customer->load([
            'addresses',
            'orders' => fn ($q) => $q->orderByDesc('created_at')->limit(10),
        ]);

        return new CustomerResource($customer);
    }
}
