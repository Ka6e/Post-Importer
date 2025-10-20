<?php

namespace App\Service\Interface;

interface IApiClient
{
    public function fetchByPages(array $pages): array;
    public function fetchByIds(array $ids): array;
}
