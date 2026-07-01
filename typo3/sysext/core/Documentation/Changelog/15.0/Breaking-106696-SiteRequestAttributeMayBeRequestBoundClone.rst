.. include:: /Includes.rst.txt

.. _breaking-106696-1782898785:

=======================================================================
Breaking: #106696 - Site request attribute may be a request-bound clone
=======================================================================

See :issue:`106696`

Description
===========

With request-aware site base variants (see :ref:`feature-106696-1782898784`), the
``site`` request attribute in the frontend is no longer guaranteed to be the same
object instance as the one returned by :php:`SiteFinder`. The frontend
``SiteResolver`` middleware now binds the request to the site via
:php:`Site::withRequest()`, which returns a request-bound clone, and stores that
clone in the ``site`` request attribute.

As a consequence, comparing the ``site`` request attribute with a
:php:`SiteFinder` result by object identity (``===`` / ``!==``) no longer reliably
detects "same site". Core now compares sites by their identifier
(:php:`Site::getIdentifier()`) in these places, and third-party code must do the
same.

Impact
======

Code that compares a site obtained from ``$request->getAttribute('site')`` with a
site obtained from :php:`SiteFinder` using object identity may take wrong
decisions (for example wrongly treating a same-site page as cross-site).

Affected installations
======================

Extensions that compare site objects by object identity, where at least one of the
sites originates from the ``site`` request attribute.

Migration
=========

Compare sites by identifier instead of object identity:

..  code-block:: php

    // before
    if ($siteFromRequest !== $siteFromFinder) {
        // ...
    }

    // after
    if ($siteFromRequest?->getIdentifier() !== $siteFromFinder?->getIdentifier()) {
        // ...
    }
