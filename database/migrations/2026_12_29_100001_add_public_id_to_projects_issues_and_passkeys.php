<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use JamesGifford\Auth\PublicId\PublicId;

return new class extends Migration
{
    /**
     * The prefix of each table's public IDs.
     */
    private const array PREFIXES = ['projects' => 'project', 'issues' => 'issue', 'passkeys' => 'passkey'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (self::PREFIXES as $name => $prefix) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('public_id', PublicId::maxLength())->nullable()->after('id');
            });

            foreach (DB::table($name)->pluck('id') as $id) {
                DB::table($name)->where('id', $id)->update(['public_id' => PublicId::generate($prefix)]);
            }

            Schema::table($name, function (Blueprint $table) {
                $table->string('public_id', PublicId::maxLength())->nullable(false)->change();
                $table->unique('public_id');
            });
        }
    }

    /**
     * Reverse the migrations. The public IDs are lost.
     */
    public function down(): void
    {
        foreach (array_keys(self::PREFIXES) as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropUnique(['public_id']);
                $table->dropColumn('public_id');
            });
        }
    }
};
