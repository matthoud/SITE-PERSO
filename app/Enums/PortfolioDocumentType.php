<?php

namespace App\Enums;

/**
 * Type de document du portfolio.
 */
enum PortfolioDocumentType: string
{
    use HasLabel;

    case Cv = 'cv';
    case Certificate = 'certificate';
    case Professional = 'professional';
    case Presentation = 'presentation';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Cv => 'CV',
            self::Certificate => 'Attestation',
            self::Professional => 'Document professionnel',
            self::Presentation => 'Présentation',
            self::Other => 'Autre',
        };
    }
}
