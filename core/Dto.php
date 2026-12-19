<?php

declare(strict_types=1);

namespace core;

use ReflectionClass;
use ReflectionNamedType;

/**
 * AvnoraPHP Framework Core - Typed Request DTO
 * Validates incoming request data and hydrates typed properties automatically.
 */
abstract class Dto
{
    public static function rules(): array
    {
        return [];
    }

    public static function fromRequest(?Request $request = null): static
    {
        $request ??= Application::$app->request;
        $rules = static::rules();
        $data = !empty($rules) ? $request->validate($rules) : $request->getBody();
        return static::fromArray($data);
    }

    public static function fromArray(array $data): static
    {
        $ref = new ReflectionClass(static::class);
        $instance = $ref->newInstanceWithoutConstructor();

        foreach ($ref->getProperties() as $prop) {
            $name = $prop->getName();
            if (!array_key_exists($name, $data)) {
                continue;
            }
            $val = $data[$name];
            $type = $prop->getType();
            if ($type instanceof ReflectionNamedType && $val !== null) {
                $val = match ($type->getName()) {
                    'int' => (int)$val,
                    'float' => (float)$val,
                    'bool' => filter_var($val, FILTER_VALIDATE_BOOL),
                    'string' => (string)$val,
                    'array' => (array)$val,
                    default => $val,
                };
            }
            $prop->setValue($instance, $val);
        }

        return $instance;
    }
}
