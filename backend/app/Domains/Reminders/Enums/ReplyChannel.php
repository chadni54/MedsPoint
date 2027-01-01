<?php

namespace App\Domains\Reminders\Enums;

enum ReplyChannel: string
{
    case Phone = 'phone';
    case Email = 'email';
    case InPerson = 'in_person';
}
