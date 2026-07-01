<?php

declare(strict_types=1);

/*
 * This file is part of the TYPO3 CMS project.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * The TYPO3 project - inspiring people to share!
 */

namespace TYPO3\CMS\Core\Http;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\SingletonInterface;

/**
 * SKETCH / SIZING ONLY — not a mergeable implementation.
 *
 * Process-wide, request-scoped holder for the "current" PSR-7 request, so that
 * request-time consumers which cannot receive the request through their own
 * signature (most notably the lazily resolved Site/SiteLanguage base) can read
 * it WITHOUT falling back to $GLOBALS['TYPO3_REQUEST'].
 *
 * It is deliberately external to the Site value object: Site instances are
 * serialized into the runtime cache, so a live request must never be stored on
 * them. Populated by the SiteResolver middleware (which, unlike
 * frontend/Http/RequestHandler, runs AFTER normalized-params-attribute and thus
 * carries the client IP) using {@see withRequest()} save/restore semantics so
 * that sub-requests and preview rendering restore the outer request afterwards.
 *
 * @internal This is a sizing skeleton for forge #106696; see SIZING.md.
 */
final class CurrentRequestHolder implements SingletonInterface
{
    private ?ServerRequestInterface $request = null;

    public function get(): ?ServerRequestInterface
    {
        return $this->request;
    }

    public function set(?ServerRequestInterface $request): void
    {
        $this->request = $request;
    }

    /**
     * Set the request for the duration of $callback and restore the previous
     * one afterwards (nested/sub-requests, admin panel preview, …).
     */
    public function withRequest(?ServerRequestInterface $request, callable $callback): mixed
    {
        $previous = $this->request;
        $this->request = $request;
        try {
            return $callback();
        } finally {
            $this->request = $previous;
        }
    }
}
