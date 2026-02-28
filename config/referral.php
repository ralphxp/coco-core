<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Referral Bonus Amounts
    |--------------------------------------------------------------------------
    |
    | The bonus amounts for successful referrals. The referrer gets a bonus
    | when their referral makes their first deposit, and the referred user
    | also gets a bonus.
    |
    */
    
    'referrer_bonus_amount' => env('REFERRAL_REFERRER_BONUS', 500),
    'referred_bonus_amount' => env('REFERRAL_REFERRED_BONUS', 200),
    
    /*
    |--------------------------------------------------------------------------
    | Minimum Deposit for Referral
    |--------------------------------------------------------------------------
    |
    | The minimum deposit amount required to trigger referral completion
    | and bonus awarding.
    |
    */
    
    'minimum_deposit' => env('REFERRAL_MIN_DEPOSIT', 100),
    
    /*
    |--------------------------------------------------------------------------
    | Referral Code Settings
    |--------------------------------------------------------------------------
    */
    
    'code_length' => env('REFERRAL_CODE_LENGTH', 6),
    'code_characters' => 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789',
];
