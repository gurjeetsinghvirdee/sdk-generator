<?php

namespace Appwrite\SDK\Language;

use Appwrite\SDK\Language;
use Twig\TwigFilter;

class D extends Language
{
    /**
     * @return string
     */
    public function getName(): string
    {
        return 'D';
    }

    /**
     * @return array
     */
    public function getKeywords(): array
    {
        return [
            'abstract', 'alias', 'align', 'asm', 'assert', 'auto', 'body',
            'bool', 'break', 'byte', 'case', 'cast', 'catch', 'cdouble', 'cent',
            'cfloat', 'char', 'class', 'const', 'continue', 'debug', 'default',
            'delegate', 'delete', 'deprecated', 'do', 'double', 'elif', 'else',
            'enum', 'export', 'extern', 'false', 'final', 'finally', 'float',
            'for', 'foreach', 'foreach_reverse', 'goto', 'idouble', 'if',
            'ifloat', 'immutable', 'import', 'in', 'inout', 'int', 'interface',
            'invariant', 'ireal', 'is', 'lazy', 'long', 'macro', 'mixin', 'module',
            'namespace', 'new', 'nothrow', 'null', 'out', 'override', 'package',
            'pragma', 'private', 'protected', 'public', 'pure', 'real', 'ref',
            'return', 'scope', 'shared', 'short', 'static', 'struct', 'super',
            'switch', 'synchronized', 'template', 'this', 'throw', 'true', 'try',
            'typeid', 'typeof', 'ubyte', 'ucent', 'uint', 'ulong', 'unittest',
            'ushort', 'version', 'void', 'volatile', 'wchar', 'while', 'with',
            'yield'
        ];
    }

    /**
     * @return array
     */
    public function getFiles(): array
    {
        return [
            [
                'scope' => 'default',
                'destination' => 'dub.json',
                'template' => 'd/dub.json.twig',
            ],
            [
                'scope' => 'default',
                'destination' => 'README.md',
                'template' => 'd/README.md.twig',
            ],
            [
                'scope' => 'default',
                'destination' => 'CHANGELOG.md',
                'template' => 'd/CHANGELOG.md.twig',
            ],
            [
                'scope' => 'default',
                'destination' => 'LICENSE',
                'template' => 'd/LICENSE.twig',
            ],
            [
                'scope' => 'default',
                'destination' => 'appwrite/appwrite.d',
                'template' => 'd/appwrite.d.twig',
            ],
            [
                'scope' => 'default',
                'destination' => 'client/client.d',
                'template' => 'd/client.d.twig',
            ],
            [
                'scope' => 'service',
                'destination' => '{{ service.name | caseLower }}/{{ service.name | caseDash }}.d',
                'template' => 'd/services/service.d.twig',
            ],
            [
                'scope' => 'method',
                'destination' => 'docs/examples/{{ service.name | caseLower }}/{{ method.name | caseDash }}.md',
                'template' => 'd/docs/example.md.twig',
            ],
            [
                'scope' => 'definition',
                'destination' => 'models/{{ definition.name | caseLower }}.d',
                'template' => 'd/models/model.d.twig',
            ],
        ];
    }

    /**
     * @param array $parameter
     * @param array $spec
     * @return string
     */
    public function getTypeName(array $parameter, array $spec = []): string
    {
        if (str_contains($parameter['description'] ?? '', 'Collection attributes') 
            || str_contains($parameter['description'] ?? '', 'List of attributes')) {
            return 'map[string]Variant';
        }

        if (isset($parameter['items'])) {
            $parameter['array'] = $parameter['items'];
        }

        return match ($parameter['type']) {
            self::TYPE_INTEGER => 'int',
            self::TYPE_NUMBER => 'float',
            self::TYPE_FILE => 'InputFile', 
            self::TYPE_STRING => 'string',
            self::TYPE_BOOLEAN => 'bool',
            self::TYPE_OBJECT => 'Variant',
            self::TYPE_ARRAY => (!empty(($parameter['array'] ?? [])['type']) && !is_array($parameter['array']['type']))
                ? $this->getTypeName($parameter['array']) . '[]'
                : 'Variant[]',
            default => $parameter['type'],
        };
    }

