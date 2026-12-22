<?php

namespace Redaxo\Core\MediaPool;

use Redaxo\Core\Translation\Translatable;

/**
 * The coarse kind of a medium, derived from its MIME type.
 *
 * @internal
 */
enum MediaKind: string
{
    case Image = 'image';
    case Video = 'video';
    case Audio = 'audio';
    /** Everything that is neither image, video nor audio. */
    case Document = 'document';

    public function label(): Translatable
    {
        return new Translatable('pool_kind_' . $this->value);
    }

    /**
     * The SQL condition matching the media of this kind.
     *
     * @param non-empty-string $column the column holding the MIME type
     */
    public function sqlCondition(string $column): string
    {
        if (self::Document !== $this) {
            return '(' . $column . ' LIKE "' . $this->value . '/%")';
        }

        $others = [];
        foreach (self::cases() as $kind) {
            if (self::Document !== $kind) {
                $others[] = $column . ' NOT LIKE "' . $kind->value . '/%"';
            }
        }

        return '(' . $column . ' IS NULL OR (' . implode(' AND ', $others) . '))';
    }
}
