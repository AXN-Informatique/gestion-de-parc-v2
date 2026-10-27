<?php

use Rector\Caching\ValueObject\Storage\FileCacheStorage;
use Rector\Config\RectorConfig;
use Rector\EarlyReturn\Rector\Return_\ReturnBinaryOrToEarlyReturnRector;
use Rector\Php83\Rector\ClassMethod\AddOverrideAttributeToOverriddenMethodsRector;
use RectorLaravel\Rector\Class_\UnifyModelDatesWithCastsRector;
use RectorLaravel\Rector\FuncCall\RemoveDumpDataDeadCodeRector;
use RectorLaravel\Rector\MethodCall\EloquentWhereRelationTypeHintingParameterRector;
use RectorLaravel\Rector\MethodCall\EloquentWhereTypeHintClosureParameterRector;
use RectorLaravel\Rector\MethodCall\RedirectBackToBackHelperRector;
use RectorLaravel\Rector\MethodCall\ReplaceServiceContainerCallArgRector;
use RectorLaravel\Rector\MethodCall\ReverseConditionableMethodCallRector;
use RectorLaravel\Rector\MethodCall\ValidationRuleArrayStringValueToArrayRector;
use RectorLaravel\Rector\PropertyFetch\OptionalToNullsafeOperatorRector;
use RectorLaravel\Rector\StaticCall\RouteActionCallableRector;
use RectorLaravel\Set\LaravelSetList;

return RectorConfig::configure()
    ->withImportNames()
    ->withParallel(
        timeoutSeconds: 320,
        maxNumberOfProcess: 16,
        jobSize: 20,
    )
    ->withCache(
        cacheClass: FileCacheStorage::class,
        cacheDirectory: __DIR__.'/storage/framework/cache/rector',
    )
    ->withPaths([
        __DIR__.'/app',
        __DIR__.'/breadcrumbs',
        __DIR__.'/database',
        __DIR__.'/routes',
        __DIR__.'/tests',
    ])

    // Up from PHP X.x to 8.4
    ->withPhpSets()

    // only PHP 8.4
    // ->withPhpSets(php84: true)

    ->withSkip([
        // Les Policies doivent pouvoir ne rien retourner
        ReturnBinaryOrToEarlyReturnRector::class => [__DIR__.'/app/Policies'],

        // Cet attribut natif PHP n'est pas très utile ;
        // mieux vaux se baser sur de l'analyse statique
        // En plus, lors de la rédaction de ce message,
        // la règle fonctionne mal, elle est buguée...
        AddOverrideAttributeToOverriddenMethodsRector::class,
    ])
    ->withRules([
        EloquentWhereRelationTypeHintingParameterRector::class,
        EloquentWhereTypeHintClosureParameterRector::class,
        OptionalToNullsafeOperatorRector::class,
        RemoveDumpDataDeadCodeRector::class,
        RedirectBackToBackHelperRector::class,
        ReplaceServiceContainerCallArgRector::class,
        ReverseConditionableMethodCallRector::class,
        RouteActionCallableRector::class,
        UnifyModelDatesWithCastsRector::class,
        ValidationRuleArrayStringValueToArrayRector::class,
    ])
    ->withSets([
        LaravelSetList::LARAVEL_FACADE_ALIASES_TO_FULL_NAMES,
    ])
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        codingStyle: true,
        typeDeclarations: true,
        instanceOf: true,
        earlyReturn: true,
    );
