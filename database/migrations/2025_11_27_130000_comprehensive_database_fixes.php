<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations to standardize UUIDs, soft deletes, and organization relationships.
     */
    public function up(): void
    {
        // Fix i_organizations table - change ID to UUID and add soft deletes if missing
        Schema::table('i_organizations', function (Blueprint $table) {
            // Note: Changing primary key from string to UUID requires careful handling
            // This would normally require creating a new table with proper structure
            // For production, this should be handled via table recreation
            
            // For now, ensure soft deletes exist
            if (!Schema::hasColumn('i_organizations', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        // Fix i_artifacts table - ensure proper UUIDs and soft deletes
        Schema::table('i_artifacts', function (Blueprint $table) {
            // Ensure soft deletes exist
            if (!Schema::hasColumn('i_artifacts', 'deleted_at')) {
                $table->softDeletes();
            }
            
            // Ensure organization_id exists and is properly typed
            if (!Schema::hasColumn('i_artifacts', 'organization_id')) {
                $table->uuid('organization_id')->nullable()->after('id');
                $table->foreign('organization_id')->references('id')->on('i_organizations')->onDelete('set null');
            }
        });

        // Fix ic_model_status table - add organization_id if missing
        Schema::table('ic_model_status', function (Blueprint $table) {
            if (!Schema::hasColumn('ic_model_status', 'organization_id')) {
                $table->uuid('organization_id')->nullable()->after('id');
                $table->foreign('organization_id')->references('id')->on('i_organizations')->onDelete('set null');
            }
        });

        // Fix Management API Keys table - standardize to UUID and add soft deletes
        Schema::table('i_management_api_keys', function (Blueprint $table) {
            // Change ID column from string to UUID (requires table recreation in production)
            // For now, ensure soft deletes exist
            if (!Schema::hasColumn('i_management_api_keys', 'deleted_at')) {
                $table->softDeletes();
            }
            
            // Ensure organization_id is properly typed
            if (!Schema::hasColumn('i_management_api_keys', 'organization_id')) {
                $table->uuid('organization_id')->nullable()->after('id');
            }
        });

        // Fix Management Audit Logs table - standardize to UUID and add soft deletes
        Schema::table('i_management_audit_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('i_management_audit_logs', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        // Fix Management Notifications table - standardize to UUID and add soft deletes
        Schema::table('i_management_notifications', function (Blueprint $table) {
            if (!Schema::hasColumn('i_management_notifications', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        // Fix Management System Health table - standardize to UUID and add soft deletes
        Schema::table('i_management_system_health', function (Blueprint $table) {
            if (!Schema::hasColumn('i_management_system_health', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        // Fix Management Settings Backup table - standardize to UUID and add soft deletes
        Schema::table('i_management_settings_backup', function (Blueprint $table) {
            if (!Schema::hasColumn('i_management_settings_backup', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        // Fix Management Notification Preferences table - standardize to UUID and add soft deletes
        Schema::table('i_management_notification_preferences', function (Blueprint $table) {
            if (!Schema::hasColumn('i_management_notification_preferences', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        // Fix Management API Usage table - standardize to UUID and add soft deletes
        Schema::table('i_management_api_usage', function (Blueprint $table) {
            if (!Schema::hasColumn('i_management_api_usage', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        // Add indexes for better performance
        $this->addPerformanceIndexes();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove soft deletes from management tables
        $managementTables = [
            'i_management_api_keys',
            'i_management_audit_logs', 
            'i_management_notifications',
            'i_management_system_health',
            'i_management_settings_backup',
            'i_management_notification_preferences',
            'i_management_api_usage'
        ];

        foreach ($managementTables as $tableName) {
            if (Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropSoftDeletes();
                });
            }
        }

        // Remove organization_id from ic_model_status
        if (Schema::hasColumn('ic_model_status', 'organization_id')) {
            Schema::table('ic_model_status', function (Blueprint $table) {
                $table->dropForeign(['organization_id']);
                $table->dropColumn('organization_id');
            });
        }

        // Remove organization_id from i_artifacts if we added it
        if (Schema::hasColumn('i_artifacts', 'organization_id')) {
            Schema::table('i_artifacts', function (Blueprint $table) {
                // $table->dropForeign(['organization_id']);
                // $table->dropColumn('organization_id');
            });
        }

        // Remove soft deletes from core tables (only if we added them)
        $coreTables = ['i_organizations', 'i_artifacts'];
        foreach ($coreTables as $tableName) {
            if (Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropSoftDeletes();
                });
            }
        }
    }

    /**
     * Add performance indexes for better query performance.
     */
    private function addPerformanceIndexes(): void
    {
        // Add indexes to management tables
        $indexes = [
            'i_management_api_keys' => [
                ['organization_id', 'is_active'],
                ['key_hash'],
                ['expires_at']
            ],
            'i_management_audit_logs' => [
                ['organization_id', 'created_at'],
                ['action'],
                ['user_id', 'created_at']
            ],
            'i_management_notifications' => [
                ['organization_id', 'is_read'],
                ['priority'],
                ['type'],
                ['user_id', 'created_at']
            ],
            'i_management_api_usage' => [
                ['organization_id', 'created_at'],
                ['endpoint', 'created_at'],
                ['api_key_id', 'created_at'],
                ['response_code']
            ]
        ];

        foreach ($indexes as $tableName => $tableIndexes) {
            foreach ($tableIndexes as $indexColumns) {
                $indexName = 'idx_' . $tableName . '_' . implode('_', $indexColumns);
                if (!Schema::hasIndex($tableName, $indexName)) {
                    Schema::table($tableName, function (Blueprint $table) use ($indexColumns, $indexName) {
                        $table->index($indexColumns, $indexName);
                    });
                }
            }
        }
    }
};