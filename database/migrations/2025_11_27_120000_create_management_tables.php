<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Management API Keys table
        Schema::create('i_management_api_keys', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('organization_id', 36);
            $table->string('user_id', 36);
            $table->string('name');
            $table->string('key_hash');
            $table->text('key_prefix');
            $table->json('permissions')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Management Audit Logs table
        Schema::create('i_management_audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id');
            $table->foreignUuid('user_id')->nullable();
            $table->string('action');
            $table->string('resource_type');
            $table->string('resource_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
        });

        // Management Notifications table
        Schema::create('i_management_notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id');
            $table->foreignUuid('user_id')->nullable();
            $table->string('type');
            $table->string('title');
            $table->text('message');
            $table->json('data')->nullable();
            $table->string('priority')->default('normal'); // low, normal, high, critical
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Enhanced Features table (extends existing i_features)
        Schema::table('i_features', function (Blueprint $table) {
            // Add columns that don't exist
            if (!Schema::hasColumn('i_features', 'rollout_percentage')) {
                $table->integer('rollout_percentage')->default(0)->after('value');
            }
            if (!Schema::hasColumn('i_features', 'rollout_strategy')) {
                $table->string('rollout_strategy')->default('manual')->after('rollout_percentage');
            }
            if (!Schema::hasColumn('i_features', 'target_audience')) {
                $table->json('target_audience')->nullable()->after('rollout_strategy');
            }
            if (!Schema::hasColumn('i_features', 'dependencies')) {
                $table->json('dependencies')->nullable()->after('target_audience');
            }
            if (!Schema::hasColumn('i_features', 'analytics_data')) {
                $table->json('analytics_data')->nullable()->after('dependencies');
            }
            if (!Schema::hasColumn('i_features', 'created_by')) {
                $table->string('created_by', 36)->nullable()->after('analytics_data');
            }
            if (!Schema::hasColumn('i_features', 'last_modified_by')) {
                $table->string('last_modified_by', 36)->nullable()->after('created_by');
            }
        });

        // Enhanced Artifacts table (extends existing i_artifacts)
        Schema::table('i_artifacts', function (Blueprint $table) {
            if (!Schema::hasColumn('i_artifacts', 'version')) {
                $table->string('version')->default('1.0.0')->after('name');
            }
            if (!Schema::hasColumn('i_artifacts', 'file_size')) {
                $table->bigInteger('file_size')->nullable()->after('version');
            }
            if (!Schema::hasColumn('i_artifacts', 'mime_type')) {
                $table->string('mime_type')->nullable()->after('file_size');
            }
            if (!Schema::hasColumn('i_artifacts', 'file_hash')) {
                $table->string('file_hash')->nullable()->after('mime_type');
            }
            if (!Schema::hasColumn('i_artifacts', 'download_count')) {
                $table->integer('download_count')->default(0)->after('file_hash');
            }
            if (!Schema::hasColumn('i_artifacts', 'is_public')) {
                $table->boolean('is_public')->default(false)->after('download_count');
            }
            if (!Schema::hasColumn('i_artifacts', 'parent_id')) {
                $table->string('parent_id', 36)->nullable()->after('is_public');
            }
            if (!Schema::hasColumn('i_artifacts', 'created_by')) {
                $table->string('created_by', 36)->nullable()->after('parent_id');
            }
            if (!Schema::hasColumn('i_artifacts', 'last_modified_by')) {
                $table->string('last_modified_by', 36)->nullable()->after('created_by');
            }
        });

        // Management System Health table
        Schema::create('i_management_system_health', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('organization_id', 36);
            $table->string('component'); // database, api, storage, etc.
            $table->string('status')->default('healthy'); // healthy, warning, critical
            $table->decimal('response_time', 10, 2)->nullable();
            $table->json('metrics')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->foreign('organization_id')->references('id')->on('i_organizations')->onDelete('cascade');
            $table->index(['organization_id', 'component']);
            $table->index('status');
        });

        // Management Settings Backup table
        Schema::create('i_management_settings_backup', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id');
            $table->foreignUuid('created_by');
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('settings_data');
            $table->string('backup_type')->default('full'); // full, partial, settings_only
            $table->string('format')->default('json');
            $table->timestamps();
            $table->softDeletes();
        });

        // Management Notifications Preferences table
        Schema::create('i_management_notification_preferences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id');
            $table->foreignUuid('user_id');
            $table->string('notification_type');
            $table->boolean('email_enabled')->default(true);
            $table->boolean('sms_enabled')->default(false);
            $table->boolean('push_enabled')->default(true);
            $table->boolean('in_app_enabled')->default(true);
            $table->json('filters')->nullable();
            $table->timestamps();
            $table->softDeletes();

        });

        // Management API Usage Analytics table
        Schema::create('i_management_api_usage', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id');
            $table->string('api_key_id', 36)->nullable();
            $table->string('endpoint');
            $table->string('method', 10);
            $table->integer('response_code');
            $table->decimal('response_time', 10, 2);
            $table->bigInteger('request_size')->default(0);
            $table->bigInteger('response_size')->default(0);
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('i_management_api_usage');
        Schema::dropIfExists('i_management_notification_preferences');
        Schema::dropIfExists('i_management_settings_backup');
        Schema::dropIfExists('i_management_system_health');
        
        // Remove added columns from artifacts table
        Schema::table('i_artifacts', function (Blueprint $table) {
            $table->dropColumn([
                'version', 'file_size', 'mime_type', 'file_hash', 
                'download_count', 'is_public', 'parent_id', 
                'created_by', 'last_modified_by'
            ]);
        });

        // Remove added columns from features table
        Schema::table('i_features', function (Blueprint $table) {
            $table->dropColumn([
                'rollout_percentage', 'rollout_strategy', 'target_audience',
                'dependencies', 'analytics_data', 'created_by', 'last_modified_by'
            ]);
        });

        Schema::dropIfExists('i_management_notifications');
        Schema::dropIfExists('i_management_audit_logs');
        Schema::dropIfExists('i_management_api_keys');
    }
};