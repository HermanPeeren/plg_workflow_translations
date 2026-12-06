<?php

declare(strict_types=1);

namespace Yepr\Plugin\Workflow\Translations\Tests\Support;

use Yepr\Plugin\Workflow\Translations\Revision\RevisionCopies;

final class MemoryRevisionCopies implements RevisionCopies
{
    /**
     * @var array<int, int>  original ID => copy ID
     */
    private array $copies = [];

    public function add(int $originalId, int $copyId): self
    {
        $this->copies[$originalId] = $copyId;

        return $this;
    }

    public function copyOf(int $originalId): ?int
    {
        return $this->copies[$originalId] ?? null;
    }

    public function isCopy(int $id): bool
    {
        return \in_array($id, $this->copies, true);
    }
}
