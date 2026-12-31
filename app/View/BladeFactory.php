<?php

namespace App\View;

use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Facade;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\DynamicComponent;
use Illuminate\View\Engines\CompilerEngine;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Engines\FileEngine;
use Illuminate\View\Engines\PhpEngine;
use Illuminate\View\Factory;
use Illuminate\View\FileViewFinder;

/**
 * Factory Blade mandiri di atas illuminate/view langsung,
 * pengganti jenssegers/blade yang mengunci illuminate <= 8.
 *
 * Registrasi binding dilakukan manual meniru ViewServiceProvider,
 * karena provider illuminate/view 11/12 memanggil $app->terminating()
 * dan $app['config']->get() yang hanya tersedia di aplikasi Laravel
 * penuh, bukan Container polos yang dipakai di sini.
 */
class BladeFactory
{
    private $factory;
    private $compiler;

    public function __construct(array $viewPaths, string $cachePath)
    {
        $container = new Container();
        $container->singleton('files', static fn () => new Filesystem());
        $container->singleton('events', static fn () => new Dispatcher($container));
        $container->singleton('view.finder', static fn () => new FileViewFinder($container->get('files'), $viewPaths));
        $container->singleton('blade.compiler', static function () use ($container, $cachePath) {
            $compiler = new BladeCompiler($container->get('files'), $cachePath);
            $compiler->component('dynamic-component', DynamicComponent::class);

            return $compiler;
        });
        $container->singleton('view.engine.resolver', static function () use ($container) {
            $resolver = new EngineResolver();
            $resolver->register('file', static fn () => new FileEngine($container->get('files')));
            $resolver->register('php', static fn () => new PhpEngine($container->get('files')));
            $resolver->register('blade', static fn () => new CompilerEngine($container->get('blade.compiler'), $container->get('files')));

            return $resolver;
        });
        $container->singleton('view', static function () use ($container) {
            $factory = new Factory($container->get('view.engine.resolver'), $container->get('view.finder'), $container->get('events'));
            $factory->setContainer($container);
            $factory->share('app', $container);

            return $factory;
        });
        Facade::setFacadeApplication($container);

        $this->factory  = $container->get('view');
        $this->compiler = $container->get('blade.compiler');
    }

    public function render(string $view, array $data = [], array $mergeData = []): string
    {
        return $this->factory->make($view, $data, $mergeData)->render();
    }

    public function directive(string $name, callable $handler): void
    {
        $this->compiler->directive($name, $handler);
    }

    public function share($key, $value = null)
    {
        return $this->factory->share($key, $value);
    }

    public function __call(string $method, array $params)
    {
        return $this->factory->{$method}(...$params);
    }
}
