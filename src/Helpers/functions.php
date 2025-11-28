<?php

use Codizium\CocoCore\CocoCore;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\{DB, Log};

if (!function_exists("coco")) {

    /**
     * Summary of coco
     * @return CocoCore
     */
    function coco()
    {
        return new CocoCore;
    }
}

if (!function_exists("load_menu")) {

    function side_menus()
    {
        return [];
    }
}

if (!function_exists('organization')) {
    function organization()
    {
        return request()->organization;
    }
}

if (!function_exists('user')) {
    function user()
    {
        return Auth::user();
    }
}

if(function_exists('format_money'))
{
    function format_money(float $val)
    {
        number_format($val, 2);
    }
}


if (!function_exists('generate_email')) {
    function generate_email(string $name, ?string $domain = null): string
    {
        $name = trim($name);

        if (function_exists('iconv')) {
            $name = iconv('UTF-8', 'ASCII//TRANSLIT', $name) ?: $name;
        }

        $local = preg_replace('/[^A-Za-z0-9\s._-]/', '', $name);

        $local = preg_replace('/[\s_]+/', '.', $local);
        $local = preg_replace('/\.+/',  '.', $local);

        $local = strtolower(trim($local, ".-"));

        if ($local === '') {
            $local = 'user';
        }

        if (empty($domain)) {
            $domain = parse_url(config('app.url') ?? '', PHP_URL_HOST) ?: env('APP_DOMAIN') ?: 'app.com';
        }

        return $local . '@' . $domain;
    }
}

if(!function_exists('generate_code'))
{
    function generate_code($type, $table, $column, $length = 8)
    {

        $prefix = strtoupper(substr($type, 0, 3));
        $randomNumber = '';
        $length = $length - 3;
        $characters = '0123456789';

        for ($i = 0; $i < $length; $i++) {
            $randomNumber .= $characters[rand(0, strlen($characters) - 1)];
        }

        $code = "{$prefix}{$randomNumber}";

        $exists = DB::table($table)->where($column, $code)->count();

        if ($exists > 0) {
            return generate_code($type, $table, $column);
        }

        return $code; 
    }
}

if(!function_exists('generate_account_number')){
    function generate_account_number( $table = "finance_accounts", $column="account_number", $length = 10)
    {

        $randomNumber = '';
        $characters = '0123456789';

        for ($i = 0; $i < $length; $i++) {
            $randomNumber .= $characters[rand(0, strlen($characters) - 1)];
        }

        $code = "{$randomNumber}";

        $exists = DB::table($table)->where($column, $code)->count();

        if ($exists > 0) {
            return generate_account_number($table, $column);
        }

        return $code; 
    }
}


if(!function_exists('switchDatabase'))
{
    function switchDatabase(string $database, string $connection = 'mysql'): bool
    {
        try {
            $config = config("database.connections.$connection");

            if (!$config) {
                throw new \Exception("Database connection [$connection] not found.");
            }
            $config['database'] = $database;

            config(["database.connections.$connection" => $config]);

            DB::purge($connection);
            DB::setDatabaseName($database);

            DB::connection($connection);
            DB::setDefaultConnection($connection);

            return true;
        } catch (\Throwable $e) {
            Log::error("Dynamic DB switch failed: " . $e->getMessage());
            throw $e;
        }
    }
}

if(!function_exists('to_base64'))
{
    function to_base64($file, $source = 'url')
    {
        // check if source is url then get content
        
    }
}