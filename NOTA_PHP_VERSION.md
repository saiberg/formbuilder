# Nota sobre Compatibilidad de PHP

## ⚠️ IMPORTANTE: Operador Null Coalescing (??)

**El operador `??` (null coalescing) NO está disponible en esta versión de PHP.**

Este operador fue introducido en **PHP 7.0**. Si estás usando una versión anterior (PHP 5.x), debes usar la sintaxis alternativa.

### Sintaxis NO compatible (PHP 7.0+):
```php
$valor = $data['campo'] ?? null;
$valor = $data['campo'] ?? $default;
```

### Sintaxis compatible (PHP 5.x+):
```php
$valor = isset($data['campo']) ? $data['campo'] : null;
$valor = isset($data['campo']) ? $data['campo'] : $default;
```

## Archivos que han sido corregidos:

- ✅ `api/models/Cliente.php` - Todos los usos de `??` han sido reemplazados

## Si encuentras más usos de `??`:

Por favor, reemplázalos con la sintaxis `isset()` antes mencionada para mantener la compatibilidad con versiones anteriores de PHP.

