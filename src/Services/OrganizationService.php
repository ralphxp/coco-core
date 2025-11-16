<?php 
namespace Codizium\CocoCore\Services;

use Codizium\CocoCore\Models\Organization;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrganizationService
{
    public function create(array $data)
    {
        DB::beginTransaction();
        try {
            $data['id'] = Str::uuid();
            $db = '';
            if($data['database_connection'] ?? false && $data['meta_data']) {
                // $this->migrateDatabase($data['database_connection']);
                $db = config('coco.database_prefix', 'cocoty').($data['meta_data']['database_name'] ?? Str::lower(Str::slug($data['name'], '_')));
                $data['meta_data'] = json_encode($data['meta_data']);
            }
            
            $this->setupDatabase($db);
            
            $org = Organization::createOrRestore($data);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
        return $org;

    }
    public function update($id, array $data)
    {
        $org = Organization::findOrFail($id);
        $org->updateOrRestore($data);
        return $org;
    }

    public function delete($id)
    {
        $org = Organization::findOrFail($id);
        $org->delete();
        return true;
    }
    public function find($id)
    {
        $org = Organization::findOrFail($id);   
        return $org;
    }

    public function all()
    {
        $orgs = Organization::all();
        return $orgs;
    }

    public function search($column, $value, $op = '=')
    {
        $orgs = Organization::where($column, $op, $value)->get();
        return $orgs;
    }

    public function setDatabase($name)
    {
        if(DB::getDatabaseName() !== $name) {
            DB::setDatabaseName($name);
            DB::purge();
            DB::reconnect();

            return true;
        }
        else {
            return false;
        }
    }

    public function switchDatabase($name)
    {
        if(DB::getDatabaseName() !== $name) {
            DB::setDatabaseName($name);
            DB::purge();
            DB::reconnect();

            return true;
        }
        else {
            return false;
        }
    }

    public function setupDatabase($name)
    {
        dd(config('coco.migrations_path', []));
        // check database exists
        if(DB::query()->from('information_schema.schemata')->where('schema_name', $name)->doesntExist()) {
            // create database
            DB::statement("CREATE DATABASE `$name`");
            \Log::info("Database created: " . $name);
        }
        
        $this->setDatabase($name);

        // migrate database from multi-paths
        \Artisan::call('migrate', [
            '--force' => true,
            '--path' => config('coco.migrations_path', []),
        ]);
        \Log::info("Migrations run for database: " . $name);

        // restore to default database
        $this->setDatabase(config('database.connections.mysql.database'));
        return true;

    }
}