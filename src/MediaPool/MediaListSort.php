<?php

namespace Redaxo\Core\MediaPool;

use Redaxo\Core\Translation\Translatable;

/**
 * The sort orders offered for the media list.
 *
 * @internal
 */
enum MediaListSort: string
{
    case Updated = 'updated';
    case Created = 'created';
    case Title = 'title';
    case Filename = 'filename';
    case Size = 'size';

    public function label(): Translatable
    {
        return new Translatable('pool_sort_' . $this->value);
    }

    /**
     * The order for {@see MediaHandler::getList()}.
     *
     * @return list<array{string, 'ASC'|'DESC'}>
     */
    public function orderBy(): array
    {
        return match ($this) {
            self::Updated => [['updatedate', 'DESC']],
            self::Created => [['createdate', 'DESC']],
            // media without a title in the current language are listed by their file name
            self::Title => [['title', 'ASC'], ['filename', 'ASC']],
            self::Filename => [['filename', 'ASC']],
            self::Size => [['filesize', 'DESC']],
        };
    }
}
