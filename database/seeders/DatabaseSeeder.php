<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Rivet\Data\Models\Auth\Permission;
use Rivet\Data\Models\Auth\Role;

class DatabaseSeeder extends Seeder
{
    /**
     * Register the permissions of the routes and give them all to ADMIN. To run
     * again after adding routes.
     */
    public function run(): void
    {
        Artisan::call('rivet:permission:sync');

        // An administrator keeps the second factor.
        $permissions = Permission::whereNot('uid', config('two_factor.bypass_permission'))->pluck('id');

        Role::firstOrCreate(['uid' => 'ADMIN'], ['name' => 'Administrateur'])
            ->permissions()->sync($permissions);
    }
}
