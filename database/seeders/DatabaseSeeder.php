<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use JamesGifford\Auth\Database\DevDataSeeder;
use JamesGifford\Auth\Database\Seeders\AccountRoleSeeder;
use JamesGifford\Auth\Database\Seeders\ApplyIdOffsetsSeeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Auth: required account roles — ALL environments.
        $this->call(AccountRoleSeeder::class);
        // Auth: development fixtures — the seeder refuses outside
        // local/staging and always in production.
        $this->call(DevDataSeeder::class);
        // Auth: reserve low IDs for the fixtures above. No-op when no
        // offsets are configured, and on SQLite.
        $this->call(ApplyIdOffsetsSeeder::class);

        // A sample project in the dev data — the seeder does nothing outside local.
        $this->call(SampleProjectSeeder::class);
        // An epic with a run order and a run in that project. Local only too.
        $this->call(SampleEpicSeeder::class);
        // What the project's home page shows beside them. Local only too.
        $this->call(SampleHomeSeeder::class);
    }
}
