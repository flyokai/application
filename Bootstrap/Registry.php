<?php

namespace Flyokai\Application\Bootstrap;

use Amp\Injector\Composition\CompositionItem;
use Flyokai\Composition\TopSort\ArraySortGroup;
use MJS\TopSort\CircularDependencyException;
use MJS\TopSort\ElementNotFoundException;
use MJS\TopSort\TopSortInterface;

class Registry
{
    /** @var array<string, array{class: class-string<ModuleBootstrap>, before: string[], after: string[], depends: string[]}> */
    private static array $modules = [];
    /**
     * @var array<string, class-string<ModuleBootstrap>>
     */
    private static ?array $sorted = null;
    /**
     * @var array<string, int>
     */
    private static ?array $index = null;

    /**
     * @param string $packageName
     * @param class-string<ModuleBootstrap> $bsClass
     * @param list<string> $before
     * @param list<string> $after
     * @param list<string> $depends
     * @return void
     */
    public static function addModule(
        string $packageName,
        string $bsClass,
        array $before = [],
        array $after = [],
        array $depends = [],
    ): void
    {
        self::$modules[$packageName] = [
            'class' => $bsClass,
            'before' => $before,
            'after' => $after,
            'depends' => $depends,
        ];
    }

    /**
     * @return array<string, class-string<ModuleBootstrap>>
     * @throws CircularDependencyException
     * @throws ElementNotFoundException
     */
    public static function modules(): array
    {
        self::$sorter = null;
        self::$sorted = null;
        self::$index = null;
        self::prepareModules();
        foreach (self::$modules as $packageName=>$packageData) {
            self::sorter()->add($packageName, $packageData['depends']);
        }
        $sortedNames = self::sorter()->sorted();
        self::$index = self::$sorted = [];
        $index = 0;
        foreach ($sortedNames as $packageName) {
            self::$sorted[$packageName] = self::$modules[$packageName]['class'];
            self::$index[$packageName] = $index++;
        }
        return self::$sorted;
    }

    /**
     * @return array<string, class-string<ModuleBootstrap>>
     */
    public static function sorted(): array
    {
        if (self::$sorted === null) {
            throw new \RuntimeException('Modules not prepared');
        }
        return self::$sorted;
    }

    /**
     * @param string $package
     * @return array<string, int>|int|null
     */
    public static function index(?string $package=null): array|int|null
    {
        if (self::$index === null) {
            throw new \RuntimeException('Modules not prepared');
        }
        return $package === null ? self::$index : (self::$index[$package]??null);
    }

    private static ?TopSortInterface $sorter = null;
    private static function sorter(): TopSortInterface
    {
        self::$sorter ??= new ArraySortGroup;
        return self::$sorter;
    }

    private static function prepareModules(): void
    {
        foreach (self::$modules as $name => $item) {
            foreach ($item['before'] as $before) {
                if (isset(self::$modules[$before])) {
                    self::$modules[$before]['depends'] = self::mergeDepends(
                        self::$modules[$before]['depends'],
                        [$name]
                    );
                }
            }
            self::$modules[$name]['depends'] = self::mergeDepends(
                self::$modules[$name]['depends'],
                $item['after']
            );
        }
    }

    /**
     * @param string[] $depends
     * @param string[] $merge
     * @return string[]
     */
    private static function mergeDepends(array $depends, array $merge): array
    {
        $depends = array_filter(array_unique(array_merge($depends, $merge)));
        return $depends;
    }

    /**
     * @param array<non-empty-string, CompositionItem> $array
     * @return CompositionItem[]
     */
    public static function compositionSorter(array $array)
    {
        foreach ($array as $name => $item) {
            if (!is_string($name)) {
                throw new \InvalidArgumentException(sprintf(
                    '%s $array argument keys must be string', self::class
                ));
            }
            if (!$item instanceof CompositionItem) {
                throw new \InvalidArgumentException(sprintf(
                    '%s array argument values must be instance of %s',
                    self::class, CompositionItem::class
                ));
            }
        }
        usort($array, static function (CompositionItem $a, CompositionItem $b) {
            $__a = (int)(self::index($a->package??'')??PHP_INT_MAX);
            $__b = (int)(self::index($b->package??'')??PHP_INT_MAX);
            return $__a - $__b;
        });
        return array_values($array);
    }
}
