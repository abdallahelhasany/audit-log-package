<?php

declare(strict_types=1);

namespace Abdallah\AuditLog;

use Abdallah\AuditLog\Actor\Actor;
use Abdallah\AuditLog\Actor\ActorContext;
use Abdallah\AuditLog\Chain\ChainHasher;
use Abdallah\AuditLog\Chain\ChainVerifier;
use Abdallah\AuditLog\Console\VerifyCommand;
use Abdallah\AuditLog\Contracts\ActorResolver;
use Abdallah\AuditLog\Support\AttributeSelector;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

final class AuditLogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/audit-log.php', 'audit-log');

        $this->app->singleton(ActorContext::class);
        $this->app->singleton(AttributeSelector::class);

        $this->app->singleton(ChainHasher::class, fn () => new ChainHasher($this->hashKey()));
        $this->app->singleton(ChainVerifier::class);

        $this->app->singleton(
            ActorResolver::class,
            fn ($app) => $app->make((string) config('audit-log.actor_resolver')),
        );

        $this->app->singleton(AuditManager::class);
        $this->app->singleton(Recorder::class);
    }

    public function boot(): void
    {
        if (config('audit-log.load_migrations', true)) {
            $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([VerifyCommand::class]);

            $this->publishes([
                __DIR__.'/../config/audit-log.php' => config_path('audit-log.php'),
            ], 'audit-log-config');

            $this->publishes([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'audit-log-migrations');
        }

        $this->attributeQueueJobs();
    }

    /** Changes made while a queued job runs are attributed to that job. */
    private function attributeQueueJobs(): void
    {
        Event::listen(JobProcessing::class, function (JobProcessing $event): void {
            $this->app->make(ActorContext::class)->push(Actor::job($event->job->resolveName()));
        });

        $release = function (): void {
            $this->app->make(ActorContext::class)->pop();
        };

        Event::listen(JobProcessed::class, $release);
        Event::listen(JobExceptionOccurred::class, $release);
    }

    private function hashKey(): string
    {
        $key = (string) (config('audit-log.hash_key') ?: config('app.key'));

        if ($key === '') {
            throw new RuntimeException('Audit log needs a signing key. Set AUDIT_LOG_HASH_KEY or the application key.');
        }

        return str_starts_with($key, 'base64:') ? (string) base64_decode(substr($key, 7), true) : $key;
    }
}
