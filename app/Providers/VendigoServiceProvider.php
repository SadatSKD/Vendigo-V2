<?php

namespace App\Providers;

use App\Integrations\Directions\DirectionsProvider;
use App\Integrations\Directions\FakeDirectionsProvider;
use App\Integrations\Directions\GoogleDirectionsProvider;
use App\Integrations\Payment\FakePaymentGateway;
use App\Integrations\Payment\PaymentGateway;
use App\Integrations\Payment\SslCommerzGateway;
use App\Integrations\Sheets\FakeSheetsExporter;
use App\Integrations\Sheets\GoogleSheetsExporter;
use App\Integrations\Sheets\SheetsExporter;
use App\Services\AuditLogger;
use App\Services\MachineStatusService;
use App\Services\NotificationService;
use App\Services\SettingsService;
use App\Services\StockService;
use Illuminate\Support\ServiceProvider;

/**
 * Wires the shared services (SKELETON section 11) and picks each external API's driver (section 12).
 * Switching a driver is a one-line .env change: PAYMENT_DRIVER, DIRECTIONS_DRIVER, SHEETS_DRIVER.
 */
class VendigoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Stateless services: one shared instance per request.
        foreach ([SettingsService::class, NotificationService::class, AuditLogger::class, MachineStatusService::class, StockService::class] as $service) {
            $this->app->singleton($service);
        }

        $this->app->bind(PaymentGateway::class, fn () => match (config('vendigo.drivers.payment')) {
            'sslcommerz' => new SslCommerzGateway,
            default => new FakePaymentGateway,
        });

        $this->app->bind(DirectionsProvider::class, fn () => match (config('vendigo.drivers.directions')) {
            'google' => new GoogleDirectionsProvider,
            default => new FakeDirectionsProvider,
        });

        $this->app->bind(SheetsExporter::class, fn () => match (config('vendigo.drivers.sheets')) {
            'google' => new GoogleSheetsExporter,
            default => new FakeSheetsExporter,
        });
    }
}
