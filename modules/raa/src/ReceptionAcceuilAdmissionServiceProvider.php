<?php
namespace Asnec\Raa;

use Illuminate\Support\ServiceProvider;
use Asnec\Raa\App\Console\Commands\SendReminderSmsCommand;
use Asnec\Raa\App\Console\Commands\SendDayOfAppointmentSmsCommand;

class ReceptionAcceuilAdmissionServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->loadRoutesFrom(__DIR__."/routes/api.php");
        $this->loadMigrationsFrom(__DIR__."/database/migrations");
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Enregistrer les commandes console
        if ($this->app->runningInConsole()) {
            $this->commands([
                SendReminderSmsCommand::class,
                SendDayOfAppointmentSmsCommand::class,
            ]);
        }
    }
}
