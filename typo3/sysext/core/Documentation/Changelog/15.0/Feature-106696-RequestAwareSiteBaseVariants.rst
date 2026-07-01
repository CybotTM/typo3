.. include:: /Includes.rst.txt

.. _feature-106696-1782898784:

=========================================================
Feature: #106696 - Request-aware site base variants
=========================================================

See :issue:`106696`

Description
===========

Base variant conditions of a site can now use request-dependent expression
language functions such as :php:`ip()` for the resolution of the site base URL.

Previously, base variant conditions were evaluated while the
:php:`\TYPO3\CMS\Core\Site\Entity\Site` object was built, in a context without a
request. Request-dependent functions therefore raised
:php:`#1686745105 "Using expression language function ip() in a context without
request."` (see :issue:`106696`).

Two complementary base URLs are now distinguished:

*   :php:`Site::getCanonicalBase()` returns the request-independent base URL
    (environment-based variants such as :php:`applicationContext` applied,
    request-dependent ones ignored). It is used for site identification and
    routing, which must not depend on the current request.

*   :php:`Site::getBase()` returns the request-aware base URL. When a request has
    been bound to the site via the new :php:`Site::withRequest()` method, its base
    variant conditions are evaluated against that request, so request-dependent
    functions take effect. Without a bound request it returns the canonical base.

The frontend ``SiteResolver`` middleware binds the resolved request to the site
(via :php:`Site::withRequest()`) before storing it in the ``site`` request
attribute, so presentation code that reads the site from the request obtains the
request-aware base.

Example
=======

..  code-block:: yaml
    :caption: config/sites/<identifier>/config.yaml

    base: 'https://example.com/'
    baseVariants:
      -
        base: 'https://internal.example.com/'
        condition: 'ip("10.0.0.*")'

Impact
======

The site base URL can now vary per request when request-dependent base variant
conditions are configured. Site identification and routing are unaffected and
remain request-independent (they use :php:`Site::getCanonicalBase()`).

Only the site base itself is request-aware; site language bases are resolved
request-independently. Extensions that need the request-aware base must read the
site from the request attribute (``$request->getAttribute('site')``), not from
:php:`SiteFinder`, whose instances carry no request.
