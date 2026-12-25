<?php

declare(strict_types=1);

namespace Rondeto\JSContact\Json;

use Rondeto\JSContact\Model\Address;
use Rondeto\JSContact\Model\AddressComponent;
use Rondeto\JSContact\Model\Anniversary;
use Rondeto\JSContact\Model\Author;
use Rondeto\JSContact\Model\Calendar;
use Rondeto\JSContact\Model\Card;
use Rondeto\JSContact\Model\CryptoKey;
use Rondeto\JSContact\Model\Directory;
use Rondeto\JSContact\Model\EmailAddress;
use Rondeto\JSContact\Model\LanguagePref;
use Rondeto\JSContact\Model\Link;
use Rondeto\JSContact\Model\Media;
use Rondeto\JSContact\Model\Name;
use Rondeto\JSContact\Model\NameComponent;
use Rondeto\JSContact\Model\Nickname;
use Rondeto\JSContact\Model\Note;
use Rondeto\JSContact\Model\OnlineService;
use Rondeto\JSContact\Model\Organization;
use Rondeto\JSContact\Model\OrgUnit;
use Rondeto\JSContact\Model\PatchObject;
use Rondeto\JSContact\Model\PersonalInfo;
use Rondeto\JSContact\Model\Phone;
use Rondeto\JSContact\Model\Pronouns;
use Rondeto\JSContact\Model\Relation;
use Rondeto\JSContact\Model\SchedulingAddress;
use Rondeto\JSContact\Model\Timestamp;
use Rondeto\JSContact\Model\Title;
use Rondeto\JSContact\Model\VCardProperty;
use Rondeto\JSContact\Validation\CardValidator;
use Rondeto\JSContact\Validation\InvalidCardException;
use Rondeto\JSContact\Validation\Syntax;

/**
 * Writes a Card as JSContact version 2.0 JSON (RFC 9553, as updated by RFC 9982).
 *
 * Writing is strict: a Card that breaks the specification is refused. Nested objects are
 * written without their optional @var property.
 */
