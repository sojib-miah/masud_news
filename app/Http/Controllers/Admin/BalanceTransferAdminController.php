<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BalanceTransfer;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BalanceTransferAdminController extends Controller
{
    public function index()
    {
        $transfers = BalanceTransfer::with([
            'sender:id,name,phone,email',
            'receiver:id,name,phone,email',
        ])
            ->latest()
            ->paginate(30);

        return Inertia::render('Admin/BalanceTransfers/Index', [
            'transfers' => $transfers,
        ]);
    }
}
