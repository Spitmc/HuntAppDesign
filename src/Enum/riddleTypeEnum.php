<?php

declare(strict_types=1);

namespace App\Enum;

enum riddleTypeEnum: string
{
    case RIDDLE_TYPE_TEXT = 'RIDDLE_TYPE_TEXT';
    case RIDDLE_TYPE_MCQ = 'RIDDLE_TYPE_MCQ';
    case RIDDLE_TYPE_QR = 'RIDDLE_TYPE_QR';
    case RIDDLE_TYPE_GPS = 'RIDDLE_TYPE_GPS';
}
