<?php

namespace App\Tests\Unit\Service;

use App\Entity\Discipline;
use App\Repository\AreaPageRepository;
use App\Service\InternalLinkLocalizer;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

class InternalLinkLocalizerTest extends TestCase
{
    public static function linkProvider(): iterable
    {
        yield 'activité FR sur page EN' => ['en', '/activites/ski-de-randonnee-7', '/en/activities/ski-touring-7'];
        yield 'activité EN sur page FR' => ['fr', '/en/activities/ski-touring-7', '/activites/ski-de-randonnee-7'];
        yield 'déjà dans la bonne langue' => ['fr', '/activites/ski-de-randonnee-7', '/activites/ski-de-randonnee-7'];
        yield 'adresse complète et ancre' => ['en', 'https://directicimes.com/activites/ski-de-randonnee-7?a=1#prix', 'https://directicimes.com/en/activities/ski-touring-7?a=1#prix'];
        yield 'page fixe' => ['en', '/tarifs', '/en/prices'];
        yield 'accueil sans barre finale' => ['en', 'https://directicimes.com', 'https://directicimes.com/en'];
        yield 'activité supprimée' => ['en', '/activites/disparue-99', '/activites/disparue-99'];
        yield 'fichier' => ['en', '/uploads/programme.pdf', '/uploads/programme.pdf'];
        yield 'autre site' => ['en', 'https://example.com/tarifs', 'https://example.com/tarifs'];
        yield 'autre domaine au nom proche' => ['en', 'https://directicimes.com.example.org/tarifs', 'https://directicimes.com.example.org/tarifs'];
        yield 'adresse sans protocole' => ['en', '//example.com/tarifs', '//example.com/tarifs'];
        yield 'mail' => ['en', 'mailto:a@b.fr', 'mailto:a@b.fr'];
        yield 'ancre' => ['en', '#prix', '#prix'];
    }

    #[DataProvider('linkProvider')]
    public function testLocalize(string $locale, string $href, string $expected): void
    {
        self::assertSame(
            '<p><a class="x" href="'.$expected.'">Lien</a></p>',
            $this->localizer($locale)->localize('<p><a class="x" href="'.$href.'">Lien</a></p>'),
        );
    }

    private function localizer(string $locale): InternalLinkLocalizer
    {
        $routes = new RouteCollection();
        foreach ([
            'home' => ['fr' => '/', 'en' => '/en'],
            'pricing' => ['fr' => '/tarifs', 'en' => '/en/prices'],
            'discipline' => ['fr' => '/activites/{slug}-{id}', 'en' => '/en/activities/{slug}-{id}'],
        ] as $name => $paths) {
            foreach ($paths as $routeLocale => $path) {
                $routes->add($name.'.'.$routeLocale, new Route(
                    $path,
                    ['_locale' => $routeLocale, '_canonical_route' => $name],
                    ['_locale' => $routeLocale, 'slug' => '[a-z0-9\-]*', 'id' => '\d+'],
                ));
            }
        }

        $discipline = new Discipline();
        $discipline->setTitle('Ski de randonnée');
        $discipline->setEnglishTitle('Ski touring');
        new \ReflectionProperty(Discipline::class, 'id')->setValue($discipline, 7);

        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('find')->willReturnCallback(static fn (string $class, int $id) => 7 === $id ? $discipline : null);

        $request = new Request();
        $request->setLocale($locale);
        $stack = new RequestStack();
        $stack->push($request);
        $context = new RequestContext();

        return new InternalLinkLocalizer($stack, new UrlMatcher($routes, $context), new UrlGenerator($routes, $context), $em, $this->createStub(AreaPageRepository::class));
    }
}
