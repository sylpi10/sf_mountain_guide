<?php

namespace App\DataFixtures;

use App\Entity\Discipline;
use App\Entity\Outing;
use App\Enum\OutingLevel;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Données de test (DEV) : 3-4 sorties par discipline, toutes les disciplines publiées.
 *
 * À charger SANS purger la base :
 *   php bin/console doctrine:fixtures:load --group=outings --append
 *
 * Relançable : une sortie dont le titre existe déjà dans la discipline est ignorée.
 * Les photos sont des copies (préfixe « fixture- ») des photos existantes : supprimer une sortie de test
 * dans l'admin n'efface donc pas l'image d'une discipline.
 */
class OutingsFixtures extends Fixture implements FixtureGroupInterface
{
    // photos sources déjà présentes dans /uploads, par thème
    private const PHOTOS = [
        'ski' => ['62013f60bab57746749291', '6b0ae26daeec2446662869', '6b0ae7b336853728889000'],
        'ice' => ['62013f73a76e4542348186', '62013f73a61a3862695166'],
        'alpi' => ['62013f325bdf5038529339', '62013f325a250670446777'],
        'climb' => ['62013f4b5f78a026639469', '62013f4b5e30b517612160'],
    ];

    public function __construct(
        #[Autowire('%kernel.project_dir%/public/uploads')]
        private readonly string $uploadDir,
    ) {
    }

    public static function getGroups(): array
    {
        return ['outings'];
    }

    public function load(ObjectManager $manager): void
    {
        $data = $this->data();
        $count = 0;

        foreach ($manager->getRepository(Discipline::class)->findAll() as $discipline) {
            $key = $this->key($discipline->getTitle());
            $discipline->setIsPublished(true);
            if (!isset($data[$key])) {
                continue;
            }
            $def = $data[$key];
            $photos = self::PHOTOS[$def['photos']];

            // disciplines encore sans photo (créées vides par la migration) : copie d'une photo du même thème
            if (!$discipline->getImage()) {
                $discipline->setImage($this->copyPhoto($photos[0], "disc-$key", [480, 960]));
            }
            if (!$discipline->getImageDetail()) {
                $discipline->setImageDetail($this->copyPhoto($photos[0], "disc-$key-detail", [1280, 1920]));
            }
            if (!$discipline->getTeaser()) {
                $discipline->setTeaser($def['teaser']);
            }

            $existing = array_map(fn (Outing $o) => $o->getTitle(), $discipline->getOutings()->toArray());
            $position = \count($existing);

            foreach ($def['outings'] as $i => $o) {
                if (\in_array($o[0], $existing, true)) {
                    continue;
                }
                [$title, $titleEn, $teaser, $level, $duration, $durationEn, $price, $elevation, $max, $location, $period] = $o;

                $outing = (new Outing())
                    ->setDiscipline($discipline)
                    ->setTitle($title)
                    ->setTitleEn($titleEn)
                    ->setTeaser($teaser)
                    ->setContent($this->content($title, $teaser, $def['content']))
                    ->setLevel($level)
                    ->setDuration($duration)
                    ->setDurationEn($durationEn)
                    ->setPrice($price)
                    ->setPriceNote($def['priceNote'])
                    ->setElevation($elevation)
                    ->setMaxPeople($max)
                    ->setLocation($location)
                    ->setPeriod($period)
                    ->setAudience($def['audience'])
                    ->setPrerequisites($def['prerequisites'][$level->rank() - 1])
                    ->setMeetingPoint($def['meetingPoint'])
                    ->setIncluded($def['included'])
                    ->setNotIncluded($def['notIncluded'])
                    ->setEquipmentToBring($def['toBring'])
                    ->setEquipmentProvided($def['provided'])
                    ->setImage($this->copyPhoto($photos[$i % \count($photos)], "$key-".($position + 1), [480, 960]))
                    ->setImageAlt($title)
                    ->setPosition($position++)
                    ->setIsPublished(true)
                    ->setFeaturedOnHome(0 === $i)
                    ->setUpdatedAt(new \DateTime());
                $manager->persist($outing);
                ++$count;
            }
        }

        $manager->flush();
        echo "  > $count sorties créées\n";
    }

