<?php

namespace App\Support;

/**
 * A link ready to be rendered in the public header or footer.
 */
final readonly class NavigationLink
{
    /**
     * @param  list<NavigationLink>  $children  visible subpages, shown as a dropdown
     */
    public function __construct(
        public string $label,
        public string $url,
        public bool $opensInNewTab = false,
        public bool $isCurrent = false,
        public array $children = [],
    ) {}

    public function hasChildren(): bool
    {
        return $this->children !== [];
    }

    /**
     * True when this link or one of its subpages is the page being viewed.
     */
    public function containsCurrentPage(): bool
    {
        if ($this->isCurrent) {
            return true;
        }

        foreach ($this->children as $childLink) {
            if ($childLink->isCurrent) {
                return true;
            }
        }

        return false;
    }
}
