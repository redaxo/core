<?php

namespace Redaxo\Core\Form\Storage;

use Redaxo\Core\Config;
use Redaxo\Core\Exception\LogicException;
use Redaxo\Core\Form\Form;
use Redaxo\Core\Form\FormSchema;
use Redaxo\Core\Form\InvalidValueException;

use function is_string;
use function sprintf;

/**
 * Loads and saves the field properties of a data object from/to a {@see Config} namespace.
 *
 * Each field is stored under its key. Stored values that are missing or no longer fit the property type are
 * skipped on load, so the property keeps its default.
 *
 * Values fixed in code via {@see Config::fix()} are loaded like stored ones, but never saved; pass
 * {@see self::fixedProperties()} as `disabled` to the {@see Form}, so they are shown read-only.
 */
final readonly class ConfigStorage
{
    public function __construct(
        public string $namespace,
    ) {}

    public function load(object $data): void
    {
        foreach (FormSchema::of($data::class)->fields as $definition) {
            if (!Config::has($this->namespace, $definition->key)) {
                continue;
            }

            try {
                $value = $definition->field->decode(Config::get($this->namespace, $definition->key), $definition->type);
            } catch (InvalidValueException $e) {
                if (Config::isFixed($this->namespace, $definition->key)) {
                    throw new LogicException(sprintf('Config "%s.%s" is fixed in code with a value that does not fit the field.', $this->namespace, $definition->key), previous: $e);
                }

                continue;
            }

            $definition->setValue($data, $value);
        }
    }

    /**
     * Names of the properties whose values are fixed in code via {@see Config::fix()}.
     *
     * @param object|class-string $data
     * @return list<string>
     */
    public function fixedProperties(object|string $data): array
    {
        $properties = [];
        foreach (FormSchema::of(is_string($data) ? $data : $data::class)->fields as $property => $definition) {
            if (Config::isFixed($this->namespace, $definition->key)) {
                $properties[] = $property;
            }
        }

        return $properties;
    }

    public function save(object $data): void
    {
        foreach (FormSchema::of($data::class)->fields as $definition) {
            if ($definition->isInitialized($data) && !Config::isFixed($this->namespace, $definition->key)) {
                Config::set($this->namespace, $definition->key, $definition->field->encode($definition->getValue($data)));
            }
        }
    }
}
