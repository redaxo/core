<?php

namespace Redaxo\Core\Form\Field;

use Attribute;
use Override;
use Redaxo\Core\Content\Link;
use Redaxo\Core\Form\Action\FieldAction;
use Redaxo\Core\Form\Action\FieldActions;
use Redaxo\Core\Form\BoundField;
use Redaxo\Core\Form\InvalidValueException;
use Redaxo\Core\Form\ValueType;
use Redaxo\Core\Form\Widget\Input;
use Redaxo\Core\Form\Widget\InputMode;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\View\Renderable;

use function array_key_first;
use function array_unique;
use function array_values;
use function count;
use function filter_var;
use function implode;
use function in_array;
use function is_string;
use function parse_url;
use function strtolower;

use const FILTER_VALIDATE_URL;
use const PHP_URL_SCHEME;

/**
 * Absolute URL input.
 *
 * Only the given schemes are accepted, by default `http` and `https`: a URL with e.g. `javascript:` must never be
 * accepted, as such values typically end up in links. The schemes of the `actions` are accepted as well, so a field
 * combining internal and external links reads
 *
 * ```php
 * #[Url(
 *     'Link',
 *     schemes: ['https', 'http', 'mailto', 'tel'],
 *     actions: [new PickArticle(), new PickMedia(types: ['pdf']), new Clear()],
 *     toggle: true,
 * )]
 * public ?string $link = null;
 * ```
 *
 * The property holds the raw value (`redaxo://5#top`, `media://file.pdf`, `https://…`); resolving it into a URL is up
 * to the output, {@see Link} splits it into its parts.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
class Url extends Text
{
    /**
     * @param int<1, 65535>|null $maxLength
     * @param non-empty-list<lowercase-string> $schemes
     * @param list<FieldAction> $actions
     */
    public function __construct(
        string|Renderable $label,
        string|Renderable|null $note = null,
        bool $required = false,
        ?string $key = null,
        ?int $maxLength = null,
        public readonly array $schemes = ['http', 'https'],
        array $actions = [],
        /**
         * Whether a switch above the input chooses the kind of link, e.g. "Article | Address | E-mail": one option per
         * action with schemes (see {@see FieldAction::modeLabel()}), one for the web addresses and one each for
         * `mailto` and `tel` if allowed. It starts on the kind of the current value.
         */
        public readonly bool $toggle = false,
    ) {
        parent::__construct($label, $note, $required, $key, $maxLength, $actions);
    }

    #[Override]
    public function widget(BoundField $field): Input
    {
        $input = parent::widget($field);

        if (!$this->toggle) {
            return $input;
        }

        $modes = [];
        $modeOfScheme = [];
        foreach ($this->actions as $action) {
            $label = $action->modeLabel();
            $schemes = $action->schemes();
            if (null === $label || !$schemes || isset($modes[$schemes[0]])) {
                continue;
            }
            $modes[$schemes[0]] = new InputMode($schemes[0], Translatable::text($label), editable: false);
            foreach ($schemes as $scheme) {
                $modeOfScheme[$scheme] ??= $schemes[0];
            }
        }

        foreach ($this->schemes as $scheme) {
            if (isset($modeOfScheme[$scheme])) {
                continue;
            }
            $mode = match ($scheme) {
                'mailto' => new InputMode('mailto', I18n::rawMsg('form_link_email'), prefix: 'mailto:'),
                'tel' => new InputMode('tel', I18n::rawMsg('form_link_phone'), prefix: 'tel:'),
                default => new InputMode('url', I18n::rawMsg('form_link_url')),
            };
            $modes[$mode->key] ??= $mode;
            $modeOfScheme[$scheme] = $mode->key;
        }

        if (count($modes) < 2) {
            return $input;
        }

        $scheme = parse_url($input->value ?? '', PHP_URL_SCHEME);
        $input->modes = array_values($modes);
        $input->mode = (is_string($scheme) ? $modeOfScheme[strtolower($scheme)] ?? null : null) ?? array_key_first($modes);

        return $input;
    }

    #[Override]
    public function fromRaw(string|array|null $raw, ValueType $type): ?string
    {
        $value = parent::fromRaw($raw, $type);

        if (null === $value || '' === $value) {
            return $value;
        }

        $schemes = array_values(array_unique([...$this->schemes, ...FieldActions::schemes($this->actions)]));
        $scheme = parse_url($value, PHP_URL_SCHEME);
        $scheme = is_string($scheme) ? strtolower($scheme) : null;
        if (null === $scheme || !in_array($scheme, $schemes, true)) {
            throw new InvalidValueException(new Translatable('form_invalid_url', implode(', ', $schemes)));
        }

        // values of the actions (`redaxo://5`) are already validated by them
        if (in_array($scheme, FieldActions::schemes($this->actions), true)) {
            return $value;
        }

        // schemes without host, which the URL filter does not accept
        if (in_array($scheme, ['redaxo', 'media', 'mailto', 'tel'], true)) {
            return Link::parse($value)->value ?? throw new InvalidValueException(new Translatable('form_invalid_url', implode(', ', $schemes)));
        }

        if (false === filter_var($value, FILTER_VALIDATE_URL)) {
            throw new InvalidValueException(new Translatable('form_invalid_url', implode(', ', $schemes)));
        }

        return $value;
    }

    #[Override]
    protected function inputType(): string
    {
        return 'url';
    }
}
