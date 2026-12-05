<?php

namespace Controllers\API;

class Base
{
    protected array $input = [];

    public function __construct()
    {
        \System\Auth::authApi();
        $this->input = $this->getInput();
    }

    protected function getInput(): array
    {
        $input = [];
        $raw = file_get_contents('php://input');

        if (is_string($raw) && trim($raw) !== '') {
            $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
            $json = json_decode($raw, true);
            if (is_array($json)) {
                $input = $json;
            }
        }

        if (!empty($_GET)) {
            $input = array_merge($input, $_GET);
        }

        if (!empty($_POST)) {
            $input = array_merge($input, $_POST);
        }

        return $input;
    }

    protected function requireCanGetList(): void
    {
        if (empty(\System\Auth::$auth_api['can_get_list'])) {
            \System\Response::showJSONError('api key has no list access', 403);
        }
    }

    protected function ok(array $data = []): void
    {
        \System\Response::okJSON($data);
    }
}
