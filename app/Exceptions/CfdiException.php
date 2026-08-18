<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class CfdiException extends RuntimeException
{
    public static function invalidArgument(string $name): self
    {
        return new self(sprintf('El argumento %s no es válido.', $name));
    }

    public static function invalidOption(string $name): self
    {
        return new self(sprintf('La opción %s no es válida.', $name));
    }

    public static function invalidStorageConfiguration(): self
    {
        return new self('La configuración de almacenamiento CFDI no es válida.');
    }

    public static function xmlFileNotFound(string $path): self
    {
        return new self(sprintf('No existe el archivo XML: %s', $path));
    }
}
