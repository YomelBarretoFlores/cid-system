<?php

declare(strict_types=1);

namespace App\Modules\Academico\Enums;

enum RegimenDePrograma: string
{
    case Regular = 'regular';
    case Acelerado = 'acelerado';
    case Ambos = 'ambos';
    case Nivel = 'nivel';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Regular => 'Solo regular',
            self::Acelerado => 'Solo acelerado',
            self::Ambos => 'Regular y acelerado',
            self::Nivel => 'Nivel completo',
        };
    }

    public function admiteGrupo(bool $esAcelerado): bool
    {
        return match ($this) {
            self::Regular => ! $esAcelerado,
            self::Acelerado, self::Nivel => $esAcelerado,
            self::Ambos => true,
        };
    }

    // One group covers every cycle of the level with a single acta.
    public function cubreNivel(): bool
    {
        return $this === self::Nivel;
    }

    public function admiteEsquema(RegimenDeEsquema $regimen): bool
    {
        return $this->cubreNivel() ? $regimen === RegimenDeEsquema::Nivel : $regimen !== RegimenDeEsquema::Nivel && $this->admiteGrupo($regimen->esAcelerado());
    }

    /**
     * @return array<string, string>
     */
    public static function opciones(): array
    {
        return array_column(array_map(fn (self $regimen): array => [$regimen->value, $regimen->etiqueta()], self::cases()), 1, 0);
    }
}