final readonly class JsonEncoder
{
    public const string VERSION = '2.0';

    public function __construct(
        private bool $validate = true,
        private CardValidator $validator = new CardValidator(),
    ) {
    }

    /**
     * @throws InvalidCardException when validation is on and the Card is invalid
     */
    public function encode(Card $card, bool $pretty = false): string
    {
        $flags = \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR;

        return json_encode($this->normalize($card), $pretty ? $flags | \JSON_PRETTY_PRINT : $flags);
    }

    /**
     * The Card as the value json_decode() would return for its JSON form.
     *
     * @throws InvalidCardException when validation is on and the Card is invalid
     */
    public function normalize(Card $card): \stdClass
    {
        $issues = $this->validate ? $this->validator->validate($card) : [];
        if ([] !== $issues) {
            throw new InvalidCardException($issues);
        }

        return $this->object([
            '@type' => 'Card',
            'version' => self::VERSION,
            'uid' => $card->uid,
            'prodId' => $card->prodId,
            'created' => $this->dateTime($card->created),
            'updated' => $this->dateTime($card->updated),
            'kind' => $card->kind,
            'language' => $card->language,
            'members' => $this->set($card->members),
            'name' => $card->name instanceof Name ? $this->name($card->name) : null,
            'speakToAs' => $card->speakToAs instanceof \Rondeto\JSContact\Model\SpeakToAs ? $this->object([
                'grammaticalGender' => $card->speakToAs->grammaticalGender,
                'pronouns' => $this->map($card->speakToAs->pronouns, $this->pronouns(...)),
                'vCardName' => $card->speakToAs->vCardName,
                'vCardParams' => $this->vCardParams($card->speakToAs->vCardParams),
            ], $card->speakToAs->extra) : null,
            'nicknames' => $this->map($card->nicknames, $this->nickname(...)),
            'organizations' => $this->map($card->organizations, $this->organization(...)),
            'titles' => $this->map($card->titles, $this->title(...)),
            'emails' => $this->map($card->emails, $this->email(...)),
            'phones' => $this->map($card->phones, $this->phone(...)),
            'addresses' => $this->map($card->addresses, $this->address(...)),
            'onlineServices' => $this->map($card->onlineServices, $this->onlineService(...)),
            'links' => $this->map($card->links, $this->link(...)),
            'notes' => $this->map($card->notes, $this->note(...)),
            'anniversaries' => $this->map($card->anniversaries, $this->anniversary(...)),
            'media' => $this->map($card->media, $this->resource(...)),
            'cryptoKeys' => $this->map($card->cryptoKeys, $this->resource(...)),
            'directories' => $this->map($card->directories, $this->resource(...)),
            'calendars' => $this->map($card->calendars, $this->resource(...)),
            'schedulingAddresses' => $this->map($card->schedulingAddresses, $this->resource(...)),
            'preferredLanguages' => $this->map($card->preferredLanguages, fn (LanguagePref $language): \stdClass => $this->object([
                'language' => $language->language,
                'contexts' => $this->set($language->contexts),
                'pref' => $language->pref,
                'vCardName' => $language->vCardName,
                'vCardParams' => $this->vCardParams($language->vCardParams),
            ], $language->extra)),
            'relatedTo' => $this->map($card->relatedTo, fn (Relation $relation): \stdClass => $this->object([
                // Written even when empty: an empty set says the relationship is undefined.
                'relation' => $this->set($relation->relation) ?? new \stdClass(),
                'vCardName' => $relation->vCardName,
                'vCardParams' => $this->vCardParams($relation->vCardParams),
            ], $relation->extra)),
            'localizations' => $this->map($card->localizations, static fn (PatchObject $patch): \stdClass => (object) $patch->patches),
            'personalInfo' => $this->map($card->personalInfo, fn (PersonalInfo $info): \stdClass => $this->object([
                'kind' => $info->kind,
                'value' => $info->value,
                'level' => $info->level,
                'listAs' => $info->listAs,
                'label' => $info->label,
                'vCardName' => $info->vCardName,
                'vCardParams' => $this->vCardParams($info->vCardParams),
            ], $info->extra)),
            'keywords' => $this->set($card->keywords),
            'vCardProps' => [] === $card->vCardProps ? null : array_map($this->vCardProperty(...), $card->vCardProps),
            'vCardName' => $card->vCardName,
            'vCardParams' => $this->vCardParams($card->vCardParams),
        ], $card->extra);
    }

    private function name(Name $name): \stdClass
    {
        return $this->object([
            'components' => $this->list($name->components, $this->nameComponent(...)),
            'isOrdered' => $name->isOrdered ?: null,
            'defaultSeparator' => $name->defaultSeparator,
            'full' => $name->full,
            'sortAs' => [] === $name->sortAs ? null : $this->object($name->sortAs),
            'phoneticScript' => $name->phoneticScript,
            'phoneticSystem' => $name->phoneticSystem,
            'vCardName' => $name->vCardName,
            'vCardParams' => $this->vCardParams($name->vCardParams),
        ], $name->extra);
    }

    private function nameComponent(NameComponent $component): \stdClass
    {
        return $this->object([
            'kind' => $component->kind,
            'value' => $component->value,
            'phonetic' => $component->phonetic,
            'vCardName' => $component->vCardName,
            'vCardParams' => $this->vCardParams($component->vCardParams),
        ], $component->extra);
    }

    private function nickname(Nickname $nickname): \stdClass
    {
        return $this->object([
            'name' => $nickname->name,
            'contexts' => $this->set($nickname->contexts),
            'pref' => $nickname->pref,
            'vCardName' => $nickname->vCardName,
            'vCardParams' => $this->vCardParams($nickname->vCardParams),
        ], $nickname->extra);
    }

    private function organization(Organization $organization): \stdClass
    {
        return $this->object([
            'name' => $organization->name,
            'units' => $this->list($organization->units, $this->orgUnit(...)),
            'sortAs' => $organization->sortAs,
            'contexts' => $this->set($organization->contexts),
            'vCardName' => $organization->vCardName,
            'vCardParams' => $this->vCardParams($organization->vCardParams),
        ], $organization->extra);
    }

    private function orgUnit(OrgUnit $unit): \stdClass
    {
        return $this->object([
            'name' => $unit->name,
            'sortAs' => $unit->sortAs,
            'vCardName' => $unit->vCardName,
            'vCardParams' => $this->vCardParams($unit->vCardParams),
        ], $unit->extra);
    }

    private function title(Title $title): \stdClass
    {
        return $this->object([
            'name' => $title->name,
            'kind' => $title->kind,
            'organizationId' => $title->organizationId,
            'vCardName' => $title->vCardName,
            'vCardParams' => $this->vCardParams($title->vCardParams),
        ], $title->extra);
    }

    private function pronouns(Pronouns $pronouns): \stdClass
    {
        return $this->object([
            'pronouns' => $pronouns->pronouns,
            'contexts' => $this->set($pronouns->contexts),
            'pref' => $pronouns->pref,
            'vCardName' => $pronouns->vCardName,
            'vCardParams' => $this->vCardParams($pronouns->vCardParams),
        ], $pronouns->extra);
    }

    private function email(EmailAddress $email): \stdClass
    {
        return $this->object([
            'address' => $email->address,
            'contexts' => $this->set($email->contexts),
            'pref' => $email->pref,
            'label' => $email->label,
            'vCardName' => $email->vCardName,
            'vCardParams' => $this->vCardParams($email->vCardParams),
        ], $email->extra);
    }

    private function phone(Phone $phone): \stdClass
    {
        return $this->object([
            'number' => $phone->number,
            'features' => $this->set($phone->features),
            'contexts' => $this->set($phone->contexts),
            'pref' => $phone->pref,
            'label' => $phone->label,
            'vCardName' => $phone->vCardName,
            'vCardParams' => $this->vCardParams($phone->vCardParams),
        ], $phone->extra);
    }

    private function address(Address $address): \stdClass
    {
        return $this->object([
            'components' => $this->list($address->components, $this->addressComponent(...)),
            'isOrdered' => $address->isOrdered ?: null,
            'countryCode' => $address->countryCode,
            'coordinates' => $address->coordinates,
            'timeZone' => $address->timeZone,
            'contexts' => $this->set($address->contexts),
            'full' => $address->full,
            'defaultSeparator' => $address->defaultSeparator,
            'pref' => $address->pref,
            'phoneticScript' => $address->phoneticScript,
            'phoneticSystem' => $address->phoneticSystem,
            'vCardName' => $address->vCardName,
            'vCardParams' => $this->vCardParams($address->vCardParams),
        ], $address->extra);
    }

    private function addressComponent(AddressComponent $component): \stdClass
    {
        return $this->object([
            'kind' => $component->kind,
            'value' => $component->value,
            'phonetic' => $component->phonetic,
            'vCardName' => $component->vCardName,
            'vCardParams' => $this->vCardParams($component->vCardParams),
        ], $component->extra);
    }

    private function onlineService(OnlineService $service): \stdClass
    {
        return $this->object([
            'service' => $service->service,
            'uri' => $service->uri,
            'user' => $service->user,
            'contexts' => $this->set($service->contexts),
            'pref' => $service->pref,
            'label' => $service->label,
            'vCardName' => $service->vCardName,
            'vCardParams' => $this->vCardParams($service->vCardParams),
        ], $service->extra);
    }

    private function link(Link $link): \stdClass
    {
        return $this->object([
            'kind' => $link->kind,
            'uri' => $link->uri,
            'mediaType' => $link->mediaType,
            'contexts' => $this->set($link->contexts),
            'pref' => $link->pref,
            'label' => $link->label,
            'vCardName' => $link->vCardName,
            'vCardParams' => $this->vCardParams($link->vCardParams),
        ], $link->extra);
    }

    private function anniversary(Anniversary $anniversary): \stdClass
    {
        $date = $anniversary->date;

        return $this->object([
            'kind' => $anniversary->kind,
            'date' => $date instanceof Timestamp
                // A Timestamp is not the default type of date: its @type is mandatory.
                ? $this->object(['@type' => 'Timestamp', 'utc' => $this->dateTime($date->utc), 'vCardName' => $date->vCardName, 'vCardParams' => $this->vCardParams($date->vCardParams)], $date->extra)
                : $this->object(['year' => $date->year, 'month' => $date->month, 'day' => $date->day, 'calendarScale' => $date->calendarScale, 'vCardName' => $date->vCardName, 'vCardParams' => $this->vCardParams($date->vCardParams)], $date->extra),
            'place' => $anniversary->place instanceof Address ? $this->address($anniversary->place) : null,
            'vCardName' => $anniversary->vCardName,
            'vCardParams' => $this->vCardParams($anniversary->vCardParams),
        ], $anniversary->extra);
    }

    /**
     * A Resource (RFC 9553, section 1.4.4), or a SchedulingAddress, which has a subset of its properties.
     */
    private function resource(Media|CryptoKey|Directory|Calendar|SchedulingAddress $resource): \stdClass
    {
        return $this->object([
            'kind' => $resource instanceof SchedulingAddress ? null : $resource->kind,
            'uri' => $resource->uri,
            'mediaType' => $resource instanceof SchedulingAddress ? null : $resource->mediaType,
            'contexts' => $this->set($resource->contexts),
            'pref' => $resource->pref,
            'label' => $resource->label,
            'listAs' => $resource instanceof Directory ? $resource->listAs : null,
            'vCardName' => $resource->vCardName,
            'vCardParams' => $this->vCardParams($resource->vCardParams),
        ], $resource->extra);
    }

    private function note(Note $note): \stdClass
    {
        return $this->object([
            'note' => $note->note,
            'created' => $this->dateTime($note->created),
            'author' => $note->author instanceof Author ? $this->author($note->author) : null,
            'vCardName' => $note->vCardName,
            'vCardParams' => $this->vCardParams($note->vCardParams),
        ], $note->extra);
    }

    private function author(Author $author): \stdClass
    {
        return $this->object([
            'name' => $author->name,
            'uri' => $author->uri,
            'vCardName' => $author->vCardName,
            'vCardParams' => $this->vCardParams($author->vCardParams),
        ], $author->extra);
    }

    /**
     * Skips null values, so that unset properties are left out.
     *
     * @param array<array-key, mixed> $properties
     * @param array<array-key, mixed> $extra
     */
    private function object(array $properties, array $extra = []): \stdClass
    {
        $object = new \stdClass();
        foreach ($properties + $extra as $name => $value) {
            if (null !== $value) {
                $object->{$name} = $value;
            }
        }

        return $object;
    }

    /**
     * @template T of object
     *
     * @param array<array-key, T>    $map
     * @param callable(T): \stdClass $normalize
     */
    private function map(array $map, callable $normalize): ?\stdClass
    {
        if ([] === $map) {
            return null;
        }

        // An object, even with numeric keys, which PHP would otherwise encode as an array.
        $object = new \stdClass();
        foreach ($map as $id => $value) {
            $object->{$id} = $normalize($value);
        }

        return $object;
    }

    /**
     * @template T of object
     *
     * @param list<T>                $list
     * @param callable(T): \stdClass $normalize
     *
     * @return list<\stdClass>|null
     */
    private function list(array $list, callable $normalize): ?array
    {
        return [] === $list ? null : array_map($normalize, $list);
    }

    /**
     * @param list<string> $set
     */
    private function set(array $set): ?\stdClass
    {
        if ([] === $set) {
            return null;
        }

        $object = new \stdClass();
        foreach ($set as $key) {
            $object->{$key} = true;
        }

        return $object;
    }

    private function dateTime(?\DateTimeImmutable $dateTime): ?string
    {
        return $dateTime instanceof \DateTimeImmutable ? Syntax::formatUtcDateTime($dateTime) : null;
    }

    /**
     * @param array<array-key, string|list<string>> $parameters
     */
    private function vCardParams(array $parameters): ?\stdClass
    {
        return [] === $parameters ? null : (object) $parameters;
    }

    /**
     * A jCard property: [name, parameters, type, value, ...] (RFC 7095, section 3.3).
     *
     * @return list<mixed>
     */
    private function vCardProperty(VCardProperty $property): array
    {
        return [$property->name, (object) $property->parameters, $property->type, ...$property->values];
    }
}
