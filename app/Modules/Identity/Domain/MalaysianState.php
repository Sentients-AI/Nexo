<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain;

enum MalaysianState: string
{
    case Johor = 'johor';
    case Kedah = 'kedah';
    case Kelantan = 'kelantan';
    case KualaLumpur = 'kuala_lumpur';
    case Labuan = 'labuan';
    case Melaka = 'melaka';
    case NegeriSembilan = 'negeri_sembilan';
    case Pahang = 'pahang';
    case Perak = 'perak';
    case Perlis = 'perlis';
    case PulauPinang = 'pulau_pinang';
    case Putrajaya = 'putrajaya';
    case Sabah = 'sabah';
    case Sarawak = 'sarawak';
    case Selangor = 'selangor';
    case Terengganu = 'terengganu';

    public function zoneCode(): string
    {
        return match ($this) {
            self::Sabah, self::Sarawak, self::Labuan => 'east_malaysia',
            default => 'peninsular',
        };
    }
}
