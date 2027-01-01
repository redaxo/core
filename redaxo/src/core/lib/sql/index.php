<?php

/**
 * Class to represent sql indexes.
 *
 * @author gharlan
 *
 * @package redaxo\core\sql
 */
class rex_sql_index
{
    public const INDEX = 'INDEX';
    public const UNIQUE = 'UNIQUE';
    public const FULLTEXT = 'FULLTEXT';
    /** Vector index (MariaDB 11.7+), requires a `VECTOR(n)` column and allows only one index per table. */
    public const VECTOR = 'VECTOR';

    /** @var array<string, string> */
    private array $options;

    private bool $modified = false;

    /**
     * @param list<string> $columns
     * @param self::INDEX|self::UNIQUE|self::FULLTEXT|self::VECTOR $type
     * @param array<string, string|int> $options Engine-defined attributes, only supported for vector indexes,
     *     e.g. `['DISTANCE' => 'cosine', 'M' => 8]`
     *
     * @throws InvalidArgumentException
     */
    public function __construct(
        private string $name,
        private array $columns,
        private string $type = self::INDEX,
        array $options = [],
    ) {
        $this->options = self::normalizeOptions($options);
        self::assertOptionsSupported($type, $this->options);
    }

    /**
     * @param bool $modified
     *
     * @return $this
     */
    public function setModified($modified)
    {
        $this->modified = $modified;

        return $this;
    }

    /** @return bool */
    public function isModified()
    {
        return $this->modified;
    }

    /**
     * @param string $name
     *
     * @return $this
     */
    public function setName($name)
    {
        $this->name = $name;

        return $this->setModified(true);
    }

    /** @return string */
    public function getName()
    {
        return $this->name;
    }

    /**
     * @param self::INDEX|self::UNIQUE|self::FULLTEXT|self::VECTOR $type
     *
     * @throws InvalidArgumentException if the index has options, but the type does not support them
     * @return $this
     */
    public function setType($type)
    {
        self::assertOptionsSupported($type, $this->options);

        $this->type = $type;

        return $this->setModified(true);
    }

    /** @return self::INDEX|self::UNIQUE|self::FULLTEXT|self::VECTOR */
    public function getType()
    {
        return $this->type;
    }

    /**
     * @param list<string> $columns
     *
     * @return $this
     */
    public function setColumns(array $columns)
    {
        $this->columns = $columns;

        return $this->setModified(true);
    }

    /** @return list<string> */
    public function getColumns()
    {
        return $this->columns;
    }

    /**
     * @param array<string, string|int> $options Engine-defined attributes, see constructor
     *
     * @throws InvalidArgumentException
     * @return $this
     */
    public function setOptions(array $options)
    {
        $options = self::normalizeOptions($options);
        self::assertOptionsSupported($this->type, $options);

        $this->options = $options;

        return $this->setModified(true);
    }

    /** @return array<string, string> */
    public function getOptions()
    {
        return $this->options;
    }

    /** @return bool */
    public function equals(self $index)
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

    /** @param array<string, string> $options */
    private static function assertOptionsSupported(string $type, array $options): void
    {
        if ($options && self::VECTOR !== $type) {
            throw new InvalidArgumentException(sprintf('Index options are only supported for vector indexes, but the index type is "%s".', $type));
        }
    }
}
