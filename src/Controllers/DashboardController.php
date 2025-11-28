<?php

namespace Codizium\CocoCore\Controllers;

use Codizium\CocoCore\Models\Organization;
use Codizium\Finance\Models\Account;
use Codizium\Finance\Models\Deposit;
use Codizium\Finance\Models\Transaction;
use Codizium\Finance\Models\Withdrawal;
use Illuminate\Http\Request;

class DashboardController extends BaseController
{
    public function index(Organization $org, Request $request)
    {
        $date = $request->input("date_from") ?? date_create('today');
        $between = $request->input("date_to") ?? date_create('');
        // dd($date, $between);
        $deposits = Deposit::whereBetween('created_at', [$date, $between])->sum('amount');
        $withdrawals = Withdrawal::whereBetween('created_at', [$date, $between])->sum('amount');
        $accounts = Account::sum('balance');
        $transactions = Transaction::whereBetween('created_at', [$date, $between])->sum('amount');
        $members = $org->members->count();
        $recent_transactions = $org->transactions->values()->take(5);
        return view('dashboard', compact(
            [
                'deposits',
                'withdrawals',
                'transactions',
                'members',
                'accounts',
                'recent_transactions'
            ]
        ));
    }
}
