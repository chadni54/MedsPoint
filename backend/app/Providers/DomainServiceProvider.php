<?php

namespace App\Providers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class DomainServiceProvider extends ServiceProvider
{
    /**
     * Domain modules whose Routes/api.php is served under /api/v1.
     *
     * @var list<string>
     */
    protected array $domains = [
        'Authentication',
        'Patients',
        'Medicines',
        'Inventory',
        'GpRequests',
        'Orders',
        'Reminders',
        'Packages',
        'Deliveries',
        'Riders',
        'DeliveryLists',
        'Schedule',
        'FailedDeliveries',
        'Returns',
        'DeliveryHistory',
        'Users',
        'Settings',
        'ActivityLogs',
    ];

    public function boot(): void
    {
        foreach ($this->domains as $domain) {
            $routeFile = app_path("Domains/{$domain}/Routes/api.php");

            if (File::exists($routeFile)) {
                Route::middleware('api')->prefix('api/v1')->group($routeFile);
            }
        }
    }
}
