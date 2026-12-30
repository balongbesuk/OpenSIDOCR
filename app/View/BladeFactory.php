<?php

namespace App\View;

use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Facade;
use Illuminate\View\ViewServiceProvider;

/**
 * Factory Blade mandiri di atas illuminate/view langsung,
 * pengganti jenssegers/blade yang mengunci illuminate <= 8.
 */
class BladeFactory
{
    private $factory;
    private $compiler;

    public function __construct(array $viewPaths, string $cachePath)
    {
        $container = new Container();
        $container->bindIf('files', static fn () => new Filesystem(), true);
        $container->bindIf('events', static fn () => new Dispatcher(), true);
        $container->bindIf('config', static fn () => [
            'view.paths'    => $viewPaths,
            'view.compiled' => $cachePath,
        ], true);
        Facade::setFacadeApplication($container);

        (new ViewServiceProvider($container))->register();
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