    // « Cascade de Glace » → « cascade-de-glace »
    private function key(?string $title): string
    {
        $s = strtolower(strtr(trim((string) $title), ['é' => 'e', 'è' => 'e', 'à' => 'a', 'É' => 'e', 'ê' => 'e']));

        return preg_replace('/[^a-z0-9]+/', '-', $s);
    }

    /**
     * Copie une photo source en WebP (fixture-{name}.webp) et ses déclinaisons {name}-{largeur}.webp.
     */
    private function copyPhoto(string $source, string $name, array $widths): ?string
    {
        $file = "fixture-$name.webp";
        if (is_file("$this->uploadDir/$file")) {
            return $file;
        }
        $img = null;
        foreach (['webp' => 'imagecreatefromwebp', 'jpg' => 'imagecreatefromjpeg', 'JPG' => 'imagecreatefromjpeg'] as $ext => $fn) {
            if (is_file("$this->uploadDir/$source.$ext")) {
                $img = @$fn("$this->uploadDir/$source.$ext");
                break;
            }
        }
        if (!$img) {
            return null;
        }
        $max = max($widths);
        $main = imagesx($img) > $max ? imagescale($img, $max) : $img;
        imagewebp($main, "$this->uploadDir/$file", 80);
        foreach ($widths as $w) {
            if ($w < $max && imagesx($img) > $w) {
                imagewebp(imagescale($img, $w), "$this->uploadDir/fixture-$name-$w.webp", 80);
            }
        }

        return $file;
    }

    private function content(string $title, string $teaser, string $body): string
    {
        return "<h2>Le programme</h2><p>$teaser</p><p>$body</p>"
            .'<h2>Déroulé de la journée</h2><ul><li>Rendez-vous, vérification du matériel et briefing sécurité</li>'
            .'<li>Approche et mise en place selon les conditions du jour</li><li>Activité, pauses et conseils techniques en continu</li>'
            ."<li>Retour et débriefing</li></ul><p>Le programme de « $title » est adapté au niveau du groupe, à la météo et aux conditions : "
            .'votre guide peut proposer un itinéraire équivalent plus sûr le jour J.</p>';
    }

