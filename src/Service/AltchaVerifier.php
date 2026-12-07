<?php

namespace App\Service;

use AltchaOrg\Altcha\Algorithm\Pbkdf2;
use AltchaOrg\Altcha\Altcha;
use AltchaOrg\Altcha\CreateChallengeOptions;
use AltchaOrg\Altcha\Payload;
use AltchaOrg\Altcha\VerifySolutionOptions;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Captcha ALTCHA : le navigateur résout un petit calcul (preuve de travail) avant l'envoi du formulaire.
 * Auto-hébergé (pas de service tiers, pas de cookie) : rien à déclarer côté RGPD.
 *
 * Le défi est signé avec une clé dérivée d'APP_SECRET : impossible d'en fabriquer un faux,
 * et chaque solution n'est acceptée qu'une fois (sinon un bot rejouerait la même indéfiniment).
 */
class AltchaVerifier
{
    // durée de validité d'un défi : le temps de remplir le formulaire
    private const TTL = 1800;
    // coût d'un essai (itérations PBKDF2) × nombre d'essais : environ une seconde de calcul dans le navigateur
    private const COST = 5000;
    private const MIN_COUNTER = 5000;
    private const MAX_COUNTER = 10000;

    private Altcha $altcha;
    private Pbkdf2 $algorithm;

    public function __construct(
        #[Autowire('%kernel.secret%')] string $appSecret,
        #[Autowire(service: 'cache.app')] private CacheItemPoolInterface $cache,
    ) {
        $this->altcha = new Altcha(
            hmacSignatureSecret: hash_hmac('sha256', 'altcha-signature', $appSecret),
            hmacKeySignatureSecret: hash_hmac('sha256', 'altcha-key-signature', $appSecret),
        );
        $this->algorithm = new Pbkdf2();
    }

    /**
     * Défi au format attendu par le widget <altcha-widget>.
     *
     * @return array<string, mixed>
     */
    public function createChallenge(): array
    {
        return $this->altcha->createChallenge(new CreateChallengeOptions(
            algorithm: $this->algorithm,
            cost: self::COST,
            counter: random_int(self::MIN_COUNTER, self::MAX_COUNTER),
            expiresAt: time() + self::TTL,
        ))->toArray();
    }

    /**
     * @param string|null $payload le champ « altcha » posté par le widget (JSON en base64)
     */
    public function verify(?string $payload): bool
    {
        if (null === $payload || '' === $payload) {
            return false;
        }

        try {
            $payload = Payload::fromBase64($payload);
            $result = $this->altcha->verifySolution(new VerifySolutionOptions(
                algorithm: $this->algorithm,
                payload: $payload,
            ));
        } catch (\InvalidArgumentException|\JsonException|\ValueError|\TypeError) {
            return false;
        }

        if (!$result->verified) {
            return false;
        }

        // défi à usage unique (repéré par sa signature, vérifiée ci-dessus), mémorisé jusqu'à son expiration
        $item = $this->cache->getItem('altcha_used_'.hash('sha256', (string) $payload->challenge->signature));
        if ($item->isHit()) {
            return false;
        }
        $this->cache->save($item->set(true)->expiresAfter(self::TTL));

        return true;
    }
}
