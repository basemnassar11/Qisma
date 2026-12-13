<?php

namespace App\Enums;

enum BillCategory: string
{
    case Electricity = 'electricity';
    case Water = 'water';
    case Internet = 'internet';
    case Groceries = 'groceries';
    case Maintenance = 'maintenance';
    case Other = 'other';
}
