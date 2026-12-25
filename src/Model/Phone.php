<?php

declare(strict_types=1);

namespace Rondeto\JSContact\Model;

use Rondeto\JSContact\Validation\Constraint;
use Rondeto\JSContact\Validation\Registry;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A phone number (RFC 9553, section 2.3.3).
 */
#[Constraint\ExtraProperties]
final class Phone
{
    public const string FEATURE_MOBILE = 'mobile';

    public const string FEATURE_VOICE = 'voice';

    public const string FEATURE_TEXT = 'text';

    public const string FEATURE_VIDEO = 'video';

    public const string FEATURE_MAIN_NUMBER = 'main-number';

    public const string FEATURE_TEXTPHONE = 'textphone';

    public const string FEATURE_FAX = 'fax';

    public const string FEATURE_PAGER = 'pager';

    /**
     * @param string                                $number      A URI (tel:, sip:…) or free text
     * @param list<string>                          $features
     * @param list<string>                          $contexts
     * @param int|null                              $pref        1 (most preferred) to 100
     * @param string|null                           $vCardName   The name of the vCard property this object was converted from (RFC 9555, section 2.15.3)
     * @param array<array-key, string|list<string>> $vCardParams vCard parameters this object has no property for, in jCard form (RFC 9555, section 2.15.2)
     * @param array<array-key, mixed>               $extra       Other properties, as JSON values
     */
    public function __construct(
        #[Assert\NotBlank(message: 'must not be empty')]
        public string $number,
        #[Constraint\RegisteredValue(Registry::PHONE_FEATURES)]
        public array $features = [],
        #[Constraint\RegisteredValue(Registry::CONTEXTS)]
        public array $contexts = [],
        #[Assert\Range(notInRangeMessage: 'must be between 1 and 100', min: 1, max: 100)]
        public ?int $pref = null,
        public ?string $label = null,
        #[Assert\Regex('/^[A-Za-z0-9-]+$/', message: 'not a vCard property name')]
        public ?string $vCardName = null,
        #[Constraint\VCardParams]
        public array $vCardParams = [],
        public array $extra = [],
    ) {
    }
}
