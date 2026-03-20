<?php
namespace Codizium\Core\Controllers\Web;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Models\Organization;
use Codizium\Finance\Models\Account;
use Codizium\Finance\Models\Transaction;
use Codizium\LoanModule\Models\Loan;
use Illuminate\Support\Facades\Schema;

class ProfileController extends BaseController
{
    public function index(Organization $org)
    {
        return "";
    }

    public function show(Organization $org, $user)
    {
        $current_user = user();
        if ($current_user->organization?->id !== $org->id)
            return redirect()->back();

        $accounts = collect();
        $transactions = collect();
        $loans = collect();
        
            $accounts = Account::where('user_id', $current_user->id)
            ->where('bank_name', '!=', null)
                ->latest()
                ->limit(10)
                ->get(['id', 'name', 'account_number', 'bank_name', 'account_type', 'currency', 'balance', 'available_balance', 'hold_balance', 'is_active']);

            
            
                $accountIds = $accounts->pluck('id')->toArray();
                $transactions = Transaction::whereIn('account_id', $accountIds)
                    ->latest()
                    ->limit(20)
                    ->get(['id', 'transaction_id', 'type', 'status', 'amount', 'currency', 'reference', 'created_at']);
            
        

     
            $loans = Loan::where('member_id', $current_user?->member->id)
                ->latest()
                ->limit(10)
                ->get(['id', 'loan_reference', 'amount', 'interest_rate', 'balance', 'status_info', 'disbursement_date', 'due_date', 'installment_amount', 'next_payment_date']);
        

        return view('codizium-core::pages.profile.index', [
            'user' => $user,
            'account' => $accounts->first(),
            'transactions' => $transactions,
            'loans' => $loans
        ]);
    }
}