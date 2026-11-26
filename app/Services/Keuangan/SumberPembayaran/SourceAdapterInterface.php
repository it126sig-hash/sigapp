<?php

namespace App\Services\Keuangan\SumberPembayaran;

interface SourceAdapterInterface
{
    public function getSourceType(): string;

    public function getDepartmentCode(): string;

    public function getDepartmentLabel(): string;

    public function fetchList(array $filters = []): array;

    public function findOne(int $sourceId): ?array;

    public function findMany(array $sourceIds): array;
}
