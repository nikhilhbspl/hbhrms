<?php

namespace App\Support;

final class CompanyContext
{
    private ?int $tenantId = null;

    private ?int $companyId = null;

    private bool $superAdmin = false;

    /** @var list<int> */
    private array $accessibleCompanyIds = [];

    private ?int $permissionTeamId = null;

    /**
     * @param  list<int>  $accessibleCompanyIds
     */
    public function set(
        ?int $tenantId,
        ?int $companyId,
        bool $superAdmin = false,
        array $accessibleCompanyIds = [],
        ?int $permissionTeamId = null,
    ): void {
        $this->tenantId = $tenantId;
        $this->companyId = $companyId;
        $this->superAdmin = $superAdmin;
        $this->accessibleCompanyIds = array_values(array_unique(array_map('intval', $accessibleCompanyIds)));
        $this->permissionTeamId = $permissionTeamId ?? $companyId;
    }

    public function tenantId(): ?int
    {
        return $this->tenantId;
    }

    public function companyId(): ?int
    {
        return $this->companyId;
    }

    public function isSuperAdmin(): bool
    {
        return $this->superAdmin;
    }

    /**
     * @return list<int>
     */
    public function accessibleCompanyIds(): array
    {
        return $this->accessibleCompanyIds;
    }

    public function permissionTeamId(): ?int
    {
        return $this->permissionTeamId ?? $this->companyId;
    }

    public function isConsolidated(): bool
    {
        return ! $this->superAdmin && $this->companyId === null && count($this->accessibleCompanyIds) > 1;
    }

    /**
     * Resolve effective company IDs for listing/filtering.
     * When switched to an individual company, always stay scoped to that company.
     *
     * @return list<int>
     */
    public function filterCompanyIds(?int $requestedCompanyId = null): array
    {
        if ($this->companyId !== null) {
            return [$this->companyId];
        }

        if ($requestedCompanyId !== null && in_array($requestedCompanyId, $this->accessibleCompanyIds, true)) {
            return [$requestedCompanyId];
        }

        return $this->accessibleCompanyIds;
    }
}
