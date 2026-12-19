<?php

namespace core;

/**
 * AvnoraPHP Framework Core - Request Object
 * ---
 * WARNING: DO NOT MODIFY THIS FILE.
 * Standardizes incoming HTTP data and URL parameters.
 * ---
 */
class Request
{
    private array $routeParams = [];

    public function getPath()
    {
        $path = $_SERVER['REQUEST_URI'] ?? '/';
        $position = strpos($path, '?');
        if ($position === false) {
            return $path;
        }
        return substr($path, 0, $position);
    }

    public function getMethod()
    {
        return strtolower($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public function isGet() { return $this->getMethod() === 'get'; }
    public function isPost() { return $this->getMethod() === 'post'; }
    public function isPut() { return $this->getMethod() === 'put'; }
    public function isDelete() { return $this->getMethod() === 'delete'; }

    public function isAjax()
    {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';
    }

    public function isJson()
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        return strpos($contentType, 'application/json') !== false;
    }

    public function header(string $key, $default = null)
    {
        $header = 'HTTP_' . strtoupper(str_replace('-', '_', $key));
        return $_SERVER[$header] ?? $default;
    }

    public function ip()
    {
        return $_SERVER['REMOTE_ADDR'] ?? null;
    }

    public function getBody()
    {
        if ($this->isJson()) {
            $input = file_get_contents('php://input');
            return json_decode($input, true) ?? [];
        }

        $body = [];
        if ($this->isGet()) {
            foreach ($_GET as $key => $value) {
                $body[$key] = filter_input(INPUT_GET, $key, FILTER_SANITIZE_SPECIAL_CHARS);
            }
        }
        
        // Handle all input methods for non-JSON data
        $inputData = [];
        if ($this->isPost()) {
            $inputData = $_POST;
        } else {
            // For PUT/DELETE from standard form-urlencoded
            parse_str(file_get_contents('php://input'), $inputData);
        }

        foreach ($inputData as $key => $value) {
            $body[$key] = is_array($value) ? $value : filter_var($value, FILTER_SANITIZE_SPECIAL_CHARS);
        }
        
        return $body;
    }

    public function setRouteParams($params)
    {
        $this->routeParams = $params;
        return $this;
    }

    public function getRouteParams()
    {
        return $this->routeParams;
    }

    public function getParam($key)
    {
        return $this->routeParams[$key] ?? null;
    }

    public function input(string $key, $default = null)
    {
        $body = $this->getBody();
        return $body[$key] ?? $default;
    }

    public function only(array $keys): array
    {
        $body = $this->getBody();
        $result = [];
        foreach ($keys as $key) {
            if (array_key_exists($key, $body)) {
                $result[$key] = $body[$key];
            }
        }
        return $result;
    }

    /**
     * Validate request input against a set of rules.
     * Supported rules: required, email, min:N, max:N, numeric, integer, string, in:a,b, confirmed, regex:pattern, unique:table,column
     *
     * @throws ValidationException
     */
    public function validate(array $rules): array
    {
        $data = $this->getBody();
        $errors = [];

        foreach ($rules as $field => $ruleSet) {
            $ruleList = is_array($ruleSet) ? $ruleSet : explode('|', (string)$ruleSet);
            $value = $data[$field] ?? null;
            $isEmpty = $value === null || $value === '' || $value === [];

            if (!in_array('required', $ruleList, true) && $isEmpty) {
                continue;
            }

            foreach ($ruleList as $rule) {
                [$ruleName, $param] = array_pad(explode(':', (string)$rule, 2), 2, null);

                switch ($ruleName) {
                    case 'required':
                        if ($isEmpty) {
                            $errors[$field][] = "The $field field is required.";
                        }
                        break;

                    case 'email':
                        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                            $errors[$field][] = "The $field must be a valid email address.";
                        }
                        break;

                    case 'numeric':
                        if (!is_numeric($value)) {
                            $errors[$field][] = "The $field must be a number.";
                        }
                        break;

                    case 'integer':
                        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                            $errors[$field][] = "The $field must be an integer.";
                        }
                        break;

                    case 'string':
                        if (!is_string($value)) {
                            $errors[$field][] = "The $field must be a string.";
                        }
                        break;

                    case 'min':
                        $min = (int)$param;
                        if (is_string($value) && mb_strlen($value) < $min) {
                            $errors[$field][] = "The $field must be at least $min characters.";
                        } elseif (is_numeric($value) && !is_string($value) && $value < $min) {
                            $errors[$field][] = "The $field must be at least $min.";
                        }
                        break;

                    case 'max':
                        $max = (int)$param;
                        if (is_string($value) && mb_strlen($value) > $max) {
                            $errors[$field][] = "The $field may not be greater than $max characters.";
                        } elseif (is_numeric($value) && !is_string($value) && $value > $max) {
                            $errors[$field][] = "The $field may not be greater than $max.";
                        }
                        break;

                    case 'in':
                        $allowed = explode(',', (string)$param);
                        if (!in_array((string)$value, $allowed, true)) {
                            $errors[$field][] = "The selected $field is invalid.";
                        }
                        break;

                    case 'confirmed':
                        $confirmValue = $data["{$field}_confirmation"] ?? null;
                        if ($value !== $confirmValue) {
                            $errors[$field][] = "The $field confirmation does not match.";
                        }
                        break;

                    case 'regex':
                        if (!preg_match((string)$param, (string)$value)) {
                            $errors[$field][] = "The $field format is invalid.";
                        }
                        break;

                    case 'unique':
                        if ($param) {
                            [$table, $column] = array_pad(explode(',', $param, 2), 2, $field);
                            if (Application::$app->db->table($table)->where($column, $value)->exists()) {
                                $errors[$field][] = "The $field has already been taken.";
                            }
                        }
                        break;
                }
            }
        }

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        return $this->only(array_keys($rules));
    }
}
