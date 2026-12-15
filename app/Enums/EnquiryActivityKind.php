<?php

namespace App\Enums;

enum EnquiryActivityKind: string
{
    case Note = 'note';
    case Reply = 'reply';
    case Change = 'change';
}
