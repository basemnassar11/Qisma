<?php

namespace App\Enums;

enum SplitMode: string
{
    case Default = 'default';
    case Subset = 'subset';
    case Custom = 'custom';
}
