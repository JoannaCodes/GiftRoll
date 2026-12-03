<?php

namespace App;

enum RevealStyle: string
{
    case Envelope = 'envelope';
    case GiftFlip = 'gift-flip';
    case SlotMachine = 'slot-machine';
    case ScratchOff = 'scratch-off';

    public function label(): string
    {
        return match ($this) {
            self::Envelope => 'Envelope',
            self::GiftFlip => 'Gift flip',
            self::SlotMachine => 'Slot machine',
            self::ScratchOff => 'Scratch-off',
        };
    }
}