    /**
     * @param array $param
     * @return string
     */
    public function getParamDefault(array $param): string
    {
        $type = $param['type'] ?? '';
        $default = $param['default'] ?? null;
        $required = $param['required'] ?? false;

        if ($required) {
            return '';
        }

        if ($default === null) {
            return match ($type) {
                self::TYPE_NUMBER, self::TYPE_INTEGER => ' = 0',
                self::TYPE_BOOLEAN => ' = false',
                self::TYPE_STRING => ' = ""',
                self::TYPE_OBJECT => ' = null',
                self::TYPE_ARRAY => ' = []',
                default => '',
            };
        }

        return ' = ' . match ($type) {
            self::TYPE_NUMBER, self::TYPE_INTEGER => $default,
            self::TYPE_BOOLEAN => $default ? 'true' : 'false',
            self::TYPE_STRING => '"' . $default . '"',
            self::TYPE_OBJECT => 'null',
            self::TYPE_ARRAY => '[]', 
            default => '',
        };
    }

    /**
     * @param array $param
     * @return string
     */
    public function getParamExample(array $param): string
    {
        $type = $param['type'] ?? '';
        $example = $param['example'] ?? null;

        if ($example === null) {
            return match ($type) {
                self::TYPE_NUMBER, self::TYPE_INTEGER => '0',
                self::TYPE_BOOLEAN => 'false',
                self::TYPE_STRING => '""',
                self::TYPE_OBJECT => 'Variant.init',
                self::TYPE_ARRAY => '[]',
                self::TYPE_FILE => 'new InputFile("path/to/file.png", "file.png")',
                default => '',
            };
        }

        return match ($type) {
            self::TYPE_NUMBER, self::TYPE_INTEGER => (string)$example,
            self::TYPE_BOOLEAN => $example ? 'true' : 'false',
            self::TYPE_STRING => '"' . $example . '"',
            self::TYPE_OBJECT => 'Variant.init',
            self::TYPE_ARRAY => '[]', 
            self::TYPE_FILE => 'new InputFile("path/to/file.png", "file.png")',
            default => '',
        };
    }

    /**
     * @return array
     */
    public function getFilters(): array
    {
        return [
            new TwigFilter('ddocComment', function ($value, $indent = 0) {
                $value = trim($value);
                $lines = explode("\n", $value);
                $indentation = str_repeat(' ', $indent);
                foreach ($lines as &$line) {
                    $line = "/// " . wordwrap(trim($line), 75, "\n" . $indentation . "/// ");
                }
                return implode("\n" . $indentation, $lines);
            }, ['is_safe' => ['html']]),
            new TwigFilter('propertyType', function (array $property, array $spec, string $generic = 'Variant') {
                return $this->getPropertyType($property, $spec, $generic);
            }),
            new TwigFilter('returnType', function (array $method, array $spec, string $namespace, string $generic = 'Variant') {
                return $this->getReturnType($method, $spec, $namespace, $generic);
            }),
            new TwigFilter('caseEnumKey', function (string $value) {
                return strtoupper(preg_replace('/[^a-zA-Z0-9]+/', '_', $value));
            }),
        ];
    }

    protected function getPropertyType(array $property, array $spec, string $generic = 'Variant'): string
    {
        if (array_key_exists('sub_schema', $property)) {
            $type = $this->toPascalCase($property['sub_schema']);

            if ($property['type'] === 'array') {
                $type .= "[]";
            }
        } else {
            $type = $this->getTypeName($property);
        }

        return $type;
    }

    protected function getReturnType(array $method, array $spec, string $namespace, string $generic = 'Variant'): string
    {
        if ($method['type'] === 'webAuth') {
            return 'bool';
        }
        if ($method['type'] === 'location') {
            return 'ubyte[]';
        }

        if (!array_key_exists('responseModel', $method)
            || empty($method['responseModel'])
            || $method['responseModel'] === 'any') {
            return 'Variant';
        }

        $ret = ucfirst($method['responseModel']);

        return $namespace . '.' . $ret;
    }
}