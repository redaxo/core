<?php

namespace Redaxo\Core\Database;

use Redaxo\Core\Exception\InvalidArgumentException;

use function sprintf;

/**
 * Class to represent sql indexes.
 */
final readonly class Index
{
    public const string INDEX = 'INDEX';
    public const string UNIQUE = 'UNIQUE';
    public const string FULLTEXT = 'FULLTEXT';
    /** Vector index (MariaDB 11.7+), requires a `VECTOR(n)` column and allows only one index per table. */
    public const string VECTOR = 'VECTOR';

    /** @var array<string, string> */
    public array $options;

    /**
     * @param list<string> $columns
     * @param self::INDEX|self::UNIQUE|self::FULLTEXT|self::VECTOR $type
     * @param array<string, string|int> $options Engine-defined attributes, only supported for vector indexes,
     *     e.g. `['DISTANCE' => 'cosine', 'M' => 8]`
     *
     * @throws InvalidArgumentException
     */
    public function __construct(
        public string $name,
        public array $columns,
        public string $type = self::INDEX,
        array $options = [],
    ) {
        $this->options = self::normalizeOptions($options);

        if ($this->options && self::VECTOR !== $type) {
            throw new InvalidArgumentException(sprintf('Index options are only supported for vector indexes, but the index type is "%s".', $type));
        }
    }

    public function withName(string $name): self
    {
        return new self($name, $this->columns, $this->type, $this->options);
    }

    public function equals(self $index): bool
    {
        return
            $this->name === $index->name
            && $this->type === $index->type
            && $this->columns === $index->columns
            && $this->options === $index->options;
    }

    /**
     * The server stores keys and values as written, so both are normalized to allow a reliable comparison.
     *
     * @psalm-taint-escape sql
     *
     * @param array<string, string|int> $options
     *
     * @throws InvalidArgumentException
     * @return array<string, string>
     */
    private static function normalizeOptions(array $options): array
    {
        $normalized = [];
        foreach ($options as $key => $value) {
            $value = (string) $value;

            if (!preg_match('/^\w+$/D', $key) || !preg_match('/^[\w.-]+$/D', $value)) {
                throw new InvalidArgumentException(sprintf('Invalid index option "%s=%s".', $key, $value));
            }

            $normalized[strtoupper($key)] = strtolower($value);
        }

        ksort($normalized);

        return $normalized;
    }
}
