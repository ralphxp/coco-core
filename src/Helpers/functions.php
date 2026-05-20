<?php

use Codizium\Core\Core;
use Codizium\Core\Models\Organization;
use Codizium\Core\Services\CSecure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\{DB, Log, Storage};

if (!function_exists("coco")) {

    /**
     * Summary of coco
     * @return Core
     */
    function coco()
    {
        return new Core;
    }
}

if (!function_exists("load_menu")) {

    function side_menus()
    {
        try {
            return app('codizium-core')->getSideMenu();
        } catch (\Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('organization')) {
    function organization()
    {
        return request()->organization ?? app(Organization::class);
    }
}

if (!function_exists('user')) {
    function user()
    {
        return Auth::user();
    }
}

if (function_exists('format_money')) {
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

if (!function_exists('generate_code')) {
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

if (!function_exists('generate_account_number')) {
    function generate_account_number($table = "finance_accounts", $column = "account_number", $length = 10)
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


if (!function_exists('switchDatabase')) {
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

if (!function_exists('to_base64')) {

    function to_base64($file, $source = 'url')
    {
        try {
            $data = null;
            $mime = null;

            if ($source === 'storage') {
                if (!Storage::exists($file)) {
                    return null;
                }
                $data = Storage::get($file);
                $mime = Storage::mimeType($file) ?: null;
                if (!$mime && $data !== null && function_exists('finfo_buffer')) {
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime = finfo_buffer($finfo, $data);
                    finfo_close($finfo);
                }
            } elseif ($source === 'asset' || $source === 'assets') {
                $path = public_path($file);
                if (!file_exists($path)) {
                    return null;
                }
                $data = file_get_contents($path);
                if (function_exists('finfo_file')) {
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime = finfo_file($finfo, $path);
                    finfo_close($finfo);
                }
            } else { // treat as URL
                $headers = @get_headers($file, 1);
                if ($headers === false || (isset($headers[0]) && stripos($headers[0], '200') === false && stripos($headers[0], '304') === false)) {
                    return null;
                }
                $data = @file_get_contents($file);
                if ($data === false) {
                    return null;
                }
                // prefer Content-Type header if present
                $contentType = $headers['Content-Type'] ?? ($headers['content-type'] ?? null);
                if (is_array($contentType)) {
                    $mime = $contentType[0];
                } else {
                    $mime = $contentType;
                }
                if (!$mime && function_exists('finfo_buffer')) {
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime = finfo_buffer($finfo, $data);
                    finfo_close($finfo);
                }
            }

            if ($data === null || $data === false) {
                return null;
            }

            $base64 = base64_encode($data);
            $mime = $mime ?: 'application/octet-stream';

            return "data:{$mime};base64,{$base64}";
        } catch (\Throwable $e) {
            Log::error('to_base64 error: ' . $e->getMessage());
            return null;
        }
    }
}

if (!function_exists('hasFeature')) {
    function hasFeature($model, $feature)
    {
        return is_object($model) && method_exists($model, 'hasFeature')
            ? (bool) $model->hasFeature((string) $feature)
            : false;
    }
}

if (!function_exists('concat')) {
    function str_concat(mixed ...$args)
    {
        (string) $str = '';
        foreach ($args as $arg) {
            if (is_array($arg)) {
                $str .= implode('', $arg);
            } else {
                $str .= $arg;
            }
        }

        return $str;
    }
}

if (!function_exists('secureResponse')) {
    function secureResponse(array $data, string $userId): string
    {
        return app(CSecure::class)->secureResponse($data, $userId);
    }
}
