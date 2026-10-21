<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tracks which public leads (message, subscriber, land offer, property
 * request) the owner has already seen: the row action "Mark as read" sets
 * this and clears the matching entry from the admin bell in one step.
 */
return new class extends Migration
{
    private array $tables = ['contacts', 'newsletters', 'entrustments', 'property_requests'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->timestamp('read_at')->nullable()->after('created_at');
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->dropColumn('read_at');
            });
        }
    }
};
