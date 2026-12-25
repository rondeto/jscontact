<?php

declare(strict_types=1);

namespace Rondeto\JSContact\Model;

use Rondeto\JSContact\Validation\Constraint;
use Rondeto\JSContact\Validation\Registry;
use Rondeto\JSContact\Validation\Syntax;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A language to contact the entity a Card represents in (RFC 9553, section 2.3.4).
 */
#[Constraint\ExtraProperties]
final class LanguagePref
{
    /**
     * @param string                                $language    An RFC 5646 language tag, such as "fr" or "de-AT"
     * @param list<string>                          $contexts
     * @param int|null                              $pref        1 (most preferred) to 100, among languages of the same contexts
     * @param string|null                           $vCardName   The name of the vCard property this object was converted from (RFC 9555, section 2.15.3)
     * @param array<array-key, string|list<string>> $vCardParams vCard parameters this object has no property for, in jCard form (RFC 9555, section 2.15.2)
     * @param array<array-key, mixed>               $extra       Other properties, as JSON values
     */
    public function __construct(
        #[Assert\Regex(Syntax::LANGUAGE_TAG, message: '{{ value }} is not a language tag')]
        public string $language,
        #[Constraint\RegisteredValue(Registry::CONTEXTS)]
        public array $contexts = [],
        #[Assert\Range(notInRangeMessage: 'must be between 1 and 100', min: 1, max: 100)]
        public ?int $pref = null,
        #[Assert\Regex('/^[A-Za-z0-9-]+$/', message: 'not a vCard property name')]
        public ?string $vCardName = null,
        #[Constraint\VCardParams]
        public array $vCardParams = [],
        public array $extra = [],
    ) {
    }
}
