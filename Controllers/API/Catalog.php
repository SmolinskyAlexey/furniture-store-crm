<?php

namespace Controllers\API;

class Catalog extends Base
{
    public function search(): void
    {
        $this->requireCanGetList();
        $this->ok(\Services\Api\CatalogService::search($this->input));
    }

    public function get(): void
    {
        $this->requireCanGetList();
        $id = (int)($_GET['id'] ?? $this->input['id'] ?? 0);
        if ($id <= 0) {
            \System\Response::showJSONError('empty product id', 400);
        }

        $this->ok(\Services\Api\CatalogService::get($id));
    }

    public function stockCheck(): void
    {
        $this->requireCanGetList();
        $this->ok(\Services\Api\CatalogService::stockCheck($this->input));
    }
}
