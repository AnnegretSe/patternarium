<?php

namespace App\Enums;

/**
 * State of the automatically generated tile image. A pattern without any PDF has no status.
 */
enum ThumbnailStatus: string
{
    case Pending = 'pending';
    case Ready = 'ready';
    case Failed = 'failed';
}
