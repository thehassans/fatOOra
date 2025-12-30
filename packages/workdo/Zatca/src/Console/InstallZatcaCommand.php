<?php

namespace Workdo\Zatca\Console;

use Illuminate\Console\Command;

class InstallZatcaCommand extends Command
{
    protected $signature = 'zatca:install';
    protected $description = 'Install ZATCA module tables and permissions';

    public function handle()
    {
        $this->info('Installing ZATCA module...');

        // Run migrations
        $this->info('Running migrations...');
        $this->call('migrate', ['--path' => 'packages/workdo/Zatca/src/Database/Migrations']);

        // Run seeder
        $this->info('Seeding permissions...');
        $this->call('db:seed', ['--class' => 'Workdo\\Zatca\\Database\\Seeders\\PermissionTableSeeder']);

        $this->info('ZATCA module installed successfully!');
        $this->newLine();
        $this->info('Next steps:');
        $this->line('1. Go to ZATCA Settings and configure your business information');
        $this->line('2. Enter your VAT registration number');
        $this->line('3. Generate CSR and complete ZATCA onboarding');
        $this->line('4. Enable ZATCA integration');
        
        return Command::SUCCESS;
    }
}