    private function data(): array
    {
        $D = OutingLevel::Discovery;
        $I = OutingLevel::Initiated;
        $C = OutingLevel::Confirmed;
        $E = OutingLevel::Expert;

        $winterBase = [
            'priceNote' => 'Tarif pour la journée, encadrement de 1 à 6 personnes. Forfaits remontées non compris.',
            'meetingPoint' => "Défini la veille selon les conditions (Briançon, Serre Chevalier ou Montgenèvre).",
            'included' => "Encadrement par un guide de haute montagne UIAGM\nMatériel de sécurité avalanche (DVA, pelle, sonde)\nConseils techniques et lecture du terrain",
            'notIncluded' => "Forfait remontées mécaniques\nLocation des skis\nTransport jusqu'au point de rendez-vous\nAssurance personnelle",
            'toBring' => "Vêtements chauds et coupe-vent\nGants, bonnet, masque et lunettes\nCrème solaire\nPique-nique et eau (1 l)\nPetit sac à dos (25-30 l)",
            'provided' => "DVA, pelle, sonde\nSac airbag sur demande",
            'audience' => 'Adultes et adolescents dès 14 ans, accompagnés',
        ];
        $summerBase = [
            'priceNote' => 'Tarif pour la journée, par groupe. Devis pour les groupes plus grands.',
            'meetingPoint' => 'Briançon ou directement sur le site, précisé la veille.',
            'included' => "Encadrement par un guide de haute montagne UIAGM\nMatériel technique collectif\nPrêt du baudrier et du casque",
            'notIncluded' => "Transport jusqu'au site\nRepas et boissons\nAssurance personnelle",
            'toBring' => "Chaussures adaptées\nVêtements de pluie et une couche chaude\nCrème solaire et lunettes\nPique-nique et eau (1,5 l)\nPetit sac à dos",
            'provided' => "Baudrier, casque\nCordes et matériel collectif",
            'audience' => 'Adultes et enfants dès 10 ans, accompagnés',
        ];
        $prereq = fn (string $d, string $i, string $c, string $e) => [$d, $i, $c, $e];

        // les valeurs propres à la discipline remplacent celles de la saison
        return array_map(fn (array $d) => array_replace('winter' === $d['base'] ? $winterBase : $summerBase, $d), [
            'ski-hors-piste' => ['base' => 'winter',
                'photos' => 'ski',
                'teaser' => 'Les plus belles pentes hors des pistes balisées, en sécurité avec un guide.',
                'content' => 'Nous profitons des remontées mécaniques pour accéder aux itinéraires hors-piste, en choisissant les pentes selon la neige et le risque d\'avalanche.',
                'prerequisites' => $prereq('Être à l\'aise sur piste rouge.', 'Skier en piste noire et en neige variée.', 'Bonne technique en poudreuse et en neige transformée.', 'Excellent skieur, toutes neiges et pentes raides.'),
                'outings' => [
                    ['Initiation hors-piste à Serre Chevalier', 'Off-piste introduction in Serre Chevalier', 'Vos premières traces en poudreuse, près des pistes, pour apprendre les bons réflexes.', $D, '1 journée', '1 day', 320, null, 6, 'Serre Chevalier', 'Décembre à avril'],
                    ['Grands itinéraires de La Grave', 'La Grave big lines', 'Le domaine mythique de La Grave : 2 000 m de descente en terrain glaciaire.', $C, '1 journée', '1 day', 420, null, 4, 'La Grave - La Meije', 'Janvier à avril'],
                    ['Couloirs de Serre Chevalier', 'Serre Chevalier couloirs', 'Les couloirs et pentes raides du domaine, pour skieurs expérimentés.', $E, '1 journée', '1 day', 380, null, 4, 'Serre Chevalier', 'Janvier à mars'],
                ],
            ],
            'ski-de-rando' => ['base' => 'winter',
                'photos' => 'ski',
                'teaser' => 'Montée en peaux de phoque et descente en neige vierge, loin des foules.',
                'content' => 'Le ski de randonnée permet de rejoindre des sommets sauvages à la force des jambes, puis de profiter d\'une descente en neige vierge.',
                'prerequisites' => $prereq('Être à l\'aise sur piste rouge, bonne condition physique.', 'Avoir déjà fait quelques sorties en ski de randonnée.', 'Maîtriser les conversions et la descente toutes neiges.', 'Autonomie technique, pentes raides et passages à crampons.'),
                'outings' => [
                    ['Découverte du ski de rando à Névache', 'Ski touring discovery in Névache', 'Une première journée en peaux dans la vallée de la Clarée, idéale pour apprendre.', $D, '1 journée', '1 day', 300, 700, 6, 'Vallée de la Clarée', 'Décembre à avril'],
                    ['Le Mont Thabor en ski de rando', 'Mont Thabor ski tour', 'Un sommet emblématique à 3 178 m, au cœur de la vallée Étroite.', $I, '1 journée', '1 day', 340, 1300, 6, 'Vallée Étroite', 'Février à mai'],
                    ['Raid à ski dans le Queyras', 'Queyras ski touring trip', 'Trois jours de refuge en refuge dans le parc naturel du Queyras.', $C, '3 jours', '3 days', 950, 3500, 6, 'Queyras', 'Février à avril'],
                    ['Le Dôme de Neige des Écrins', 'Dôme de Neige des Écrins', 'Un 4 000 m à ski : nuit au refuge des Écrins et descente sur le glacier Blanc.', $E, '2 jours', '2 days', 780, 2100, 4, 'Massif des Écrins', 'Avril à juin'],
                ],
            ],
            'cascade-de-glace' => ['base' => 'winter',
                'photos' => 'ice',
                'teaser' => 'Grimper les cascades gelées avec piolets et crampons.',
                'content' => 'L\'escalade sur glace se pratique sur les cascades gelées de Freissinières, Ceillac ou Fournel, parmi les meilleurs sites d\'Europe.',
                'prerequisites' => $prereq('Aucun, bonne condition physique.', 'Avoir déjà grimpé sur glace en second.', 'Grimper en tête des cascades de niveau 3.', 'Grimper en tête du niveau 4 et plus, mixte.'),
                'notIncluded' => "Transport jusqu'au site\nRepas et boissons\nAssurance personnelle",
                'provided' => "Piolets techniques et crampons\nBaudrier, casque\nCordes, broches à glace",
                'outings' => [
                    ['Initiation cascade de glace à Freissinières', 'Ice climbing introduction in Freissinières', 'Une journée pour découvrir le maniement des piolets et des crampons sur des goulottes faciles.', $D, '1 journée', '1 day', 320, null, 4, 'Vallée de Freissinières', 'Décembre à février'],
                    ['Cascades de Ceillac', 'Ceillac ice falls', 'Des cascades variées et ensoleillées au cœur du Queyras.', $I, '1 journée', '1 day', 340, null, 3, 'Ceillac - Queyras', 'Janvier à février'],
                    ['Grandes cascades du Fournel', 'Fournel big ice falls', 'Les grandes lignes du vallon du Fournel, pour grimpeurs confirmés.', $C, '1 journée', '1 day', 360, null, 2, 'Vallon du Fournel', 'Janvier à février'],
                ],
            ],
            'voyages-a-ski' => ['base' => 'winter',
                'photos' => 'ski',
                'teaser' => 'Des voyages à ski de randonnée en Europe et au-delà.',
                'content' => 'Nous partons plusieurs jours découvrir d\'autres massifs à ski : hébergement, logistique et itinéraires sont organisés pour vous.',
                'prerequisites' => $prereq('Bonne condition physique, pratique du ski de rando.', 'Plusieurs saisons de ski de randonnée.', 'Enchaîner 1 500 m de dénivelé plusieurs jours de suite.', 'Autonomie complète en terrain glaciaire.'),
                'priceNote' => 'Prix par personne, base 6 participants. Vols non compris.',
                'outings' => [
                    ['Ski de rando dans les Lofoten', 'Ski touring in the Lofoten', 'Du sommet à la mer : une semaine de ski entre fjords et montagnes en Norvège.', $I, '8 jours', '8 days', 2400, 1000, 6, 'Lofoten, Norvège', 'Mars à avril'],
                    ['Raid du Grand Paradis', 'Gran Paradiso ski traverse', 'Quatre jours de refuges au cœur du parc italien du Grand Paradis.', $C, '4 jours', '4 days', 1100, 1400, 6, 'Grand Paradis, Italie', 'Avril à mai'],
                    ['Ski de rando en Géorgie', 'Ski touring in Georgia', 'La poudreuse du Caucase et l\'hospitalité géorgienne, en vallée de Gudauri.', $I, '9 jours', '9 days', 2200, 1000, 6, 'Caucase, Géorgie', 'Janvier à mars'],
                ],
            ],
            'alpinisme-hivernal' => ['base' => 'winter',
                'photos' => 'alpi',
                'teaser' => 'La haute montagne dans son ambiance hivernale, calme et sauvage.',
                'content' => 'En hiver, les sommets et goulottes prennent un autre visage : des courses courtes et engagées, dans une ambiance unique.',
                'prerequisites' => $prereq('Bonne condition physique, aucune expérience nécessaire.', 'Avoir déjà marché avec des crampons.', 'Pratique de l\'alpinisme estival.', 'Grimper en tête en glace et en mixte.'),
                'provided' => "Piolets et crampons\nBaudrier, casque\nCorde et matériel collectif",
                'outings' => [
                    ['Goulottes du Briançonnais', 'Briançonnais gullies', 'Des goulottes de neige et de glace faciles, idéales pour découvrir l\'alpinisme d\'hiver.', $I, '1 journée', '1 day', 340, 700, 3, 'Briançonnais', 'Décembre à mars'],
                    ['Couloir nord du Pic du Lac Blanc', 'Pic du Lac Blanc north couloir', 'Un beau couloir de neige en face nord, au-dessus de Serre Chevalier.', $C, '1 journée', '1 day', 380, 900, 2, 'Serre Chevalier', 'Janvier à avril'],
                    ['Initiation crampons et piolet', 'Crampons and ice axe introduction', 'Apprendre à évoluer en terrain enneigé : cramponnage, piolet, encordement.', $D, '1 journée', '1 day', 300, 400, 6, 'Col du Lautaret', 'Décembre à avril'],
                ],
            ],
            'alpinisme' => ['base' => 'summer',
                'photos' => 'alpi',
                'teaser' => 'Arêtes, glaciers et sommets : la haute montagne avec un guide.',
                'content' => 'L\'alpinisme combine marche glaciaire, rocher et neige pour atteindre les sommets du massif des Écrins.',
                'prerequisites' => $prereq('Bonne condition physique, marche en montagne.', 'Avoir déjà marché avec des crampons.', 'Escalade en grosses chaussures niveau 4.', 'Autonomie en terrain mixte, niveau 5 en montagne.'),
                'audience' => 'Adultes et adolescents dès 14 ans',
                'provided' => "Piolet et crampons\nBaudrier, casque\nCorde et matériel collectif",
                'outings' => [
                    ['Initiation alpinisme sur le glacier Blanc', 'Mountaineering introduction on the Glacier Blanc', 'Une journée pour apprendre les bases : crampons, piolet, encordement et sécurité sur glacier.', $D, '1 journée', '1 day', 320, 800, 6, 'Pré de Madame Carle', 'Juin à septembre'],
                    ['Ascension du Dôme de Neige des Écrins', 'Dôme de Neige des Écrins ascent', 'Le 4 000 m le plus accessible des Écrins, avec nuit au refuge.', $I, '2 jours', '2 days', 780, 1500, 2, 'Massif des Écrins', 'Juin à septembre'],
                    ['Traversée de la Meije', 'Traverse of La Meije', 'Une course mythique de l\'alpinisme, entre arêtes et rochers.', $E, '2 jours', '2 days', 1400, 1800, 1, 'La Grave - La Meije', 'Juillet à août'],
                    ['Barre des Écrins', 'Barre des Écrins', 'Le point culminant du massif, à 4 102 m, par la voie normale.', $C, '2 jours', '2 days', 900, 2100, 2, 'Massif des Écrins', 'Juin à septembre'],
                ],
            ],
            'escalade' => ['base' => 'summer',
                'photos' => 'climb',
                'teaser' => 'Falaises et grandes voies autour de Briançon.',
                'content' => 'Du rocher pour tous les goûts : couennes ensoleillées, grandes voies en calcaire ou en granite d\'Ailefroide.',
                'prerequisites' => $prereq('Aucun.', 'Grimper en moulinette jusqu\'au 5a.', 'Grimper en tête du 5c-6a.', 'Grimper en tête du 6b et plus.'),
                'outings' => [
                    ['Initiation escalade en falaise', 'Rock climbing introduction', 'Découvrir l\'escalade en falaise, en moulinette, sur des voies adaptées.', $D, 'Demi-journée', 'Half day', 180, null, 6, 'Briançon', 'Avril à octobre'],
                    ['Grandes voies d\'Ailefroide', 'Ailefroide multi-pitch', 'Des grandes voies de 200 à 400 m sur le granite d\'Ailefroide.', $C, '1 journée', '1 day', 340, 400, 2, 'Ailefroide', 'Mai à octobre'],
                    ['Perfectionnement en tête', 'Lead climbing improvement', 'Progresser en tête : placement, lecture des voies, chutes et manip de corde.', $I, '1 journée', '1 day', 300, null, 4, 'Briançonnais', 'Avril à octobre'],
                ],
            ],
            'canyoning' => ['base' => 'summer',
                'photos' => 'climb',
                'teaser' => 'Sauts, toboggans et rappels dans les plus beaux canyons des Hautes-Alpes.',
                'content' => 'Le canyoning permet de descendre le lit d\'un torrent en alternant marche, sauts, toboggans et descentes en rappel.',
                'prerequisites' => $prereq('Savoir nager.', 'Savoir nager, avoir déjà fait un canyon.', 'Être à l\'aise en rappel et dans l\'eau vive.', 'Autonomie en rappel, canyons engagés.'),
                'priceNote' => 'Prix par personne, base 6 personnes. Location de combinaison comprise.',
                'provided' => "Combinaison néoprène, chaussons\nBaudrier, casque\nCordes et matériel collectif",
                'toBring' => "Maillot de bain et serviette\nChaussures de sport qui ne craignent pas l'eau\nPique-nique et eau",
                'outings' => [
                    ['Canyon découverte du Fournel', 'Fournel discovery canyon', 'Un canyon ludique et accessible, parfait pour une première fois en famille.', $D, 'Demi-journée', 'Half day', 60, null, 10, 'L\'Argentière-la-Bessée', 'Juin à septembre'],
                    ['Canyon des Acles', 'Acles canyon', 'Toboggans, sauts et rappels dans une eau limpide, près de Briançon.', $I, 'Demi-journée', 'Half day', 70, null, 8, 'Plampinet - Vallée de la Clarée', 'Juillet à septembre'],
                    ['Canyon intégral du Rabioux', 'Rabioux canyon', 'Un canyon sportif aux grands sauts, pour les amateurs de sensations.', $C, 'Demi-journée', 'Half day', 75, null, 8, 'Châteauroux-les-Alpes', 'Juillet à août'],
                ],
            ],
            'via-ferrata' => ['base' => 'summer',
                'photos' => 'climb',
                'teaser' => 'Des parcours équipés pour prendre de la hauteur en toute sécurité.',
                'content' => 'La via ferrata est un itinéraire équipé de câbles, d\'échelons et de passerelles, pour profiter du vide en sécurité.',
                'prerequisites' => $prereq('Ne pas avoir le vertige.', 'Avoir déjà fait une via ferrata facile.', 'Bonne condition physique, à l\'aise dans le vide.', 'Parcours très athlétiques et déversants.'),
                'priceNote' => 'Prix par personne, base 4 personnes.',
                'outings' => [
                    ['Via ferrata de la Croix de Toulouse', 'Croix de Toulouse via ferrata', 'Un parcours avec vue imprenable sur Briançon et ses fortifications.', $D, 'Demi-journée', 'Half day', 55, 300, 8, 'Briançon', 'Mai à octobre'],
                    ['Via ferrata des Gorges de la Durance', 'Durance gorges via ferrata', 'Passerelles et pont de singe au-dessus des gorges de la Durance.', $I, 'Demi-journée', 'Half day', 60, 200, 8, 'L\'Argentière-la-Bessée', 'Mai à octobre'],
                    ['Via ferrata de l\'Aiguillette du Lauzet', 'Aiguillette du Lauzet via ferrata', 'Un parcours long et aérien, l\'une des plus belles ferratas des Alpes du Sud.', $C, '1 journée', '1 day', 80, 500, 6, 'Le Monêtier-les-Bains', 'Juin à octobre'],
                ],
            ],
            'randonnee' => ['base' => 'summer',
                'photos' => 'alpi',
                'teaser' => 'Lacs, cols et sommets faciles, accompagnés par un guide.',
                'content' => 'Des randonnées pour découvrir la faune, la flore et les paysages des Écrins, de la Clarée et du Queyras.',
                'prerequisites' => $prereq('Marcher 3 h.', 'Marcher 5 h avec 800 m de dénivelé.', 'Marcher 6 h, passages hors sentier.', 'Terrain alpin, passages aériens.'),
                'provided' => "Bâtons de marche sur demande\nTrousse de secours",
                'priceNote' => 'Tarif par personne, base 6 personnes.',
                'outings' => [
                    ['Lacs de la Clarée', 'Clarée lakes hike', 'Une boucle facile jusqu\'aux lacs d\'altitude de la haute vallée de la Clarée.', $D, '1 journée', '1 day', 40, 600, 12, 'Vallée de la Clarée', 'Juin à octobre'],
                    ['Tour du Mont Viso', 'Monte Viso circuit', 'Quatre jours de refuge en refuge autour du « Roi de Pierre », entre France et Italie.', $I, '4 jours', '4 days', 520, 3500, 10, 'Queyras - Mont Viso', 'Juillet à septembre'],
                    ['Sommet du Mont Chaberton', 'Mont Chaberton summit', 'Un sommet à 3 131 m et son fort, avec vue à 360° sur les Écrins.', $C, '1 journée', '1 day', 50, 1300, 10, 'Montgenèvre', 'Juillet à septembre'],
                ],
            ],
        ]);
    }
}
