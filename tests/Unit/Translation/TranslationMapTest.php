<?php

namespace App\Tests\Unit\Translation;

use App\Controller\Admin\TranslateController;
use App\Translation\TranslationMap;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Attribute\Route;

class TranslationMapTest extends TestCase
{
    // une entité ajoutée à TranslationMap doit aussi être acceptée par la route admin_translate
    public function testTranslateRouteAcceptsEveryMappedEntity(): void
    {
        $method = new \ReflectionMethod(TranslateController::class, 'translate');
        $route = $method->getAttributes(Route::class)[0]->newInstance();
        $accepted = explode('|', $route->requirements['entity']);

        foreach (array_keys(TranslationMap::all()) as $entity) {
            self::assertContains($entity, $accepted, \sprintf('Ajouter « %s » aux requirements de la route admin_translate.', $entity));
        }
    }
}
